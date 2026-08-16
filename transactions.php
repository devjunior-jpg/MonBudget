<?php
// transactions.php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/database.php';

$userId   = $_SESSION['user_id'];
$currency = $_SESSION['currency'] ?? 'FCFA';

$error   = null;
$success = null;

// ------------------------------------------------------------------
// 1. TRAITEMENT DU FORMULAIRE : AJOUT D'UNE TRANSACTION
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $type            = $_POST['type'] ?? '';
    $categoryId      = filter_var($_POST['category_id'] ?? 0, FILTER_VALIDATE_INT);
    $amount          = filter_var($_POST['amount'] ?? 0, FILTER_VALIDATE_FLOAT);
    $transactionDate = $_POST['transaction_date'] ?? '';
    $description     = trim($_POST['description'] ?? '');

    if (!in_array($type, ['income', 'expense'])) {
        $error = "Le type de transaction est invalide.";
    } elseif (!$categoryId || $amount <= 0 || empty($transactionDate)) {
        $error = "Veuillez remplir correctement tous les champs obligatoires.";
    } else {
        // Insertion en BDD
        $insertStmt = $pdo->prepare("
            INSERT INTO transactions (user_id, category_id, type, amount, description, transaction_date)
            VALUES (:user_id, :category_id, :type, :amount, :description, :transaction_date)
        ");

        $created = $insertStmt->execute([
            'user_id'          => $userId,
            'category_id'      => $categoryId,
            'type'             => $type,
            'amount'           => $amount,
            'description'      => $description,
            'transaction_date' => $transactionDate
        ]);

        if ($created) {
            $success = "Transaction ajoutée avec succès !";
        } else {
            $error = "Impossible d'ajouter la transaction.";
        }
    }
}

// ------------------------------------------------------------------
// 2. TRAITEMENT : SUPPRESSION D'UNE TRANSACTION
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $transactionId = filter_var($_POST['transaction_id'] ?? 0, FILTER_VALIDATE_INT);

    if ($transactionId) {
        // Sécurité : Vérifier que la transaction appartient bien à l'utilisateur connecté
        $deleteStmt = $pdo->prepare("
            DELETE FROM transactions 
            WHERE id = :id AND user_id = :user_id
        ");
        $deleteStmt->execute([
            'id'      => $transactionId,
            'user_id' => $userId
        ]);

        if ($deleteStmt->rowCount() > 0) {
            $success = "Transaction supprimée.";
        } else {
            $error = "Suppression impossible ou transaction introuvable.";
        }
    }
}

// ------------------------------------------------------------------
// 3. RÉCUPÉRATION DES DONNÉES POUR L'AFFICHAGE
// ------------------------------------------------------------------

// Liste des catégories disponibles (catégories globales + personnelles)
$catStmt = $pdo->prepare("
    SELECT * FROM categories 
    WHERE user_id IS NULL OR user_id = :user_id 
    ORDER BY type, name
");
$catStmt->execute(['user_id' => $userId]);
$categories = $catStmt->fetchAll();

// Liste de toutes les transactions de l'utilisateur
$transStmt = $pdo->prepare("
    SELECT t.*, c.name AS category_name, c.icon 
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    WHERE t.user_id = :user_id
    ORDER BY t.transaction_date DESC, t.id DESC
");
$transStmt->execute(['user_id' => $userId]);
$transactions = $transStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Transactions - MonBudget</title>
    <link rel="stylesheet" href="public/css/style.css">
    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php">
            <i class="bi bi-wallet2 me-2"></i>MonBudget
        </a>
        <a href="about.php" class="btn btn-outline-light btn-sm me-2">
    <i class="bi bi-info-circle"></i> À propos
</a>
        <div class="d-flex align-items-center">
            <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">
                <i class="bi bi-speedometer2"></i> Tableau de bord
            </a>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-box-arrow-right"></i> Déconnexion
            </a>
        </div>
    </div>
</nav>

<div class="container my-4">

    <!-- Messages de confirmation / erreur -->
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- FORMULAIRE D'AJOUT -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3">
                <h5 class="card-title mb-3"><i class="bi bi-plus-circle me-2"></i>Nouvelle Transaction</h5>
                <form method="POST" action="transactions.php">
                    <input type="hidden" name="action" value="add">

                    <div class="mb-3">
                        <label class="form-label">Type</label>
                        <select name="type" id="typeSelect" class="form-select" required>
                            <option value="expense">Dépense</option>
                            <option value="income">Revenu</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Catégorie</label>
                        <select name="category_id" id="categorySelect" class="form-select" required>
                            <option value="">-- Choisir une catégorie --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" data-type="<?= $cat['type'] ?>">
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Montant (<?= htmlspecialchars($currency) ?>)</label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="ex: 5000" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Date</label>
                        <input type="date" name="transaction_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description (Optionnelle)</label>
                        <input type="text" name="description" class="form-control" placeholder="ex: Achats supermarché">
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Enregistrer</button>
                </form>
            </div>
        </div>

        <!-- TABLEAU DES TRANSACTIONS -->
        <div class="col-md-8">
            <div class="card border-0 shadow-sm p-3">
                <h5 class="card-title mb-3"><i class="bi bi-list-ul me-2"></i>Historique des Transactions</h5>

                <?php if (!empty($transactions)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Catégorie</th>
                                    <th>Description</th>
                                    <th class="text-end">Montant</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $t): ?>
                                    <tr>
                                        <td><small class="text-muted"><?= date('d/m/Y', strtotime($t['transaction_date'])) ?></small></td>
                                        <td>
                                            <i class="bi <?= htmlspecialchars($t['icon'] ?? 'bi-tag') ?> me-1 text-secondary"></i>
                                            <?= htmlspecialchars($t['category_name']) ?>
                                        </td>
                                        <td>
                                            <small><?= htmlspecialchars($t['description'] ?? '-') ?></small>
                                        </td>
                                        <td class="text-end fw-bold <?= $t['type'] === 'income' ? 'text-success' : 'text-danger' ?>">
                                            <?= $t['type'] === 'income' ? '+' : '-' ?>
                                            <?= number_format($t['amount'], 2, ',', ' ') ?>
                                        </td>
                                        <td class="text-center">
                                            <form method="POST" action="transactions.php" onsubmit="return confirm('Confirmer la suppression ?');" class="d-inline">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="transaction_id" value="<?= $t['id'] ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm border-0">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center my-4">Aucune transaction enregistrée pour le moment.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript Bootstrap -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Filtrage dynamique des catégories selon le Type choisi -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.getElementById('typeSelect');
    const categorySelect = document.getElementById('categorySelect');
    const options = Array.from(categorySelect.options);

    function filterCategories() {
        const selectedType = typeSelect.value;
        categorySelect.value = '';

        options.forEach(option => {
            if (option.value === '') return;
            const catType = option.getAttribute('data-type');
            if (catType === selectedType) {
                option.style.display = '';
            } else {
                option.style.display = 'none';
            }
        });
    }

    typeSelect.addEventListener('change', filterCategories);
    filterCategories(); // Application au chargement
});
</script>

</body>
</html>
<?php
// dashboard.php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/config/database.php';

$userId   = $_SESSION['user_id'];
$username = $_SESSION['username'];
$currency = $_SESSION['currency'] ?? 'FCFA';

// Mois et année en cours pour le filtrage
$currentMonth = date('m');
$currentYear  = date('Y');

// ------------------------------------------------------------------
// 1. Calcul du résumé financier du mois en cours
// ------------------------------------------------------------------
$summaryStmt = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS total_income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS total_expense
    FROM transactions
    WHERE user_id = :user_id 
      AND MONTH(transaction_date) = :month 
      AND YEAR(transaction_date) = :year
");
$summaryStmt->execute([
    'user_id' => $userId,
    'month'   => $currentMonth,
    'year'    => $currentYear
]);
$summary = $summaryStmt->fetch();

$totalIncome  = (float) ($summary['total_income'] ?? 0);
$totalExpense = (float) ($summary['total_expense'] ?? 0);
$balance      = $totalIncome - $totalExpense;

// ------------------------------------------------------------------
// 2. Récupération des dépenses regroupées par catégorie pour Chart.js
// ------------------------------------------------------------------
$chartStmt = $pdo->prepare("
    SELECT c.name AS category_name, SUM(t.amount) AS total
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    WHERE t.user_id = :user_id 
      AND t.type = 'expense'
      AND MONTH(t.transaction_date) = :month 
      AND YEAR(t.transaction_date) = :year
    GROUP BY c.name
    ORDER BY total DESC
");
$chartStmt->execute([
    'user_id' => $userId,
    'month'   => $currentMonth,
    'year'    => $currentYear
]);
$chartData = $chartStmt->fetchAll();

// Extrait les noms des catégories et les montants pour injecter en JSON
$chartLabels  = json_encode(array_column($chartData, 'category_name'));
$chartAmounts = json_encode(array_map('floatval', array_column($chartData, 'total')));

// ------------------------------------------------------------------
// 3. Récupération des 5 dernières transactions pour la table récente
// ------------------------------------------------------------------
$latestStmt = $pdo->prepare("
    SELECT t.*, c.name AS category_name, c.icon
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    WHERE t.user_id = :user_id
    ORDER BY t.transaction_date DESC, t.id DESC
    LIMIT 5
");
$latestStmt->execute(['user_id' => $userId]);
$latestTransactions = $latestStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord - Gestion de Budget</title>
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
            <span class="navbar-text me-3 text-white">
                <i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($username) ?>
            </span>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-box-arrow-right"></i> Déconnexion
            </a>
        </div>
    </div>
</nav>

<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Tableau de Bord <small class="text-muted fs-6">(Mois de <?= date('m/Y') ?>)</small></h2>
        <a href="transactions.php" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Nouvelle Transaction
        </a>
    </div>

    <!-- 1. Cartes de Résumé Financier -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-white p-3 border-start border-success border-4">
                <div class="d-flex align-items-center">
                    <div class="fs-1 text-success me-3"><i class="bi bi-arrow-down-left-circle"></i></div>
                    <div>
                        <small class="text-muted text-uppercase fw-semibold">Revenus du mois</small>
                        <h4 class="mb-0 text-success"><?= number_format($totalIncome, 2, ',', ' ') ?> <?= htmlspecialchars($currency) ?></h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-white p-3 border-start border-danger border-4">
                <div class="d-flex align-items-center">
                    <div class="fs-1 text-danger me-3"><i class="bi bi-arrow-up-right-circle"></i></div>
                    <div>
                        <small class="text-muted text-uppercase fw-semibold">Dépenses du mois</small>
                        <h4 class="mb-0 text-danger"><?= number_format($totalExpense, 2, ',', ' ') ?> <?= htmlspecialchars($currency) ?></h4>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-white p-3 border-start border-primary border-4">
                <div class="d-flex align-items-center">
                    <div class="fs-1 text-primary me-3"><i class="bi bi-piggy-bank"></i></div>
                    <div>
                        <small class="text-muted text-uppercase fw-semibold">Solde restant</small>
                        <h4 class="mb-0 <?= $balance >= 0 ? 'text-primary' : 'text-danger' ?>">
                            <?= number_format($balance, 2, ',', ' ') ?> <?= htmlspecialchars($currency) ?>
                        </h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- 2. Graphique des dépenses (Chart.js) -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-3">
                <h5 class="card-title mb-3"><i class="bi bi-pie-chart me-2"></i>Répartition des Dépenses</h5>
                <div style="position: relative; height:300px;">
                    <?php if (!empty($chartData)): ?>
                        <canvas id="expenseChart"></canvas>
                    <?php else: ?>
                        <div class="d-flex justify-content-center align-items-center h-100 text-muted">
                            Aucune dépense enregistrée pour ce mois.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 3. Dernières Transactions -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="card-title mb-0"><i class="bi bi-clock-history me-2"></i>Dernières Transactions</h5>
                    <a href="transactions.php" class="btn btn-sm btn-link text-decoration-none">Voir tout</a>
                </div>

                <?php if (!empty($latestTransactions)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Catégorie</th>
                                    <th>Date</th>
                                    <th class="text-end">Montant</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($latestTransactions as $t): ?>
                                    <tr>
                                        <td>
                                            <i class="bi <?= htmlspecialchars($t['icon'] ?? 'bi-tag') ?> me-2 text-secondary"></i>
                                            <?= htmlspecialchars($t['category_name']) ?>
                                        </td>
                                        <td><small class="text-muted"><?= date('d/m/Y', strtotime($t['transaction_date'])) ?></small></td>
                                        <td class="text-end fw-bold <?= $t['type'] === 'income' ? 'text-success' : 'text-danger' ?>">
                                            <?= $t['type'] === 'income' ? '+' : '-' ?>
                                            <?= number_format($t['amount'], 2, ',', ' ') ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center my-4">Aucune transaction récente.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
<?php if (!empty($chartData)): ?>
    const labels = <?= $chartLabels ?>;
    const dataAmounts = <?= $chartAmounts ?>;

    const ctx = document.getElementById('expenseChart').getContext('2d');
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                data: dataAmounts,
                backgroundColor: [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', 
                    '#9966FF', '#FF9F40', '#E7E9ED', '#8B5CF6'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            let value = context.parsed || 0;
                            return ' ' + label + ': ' + value.toLocaleString() + ' <?= htmlspecialchars($currency) ?>';
                        }
                    }
                }
            }
        }
    });
<?php endif; ?>
</script>

</body>
</html>
<?php
// about.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_id']);
$username   = $_SESSION['username'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>À Propos - MonBudget</title>
    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <!-- Style personnalisé -->
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= $isLoggedIn ? 'dashboard.php' : 'index.php' ?>">
            <i class="bi bi-wallet2 me-2"></i>MonBudget
        </a>
        <div class="d-flex align-items-center">
            <?php if ($isLoggedIn): ?>
                <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="bi bi-speedometer2"></i> Tableau de bord
                </a>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Déconnexion
                </a>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline-light btn-sm me-2">Connexion</a>
                <a href="register.php" class="btn btn-primary btn-sm">Inscription</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- En-tête -->
<div class="bg-white border-bottom py-5 mb-5">
    <div class="container text-center">
        <h1 class="fw-bold text-dark">À propos de <span class="text-primary">MonBudget</span></h1>
        <p class="lead text-muted mx-auto" style="max-width: 650px;">
            Une solution simple, sécurisée et intuitive pour suivre vos finances personnelles au quotidien.
        </p>
    </div>
</div>

<div class="container mb-5">

    <!-- Section 1 : Comment fonctionne l'application -->
    <div class="row g-4 mb-5">
        <div class="col-12 text-center mb-2">
            <h2 class="fw-bold">Comment ça marche ?</h2>
            <p class="text-muted">Prenez le contrôle de votre budget en 3 étapes simples</p>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 p-4 text-center">
                <div class="fs-1 text-primary mb-3">
                    <i class="bi bi-person-plus-fill"></i>
                </div>
                <h5 class="fw-bold">1. Créez votre compte</h5>
                <p class="text-muted small">
                    Inscrivez-vous en quelques secondes en choisissant votre nom d'utilisateur, votre email et votre devise préférée (FCFA, EUR, USD).
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 p-4 text-center">
                <div class="fs-1 text-primary mb-3">
                    <i class="bi bi-receipt"></i>
                </div>
                <h5 class="fw-bold">2. Enregistrez vos flux</h5>
                <p class="text-muted small">
                    Saisissez vos dépenses et vos revenus au fur et à mesure. Associez chaque opération à une catégorie précise (Alimentation, Transport, Salaire, etc.).
                </p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 p-4 text-center">
                <div class="fs-1 text-primary mb-3">
                    <i class="bi bi-pie-chart-fill"></i>
                </div>
                <h5 class="fw-bold">3. Analysez vos dépenses</h5>
                <p class="text-muted small">
                    Consultez votre tableau de bord en temps réel. Visualisez immédiatement le solde de votre mois et la répartition de votre budget grâce au graphique interactif.
                </p>
            </div>
        </div>
    </div>

    <hr class="my-5 text-muted">

    <!-- Section 2 : Architecture Technique & Sécurité -->
    <div class="row align-items-center g-5 my-4">
        <div class="col-lg-6">
            <h3 class="fw-bold mb-3"><i class="bi bi-shield-lock me-2 text-primary"></i>Architecture & Sécurité</h3>
            <p class="text-muted">
                L'application a été conçue selon des normes de développement web modernes, en privilégiant la performance, la lisibilité du code et la protection des données de l'utilisateur :
            </p>
            <ul class="list-unstyled">
                <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> <strong>Authentification sécurisée :</strong> Mots de passe hachés avec l'algorithme fort <code>BCrypt</code>.</li>
                <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> <strong>Protection SQL :</strong> Utilisation systématique des requêtes préparées <code>PHP PDO</code> contre les injections SQL.</li>
                <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> <strong>Gestion de Session :</strong> Régénération de l'ID de session pour prévenir la fixation de session.</li>
                <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> <strong>Sécurité XSS :</strong> Neutralisation des entrées utilisateur à l'affichage via <code>htmlspecialchars()</code>.</li>
            </ul>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm p-4 bg-white">
                <h4 class="fw-bold mb-3"><i class="bi bi-code-slash me-2 text-primary"></i>Technologies Utilisées</h4>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge bg-dark fs-6">PHP 8 (PDO)</span>
                    <span class="badge bg-primary fs-6">MySQL / MariaDB</span>
                    <span class="badge bg-info text-dark fs-6">Bootstrap 5</span>
                    <span class="badge bg-warning text-dark fs-6">Chart.js</span>
                    <span class="badge bg-secondary fs-6">JavaScript ES6</span>
                    <span class="badge bg-danger fs-6">HTML5 / CSS3</span>
                </div>
                <p class="text-muted small mb-0">
                    Développé et testé dans un environnement local d'administration de serveur web (WampServer / XAMPP).
                </p>
            </div>
        </div>
    </div>

    <!-- Section 3 : Note du développeur / Footer de la page -->
    <div class="card border-0 shadow-sm p-4 bg-white text-center my-5">
        <h5 class="fw-bold mb-2">Projet conçu pour  améliorer notre quotidien</h5>
        <p class="text-muted mb-3">
            Ce projet illustre la maîtrise du développement backend avec PHP natif, l'interaction avec des bases de données relationnelles et la création d'interfaces dynamiques.
        </p>
        <div>
            <a href="https://github.com" target="_blank" class="btn btn-outline-dark btn-sm me-2">
                <i class="bi bi-github me-1"></i> Voir sur GitHub
            </a>
            <?php if (!$isLoggedIn): ?>
                <a href="register.php" class="btn btn-primary btn-sm">Tester l'application</a>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- Footer -->
<footer class="bg-dark text-white text-center py-3">
    <div class="container">
        <small>&copy; <?= date('Y') ?> MonBudget - Développé par Junior Developer</small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
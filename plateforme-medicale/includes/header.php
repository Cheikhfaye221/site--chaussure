<?php

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

start_session_if_needed();
attemptRememberMeLogin(getPDOConnection());

$pageTitle = $pageTitle ?? 'Accueil';
$userIsLoggedIn = isLoggedIn();
$currentUserFirstName = $_SESSION['user_first_name'] ?? null;
$currentUserRole = $_SESSION['user_role'] ?? null;

$roleLabels = [
    'patient' => 'Patient',
    'doctor'  => 'Médecin',
    'admin'   => 'Administrateur',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> - MediCare Sénégal</title>
    <meta name="description" content="MediCare Sénégal, la plateforme numérique qui connecte les patients aux cabinets médicaux et cliniques du Sénégal.">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="<?php echo BASE_URL; ?>/public/index.php" class="logo">
                <span class="logo-icon" aria-hidden="true">&#9877;</span>
                <span>MediCare <span class="logo-accent">Sénégal</span></span>
            </a>

            <button type="button" class="nav-toggle" id="navToggle" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="mainNav">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <nav class="main-nav" id="mainNav">
                <ul class="nav-links">
                    <li><a href="<?php echo BASE_URL; ?>/public/index.php#accueil">Accueil</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/public/index.php#avantages">Avantages</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/public/index.php#contact">Contact</a></li>
                </ul>
                <div class="nav-actions">
                    <?php if ($userIsLoggedIn): ?>
                        <span class="nav-user">
                            Bonjour, <?php echo e($currentUserFirstName); ?>
                            <span class="nav-role-badge"><?php echo e($roleLabels[$currentUserRole] ?? ''); ?></span>
                        </span>
                        <a href="<?php echo getDashboardUrlForRole($currentUserRole); ?>" class="btn btn-outline">Mon espace</a>
                        <a href="<?php echo BASE_URL; ?>/pages/logout.php" class="btn btn-primary">Déconnexion</a>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>/pages/login.php" class="btn btn-outline">Se connecter</a>
                        <a href="<?php echo BASE_URL; ?>/pages/register.php" class="btn btn-primary">S'inscrire</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>
    <main>
        <?php render_flash_messages(); ?>

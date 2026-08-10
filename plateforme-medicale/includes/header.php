<?php

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

require_once __DIR__ . '/appointments.php';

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

$unreadNotificationsCount = 0;
$recentNotifications = [];

if ($userIsLoggedIn) {
    $headerPdo = getPDOConnection();
    $unreadNotificationsCount = countUnreadNotifications($headerPdo, currentUserId());
    $recentNotifications = fetchRecentNotifications($headerPdo, currentUserId(), 8);
}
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
                        <div class="notification-bell-wrapper">
                            <button type="button" class="notification-bell" id="notificationBellButton" aria-haspopup="true" aria-expanded="false" aria-controls="notificationDropdown">
                                <span aria-hidden="true">&#128276;</span>
                                <?php if ($unreadNotificationsCount > 0): ?>
                                    <span class="notification-badge"><?php echo $unreadNotificationsCount > 9 ? '9+' : (int) $unreadNotificationsCount; ?></span>
                                <?php endif; ?>
                            </button>
                            <div class="notification-dropdown" id="notificationDropdown">
                                <div class="notification-dropdown-header">
                                    <span>Notifications</span>
                                    <?php if ($unreadNotificationsCount > 0): ?>
                                        <form method="post" action="<?php echo BASE_URL; ?>/pages/mark-notifications-read.php">
                                            <input type="hidden" name="csrf_token" value="<?php echo e(generate_csrf_token()); ?>">
                                            <input type="hidden" name="redirect" value="<?php echo e($_SERVER['REQUEST_URI'] ?? ''); ?>">
                                            <button type="submit" class="notification-mark-read">Tout marquer comme lu</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                                <?php if (empty($recentNotifications)): ?>
                                    <p class="notification-empty">Aucune notification pour le moment.</p>
                                <?php else: ?>
                                    <ul class="notification-list">
                                        <?php foreach ($recentNotifications as $notification): ?>
                                            <li class="notification-item <?php echo empty($notification['is_read']) ? 'is-unread' : ''; ?>">
                                                <strong><?php echo e($notification['title']); ?></strong>
                                                <p><?php echo e($notification['message']); ?></p>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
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

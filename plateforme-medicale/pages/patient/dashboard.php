<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

start_session_if_needed();
requireRole('patient');

$pdo = getPDOConnection();
$userId = currentUserId();

$stmt = $pdo->prepare(
    'SELECT u.first_name, u.last_name, u.email, u.phone, p.profile_photo
     FROM users u
     LEFT JOIN patient_profiles p ON p.user_id = u.id
     WHERE u.id = :id
     LIMIT 1'
);
$stmt->execute(['id' => $userId]);
$profile = $stmt->fetch() ?: [];

$pageTitle = 'Espace patient';
$firstName = $profile['first_name'] ?? ($_SESSION['user_first_name'] ?? '');

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Espace patient</span>
            <h1>Bonjour, <?php echo e($firstName); ?></h1>
            <p>Voici votre espace personnel MediCare Sénégal.</p>
        </div>

        <div class="profile-summary-card">
            <img
                class="profile-avatar"
                src="<?php echo e(profile_photo_url($profile['profile_photo'] ?? null)); ?>"
                alt="Photo de profil"
            >
            <div class="profile-summary-info">
                <h2><?php echo e(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? '')); ?></h2>
                <ul class="profile-contact-list">
                    <li>&#128222; <?php echo e($profile['phone'] ?? 'Non renseigné'); ?></li>
                    <li>&#9993; <?php echo e($profile['email'] ?? ''); ?></li>
                </ul>
            </div>
        </div>

        <div class="dashboard-grid">
            <button type="button" class="dashboard-card dashboard-card-action" data-coming-soon="La prise de rendez-vous sera bientôt disponible.">
                <div class="dashboard-card-icon" aria-hidden="true">&#128197;</div>
                <h2>Mes rendez-vous</h2>
                <p>Consultez, planifiez et gérez vos rendez-vous médicaux.</p>
                <span class="badge-soon">Bientôt disponible</span>
            </button>

            <button type="button" class="dashboard-card dashboard-card-action" data-coming-soon="La recherche de médecin sera bientôt disponible.">
                <div class="dashboard-card-icon" aria-hidden="true">&#128119;&#8205;&#9877;&#65039;</div>
                <h2>Trouver un médecin</h2>
                <p>Recherchez un médecin par spécialité ou par ville.</p>
                <span class="badge-soon">Bientôt disponible</span>
            </button>

            <a href="<?php echo BASE_URL; ?>/pages/patient/profile.php" class="dashboard-card dashboard-card-link">
                <div class="dashboard-card-icon" aria-hidden="true">&#128100;</div>
                <h2>Mon profil</h2>
                <p>Consultez et mettez à jour vos informations personnelles.</p>
                <span class="dashboard-card-cta">Accéder &rarr;</span>
            </a>
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

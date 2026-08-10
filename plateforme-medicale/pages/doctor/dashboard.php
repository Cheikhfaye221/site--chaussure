<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

start_session_if_needed();
requireRole('doctor');

$pdo = getPDOConnection();
$userId = currentUserId();

$stmt = $pdo->prepare(
    'SELECT u.first_name, u.last_name, u.email, u.phone,
            d.specialty, d.clinic_name, d.profile_photo, d.verification_status
     FROM users u
     LEFT JOIN doctor_profiles d ON d.user_id = u.id
     WHERE u.id = :id
     LIMIT 1'
);
$stmt->execute(['id' => $userId]);
$profile = $stmt->fetch() ?: [];

$pageTitle = 'Espace médecin';
$lastName = $profile['last_name'] ?? ($_SESSION['user_last_name'] ?? '');
$verificationStatus = $profile['verification_status'] ?? 'pending';

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Espace médecin</span>
            <h1>Bonjour Dr <?php echo e($lastName); ?></h1>
            <p>Voici votre espace professionnel MediCare Sénégal.</p>
        </div>

        <?php if ($verificationStatus === 'verified'): ?>
            <div class="alert alert-success">Profil vérifié.</div>
        <?php elseif ($verificationStatus === 'rejected'): ?>
            <div class="alert alert-error">
                Votre profil n'a pas été validé par l'administration. Consultez votre profil pour plus de détails.
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                Votre profil est actuellement en cours de vérification par l'administration.
            </div>
        <?php endif; ?>

        <div class="profile-summary-card">
            <img
                class="profile-avatar"
                src="<?php echo e(profile_photo_url($profile['profile_photo'] ?? null)); ?>"
                alt="Photo de profil"
            >
            <div class="profile-summary-info">
                <h2>Dr <?php echo e(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? '')); ?></h2>
                <ul class="profile-contact-list">
                    <li>&#129658; <?php echo e($profile['specialty'] ?? 'Spécialité non renseignée'); ?></li>
                    <li>&#127973; <?php echo e($profile['clinic_name'] ?? 'Cabinet non renseigné'); ?></li>
                    <li>&#9993; <?php echo e($profile['email'] ?? ''); ?></li>
                </ul>
            </div>
        </div>

        <div class="dashboard-grid">
            <button type="button" class="dashboard-card dashboard-card-action" data-coming-soon="La gestion des rendez-vous sera bientôt disponible.">
                <div class="dashboard-card-icon" aria-hidden="true">&#128197;</div>
                <h2>Mes rendez-vous</h2>
                <p>Consultez et gérez les rendez-vous de vos patients.</p>
                <span class="badge-soon">Bientôt disponible</span>
            </button>

            <button type="button" class="dashboard-card dashboard-card-action" data-coming-soon="La liste de vos patients sera bientôt disponible.">
                <div class="dashboard-card-icon" aria-hidden="true">&#129658;</div>
                <h2>Mes patients</h2>
                <p>Retrouvez la liste de vos patients et leur suivi.</p>
                <span class="badge-soon">Bientôt disponible</span>
            </button>

            <a href="<?php echo BASE_URL; ?>/pages/doctor/profile.php" class="dashboard-card dashboard-card-link">
                <div class="dashboard-card-icon" aria-hidden="true">&#128100;</div>
                <h2>Mon profil</h2>
                <p>Gérez vos informations personnelles et professionnelles.</p>
                <span class="dashboard-card-cta">Accéder &rarr;</span>
            </a>
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

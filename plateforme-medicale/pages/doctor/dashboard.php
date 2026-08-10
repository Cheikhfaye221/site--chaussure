<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/appointments.php';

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

$todayStmt = $pdo->prepare(
    "SELECT a.id, a.patient_id, a.start_time, a.status, a.reason,
            u.first_name AS patient_first_name, u.last_name AS patient_last_name, u.phone AS patient_phone
     FROM appointments a
     INNER JOIN users u ON u.id = a.patient_id
     WHERE a.doctor_id = :doctor_id
       AND a.appointment_date = CURDATE()
       AND a.status IN ('pending', 'confirmed')
     ORDER BY a.start_time ASC"
);
$todayStmt->execute(['doctor_id' => $userId]);
$todayAppointments = $todayStmt->fetchAll();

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
            <a href="<?php echo BASE_URL; ?>/pages/doctor/appointments.php" class="dashboard-card dashboard-card-link">
                <div class="dashboard-card-icon" aria-hidden="true">&#128197;</div>
                <h2>Mes rendez-vous</h2>
                <p>Consultez et gérez les rendez-vous de vos patients.</p>
                <span class="dashboard-card-cta">Accéder &rarr;</span>
            </a>

            <a href="<?php echo BASE_URL; ?>/pages/doctor/availability.php" class="dashboard-card dashboard-card-link">
                <div class="dashboard-card-icon" aria-hidden="true">&#128337;</div>
                <h2>Mes disponibilités</h2>
                <p>Définissez vos horaires de consultation.</p>
                <span class="dashboard-card-cta">Accéder &rarr;</span>
            </a>

            <a href="<?php echo BASE_URL; ?>/pages/doctor/consultations.php" class="dashboard-card dashboard-card-link">
                <div class="dashboard-card-icon" aria-hidden="true">&#128218;</div>
                <h2>Mes consultations</h2>
                <p>Retrouvez l'historique des consultations que vous avez enregistrées.</p>
                <span class="dashboard-card-cta">Accéder &rarr;</span>
            </a>

            <a href="<?php echo BASE_URL; ?>/pages/doctor/prescriptions.php" class="dashboard-card dashboard-card-link">
                <div class="dashboard-card-icon" aria-hidden="true">&#128138;</div>
                <h2>Mes ordonnances</h2>
                <p>Consultez et gérez les ordonnances rédigées pour vos patients.</p>
                <span class="dashboard-card-cta">Accéder &rarr;</span>
            </a>

            <a href="<?php echo BASE_URL; ?>/pages/doctor/profile.php" class="dashboard-card dashboard-card-link">
                <div class="dashboard-card-icon" aria-hidden="true">&#128100;</div>
                <h2>Mon profil</h2>
                <p>Gérez vos informations personnelles et professionnelles.</p>
                <span class="dashboard-card-cta">Accéder &rarr;</span>
            </a>
        </div>

        <div class="dashboard-section-header">
            <h2>Rendez-vous du jour</h2>
            <a href="<?php echo BASE_URL; ?>/pages/doctor/appointments.php" class="dashboard-card-cta">Voir tous mes rendez-vous &rarr;</a>
        </div>

        <?php if (empty($todayAppointments)): ?>
            <div class="alert alert-info">Aucun rendez-vous prévu aujourd'hui.</div>
        <?php else: ?>
            <div class="appointment-list">
                <?php foreach ($todayAppointments as $appointment): ?>
                    <?php $badge = appointmentStatusBadge($appointment['status']); ?>
                    <article class="appointment-card">
                        <div class="appointment-card-body">
                            <div class="appointment-card-head">
                                <h2><?php echo e($appointment['patient_first_name'] . ' ' . $appointment['patient_last_name']); ?></h2>
                                <span class="badge <?php echo e($badge['class']); ?>"><?php echo e($badge['label']); ?></span>
                            </div>
                            <ul class="appointment-meta">
                                <li>&#128337; <?php echo e(substr((string) $appointment['start_time'], 0, 5)); ?></li>
                                <li>&#128222; <?php echo e($appointment['patient_phone'] ?? 'Non renseigné'); ?></li>
                                <?php if (!empty($appointment['reason'])): ?>
                                    <li>&#128221; <?php echo e($appointment['reason']); ?></li>
                                <?php endif; ?>
                            </ul>
                            <div class="appointment-action-buttons">
                                <a href="<?php echo BASE_URL; ?>/pages/doctor/patient-record.php?patient_id=<?php echo (int) $appointment['patient_id']; ?>" class="btn btn-outline btn-sm">
                                    Consulter le dossier patient
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

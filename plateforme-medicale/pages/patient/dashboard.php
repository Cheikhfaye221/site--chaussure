<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/appointments.php';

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

$upcomingStmt = $pdo->prepare(
    "SELECT a.id, a.appointment_date, a.start_time, a.status, a.reason,
            u.first_name AS doctor_first_name, u.last_name AS doctor_last_name, d.specialty
     FROM appointments a
     INNER JOIN users u ON u.id = a.doctor_id
     LEFT JOIN doctor_profiles d ON d.user_id = a.doctor_id
     WHERE a.patient_id = :patient_id
       AND a.status IN ('pending', 'confirmed')
       AND a.appointment_date >= CURDATE()
     ORDER BY a.appointment_date ASC, a.start_time ASC
     LIMIT 3"
);
$upcomingStmt->execute(['patient_id' => $userId]);
$upcomingAppointments = $upcomingStmt->fetchAll();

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
            <a href="<?php echo BASE_URL; ?>/pages/patient/appointments.php" class="dashboard-card dashboard-card-link">
                <div class="dashboard-card-icon" aria-hidden="true">&#128197;</div>
                <h2>Mes rendez-vous</h2>
                <p>Consultez, planifiez et gérez vos rendez-vous médicaux.</p>
                <span class="dashboard-card-cta">Accéder &rarr;</span>
            </a>

            <a href="<?php echo BASE_URL; ?>/pages/patient/doctors.php" class="dashboard-card dashboard-card-link">
                <div class="dashboard-card-icon" aria-hidden="true">&#128119;&#8205;&#9877;&#65039;</div>
                <h2>Trouver un médecin</h2>
                <p>Recherchez un médecin par spécialité ou par ville.</p>
                <span class="dashboard-card-cta">Accéder &rarr;</span>
            </a>

            <a href="<?php echo BASE_URL; ?>/pages/patient/medical-record.php" class="dashboard-card dashboard-card-link">
                <div class="dashboard-card-icon" aria-hidden="true">&#128218;</div>
                <h2>Mon dossier médical</h2>
                <p>Consultez vos informations médicales et vos consultations.</p>
                <span class="dashboard-card-cta">Accéder &rarr;</span>
            </a>

            <a href="<?php echo BASE_URL; ?>/pages/patient/prescriptions.php" class="dashboard-card dashboard-card-link">
                <div class="dashboard-card-icon" aria-hidden="true">&#128138;</div>
                <h2>Mes ordonnances</h2>
                <p>Consultez et imprimez les ordonnances prescrites par vos médecins.</p>
                <span class="dashboard-card-cta">Accéder &rarr;</span>
            </a>

            <a href="<?php echo BASE_URL; ?>/pages/patient/profile.php" class="dashboard-card dashboard-card-link">
                <div class="dashboard-card-icon" aria-hidden="true">&#128100;</div>
                <h2>Mon profil</h2>
                <p>Consultez et mettez à jour vos informations personnelles.</p>
                <span class="dashboard-card-cta">Accéder &rarr;</span>
            </a>
        </div>

        <div class="dashboard-section-header">
            <h2>Mes prochains rendez-vous</h2>
            <a href="<?php echo BASE_URL; ?>/pages/patient/appointments.php" class="dashboard-card-cta">Voir mes rendez-vous &rarr;</a>
        </div>

        <?php if (empty($upcomingAppointments)): ?>
            <div class="alert alert-info">Vous n'avez aucun rendez-vous à venir. <a href="<?php echo BASE_URL; ?>/pages/patient/doctors.php">Trouvez un médecin</a> pour en prendre un.</div>
        <?php else: ?>
            <div class="appointment-list">
                <?php foreach ($upcomingAppointments as $appointment): ?>
                    <?php $badge = appointmentStatusBadge($appointment['status']); ?>
                    <article class="appointment-card">
                        <div class="appointment-card-body">
                            <div class="appointment-card-head">
                                <h2>Dr <?php echo e($appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name']); ?></h2>
                                <span class="badge <?php echo e($badge['class']); ?>"><?php echo e($badge['label']); ?></span>
                            </div>
                            <p class="appointment-specialty"><?php echo e($appointment['specialty'] ?? 'Spécialité non renseignée'); ?></p>
                            <ul class="appointment-meta">
                                <li>&#128197; <?php echo e(formatFrenchDate((string) $appointment['appointment_date'], true)); ?></li>
                                <li>&#128337; <?php echo e(substr((string) $appointment['start_time'], 0, 5)); ?></li>
                                <?php if (!empty($appointment['reason'])): ?>
                                    <li>&#128221; <?php echo e($appointment['reason']); ?></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

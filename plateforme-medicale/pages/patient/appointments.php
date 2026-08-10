<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/appointments.php';

start_session_if_needed();
requireRole('patient');

$pdo = getPDOConnection();
$patientId = currentUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash_message('error', 'Session invalide. Veuillez réessayer.');
        redirect(BASE_URL . '/pages/patient/appointments.php');
    }

    $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
    $result = updateAppointmentStatus($pdo, $appointmentId, 'patient_cancel', $patientId, 'patient');

    set_flash_message($result['success'] ? 'success' : 'error', $result['message']);
    redirect(BASE_URL . '/pages/patient/appointments.php?tab=upcoming');
}

$pageTitle = 'Mes rendez-vous';
$tab = (string) ($_GET['tab'] ?? 'upcoming');
$allowedTabs = ['upcoming', 'past', 'cancelled'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'upcoming';
}

$queries = [
    'upcoming' => "status IN ('pending', 'confirmed') AND appointment_date >= CURDATE()",
    'past'     => "status = 'completed' OR (status IN ('pending', 'confirmed') AND appointment_date < CURDATE())",
    'cancelled'=> "status IN ('cancelled', 'rejected')",
];

$orderClause = $tab === 'upcoming'
    ? 'ORDER BY a.appointment_date ASC, a.start_time ASC'
    : 'ORDER BY a.appointment_date DESC, a.start_time DESC';

$stmt = $pdo->prepare(
    "SELECT a.id, a.appointment_date, a.start_time, a.end_time, a.status, a.reason, a.patient_notes, a.doctor_notes,
            u.first_name AS doctor_first_name, u.last_name AS doctor_last_name,
            d.specialty, d.profile_photo
     FROM appointments a
     INNER JOIN users u ON u.id = a.doctor_id
     LEFT JOIN doctor_profiles d ON d.user_id = a.doctor_id
     WHERE a.patient_id = :patient_id AND ({$queries[$tab]})
     {$orderClause}"
);
$stmt->execute(['patient_id' => $patientId]);
$appointments = $stmt->fetchAll();

$csrfToken = generate_csrf_token();

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Espace patient</span>
            <h1>Mes rendez-vous</h1>
            <p>Retrouvez ici l'ensemble de vos rendez-vous médicaux.</p>
        </div>

        <div class="tabs-nav">
            <a href="?tab=upcoming" class="<?php echo $tab === 'upcoming' ? 'is-active' : ''; ?>">À venir</a>
            <a href="?tab=past" class="<?php echo $tab === 'past' ? 'is-active' : ''; ?>">Passés</a>
            <a href="?tab=cancelled" class="<?php echo $tab === 'cancelled' ? 'is-active' : ''; ?>">Annulés / refusés</a>
        </div>

        <?php if (empty($appointments)): ?>
            <div class="alert alert-info">Aucun rendez-vous dans cette catégorie.</div>
        <?php else: ?>
            <div class="appointment-list">
                <?php foreach ($appointments as $appointment): ?>
                    <?php $badge = appointmentStatusBadge($appointment['status']); ?>
                    <article class="appointment-card">
                        <img
                            class="profile-avatar profile-avatar-sm"
                            src="<?php echo e(profile_photo_url($appointment['profile_photo'])); ?>"
                            alt="Photo du médecin"
                        >
                        <div class="appointment-card-body">
                            <div class="appointment-card-head">
                                <h2>Dr <?php echo e($appointment['doctor_first_name'] . ' ' . $appointment['doctor_last_name']); ?></h2>
                                <span class="badge <?php echo e($badge['class']); ?>"><?php echo e($badge['label']); ?></span>
                            </div>
                            <p class="appointment-specialty"><?php echo e($appointment['specialty'] ?? 'Spécialité non renseignée'); ?></p>
                            <ul class="appointment-meta">
                                <li>&#128197; <?php echo e(formatFrenchDate((string) $appointment['appointment_date'], true)); ?></li>
                                <li>&#128337; <?php echo e(substr((string) $appointment['start_time'], 0, 5)); ?> - <?php echo e(substr((string) $appointment['end_time'], 0, 5)); ?></li>
                                <?php if (!empty($appointment['reason'])): ?>
                                    <li>&#128221; <?php echo e($appointment['reason']); ?></li>
                                <?php endif; ?>
                            </ul>
                            <?php if (!empty($appointment['doctor_notes'])): ?>
                                <p class="appointment-doctor-notes"><strong>Note du médecin :</strong> <?php echo e($appointment['doctor_notes']); ?></p>
                            <?php endif; ?>

                            <?php if (in_array($appointment['status'], ['pending', 'confirmed'], true) && $tab === 'upcoming'): ?>
                                <form method="post" action="<?php echo BASE_URL; ?>/pages/patient/appointments.php" class="appointment-action-form" data-confirm="Voulez-vous vraiment annuler ce rendez-vous ?">
                                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                                    <input type="hidden" name="appointment_id" value="<?php echo (int) $appointment['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Annuler</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

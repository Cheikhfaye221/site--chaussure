<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/appointments.php';

start_session_if_needed();
requireRole('patient');

$pdo = getPDOConnection();
$doctorId = (int) ($_GET['id'] ?? 0);

// Un médecin non vérifié n'est jamais consultable publiquement : cette
// fonction ne retourne un résultat que si verification_status = verified.
$doctor = $doctorId > 0 ? fetchVerifiedDoctorProfile($pdo, $doctorId) : null;

if ($doctor === null) {
    set_flash_message('error', 'Ce médecin est introuvable ou son profil n\'est pas encore vérifié.');
    redirect(BASE_URL . '/pages/patient/doctors.php');
}

$pageTitle = 'Dr ' . $doctor['first_name'] . ' ' . $doctor['last_name'];
$availability = fetchDoctorAvailability($pdo, $doctorId);
$dayLabels = getDayOfWeekLabels();

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="profile-page">
    <div class="container">
        <div class="profile-header-card">
            <img
                class="profile-avatar"
                src="<?php echo e(profile_photo_url($doctor['profile_photo'])); ?>"
                alt="Photo de profil"
            >
            <div class="profile-header-info">
                <h1>Dr <?php echo e($doctor['first_name'] . ' ' . $doctor['last_name']); ?></h1>
                <p class="profile-role-badge">Médecin</p>
                <span class="badge badge-success">Profil vérifié</span>
                <ul class="profile-contact-list">
                    <li>&#129658; <?php echo e($doctor['specialty'] ?? 'Spécialité non renseignée'); ?></li>
                    <li>&#127973; <?php echo e($doctor['clinic_name'] ?? 'Cabinet non renseigné'); ?></li>
                    <li>&#128205; <?php echo e($doctor['professional_address'] ?? ''); ?><?php echo $doctor['city'] ? ', ' . e($doctor['city']) : ''; ?></li>
                    <li>&#128338; <?php echo $doctor['years_of_experience'] !== null ? e((string) $doctor['years_of_experience']) . ' an(s) d\'expérience' : 'Expérience non renseignée'; ?></li>
                </ul>
            </div>
        </div>

        <?php if (!empty($doctor['description'])): ?>
            <div class="doctor-profile-description">
                <h2 class="profile-form-section-title">À propos</h2>
                <p><?php echo nl2br(e($doctor['description'])); ?></p>
            </div>
        <?php endif; ?>

        <div class="doctor-profile-availability">
            <h2 class="profile-form-section-title">Disponibilités</h2>
            <?php if (empty($availability)): ?>
                <div class="alert alert-info">Ce médecin n'a pas encore renseigné ses disponibilités.</div>
            <?php else: ?>
                <ul class="availability-summary-list">
                    <?php foreach ($dayLabels as $dayNumber => $dayLabel): ?>
                        <?php if (empty($availability[$dayNumber])): continue; endif; ?>
                        <li>
                            <strong><?php echo e($dayLabel); ?> :</strong>
                            <?php
                            $ranges = array_map(
                                static fn (array $row) => substr((string) $row['start_time'], 0, 5) . ' - ' . substr((string) $row['end_time'], 0, 5),
                                $availability[$dayNumber]
                            );
                            echo e(implode(' et ', $ranges));
                            ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="doctor-profile-cta">
            <a href="<?php echo BASE_URL; ?>/pages/patient/book-appointment.php?doctor_id=<?php echo (int) $doctor['id']; ?>" class="btn btn-primary btn-lg">
                Prendre rendez-vous
            </a>
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

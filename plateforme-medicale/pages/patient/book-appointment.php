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

$doctorId = (int) ($_GET['doctor_id'] ?? ($_POST['doctor_id'] ?? 0));
$doctor = $doctorId > 0 ? fetchVerifiedDoctorProfile($pdo, $doctorId) : null;

if ($doctor === null) {
    set_flash_message('error', "Ce médecin n'est pas disponible à la réservation (profil introuvable ou non vérifié).");
    redirect(BASE_URL . '/pages/patient/doctors.php');
}

$errors = [];
$today = new DateTime('today');
$maxDate = (new DateTime('today'))->modify('+' . MAX_BOOKING_DAYS_AHEAD . ' days');

$selectedDate = (string) ($_POST['appointment_date'] ?? $_GET['date'] ?? $today->format('Y-m-d'));
$selectedTime = (string) ($_POST['start_time'] ?? '');
$reason = clean_input((string) ($_POST['reason'] ?? ''));
$patientNotes = clean_input((string) ($_POST['patient_notes'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session invalide. Veuillez recharger la page et réessayer.';
    }

    // Un médecin ne peut jamais réserver un rendez-vous en tant que
    // patient sur son propre compte (protection défensive : cette page
    // n'est de toute façon accessible qu'aux comptes "patient").
    if ($patientId === $doctorId) {
        $errors[] = 'Cette action n\'est pas autorisée.';
    }

    $dateObj = DateTime::createFromFormat('Y-m-d', $selectedDate);
    if ($dateObj === false || $dateObj->format('Y-m-d') !== $selectedDate) {
        $errors[] = 'Veuillez sélectionner une date valide.';
    } elseif ($dateObj < $today) {
        $errors[] = 'Impossible de réserver un rendez-vous dans le passé.';
    } elseif ($dateObj > $maxDate) {
        $errors[] = 'Veuillez choisir une date plus proche (dans les ' . MAX_BOOKING_DAYS_AHEAD . ' prochains jours).';
    }

    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $selectedTime)) {
        $errors[] = 'Veuillez sélectionner un créneau horaire.';
    }

    if (mb_strlen($reason) > 255) {
        $errors[] = 'Le motif est trop long (255 caractères maximum).';
    }

    if (mb_strlen($patientNotes) > 1000) {
        $errors[] = 'La note est trop longue (1000 caractères maximum).';
    }

    $duration = null;

    if (empty($errors)) {
        // La liste des créneaux réellement disponibles est entièrement
        // recalculée côté serveur : on ne fait jamais confiance à la
        // sélection envoyée par le navigateur/JavaScript. Ce contrôle
        // garantit à lui seul que le créneau demandé respecte les
        // horaires du médecin, n'est pas déjà réservé et n'est pas dans
        // le passé.
        $availableSlots = getAvailableSlotsForDate($pdo, $doctorId, $selectedDate);

        if (!isset($availableSlots[$selectedTime])) {
            $errors[] = 'Ce créneau n\'est plus disponible. Veuillez en choisir un autre.';
        } else {
            $duration = $availableSlots[$selectedTime];
        }
    }

    if (empty($errors) && $duration !== null) {
        $startDateTime = DateTime::createFromFormat('H:i', $selectedTime);
        $endDateTime = (clone $startDateTime)->modify("+{$duration} minutes");

        try {
            $pdo->beginTransaction();

            $insertStmt = $pdo->prepare(
                'INSERT INTO appointments (patient_id, doctor_id, appointment_date, start_time, end_time, status, reason, patient_notes)
                 VALUES (:patient_id, :doctor_id, :appointment_date, :start_time, :end_time, \'pending\', :reason, :patient_notes)'
            );
            $insertStmt->execute([
                'patient_id'       => $patientId,
                'doctor_id'        => $doctorId,
                'appointment_date' => $selectedDate,
                'start_time'       => $selectedTime . ':00',
                'end_time'         => $endDateTime->format('H:i:s'),
                'reason'           => $reason !== '' ? $reason : null,
                'patient_notes'    => $patientNotes !== '' ? $patientNotes : null,
            ]);

            $appointmentId = (int) $pdo->lastInsertId();

            $pdo->commit();

            $dateLabel = formatFrenchDate($selectedDate, true);
            $doctorFullName = $doctor['first_name'] . ' ' . $doctor['last_name'];
            $patientFullName = trim(($_SESSION['user_first_name'] ?? '') . ' ' . ($_SESSION['user_last_name'] ?? ''));

            createNotification(
                $pdo,
                $patientId,
                'appointment_requested',
                'Demande de rendez-vous envoyée',
                "Votre demande de rendez-vous avec Dr {$doctorFullName} le {$dateLabel} à {$selectedTime} a été envoyée."
            );
            createNotification(
                $pdo,
                $doctorId,
                'appointment_requested',
                'Nouvelle demande de rendez-vous',
                "Vous avez reçu une nouvelle demande de rendez-vous de {$patientFullName} pour le {$dateLabel} à {$selectedTime}."
            );

            set_flash_message('success', 'Votre rendez-vous a été enregistré. Vous recevrez une notification dès que le médecin y aura répondu.');
            redirect(BASE_URL . '/pages/patient/appointments.php');
        } catch (PDOException $exception) {
            $pdo->rollBack();

            // Code SQLSTATE 23000 = violation de contrainte d'unicité :
            // deux patients ont tenté de réserver le même créneau au
            // même moment. La contrainte "active_slot" de la base de
            // données est la protection ultime contre ce scénario.
            if ($exception->getCode() === '23000') {
                $errors[] = 'Ce créneau vient d\'être réservé par un autre patient. Veuillez en choisir un autre.';
            } else {
                error_log('[BookAppointment] Échec de réservation : ' . $exception->getMessage());
                $errors[] = 'Une erreur est survenue lors de la réservation. Veuillez réessayer.';
            }
        }
    }
}

$csrfToken = generate_csrf_token();
$pageTitle = 'Prendre rendez-vous';
$minDate = $today->format('Y-m-d');
$maxDateStr = $maxDate->format('Y-m-d');

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="profile-page">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Prise de rendez-vous</span>
            <h1>Réserver avec Dr <?php echo e($doctor['first_name'] . ' ' . $doctor['last_name']); ?></h1>
            <p><?php echo e($doctor['specialty'] ?? ''); ?><?php echo $doctor['clinic_name'] ? ' — ' . e($doctor['clinic_name']) : ''; ?></p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="booking-layout">
            <form method="post" action="<?php echo BASE_URL; ?>/pages/patient/book-appointment.php" class="booking-form" id="bookingForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                <input type="hidden" name="doctor_id" value="<?php echo (int) $doctor['id']; ?>">
                <input type="hidden" name="start_time" id="selectedStartTime" value="<?php echo e($selectedTime); ?>">

                <div class="form-group">
                    <label for="appointment_date">1. Choisissez une date</label>
                    <input
                        type="date"
                        id="appointment_date"
                        name="appointment_date"
                        value="<?php echo e($selectedDate); ?>"
                        min="<?php echo e($minDate); ?>"
                        max="<?php echo e($maxDateStr); ?>"
                        required
                        data-doctor-id="<?php echo (int) $doctor['id']; ?>"
                        data-slots-url="<?php echo BASE_URL; ?>/pages/patient/get-slots.php"
                    >
                </div>

                <div class="form-group">
                    <label>2. Sélectionnez un créneau disponible</label>
                    <div id="slotsContainer" class="slots-grid" aria-live="polite">
                        <p class="field-hint">Chargement des créneaux disponibles...</p>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reason">3. Motif du rendez-vous (facultatif)</label>
                    <input type="text" id="reason" name="reason" value="<?php echo e($reason); ?>" maxlength="255" placeholder="Ex : consultation de routine, douleurs...">
                </div>

                <div class="form-group">
                    <label for="patient_notes">4. Note complémentaire (facultatif)</label>
                    <textarea id="patient_notes" name="patient_notes" rows="3" maxlength="1000" placeholder="Toute information utile pour le médecin."><?php echo e($patientNotes); ?></textarea>
                </div>

                <div class="booking-recap" id="bookingRecap">
                    <h2 class="profile-form-section-title">Récapitulatif</h2>
                    <ul>
                        <li><strong>Médecin :</strong> Dr <?php echo e($doctor['first_name'] . ' ' . $doctor['last_name']); ?></li>
                        <li><strong>Spécialité :</strong> <?php echo e($doctor['specialty'] ?? 'Non renseignée'); ?></li>
                        <li><strong>Date :</strong> <span id="recapDate">—</span></li>
                        <li><strong>Heure :</strong> <span id="recapTime">—</span></li>
                        <li><strong>Motif :</strong> <span id="recapReason">—</span></li>
                    </ul>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" id="confirmBookingButton" disabled>
                    Confirmer le rendez-vous
                </button>
            </form>
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

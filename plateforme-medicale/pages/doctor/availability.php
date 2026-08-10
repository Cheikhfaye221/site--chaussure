<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/appointments.php';

start_session_if_needed();
requireRole('doctor');

$pdo = getPDOConnection();
$doctorId = currentUserId();
$dayLabels = getDayOfWeekLabels();

$errors = [];

/**
 * Structure d'affichage : [jour => [['start_time' => 'H:i', 'end_time' => 'H:i'], ...]].
 */
$displayAvailability = [];
$currentDuration = 30;

foreach (fetchDoctorAvailability($pdo, $doctorId) as $dayNumber => $rows) {
    foreach ($rows as $row) {
        $displayAvailability[$dayNumber][] = [
            'start_time' => substr((string) $row['start_time'], 0, 5),
            'end_time'   => substr((string) $row['end_time'], 0, 5),
        ];
        $currentDuration = (int) $row['consultation_duration'];
    }
}

$isCustomDuration = !in_array($currentDuration, CONSULTATION_DURATION_OPTIONS, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session invalide. Veuillez recharger la page et réessayer.';
    }

    $durationChoice = (string) ($_POST['consultation_duration'] ?? '30');
    if ($durationChoice === 'custom') {
        $duration = (int) ($_POST['custom_duration'] ?? 0);
        if ($duration < MIN_CONSULTATION_DURATION || $duration > MAX_CONSULTATION_DURATION) {
            $errors[] = 'La durée personnalisée doit être comprise entre ' . MIN_CONSULTATION_DURATION . ' et ' . MAX_CONSULTATION_DURATION . ' minutes.';
        }
    } else {
        $duration = (int) $durationChoice;
        if (!in_array($duration, CONSULTATION_DURATION_OPTIONS, true)) {
            $errors[] = 'Durée de consultation invalide.';
        }
    }

    $timePattern = '/^([01]\d|2[0-3]):[0-5]\d$/';
    $slotsToSave = [];
    $displayAvailability = [];

    foreach ($dayLabels as $dayNumber => $dayLabel) {
        $isAvailable = isset($_POST['available'][$dayNumber]);
        $ranges = [];

        foreach ([1, 2] as $rangeIndex) {
            $start = clean_input((string) ($_POST["start_{$dayNumber}_{$rangeIndex}"] ?? ''));
            $end = clean_input((string) ($_POST["end_{$dayNumber}_{$rangeIndex}"] ?? ''));

            if ($start === '' && $end === '') {
                continue;
            }

            $ranges[] = ['start_time' => $start, 'end_time' => $end];
        }

        if ($isAvailable) {
            $displayAvailability[$dayNumber] = $ranges;
        }

        if (!$isAvailable) {
            continue;
        }

        if (empty($ranges)) {
            $errors[] = "{$dayLabel} : veuillez indiquer au moins un créneau horaire, ou décochez « Disponible ».";
            continue;
        }

        $validRanges = [];
        $dayHasError = false;

        foreach ($ranges as $range) {
            if (!preg_match($timePattern, $range['start_time']) || !preg_match($timePattern, $range['end_time'])) {
                $errors[] = "{$dayLabel} : l'heure saisie est invalide.";
                $dayHasError = true;
                break;
            }

            if ($range['end_time'] <= $range['start_time']) {
                $errors[] = "{$dayLabel} : l'heure de fin doit être supérieure à l'heure de début.";
                $dayHasError = true;
                break;
            }

            $validRanges[] = $range;
        }

        if ($dayHasError) {
            continue;
        }

        if (count($validRanges) === 2) {
            usort($validRanges, static fn (array $a, array $b) => $a['start_time'] <=> $b['start_time']);
            if ($validRanges[1]['start_time'] < $validRanges[0]['end_time']) {
                $errors[] = "{$dayLabel} : les deux créneaux horaires se chevauchent.";
                continue;
            }
        }

        foreach ($validRanges as $range) {
            $slotsToSave[] = [
                'day_of_week'           => $dayNumber,
                'start_time'            => $range['start_time'] . ':00',
                'end_time'              => $range['end_time'] . ':00',
                'consultation_duration' => $duration ?? 30,
            ];
        }
    }

    if (empty($errors)) {
        try {
            saveDoctorAvailability($pdo, $doctorId, $slotsToSave);
            set_flash_message('success', 'Vos disponibilités ont été enregistrées avec succès.');
            redirect(BASE_URL . '/pages/doctor/availability.php');
        } catch (Throwable $exception) {
            error_log('[DoctorAvailability] Échec d\'enregistrement : ' . $exception->getMessage());
            $errors[] = "Une erreur est survenue lors de l'enregistrement de vos disponibilités.";
        }
    }

    if (!empty($errors)) {
        $currentDuration = $duration ?? $currentDuration;
        $isCustomDuration = $durationChoice === 'custom';
    }
}

$csrfToken = generate_csrf_token();
$pageTitle = 'Mes disponibilités';

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="profile-page">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Espace médecin</span>
            <h1>Mes disponibilités</h1>
            <p>Définissez vos horaires de consultation pour chaque jour de la semaine.</p>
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

        <form method="post" action="<?php echo BASE_URL; ?>/pages/doctor/availability.php" class="availability-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

            <div class="availability-duration-card">
                <label for="consultation_duration">Durée de consultation</label>
                <div class="duration-row">
                    <select id="consultation_duration" name="consultation_duration">
                        <?php foreach (CONSULTATION_DURATION_OPTIONS as $option): ?>
                            <option value="<?php echo (int) $option; ?>" <?php echo (!$isCustomDuration && $currentDuration === $option) ? 'selected' : ''; ?>>
                                <?php echo (int) $option; ?> minutes
                            </option>
                        <?php endforeach; ?>
                        <option value="custom" <?php echo $isCustomDuration ? 'selected' : ''; ?>>Durée personnalisée</option>
                    </select>
                    <input
                        type="number"
                        id="custom_duration"
                        name="custom_duration"
                        min="<?php echo MIN_CONSULTATION_DURATION; ?>"
                        max="<?php echo MAX_CONSULTATION_DURATION; ?>"
                        value="<?php echo $isCustomDuration ? (int) $currentDuration : ''; ?>"
                        placeholder="Minutes"
                        class="<?php echo $isCustomDuration ? '' : 'is-hidden'; ?>"
                    >
                </div>
                <span class="field-hint">Cette durée s'applique à tous les créneaux ci-dessous.</span>
            </div>

            <div class="availability-days">
                <?php foreach ($dayLabels as $dayNumber => $dayLabel): ?>
                    <?php
                        $dayRanges = $displayAvailability[$dayNumber] ?? [];
                        $isDayAvailable = !empty($dayRanges);
                        $range1 = $dayRanges[0] ?? ['start_time' => '', 'end_time' => ''];
                        $range2 = $dayRanges[1] ?? ['start_time' => '', 'end_time' => ''];
                    ?>
                    <div class="availability-day-card <?php echo $isDayAvailable ? 'is-available' : ''; ?>">
                        <div class="availability-day-header">
                            <label class="checkbox-label">
                                <input
                                    type="checkbox"
                                    name="available[<?php echo $dayNumber; ?>]"
                                    class="availability-toggle"
                                    <?php echo $isDayAvailable ? 'checked' : ''; ?>
                                >
                                <span><?php echo e($dayLabel); ?></span>
                            </label>
                        </div>

                        <div class="availability-day-ranges">
                            <div class="availability-range">
                                <span class="availability-range-label">Créneau 1</span>
                                <input type="time" name="start_<?php echo $dayNumber; ?>_1" value="<?php echo e($range1['start_time']); ?>">
                                <span>&rarr;</span>
                                <input type="time" name="end_<?php echo $dayNumber; ?>_1" value="<?php echo e($range1['end_time']); ?>">
                            </div>
                            <div class="availability-range">
                                <span class="availability-range-label">Créneau 2 (optionnel)</span>
                                <input type="time" name="start_<?php echo $dayNumber; ?>_2" value="<?php echo e($range2['start_time']); ?>">
                                <span>&rarr;</span>
                                <input type="time" name="end_<?php echo $dayNumber; ?>_2" value="<?php echo e($range2['end_time']); ?>">
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="btn btn-primary">Enregistrer mes disponibilités</button>
        </form>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

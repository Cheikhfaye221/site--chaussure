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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash_message('error', 'Session invalide. Veuillez réessayer.');
        redirect(BASE_URL . '/pages/doctor/appointments.php');
    }

    $appointmentId = (int) ($_POST['appointment_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    $doctorNote = mb_substr(clean_input((string) ($_POST['doctor_notes'] ?? '')), 0, 1000);
    $returnQuery = (string) ($_POST['return_query'] ?? '');

    $result = updateAppointmentStatus($pdo, $appointmentId, $action, $doctorId, 'doctor', $doctorNote !== '' ? $doctorNote : null);

    set_flash_message($result['success'] ? 'success' : 'error', $result['message']);
    redirect(BASE_URL . '/pages/doctor/appointments.php' . ($returnQuery !== '' ? '?' . $returnQuery : ''));
}

$pageTitle = 'Mes rendez-vous';
$view = (string) ($_GET['view'] ?? 'day');
if (!in_array($view, ['day', 'week', 'list'], true)) {
    $view = 'day';
}

$dateParam = (string) ($_GET['date'] ?? '');
$selectedDate = DateTime::createFromFormat('Y-m-d', $dateParam);
if ($selectedDate === false) {
    $selectedDate = new DateTime('today');
}

$csrfToken = generate_csrf_token();
$currentQueryString = http_build_query($_GET);

$dayAppointments = [];
$weekByDate = [];
$weekStart = null;
$weekEnd = null;
$listAppointments = [];
$statusFilter = 'all';

if ($view === 'day') {
    $stmt = $pdo->prepare(
        "SELECT a.*, CONCAT(u.first_name, ' ', u.last_name) AS patient_name, u.phone AS patient_phone
         FROM appointments a
         INNER JOIN users u ON u.id = a.patient_id
         WHERE a.doctor_id = :doctor_id AND a.appointment_date = :date
         ORDER BY a.start_time ASC"
    );
    $stmt->execute(['doctor_id' => $doctorId, 'date' => $selectedDate->format('Y-m-d')]);
    $dayAppointments = $stmt->fetchAll();
} elseif ($view === 'week') {
    $isoDay = (int) $selectedDate->format('N');
    $weekStart = (clone $selectedDate)->modify('-' . ($isoDay - 1) . ' days');
    $weekEnd = (clone $weekStart)->modify('+6 days');

    $stmt = $pdo->prepare(
        "SELECT a.*, CONCAT(u.first_name, ' ', u.last_name) AS patient_name, u.phone AS patient_phone
         FROM appointments a
         INNER JOIN users u ON u.id = a.patient_id
         WHERE a.doctor_id = :doctor_id AND a.appointment_date BETWEEN :start AND :end
         ORDER BY a.appointment_date ASC, a.start_time ASC"
    );
    $stmt->execute([
        'doctor_id' => $doctorId,
        'start'     => $weekStart->format('Y-m-d'),
        'end'       => $weekEnd->format('Y-m-d'),
    ]);

    foreach ($stmt->fetchAll() as $appointment) {
        $weekByDate[$appointment['appointment_date']][] = $appointment;
    }
} else {
    $statusFilter = (string) ($_GET['status'] ?? 'all');
    $allowedStatuses = ['all', 'pending', 'confirmed', 'completed', 'cancelled', 'rejected'];
    if (!in_array($statusFilter, $allowedStatuses, true)) {
        $statusFilter = 'all';
    }

    $sql = "SELECT a.*, CONCAT(u.first_name, ' ', u.last_name) AS patient_name, u.phone AS patient_phone
            FROM appointments a
            INNER JOIN users u ON u.id = a.patient_id
            WHERE a.doctor_id = :doctor_id";
    $params = ['doctor_id' => $doctorId];

    if ($statusFilter !== 'all') {
        $sql .= ' AND a.status = :status';
        $params['status'] = $statusFilter;
    }

    $sql .= ' ORDER BY a.appointment_date DESC, a.start_time DESC LIMIT 150';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $listAppointments = $stmt->fetchAll();
}

/**
 * Affiche une carte de rendez-vous avec ses actions (formulaire unique,
 * plusieurs boutons de soumission selon le statut).
 */
function renderDoctorAppointmentCard(array $appointment, string $csrfToken, string $returnQuery): void
{
    $badge = appointmentStatusBadge($appointment['status']);
    ?>
    <article class="appointment-card">
        <div class="appointment-card-body">
            <div class="appointment-card-head">
                <h2><?php echo e($appointment['patient_name']); ?></h2>
                <span class="badge <?php echo e($badge['class']); ?>"><?php echo e($badge['label']); ?></span>
            </div>
            <ul class="appointment-meta">
                <li>&#128197; <?php echo e(formatFrenchDate((string) $appointment['appointment_date'], true)); ?></li>
                <li>&#128337; <?php echo e(substr((string) $appointment['start_time'], 0, 5)); ?> - <?php echo e(substr((string) $appointment['end_time'], 0, 5)); ?></li>
                <li>&#128222; <?php echo e($appointment['patient_phone'] ?? 'Non renseigné'); ?></li>
                <?php if (!empty($appointment['reason'])): ?>
                    <li>&#128221; <?php echo e($appointment['reason']); ?></li>
                <?php endif; ?>
            </ul>
            <?php if (!empty($appointment['patient_notes'])): ?>
                <p class="appointment-doctor-notes"><strong>Note du patient :</strong> <?php echo e($appointment['patient_notes']); ?></p>
            <?php endif; ?>
            <?php if (!empty($appointment['doctor_notes'])): ?>
                <p class="appointment-doctor-notes"><strong>Votre note :</strong> <?php echo e($appointment['doctor_notes']); ?></p>
            <?php endif; ?>

            <div class="appointment-action-buttons appointment-medical-links">
                <a href="<?php echo BASE_URL; ?>/pages/doctor/patient-record.php?patient_id=<?php echo (int) $appointment['patient_id']; ?>" class="btn btn-outline btn-sm">
                    Consulter le dossier patient
                </a>
                <?php if ($appointment['status'] === 'confirmed'): ?>
                    <a href="<?php echo BASE_URL; ?>/pages/doctor/create-consultation.php?patient_id=<?php echo (int) $appointment['patient_id']; ?>&appointment_id=<?php echo (int) $appointment['id']; ?>" class="btn btn-primary btn-sm">
                        Commencer une consultation
                    </a>
                <?php endif; ?>
            </div>

            <?php if (in_array($appointment['status'], ['pending', 'confirmed'], true)): ?>
                <form method="post" action="<?php echo BASE_URL; ?>/pages/doctor/appointments.php" class="appointment-action-form">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="appointment_id" value="<?php echo (int) $appointment['id']; ?>">
                    <input type="hidden" name="return_query" value="<?php echo e($returnQuery); ?>">
                    <textarea name="doctor_notes" rows="2" maxlength="1000" placeholder="Note facultative..."></textarea>
                    <div class="appointment-action-buttons">
                        <?php if ($appointment['status'] === 'pending'): ?>
                            <button type="submit" name="action" value="confirm" class="btn btn-success btn-sm">Confirmer</button>
                            <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm">Refuser</button>
                        <?php else: ?>
                            <button type="submit" name="action" value="complete" class="btn btn-success btn-sm">Terminé</button>
                            <button type="submit" name="action" value="doctor_cancel" class="btn btn-danger btn-sm" data-confirm="Voulez-vous vraiment annuler ce rendez-vous ?">Annuler</button>
                        <?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </article>
    <?php
}

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Espace médecin</span>
            <h1>Mes rendez-vous</h1>
            <p>Consultez et gérez les rendez-vous de vos patients.</p>
        </div>

        <div class="tabs-nav">
            <a href="?view=day&date=<?php echo e($selectedDate->format('Y-m-d')); ?>" class="<?php echo $view === 'day' ? 'is-active' : ''; ?>">Jour</a>
            <a href="?view=week&date=<?php echo e($selectedDate->format('Y-m-d')); ?>" class="<?php echo $view === 'week' ? 'is-active' : ''; ?>">Semaine</a>
            <a href="?view=list" class="<?php echo $view === 'list' ? 'is-active' : ''; ?>">Liste</a>
        </div>

        <?php if ($view === 'day'): ?>
            <div class="calendar-nav">
                <a class="btn btn-outline btn-sm" href="?view=day&date=<?php echo e((clone $selectedDate)->modify('-1 day')->format('Y-m-d')); ?>">&larr; Jour précédent</a>
                <span class="calendar-nav-current"><?php echo e(formatFrenchDate($selectedDate->format('Y-m-d'), true)); ?></span>
                <a class="btn btn-outline btn-sm" href="?view=day&date=<?php echo e((clone $selectedDate)->modify('+1 day')->format('Y-m-d')); ?>">Jour suivant &rarr;</a>
            </div>

            <?php if (empty($dayAppointments)): ?>
                <div class="alert alert-info">Aucun rendez-vous ce jour-là.</div>
            <?php else: ?>
                <div class="appointment-list">
                    <?php foreach ($dayAppointments as $appointment): ?>
                        <?php renderDoctorAppointmentCard($appointment, $csrfToken, $currentQueryString); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php elseif ($view === 'week'): ?>
            <div class="calendar-nav">
                <a class="btn btn-outline btn-sm" href="?view=week&date=<?php echo e((clone $weekStart)->modify('-7 days')->format('Y-m-d')); ?>">&larr; Semaine précédente</a>
                <span class="calendar-nav-current"><?php echo e(formatFrenchDate($weekStart->format('Y-m-d'))); ?> - <?php echo e(formatFrenchDate($weekEnd->format('Y-m-d'))); ?></span>
                <a class="btn btn-outline btn-sm" href="?view=week&date=<?php echo e((clone $weekStart)->modify('+7 days')->format('Y-m-d')); ?>">Semaine suivante &rarr;</a>
            </div>

            <div class="week-grid">
                <?php
                $dayLabels = getDayOfWeekLabels();
                for ($i = 0; $i < 7; $i++):
                    $columnDate = (clone $weekStart)->modify("+{$i} days");
                    $columnKey = $columnDate->format('Y-m-d');
                    $columnAppointments = $weekByDate[$columnKey] ?? [];
                ?>
                    <div class="week-day-column">
                        <div class="week-day-header">
                            <strong><?php echo e($dayLabels[$i + 1]); ?></strong>
                            <span><?php echo e($columnDate->format('d/m')); ?></span>
                        </div>
                        <?php if (empty($columnAppointments)): ?>
                            <p class="week-day-empty">—</p>
                        <?php else: ?>
                            <?php foreach ($columnAppointments as $appointment): ?>
                                <?php $badge = appointmentStatusBadge($appointment['status']); ?>
                                <a href="?view=day&date=<?php echo e($columnKey); ?>" class="week-appointment-chip <?php echo e($badge['class']); ?>">
                                    <?php echo e(substr((string) $appointment['start_time'], 0, 5)); ?> — <?php echo e($appointment['patient_name']); ?>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endfor; ?>
            </div>

        <?php else: ?>
            <div class="tabs-nav tabs-nav-secondary">
                <a href="?view=list&status=all" class="<?php echo $statusFilter === 'all' ? 'is-active' : ''; ?>">Tous</a>
                <a href="?view=list&status=pending" class="<?php echo $statusFilter === 'pending' ? 'is-active' : ''; ?>">En attente</a>
                <a href="?view=list&status=confirmed" class="<?php echo $statusFilter === 'confirmed' ? 'is-active' : ''; ?>">Confirmés</a>
                <a href="?view=list&status=completed" class="<?php echo $statusFilter === 'completed' ? 'is-active' : ''; ?>">Terminés</a>
                <a href="?view=list&status=cancelled" class="<?php echo $statusFilter === 'cancelled' ? 'is-active' : ''; ?>">Annulés</a>
                <a href="?view=list&status=rejected" class="<?php echo $statusFilter === 'rejected' ? 'is-active' : ''; ?>">Refusés</a>
            </div>

            <?php if (empty($listAppointments)): ?>
                <div class="alert alert-info">Aucun rendez-vous dans cette catégorie.</div>
            <?php else: ?>
                <div class="appointment-list">
                    <?php foreach ($listAppointments as $appointment): ?>
                        <?php renderDoctorAppointmentCard($appointment, $csrfToken, $currentQueryString); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

<?php

declare(strict_types=1);

if (!defined('APP_RUNNING')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Logique métier liée aux rendez-vous : disponibilités des médecins,
 * génération des créneaux, réservation, changements de statut et
 * notifications internes.
 *
 * Ce fichier est volontairement séparé de includes/functions.php (qui
 * ne contient que des utilitaires génériques) afin de garder une
 * architecture claire à mesure que le projet grandit.
 */

/* =====================================================================
 * DISPONIBILITÉS DES MÉDECINS
 * ================================================================== */

const CONSULTATION_DURATION_OPTIONS = [15, 30, 45, 60];
const MIN_CONSULTATION_DURATION = 5;
const MAX_CONSULTATION_DURATION = 240;

// Un patient ne peut réserver un rendez-vous que dans cette fenêtre
// (à partir d'aujourd'hui), afin d'éviter les réservations trop
// lointaines et incohérentes.
const MAX_BOOKING_DAYS_AHEAD = 90;

/**
 * Libellés des jours de la semaine, alignés sur la convention de
 * date('N') en PHP : 1 = lundi ... 7 = dimanche.
 */
function getDayOfWeekLabels(): array
{
    return [
        1 => 'Lundi',
        2 => 'Mardi',
        3 => 'Mercredi',
        4 => 'Jeudi',
        5 => 'Vendredi',
        6 => 'Samedi',
        7 => 'Dimanche',
    ];
}

/**
 * Retourne les disponibilités d'un médecin, groupées par jour de la
 * semaine (1 à 7). Un jour absent du tableau signifie qu'il n'a aucune
 * disponibilité déclarée.
 */
function fetchDoctorAvailability(PDO $pdo, int $doctorId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, day_of_week, start_time, end_time, consultation_duration
         FROM doctor_availability
         WHERE doctor_id = :doctor_id AND is_available = 1
         ORDER BY day_of_week ASC, start_time ASC'
    );
    $stmt->execute(['doctor_id' => $doctorId]);

    $byDay = [];
    foreach ($stmt->fetchAll() as $row) {
        $byDay[(int) $row['day_of_week']][] = $row;
    }

    return $byDay;
}

/**
 * Remplace entièrement les disponibilités d'un médecin par la liste
 * fournie (transaction : tout ou rien). Chaque ligne de $slots doit
 * contenir : day_of_week, start_time, end_time, consultation_duration.
 */
function saveDoctorAvailability(PDO $pdo, int $doctorId, array $slots): void
{
    $pdo->beginTransaction();

    try {
        $pdo->prepare('DELETE FROM doctor_availability WHERE doctor_id = :doctor_id')
            ->execute(['doctor_id' => $doctorId]);

        $insertStmt = $pdo->prepare(
            'INSERT INTO doctor_availability
                (doctor_id, day_of_week, start_time, end_time, consultation_duration, is_available)
             VALUES (:doctor_id, :day_of_week, :start_time, :end_time, :duration, 1)'
        );

        foreach ($slots as $slot) {
            $insertStmt->execute([
                'doctor_id'   => $doctorId,
                'day_of_week' => $slot['day_of_week'],
                'start_time'  => $slot['start_time'],
                'end_time'    => $slot['end_time'],
                'duration'    => $slot['consultation_duration'],
            ]);
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

/* =====================================================================
 * GÉNÉRATION DES CRÉNEAUX
 * ================================================================== */

/**
 * Génère la liste des heures de début de créneaux (format "H:i") entre
 * une heure de début et de fin, pour une durée de consultation donnée.
 * Un créneau n'est inclus que s'il se termine au plus tard à l'heure
 * de fin (aucun dépassement autorisé).
 */
function generateTimeSlots(string $startTime, string $endTime, int $durationMinutes): array
{
    if ($durationMinutes <= 0) {
        return [];
    }

    $current = DateTime::createFromFormat('H:i', substr($startTime, 0, 5));
    $end = DateTime::createFromFormat('H:i', substr($endTime, 0, 5));

    if ($current === false || $end === false || $current >= $end) {
        return [];
    }

    $slots = [];
    while (true) {
        $slotEnd = (clone $current)->modify("+{$durationMinutes} minutes");
        if ($slotEnd > $end) {
            break;
        }
        $slots[] = $current->format('H:i');
        $current = $slotEnd;
    }

    return $slots;
}

/**
 * Retourne les créneaux déjà réservés (statut actif : en attente ou
 * confirmé) pour un médecin, à une date donnée. Clés = heures "H:i".
 */
function getBookedStartTimes(PDO $pdo, int $doctorId, string $date): array
{
    $stmt = $pdo->prepare(
        "SELECT start_time FROM appointments
         WHERE doctor_id = :doctor_id AND appointment_date = :date
           AND status IN ('pending', 'confirmed')"
    );
    $stmt->execute(['doctor_id' => $doctorId, 'date' => $date]);

    $booked = [];
    foreach ($stmt->fetchAll() as $row) {
        $booked[substr((string) $row['start_time'], 0, 5)] = true;
    }

    return $booked;
}

/**
 * Calcule les créneaux réellement disponibles pour un médecin à une
 * date donnée : à partir de ses disponibilités déclarées pour ce jour
 * de la semaine, en retirant les créneaux déjà réservés et les
 * créneaux déjà passés (si la date est aujourd'hui).
 *
 * @return array<string, int> Heure de début ("H:i") => durée en minutes.
 */
function getAvailableSlotsForDate(PDO $pdo, int $doctorId, string $date): array
{
    $dateObj = DateTime::createFromFormat('Y-m-d', $date);
    if ($dateObj === false) {
        return [];
    }

    $dayOfWeek = (int) $dateObj->format('N');
    $availability = fetchDoctorAvailability($pdo, $doctorId);
    $rangesForDay = $availability[$dayOfWeek] ?? [];

    if (empty($rangesForDay)) {
        return [];
    }

    $bookedSlots = getBookedStartTimes($pdo, $doctorId, $date);
    $isToday = $date === (new DateTime('today'))->format('Y-m-d');
    $now = new DateTime();

    $available = [];
    foreach ($rangesForDay as $range) {
        $duration = (int) $range['consultation_duration'];
        foreach (generateTimeSlots($range['start_time'], $range['end_time'], $duration) as $slotTime) {
            if (isset($bookedSlots[$slotTime])) {
                continue;
            }

            if ($isToday) {
                $slotDateTime = DateTime::createFromFormat('Y-m-d H:i', $date . ' ' . $slotTime);
                if ($slotDateTime !== false && $slotDateTime <= $now) {
                    continue;
                }
            }

            $available[$slotTime] = $duration;
        }
    }

    ksort($available);

    return $available;
}

/* =====================================================================
 * RECHERCHE / CONSULTATION DES MÉDECINS
 * ================================================================== */

/**
 * Retourne le profil complet d'un médecin, uniquement s'il est
 * effectivement vérifié (verification_status = 'verified'). Un médecin
 * non vérifié n'est jamais réservable : cette fonction retourne null
 * dans ce cas, quelle que soit la façon dont l'identifiant a été
 * obtenu (recherche, URL...).
 */
function fetchVerifiedDoctorProfile(PDO $pdo, int $doctorId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT u.id, u.first_name, u.last_name, u.email, u.phone,
                d.specialty, d.professional_number, d.clinic_name, d.professional_address,
                d.city, d.description, d.years_of_experience, d.profile_photo,
                d.verification_status
         FROM users u
         INNER JOIN doctor_profiles d ON d.user_id = u.id
         WHERE u.id = :id AND u.role = 'doctor' AND d.verification_status = 'verified'
         LIMIT 1"
    );
    $stmt->execute(['id' => $doctorId]);
    $doctor = $stmt->fetch();

    return $doctor !== false ? $doctor : null;
}

/* =====================================================================
 * NOTIFICATIONS INTERNES
 * ================================================================== */

/**
 * Enregistre une notification interne pour un utilisateur.
 */
function createNotification(PDO $pdo, int $userId, string $type, string $title, string $message): void
{
    $pdo->prepare(
        'INSERT INTO notifications (user_id, type, title, message) VALUES (:user_id, :type, :title, :message)'
    )->execute([
        'user_id' => $userId,
        'type'    => $type,
        'title'   => $title,
        'message' => $message,
    ]);
}

/**
 * Nombre de notifications non lues pour un utilisateur.
 */
function countUnreadNotifications(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) AS total FROM notifications WHERE user_id = :user_id AND is_read = 0');
    $stmt->execute(['user_id' => $userId]);

    return (int) ($stmt->fetch()['total'] ?? 0);
}

/**
 * Notifications les plus récentes d'un utilisateur (lues et non lues).
 */
function fetchRecentNotifications(PDO $pdo, int $userId, int $limit = 8): array
{
    $limit = max(1, min($limit, 50));
    $stmt = $pdo->prepare(
        "SELECT id, type, title, message, is_read, created_at
         FROM notifications
         WHERE user_id = :user_id
         ORDER BY created_at DESC
         LIMIT {$limit}"
    );
    $stmt->execute(['user_id' => $userId]);

    return $stmt->fetchAll();
}

/**
 * Marque toutes les notifications d'un utilisateur comme lues.
 */
function markAllNotificationsRead(PDO $pdo, int $userId): void
{
    $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :user_id AND is_read = 0')
        ->execute(['user_id' => $userId]);
}

/* =====================================================================
 * AFFICHAGE
 * ================================================================== */

/**
 * Retourne le libellé et la classe CSS de badge associés à un statut
 * de rendez-vous.
 */
function appointmentStatusBadge(string $status): array
{
    return match ($status) {
        'pending'   => ['label' => 'En attente', 'class' => 'badge-warning'],
        'confirmed' => ['label' => 'Confirmé', 'class' => 'badge-success'],
        'completed' => ['label' => 'Terminé', 'class' => 'badge-info'],
        'cancelled' => ['label' => 'Annulé', 'class' => 'badge-neutral'],
        'rejected'  => ['label' => 'Refusé', 'class' => 'badge-danger'],
        default     => ['label' => $status, 'class' => 'badge-neutral'],
    };
}

/**
 * Formate une date (Y-m-d) en français, ex. "10 août 2026", avec le
 * jour de la semaine en option.
 */
function formatFrenchDate(string $date, bool $withWeekday = false): string
{
    $months = [
        1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril',
        5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'août',
        9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre',
    ];
    $weekdays = [
        1 => 'lundi', 2 => 'mardi', 3 => 'mercredi', 4 => 'jeudi',
        5 => 'vendredi', 6 => 'samedi', 7 => 'dimanche',
    ];

    $dateObj = DateTime::createFromFormat('Y-m-d', $date);
    if ($dateObj === false) {
        return $date;
    }

    $formatted = $dateObj->format('j') . ' ' . $months[(int) $dateObj->format('n')] . ' ' . $dateObj->format('Y');

    if ($withWeekday) {
        $formatted = ucfirst($weekdays[(int) $dateObj->format('N')]) . ' ' . $formatted;
    }

    return $formatted;
}

/* =====================================================================
 * CHANGEMENTS DE STATUT DES RENDEZ-VOUS
 * ================================================================== */

/**
 * Liste blanche stricte des transitions de statut autorisées, par
 * action et par rôle. Aucune autre transition n'est possible.
 */
const APPOINTMENT_ACTIONS = [
    'confirm' => [
        'from' => ['pending'], 'to' => 'confirmed', 'role' => 'doctor',
        'success' => 'Le rendez-vous a été confirmé.',
    ],
    'reject' => [
        'from' => ['pending'], 'to' => 'rejected', 'role' => 'doctor',
        'success' => 'Le rendez-vous a été refusé.',
    ],
    'complete' => [
        'from' => ['confirmed'], 'to' => 'completed', 'role' => 'doctor',
        'success' => 'Le rendez-vous a été marqué comme terminé.',
    ],
    'doctor_cancel' => [
        'from' => ['pending', 'confirmed'], 'to' => 'cancelled', 'role' => 'doctor',
        'success' => 'Le rendez-vous a été annulé.',
    ],
    'patient_cancel' => [
        'from' => ['pending', 'confirmed'], 'to' => 'cancelled', 'role' => 'patient',
        'success' => 'Votre rendez-vous a été annulé.',
    ],
];

/**
 * Applique un changement de statut à un rendez-vous, en vérifiant
 * strictement :
 * - que l'action existe et correspond au rôle de l'utilisateur ;
 * - que le rendez-vous appartient bien à l'utilisateur (médecin ou
 *   patient selon le rôle) ;
 * - que la transition de statut demandée est autorisée depuis le
 *   statut actuel.
 *
 * Retourne toujours un tableau ['success' => bool, 'message' => string].
 */
function updateAppointmentStatus(PDO $pdo, int $appointmentId, string $action, int $userId, string $role, ?string $doctorNote = null): array
{
    if (!isset(APPOINTMENT_ACTIONS[$action])) {
        return ['success' => false, 'message' => 'Action invalide.'];
    }

    $rule = APPOINTMENT_ACTIONS[$action];

    if ($rule['role'] !== $role) {
        return ['success' => false, 'message' => "Vous n'êtes pas autorisé à effectuer cette action."];
    }

    $ownerColumn = $role === 'doctor' ? 'doctor_id' : 'patient_id';

    $stmt = $pdo->prepare("SELECT * FROM appointments WHERE id = :id AND {$ownerColumn} = :owner LIMIT 1");
    $stmt->execute(['id' => $appointmentId, 'owner' => $userId]);
    $appointment = $stmt->fetch();

    if ($appointment === false) {
        return ['success' => false, 'message' => 'Rendez-vous introuvable.'];
    }

    if (!in_array($appointment['status'], $rule['from'], true)) {
        return ['success' => false, 'message' => 'Cette action n\'est plus possible pour ce rendez-vous.'];
    }

    if ($role === 'doctor' && $doctorNote !== null && $doctorNote !== '') {
        $update = $pdo->prepare('UPDATE appointments SET status = :status, doctor_notes = :notes WHERE id = :id');
        $update->execute(['status' => $rule['to'], 'notes' => $doctorNote, 'id' => $appointmentId]);
    } else {
        $update = $pdo->prepare('UPDATE appointments SET status = :status WHERE id = :id');
        $update->execute(['status' => $rule['to'], 'id' => $appointmentId]);
    }

    notifyAppointmentStatusChange($pdo, (int) $appointment['id'], $rule['to'], $role);

    return ['success' => true, 'message' => $rule['success']];
}

/**
 * Envoie une notification interne à l'autre partie (patient ou
 * médecin) lors d'un changement de statut de rendez-vous.
 */
function notifyAppointmentStatusChange(PDO $pdo, int $appointmentId, string $newStatus, string $actingRole): void
{
    $stmt = $pdo->prepare(
        "SELECT a.patient_id, a.doctor_id, a.appointment_date, a.start_time,
                CONCAT(pu.first_name, ' ', pu.last_name) AS patient_name,
                CONCAT(du.first_name, ' ', du.last_name) AS doctor_name
         FROM appointments a
         INNER JOIN users pu ON pu.id = a.patient_id
         INNER JOIN users du ON du.id = a.doctor_id
         WHERE a.id = :id
         LIMIT 1"
    );
    $stmt->execute(['id' => $appointmentId]);
    $info = $stmt->fetch();

    if ($info === false) {
        return;
    }

    $dateLabel = formatFrenchDate((string) $info['appointment_date']);
    $timeLabel = substr((string) $info['start_time'], 0, 5);

    $statusMessages = [
        'confirmed' => [
            'patient' => "Votre rendez-vous avec Dr {$info['doctor_name']} le {$dateLabel} à {$timeLabel} a été confirmé.",
        ],
        'rejected' => [
            'patient' => "Votre demande de rendez-vous avec Dr {$info['doctor_name']} le {$dateLabel} à {$timeLabel} a été refusée.",
        ],
        'completed' => [
            'patient' => "Votre rendez-vous avec Dr {$info['doctor_name']} le {$dateLabel} à {$timeLabel} est marqué comme terminé.",
        ],
        'cancelled' => [
            'patient' => "Votre rendez-vous avec Dr {$info['doctor_name']} le {$dateLabel} à {$timeLabel} a été annulé.",
            'doctor'  => "Le patient {$info['patient_name']} a annulé son rendez-vous du {$dateLabel} à {$timeLabel}.",
        ],
    ];

    // Le patient est notifié pour tous les changements de statut faits par le médecin.
    if ($actingRole === 'doctor' && isset($statusMessages[$newStatus]['patient'])) {
        createNotification($pdo, (int) $info['patient_id'], 'appointment_' . $newStatus, 'Rendez-vous', $statusMessages[$newStatus]['patient']);
    }

    // Le médecin est notifié quand c'est le patient qui annule.
    if ($actingRole === 'patient' && isset($statusMessages[$newStatus]['doctor'])) {
        createNotification($pdo, (int) $info['doctor_id'], 'appointment_' . $newStatus, 'Rendez-vous', $statusMessages[$newStatus]['doctor']);
    }
}

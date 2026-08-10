<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/appointments.php';

start_session_if_needed();

header('Content-Type: application/json; charset=utf-8');

// Ce point d'entrée renvoie uniquement du JSON : en cas de problème
// d'authentification, on répond par une erreur JSON plutôt que par une
// redirection HTML (qui casserait l'appel réalisé en JavaScript).
if (!isLoggedIn() || currentUserRole() !== 'patient') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Vous devez être connecté en tant que patient.']);
    exit;
}

$pdo = getPDOConnection();
$doctorId = (int) ($_GET['doctor_id'] ?? 0);
$date = (string) ($_GET['date'] ?? '');

$doctor = $doctorId > 0 ? fetchVerifiedDoctorProfile($pdo, $doctorId) : null;

if ($doctor === null) {
    echo json_encode(['success' => false, 'message' => "Ce médecin n'est pas disponible à la réservation."]);
    exit;
}

$dateObj = DateTime::createFromFormat('Y-m-d', $date);
$today = new DateTime('today');
$maxDate = (new DateTime('today'))->modify('+' . MAX_BOOKING_DAYS_AHEAD . ' days');

if ($dateObj === false || $dateObj->format('Y-m-d') !== $date) {
    echo json_encode(['success' => false, 'message' => 'Date invalide.']);
    exit;
}

if ($dateObj < $today || $dateObj > $maxDate) {
    echo json_encode(['success' => false, 'message' => 'Veuillez choisir une date comprise entre aujourd\'hui et les 3 prochains mois.']);
    exit;
}

$slots = getAvailableSlotsForDate($pdo, $doctorId, $date);

if (empty($slots)) {
    echo json_encode(['success' => true, 'slots' => [], 'message' => "Ce médecin n'a aucune disponibilité à cette date."]);
    exit;
}

echo json_encode(['success' => true, 'slots' => array_keys($slots)]);

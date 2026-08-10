<?php

declare(strict_types=1);

/**
 * MediCare Sénégal — jeu de données de démonstration pour l'environnement
 * Cloud Agent (usage développement uniquement).
 *
 * Idempotent : relançable sans créer de doublons. Crée trois comptes
 * (administrateur, médecin vérifié avec disponibilités, patient) afin que
 * l'application puisse être testée de bout en bout immédiatement.
 *
 * Comptes créés (mot de passe entre parenthèses) :
 *   - admin@medicare.sn   (Admin1234)
 *   - doctor@medicare.sn  (Doctor1234)  — médecin vérifié, dispo lun–ven 09:00–17:00
 *   - patient@medicare.sn (Patient1234)
 */

$repoRoot = dirname(__DIR__);
require_once $repoRoot . '/plateforme-medicale/config/database.php';

$pdo = getPDOConnection();

function ensureUser(
    PDO $pdo,
    string $firstName,
    string $lastName,
    string $email,
    string $phone,
    string $password,
    string $role
): int {
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $existing = $stmt->fetchColumn();
    if ($existing !== false) {
        return (int) $existing;
    }

    $pdo->prepare(
        'INSERT INTO users (first_name, last_name, email, phone, password, role)
         VALUES (?, ?, ?, ?, ?, ?)'
    )->execute([
        $firstName,
        $lastName,
        $email,
        $phone,
        password_hash($password, PASSWORD_DEFAULT),
        $role,
    ]);

    return (int) $pdo->lastInsertId();
}

$adminId = ensureUser($pdo, 'Awa', 'Diop', 'admin@medicare.sn', '771234567', 'Admin1234', 'admin');

$doctorId = ensureUser($pdo, 'Cheikh', 'Ndiaye', 'doctor@medicare.sn', '770000001', 'Doctor1234', 'doctor');
$pdo->prepare(
    'INSERT IGNORE INTO doctor_profiles
        (user_id, specialty, professional_number, clinic_name, professional_address,
         city, description, years_of_experience, verification_status, verified_by, verified_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
)->execute([
    $doctorId,
    'Médecine générale',
    'SN-MED-00123',
    'Cabinet MediCare Plateau',
    '12 Avenue Léopold Sédar Senghor',
    'Dakar',
    "Médecin généraliste expérimenté, à l'écoute de ses patients.",
    12,
    'verified',
    $adminId,
]);
$pdo->prepare(
    "UPDATE doctor_profiles
        SET verification_status = 'verified', verified_by = ?, verified_at = NOW()
      WHERE user_id = ? AND verification_status <> 'verified'"
)->execute([$adminId, $doctorId]);

$availabilityCount = (int) $pdo->query(
    'SELECT COUNT(*) FROM doctor_availability WHERE doctor_id = ' . $doctorId
)->fetchColumn();
if ($availabilityCount === 0) {
    $insertAvailability = $pdo->prepare(
        'INSERT INTO doctor_availability
            (doctor_id, day_of_week, start_time, end_time, consultation_duration, is_available)
         VALUES (?, ?, ?, ?, ?, 1)'
    );
    foreach ([1, 2, 3, 4, 5] as $dayOfWeek) {
        $insertAvailability->execute([$doctorId, $dayOfWeek, '09:00:00', '17:00:00', 30]);
    }
}

$patientId = ensureUser($pdo, 'Fatou', 'Sow', 'patient@medicare.sn', '770000002', 'Patient1234', 'patient');
$pdo->prepare(
    'INSERT IGNORE INTO patient_profiles (user_id, date_of_birth, gender, address, city)
     VALUES (?, ?, ?, ?, ?)'
)->execute([$patientId, '1992-05-14', 'femme', '45 Rue de la Corniche', 'Dakar']);
$pdo->prepare(
    'INSERT IGNORE INTO medical_records (patient_id, blood_group, allergies)
     VALUES (?, ?, ?)'
)->execute([$patientId, 'O+', 'Aucune allergie connue']);

fwrite(STDOUT, sprintf(
    "Comptes de démonstration prêts — admin=%d, doctor=%d, patient=%d\n",
    $adminId,
    $doctorId,
    $patientId
));

<?php
/**
 * Tests CLI — Étape 6 Ordonnances (sécurité + fonctionnel)
 * Exécution : php tests/test_prescriptions.php
 */

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/medical.php';

$pdo = getPDOConnection();
$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        echo "[OK] {$label}\n";
        $passed++;
    } else {
        echo "[FAIL] {$label}\n";
        $failed++;
    }
}

echo "=== Seed données de test ===\n";

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ([
    'prescription_items', 'prescriptions', 'audit_logs', 'medical_documents',
    'consultations', 'appointments', 'doctor_availability', 'medical_records',
    'doctor_profiles', 'patient_profiles', 'remember_tokens', 'notifications', 'users',
] as $table) {
    $pdo->exec("TRUNCATE TABLE {$table}");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$hash = password_hash('TestPass123!', PASSWORD_DEFAULT);

$insertUser = $pdo->prepare(
    'INSERT INTO users (first_name, last_name, email, phone, password, role)
     VALUES (:first_name, :last_name, :email, :phone, :password, :role)'
);

$users = [
    'patient1' => ['Amadou', 'Diallo', 'patient1@test.sn', '770000001', 'patient'],
    'patient2' => ['Awa', 'Ndiaye', 'patient2@test.sn', '770000002', 'patient'],
    'doctor1'  => ['Moussa', 'Sarr', 'doctor1@test.sn', '770000003', 'doctor'],
    'doctor2'  => ['Fatou', 'Ba', 'doctor2@test.sn', '770000004', 'doctor'],
    'admin'    => ['Admin', 'System', 'admin@test.sn', '770000005', 'admin'],
];

$ids = [];
foreach ($users as $key => $u) {
    $insertUser->execute([
        'first_name' => $u[0],
        'last_name'  => $u[1],
        'email'      => $u[2],
        'phone'      => $u[3],
        'password'   => $hash,
        'role'       => $u[4],
    ]);
    $ids[$key] = (int) $pdo->lastInsertId();
}

$pdo->prepare(
    'INSERT INTO patient_profiles (user_id, date_of_birth, gender) VALUES (:id, :dob, :gender)'
)->execute(['id' => $ids['patient1'], 'dob' => '1990-05-12', 'gender' => 'homme']);

$pdo->prepare(
    'INSERT INTO patient_profiles (user_id, date_of_birth, gender) VALUES (:id, :dob, :gender)'
)->execute(['id' => $ids['patient2'], 'dob' => '1988-03-20', 'gender' => 'femme']);

$pdo->prepare(
    "INSERT INTO doctor_profiles (user_id, specialty, clinic_name, city, professional_number, verification_status)
     VALUES (:id, 'Médecine générale', 'Clinique Test', 'Dakar', 'ORD-001', 'verified')"
)->execute(['id' => $ids['doctor1']]);

$pdo->prepare(
    "INSERT INTO doctor_profiles (user_id, specialty, clinic_name, city, professional_number, verification_status)
     VALUES (:id, 'Cardiologie', 'Cabinet Coeur', 'Thiès', 'ORD-002', 'pending')"
)->execute(['id' => $ids['doctor2']]);

// Relation doctor1 <-> patient1 via RDV
$pdo->prepare(
    "INSERT INTO appointments (patient_id, doctor_id, appointment_date, start_time, end_time, status, reason)
     VALUES (:p, :d, CURDATE(), '09:00:00', '09:30:00', 'completed', 'Consultation de suivi')"
)->execute(['p' => $ids['patient1'], 'd' => $ids['doctor1']]);

$pdo->prepare(
    "INSERT INTO consultations (appointment_id, patient_id, doctor_id, consultation_date, reason, diagnosis)
     VALUES (1, :p, :d, NOW(), 'Suivi', 'Rhume saisonnier')"
)->execute(['p' => $ids['patient1'], 'd' => $ids['doctor1']]);
$consultationId = (int) $pdo->lastInsertId();

// Consultation pour doctor2 (non vérifié) / patient2 — pour tests ACL
$pdo->prepare(
    "INSERT INTO appointments (patient_id, doctor_id, appointment_date, start_time, end_time, status, reason)
     VALUES (:p, :d, CURDATE(), '10:00:00', '10:30:00', 'confirmed', 'Autre')"
)->execute(['p' => $ids['patient2'], 'd' => $ids['doctor1']]);

echo "Consultation ID={$consultationId}\n";
echo "=== Tests fonctionnels ===\n";

// 1. Création ordonnance valide
$errors = [];
$items = [];
validatePrescriptionItems([
    [
        'medication_name' => 'Amoxicilline',
        'dosage'          => '500 mg',
        'frequency'       => '3 fois par jour',
        'duration'        => '7 jours',
        'instructions'    => 'Pendant les repas',
    ],
    [
        'medication_name' => 'Paracétamol',
        'dosage'          => '1 g',
        'frequency'       => 'si douleur',
        'duration'        => '3 jours',
        'instructions'    => '',
    ],
], $items, $errors);

assertTrue($errors === [] && count($items) === 2, 'Validation : 2 médicaments valides');

$rxId = createPrescription(
    $pdo,
    $consultationId,
    $ids['patient1'],
    $ids['doctor1'],
    date('Y-m-d'),
    'Boire beaucoup d\'eau',
    $items
);
assertTrue($rxId > 0, 'Création ordonnance OK');
logAudit($pdo, $ids['doctor1'], 'create', 'prescription', $rxId);

$storedItems = fetchPrescriptionItems($pdo, $rxId);
assertTrue(count($storedItems) === 2, '2 lignes médicaments persistées');
assertTrue($storedItems[0]['medication_name'] === 'Amoxicilline', 'Premier médicament correct');

// 2. Refus ligne sans dosage
$errors = [];
$items = [];
validatePrescriptionItems([
    ['medication_name' => 'Ibuprofène', 'dosage' => '', 'frequency' => '2x/j', 'duration' => '5j', 'instructions' => ''],
], $items, $errors);
assertTrue($errors !== [], 'Validation refuse dosage manquant');

// 3. Refus sans aucun médicament
$errors = [];
$items = [];
validatePrescriptionItems([
    ['medication_name' => '', 'dosage' => '', 'frequency' => '', 'duration' => '', 'instructions' => ''],
], $items, $errors);
assertTrue($errors !== [], 'Validation refuse ordonnance vide');

echo "=== Tests ACL ===\n";

// 4. Médecin propriétaire peut lire
$rx = fetchPrescriptionForDoctor($pdo, $rxId, $ids['doctor1']);
assertTrue($rx !== null, 'Médecin propriétaire lit son ordonnance');

// 5. Autre médecin ne peut pas lire
$rxOther = fetchPrescriptionForDoctor($pdo, $rxId, $ids['doctor2']);
assertTrue($rxOther === null, 'Médecin tiers ne lit pas l\'ordonnance');

// 6. Patient propriétaire peut lire
$rxPatient = fetchPrescriptionForPatient($pdo, $rxId, $ids['patient1']);
assertTrue($rxPatient !== null, 'Patient propriétaire lit son ordonnance');

// 7. Autre patient ne peut pas lire
$rxOtherPatient = fetchPrescriptionForPatient($pdo, $rxId, $ids['patient2']);
assertTrue($rxOtherPatient === null, 'Patient tiers ne lit pas l\'ordonnance');

// 8. Update par propriétaire
updatePrescription($pdo, $rxId, $ids['doctor1'], 'Repos après repas', 'active', [
    [
        'medication_name' => 'Amoxicilline',
        'dosage'          => '500 mg',
        'frequency'       => '2 fois par jour',
        'duration'        => '7 jours',
        'instructions'    => null,
    ],
]);
$after = fetchPrescriptionItems($pdo, $rxId);
assertTrue(count($after) === 1 && $after[0]['frequency'] === '2 fois par jour', 'Mise à jour remplace les lignes');

// 9. Update par tiers échoue
$threw = false;
try {
    updatePrescription($pdo, $rxId, $ids['doctor2'], 'hack', 'active', $after);
} catch (Throwable $e) {
    $threw = true;
}
assertTrue($threw, 'Update par médecin tiers refusé');

// 10. Annulation conserve les lignes
updatePrescription($pdo, $rxId, $ids['doctor1'], 'Annulée test', 'cancelled', []);
$rxCancelled = fetchPrescriptionForDoctor($pdo, $rxId, $ids['doctor1']);
$itemsAfterCancel = fetchPrescriptionItems($pdo, $rxId);
assertTrue($rxCancelled['status'] === 'cancelled', 'Statut cancelled');
assertTrue(count($itemsAfterCancel) === 1, 'Lignes conservées après annulation');

// 11. Listes filtrées
$listDoc = fetchPrescriptionsForDoctor($pdo, $ids['doctor1']);
$listDocEmpty = fetchPrescriptionsForDoctor($pdo, $ids['doctor2']);
$listPat = fetchPrescriptionsForPatient($pdo, $ids['patient1']);
$listPatEmpty = fetchPrescriptionsForPatient($pdo, $ids['patient2']);
assertTrue(count($listDoc) === 1, 'Liste médecin propriétaire : 1');
assertTrue(count($listDocEmpty) === 0, 'Liste médecin tiers : 0');
assertTrue(count($listPat) === 1, 'Liste patient propriétaire : 1');
assertTrue(count($listPatEmpty) === 0, 'Liste patient tiers : 0');

// Audit sans contenu médical
$audit = $pdo->query('SELECT action, resource_type, resource_id FROM audit_logs WHERE resource_type = \'prescription\'')->fetchAll();
assertTrue(count($audit) >= 1 && $audit[0]['action'] === 'create', 'Audit create prescription (métadonnées)');

// Consultation ownership for create gate
$cOwn = fetchConsultationForDoctor($pdo, $consultationId, $ids['doctor1']);
$cOther = fetchConsultationForDoctor($pdo, $consultationId, $ids['doctor2']);
assertTrue($cOwn !== null && $cOther === null, 'Consultation : ownership médecin respecté');

echo "\n=== Résultat : {$passed} OK, {$failed} FAIL ===\n";
exit($failed > 0 ? 1 : 0);

<?php
/**
 * MediCare Sénégal — Version imprimable d'une ordonnance
 *
 * Accessible au médecin propriétaire ou au patient concerné uniquement.
 * L'administrateur n'a jamais accès au contenu médical.
 */

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/medical.php';

start_session_if_needed();

if (!isLoggedIn()) {
    redirect(BASE_URL . '/pages/login.php');
}

$pdo = getPDOConnection();
$userId = currentUserId();
$role = currentUserRole();
$prescriptionId = (int) ($_GET['id'] ?? 0);

$prescription = null;

if ($prescriptionId > 0) {
    if ($role === 'doctor') {
        // Un médecin non vérifié ne doit pas accéder au contenu médical.
        requireVerifiedDoctor($pdo);
        $prescription = fetchPrescriptionForDoctor($pdo, $prescriptionId, $userId);
    } elseif ($role === 'patient') {
        $prescription = fetchPrescriptionForPatient($pdo, $prescriptionId, $userId);
    }
}

if ($prescription === null) {
    http_response_code(403);
    exit('Accès refusé.');
}

$items = fetchPrescriptionItems($pdo, $prescriptionId);
$doctorInfo = fetchDoctorPrintInfo($pdo, (int) $prescription['doctor_id']);
$badge = prescriptionStatusBadge((string) $prescription['status']);

$patientName = (string) ($prescription['patient_name'] ?? '');
$doctorName = (string) ($prescription['doctor_name'] ?? '');
$dob = !empty($prescription['patient_date_of_birth'])
    ? date('d/m/Y', strtotime((string) $prescription['patient_date_of_birth']))
    : null;

$pageTitle = 'Impression ordonnance #' . $prescriptionId;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> - MediCare Sénégal</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/style.css">
</head>
<body class="prescription-print-page">
    <div class="print-toolbar no-print">
        <button type="button" class="btn btn-primary" onclick="window.print()">Imprimer</button>
        <button type="button" class="btn btn-outline" onclick="window.close()">Fermer</button>
    </div>

    <article class="prescription-print-sheet">
        <header class="print-header">
            <div class="print-brand">
                <strong>MediCare Sénégal</strong>
                <span>Ordonnance médicale</span>
            </div>
            <div class="print-doctor-block">
                <strong>Dr <?php echo e($doctorName); ?></strong>
                <?php if (!empty($doctorInfo['specialty'])): ?>
                    <div><?php echo e((string) $doctorInfo['specialty']); ?></div>
                <?php endif; ?>
                <?php if (!empty($doctorInfo['clinic_name'])): ?>
                    <div><?php echo e((string) $doctorInfo['clinic_name']); ?></div>
                <?php endif; ?>
                <?php if (!empty($doctorInfo['professional_address']) || !empty($doctorInfo['city'])): ?>
                    <div>
                        <?php echo e(trim((string) ($doctorInfo['professional_address'] ?? '') . ', ' . (string) ($doctorInfo['city'] ?? ''), ' ,')); ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($doctorInfo['professional_number'])): ?>
                    <div>N° professionnel : <?php echo e((string) $doctorInfo['professional_number']); ?></div>
                <?php endif; ?>
                <?php if (!empty($doctorInfo['phone'])): ?>
                    <div>Tél. : <?php echo e((string) $doctorInfo['phone']); ?></div>
                <?php endif; ?>
            </div>
        </header>

        <section class="print-meta">
            <div>
                <strong>Patient :</strong> <?php echo e($patientName); ?>
                <?php if ($dob !== null): ?>
                    <span>(né(e) le <?php echo e($dob); ?>)</span>
                <?php endif; ?>
            </div>
            <div>
                <strong>Date :</strong> <?php echo e(date('d/m/Y', strtotime((string) $prescription['prescription_date']))); ?>
                — <strong>Statut :</strong> <?php echo e($badge['label']); ?>
            </div>
        </section>

        <section class="print-medications">
            <h1>Prescription</h1>
            <?php if (empty($items)): ?>
                <p>Aucun médicament.</p>
            <?php else: ?>
                <ol class="print-med-list">
                    <?php foreach ($items as $item): ?>
                        <li>
                            <strong><?php echo e((string) $item['medication_name']); ?></strong>
                            <?php if (!empty($item['dosage'])): ?>
                                — <?php echo e((string) $item['dosage']); ?>
                            <?php endif; ?>
                            <ul>
                                <?php if (!empty($item['frequency'])): ?>
                                    <li>Fréquence : <?php echo e((string) $item['frequency']); ?></li>
                                <?php endif; ?>
                                <?php if (!empty($item['duration'])): ?>
                                    <li>Durée : <?php echo e((string) $item['duration']); ?></li>
                                <?php endif; ?>
                                <?php if (!empty($item['instructions'])): ?>
                                    <li>Instructions : <?php echo e((string) $item['instructions']); ?></li>
                                <?php endif; ?>
                            </ul>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>

        <?php if (!empty($prescription['notes'])): ?>
            <section class="print-notes">
                <h2>Recommandations</h2>
                <p><?php echo nl2br(e((string) $prescription['notes'])); ?></p>
            </section>
        <?php endif; ?>

        <footer class="print-footer">
            <div class="print-signature">
                <p>Signature du médecin</p>
                <div class="print-signature-line"></div>
                <p>Dr <?php echo e($doctorName); ?></p>
            </div>
            <p class="print-disclaimer">
                Document généré via MediCare Sénégal. Cette ordonnance engage la responsabilité
                professionnelle du médecin prescripteur. Ne pas modifier le contenu imprimé.
            </p>
        </footer>
    </article>
</body>
</html>

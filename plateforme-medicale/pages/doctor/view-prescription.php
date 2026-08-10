<?php
/**
 * MediCare Sénégal — Détail d'une ordonnance (médecin)
 */

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/medical.php';

start_session_if_needed();

$pdo = getPDOConnection();
requireVerifiedDoctor($pdo);

$doctorId = currentUserId();
$prescriptionId = (int) ($_GET['id'] ?? 0);

$prescription = $prescriptionId > 0
    ? fetchPrescriptionForDoctor($pdo, $prescriptionId, $doctorId)
    : null;

if ($prescription === null) {
    set_flash_message('error', 'Ordonnance introuvable ou vous n\'êtes pas autorisé à la consulter.');
    redirect(BASE_URL . '/pages/doctor/prescriptions.php');
}

$items = fetchPrescriptionItems($pdo, $prescriptionId);
$badge = prescriptionStatusBadge((string) $prescription['status']);
$canEdit = $prescription['status'] === 'active';

$pageTitle = 'Ordonnance #' . $prescriptionId;

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Ordonnance</span>
            <h1><?php echo e($prescription['patient_name']); ?></h1>
            <p>
                Ordonnance du <?php echo e(date('d/m/Y', strtotime((string) $prescription['prescription_date']))); ?>
                — <span class="badge <?php echo e($badge['class']); ?>"><?php echo e($badge['label']); ?></span>
            </p>
        </div>

        <div class="appointment-action-buttons prescription-actions">
            <a href="<?php echo BASE_URL; ?>/pages/doctor/prescriptions.php" class="btn btn-outline btn-sm">&larr; Liste</a>
            <a href="<?php echo BASE_URL; ?>/pages/doctor/edit-consultation.php?id=<?php echo (int) $prescription['consultation_id']; ?>" class="btn btn-outline btn-sm">Consultation associée</a>
            <a href="<?php echo BASE_URL; ?>/pages/prescription/print.php?id=<?php echo (int) $prescriptionId; ?>" class="btn btn-outline btn-sm" target="_blank" rel="noopener">Imprimer</a>
            <?php if ($canEdit): ?>
                <a href="<?php echo BASE_URL; ?>/pages/doctor/edit-prescription.php?id=<?php echo (int) $prescriptionId; ?>" class="btn btn-primary btn-sm">Modifier</a>
            <?php endif; ?>
        </div>

        <div class="prescription-detail-card">
            <?php if (!empty($prescription['notes'])): ?>
                <div class="prescription-notes-block">
                    <h2>Notes / recommandations</h2>
                    <p><?php echo nl2br(e((string) $prescription['notes'])); ?></p>
                </div>
            <?php endif; ?>

            <h2>Médicaments prescrits</h2>
            <?php if (empty($items)): ?>
                <div class="alert alert-info">Aucun médicament.</div>
            <?php else: ?>
                <div class="prescription-items-table-wrap">
                    <table class="prescription-items-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Médicament</th>
                                <th>Dosage</th>
                                <th>Fréquence</th>
                                <th>Durée</th>
                                <th>Instructions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $index => $item): ?>
                                <tr>
                                    <td><?php echo (int) $index + 1; ?></td>
                                    <td><strong><?php echo e((string) $item['medication_name']); ?></strong></td>
                                    <td><?php echo e((string) ($item['dosage'] ?? '')); ?></td>
                                    <td><?php echo e((string) ($item['frequency'] ?? '')); ?></td>
                                    <td><?php echo e((string) ($item['duration'] ?? '')); ?></td>
                                    <td><?php echo e((string) ($item['instructions'] ?? '')); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

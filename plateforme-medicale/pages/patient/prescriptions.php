<?php
/**
 * MediCare Sénégal — Liste des ordonnances (patient)
 */

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/medical.php';

start_session_if_needed();
requireRole('patient');

$pdo = getPDOConnection();
$patientId = currentUserId();
$prescriptions = fetchPrescriptionsForPatient($pdo, $patientId);

$pageTitle = 'Mes ordonnances';

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Espace patient</span>
            <h1>Mes ordonnances</h1>
            <p>Consultez les ordonnances prescrites par vos médecins.</p>
        </div>

        <?php if (empty($prescriptions)): ?>
            <div class="alert alert-info">Vous n'avez aucune ordonnance pour le moment.</div>
        <?php else: ?>
            <div class="appointment-list">
                <?php foreach ($prescriptions as $prescription): ?>
                    <?php $badge = prescriptionStatusBadge((string) $prescription['status']); ?>
                    <article class="appointment-card">
                        <div class="appointment-card-body">
                            <div class="appointment-card-head">
                                <h2>Dr <?php echo e($prescription['doctor_name']); ?></h2>
                                <span class="badge <?php echo e($badge['class']); ?>"><?php echo e($badge['label']); ?></span>
                            </div>
                            <p class="appointment-specialty"><?php echo e($prescription['specialty'] ?? 'Spécialité non renseignée'); ?></p>
                            <ul class="appointment-meta">
                                <li>&#128197; <?php echo e(date('d/m/Y', strtotime((string) $prescription['prescription_date']))); ?></li>
                                <li>&#128138; <?php echo (int) $prescription['item_count']; ?> médicament(s)</li>
                            </ul>
                            <div class="appointment-action-buttons">
                                <a href="<?php echo BASE_URL; ?>/pages/patient/view-prescription.php?id=<?php echo (int) $prescription['id']; ?>" class="btn btn-outline btn-sm">Voir</a>
                                <a href="<?php echo BASE_URL; ?>/pages/prescription/print.php?id=<?php echo (int) $prescription['id']; ?>" class="btn btn-primary btn-sm" target="_blank" rel="noopener">Imprimer</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

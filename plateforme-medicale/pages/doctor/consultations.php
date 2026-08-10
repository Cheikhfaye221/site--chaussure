<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/appointments.php';
require_once __DIR__ . '/../../includes/medical.php';

start_session_if_needed();

$pdo = getPDOConnection();
requireVerifiedDoctor($pdo);

$doctorId = currentUserId();
$search = clean_input((string) ($_GET['search'] ?? ''));

$consultations = fetchConsultationsForDoctor($pdo, $doctorId, $search);

$pageTitle = 'Mes consultations';

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Espace médecin</span>
            <h1>Mes consultations</h1>
            <p>Retrouvez ici uniquement les consultations que vous avez vous-même enregistrées.</p>
        </div>

        <form method="get" action="<?php echo BASE_URL; ?>/pages/doctor/consultations.php" class="doctor-search-form consultations-search-form">
            <div class="form-group">
                <label for="search">Rechercher un patient</label>
                <input type="text" id="search" name="search" value="<?php echo e($search); ?>" placeholder="Nom du patient">
            </div>
            <div class="form-group doctor-search-actions">
                <button type="submit" class="btn btn-primary">Rechercher</button>
                <a href="<?php echo BASE_URL; ?>/pages/doctor/consultations.php" class="btn btn-outline">Réinitialiser</a>
            </div>
        </form>

        <?php if (empty($consultations)): ?>
            <div class="alert alert-info">Aucune consultation trouvée.</div>
        <?php else: ?>
            <div class="appointment-list">
                <?php foreach ($consultations as $consultation): ?>
                    <article class="appointment-card">
                        <div class="appointment-card-body">
                            <div class="appointment-card-head">
                                <h2><?php echo e($consultation['patient_first_name'] . ' ' . $consultation['patient_last_name']); ?></h2>
                                <?php if (!empty($consultation['appointment_status'])): ?>
                                    <?php $badge = appointmentStatusBadge($consultation['appointment_status']); ?>
                                    <span class="badge <?php echo e($badge['class']); ?>"><?php echo e($badge['label']); ?></span>
                                <?php else: ?>
                                    <span class="badge badge-neutral">Consultation autonome</span>
                                <?php endif; ?>
                            </div>
                            <ul class="appointment-meta">
                                <li>&#128197; <?php echo e(date('d/m/Y', strtotime((string) $consultation['consultation_date']))); ?></li>
                                <?php if (!empty($consultation['reason'])): ?>
                                    <li>&#128221; <?php echo e($consultation['reason']); ?></li>
                                <?php endif; ?>
                            </ul>
                            <?php if (!empty($consultation['diagnosis'])): ?>
                                <p><strong>Diagnostic :</strong> <?php echo e(mb_strimwidth($consultation['diagnosis'], 0, 140, '...')); ?></p>
                            <?php endif; ?>
                            <div class="appointment-action-buttons">
                                <a href="<?php echo BASE_URL; ?>/pages/doctor/edit-consultation.php?id=<?php echo (int) $consultation['id']; ?>" class="btn btn-outline btn-sm">Voir / Modifier</a>
                                <a href="<?php echo BASE_URL; ?>/pages/doctor/create-consultation.php?patient_id=<?php echo (int) $consultation['patient_id']; ?>" class="btn btn-primary btn-sm">Nouvelle consultation</a>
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

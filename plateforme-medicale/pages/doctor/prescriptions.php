<?php
/**
 * MediCare Sénégal — Liste des ordonnances (médecin)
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
$search = clean_input((string) ($_GET['search'] ?? ''));
$status = clean_input((string) ($_GET['status'] ?? ''));

if ($status !== '' && !array_key_exists($status, PRESCRIPTION_STATUS_LABELS)) {
    $status = '';
}

$prescriptions = fetchPrescriptionsForDoctor($pdo, $doctorId, $search, '', $status);

$pageTitle = 'Mes ordonnances';

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="dashboard">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Espace médecin</span>
            <h1>Mes ordonnances</h1>
            <p>Consultez et gérez les ordonnances que vous avez rédigées. Créez-en une depuis une consultation.</p>
        </div>

        <form method="get" action="<?php echo BASE_URL; ?>/pages/doctor/prescriptions.php" class="doctor-search-form consultations-search-form">
            <div class="form-group">
                <label for="search">Rechercher un patient</label>
                <input type="text" id="search" name="search" value="<?php echo e($search); ?>" placeholder="Nom du patient">
            </div>
            <div class="form-group">
                <label for="status">Statut</label>
                <select id="status" name="status">
                    <option value="">Tous</option>
                    <?php foreach (PRESCRIPTION_STATUS_LABELS as $value => $label): ?>
                        <option value="<?php echo e($value); ?>" <?php echo $status === $value ? 'selected' : ''; ?>>
                            <?php echo e($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group doctor-search-actions">
                <button type="submit" class="btn btn-primary">Filtrer</button>
                <a href="<?php echo BASE_URL; ?>/pages/doctor/prescriptions.php" class="btn btn-outline">Réinitialiser</a>
            </div>
        </form>

        <?php if (empty($prescriptions)): ?>
            <div class="alert alert-info">Aucune ordonnance trouvée.</div>
        <?php else: ?>
            <div class="appointment-list">
                <?php foreach ($prescriptions as $prescription): ?>
                    <?php $badge = prescriptionStatusBadge((string) $prescription['status']); ?>
                    <article class="appointment-card">
                        <div class="appointment-card-body">
                            <div class="appointment-card-head">
                                <h2><?php echo e($prescription['patient_name']); ?></h2>
                                <span class="badge <?php echo e($badge['class']); ?>"><?php echo e($badge['label']); ?></span>
                            </div>
                            <ul class="appointment-meta">
                                <li>&#128197; <?php echo e(date('d/m/Y', strtotime((string) $prescription['prescription_date']))); ?></li>
                                <li>&#128138; <?php echo (int) $prescription['item_count']; ?> médicament(s)</li>
                            </ul>
                            <div class="appointment-action-buttons">
                                <a href="<?php echo BASE_URL; ?>/pages/doctor/view-prescription.php?id=<?php echo (int) $prescription['id']; ?>" class="btn btn-outline btn-sm">Voir</a>
                                <?php if ($prescription['status'] === 'active'): ?>
                                    <a href="<?php echo BASE_URL; ?>/pages/doctor/edit-prescription.php?id=<?php echo (int) $prescription['id']; ?>" class="btn btn-primary btn-sm">Modifier</a>
                                <?php endif; ?>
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

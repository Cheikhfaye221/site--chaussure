<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/medical.php';

start_session_if_needed();

$pdo = getPDOConnection();

// Un médecin non vérifié ne peut consulter aucun dossier patient.
requireVerifiedDoctor($pdo);

$doctorId = currentUserId();
$patientId = (int) ($_GET['patient_id'] ?? 0);

$patient = $patientId > 0 ? fetchPatientBasicInfo($pdo, $patientId) : null;

if ($patient === null) {
    set_flash_message('error', 'Patient introuvable.');
    redirect(BASE_URL . '/pages/doctor/appointments.php');
}

// Un médecin ne peut accéder qu'aux dossiers des patients avec lesquels
// il possède une relation légitime (au moins un rendez-vous). Toute
// tentative contraire est refusée ET tracée.
if (!doctorHasRelationshipWithPatient($pdo, $doctorId, $patientId)) {
    logAudit($pdo, $doctorId, 'access_denied', 'medical_record', $patientId);
    set_flash_message('error', "Vous n'avez pas accès au dossier de ce patient.");
    redirect(BASE_URL . '/pages/doctor/appointments.php');
}

logAudit($pdo, $doctorId, 'view', 'medical_record', $patientId);

$record = fetchMedicalRecord($pdo, $patientId);
$consultations = fetchConsultationsForDoctorAndPatient($pdo, $doctorId, $patientId);
$documents = fetchDocumentsForDoctorAndPatient($pdo, $doctorId, $patientId);

$pageTitle = 'Dossier de ' . $patient['first_name'] . ' ' . $patient['last_name'];
$hasAllergies = !empty($record['allergies']);

$genderLabels = ['homme' => 'Homme', 'femme' => 'Femme', 'autre' => 'Autre'];

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="profile-page">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Dossier patient</span>
            <h1><?php echo e($patient['first_name'] . ' ' . $patient['last_name']); ?></h1>
            <p>
                <?php if (!empty($patient['date_of_birth'])): ?>
                    Né(e) le <?php echo e(date('d/m/Y', strtotime((string) $patient['date_of_birth']))); ?> —
                <?php endif; ?>
                <?php echo e($genderLabels[$patient['gender'] ?? ''] ?? 'Sexe non précisé'); ?>
            </p>
        </div>

        <?php if ($hasAllergies): ?>
            <div class="alert alert-error medical-allergy-banner">
                &#9888;&#65039; Allergies connues : <?php echo e($record['allergies']); ?>
            </div>
        <?php endif; ?>

        <div class="medical-summary-grid">
            <div class="medical-summary-card">
                <span class="medical-summary-label">Groupe sanguin</span>
                <strong><?php echo e($record['blood_group'] ?? 'Non renseigné'); ?></strong>
            </div>
            <div class="medical-summary-card">
                <span class="medical-summary-label">Maladies chroniques</span>
                <strong><?php echo !empty($record['chronic_conditions']) ? e($record['chronic_conditions']) : 'Aucune renseignée'; ?></strong>
            </div>
            <div class="medical-summary-card">
                <span class="medical-summary-label">Consultations (avec vous)</span>
                <strong><?php echo count($consultations); ?></strong>
            </div>
        </div>

        <?php if (!empty($record['medical_history'])): ?>
            <div class="doctor-profile-description">
                <h2 class="profile-form-section-title">Antécédents médicaux</h2>
                <p><?php echo nl2br(e($record['medical_history'])); ?></p>
            </div>
        <?php endif; ?>

        <div class="dashboard-section-header">
            <h2>Historique des consultations (avec vous)</h2>
            <a href="<?php echo BASE_URL; ?>/pages/doctor/create-consultation.php?patient_id=<?php echo (int) $patientId; ?>" class="btn btn-primary btn-sm">
                Commencer une consultation
            </a>
        </div>

        <p class="field-hint">
            Pour préserver la confidentialité, seules vos propres consultations avec ce patient sont affichées ici.
        </p>

        <?php if (empty($consultations)): ?>
            <div class="alert alert-info">Vous n'avez pas encore de consultation enregistrée avec ce patient.</div>
        <?php else: ?>
            <div class="appointment-list">
                <?php foreach ($consultations as $consultation): ?>
                    <article class="appointment-card">
                        <div class="appointment-card-body">
                            <div class="appointment-card-head">
                                <h2><?php echo e(date('d/m/Y', strtotime((string) $consultation['consultation_date']))); ?></h2>
                                <a href="<?php echo BASE_URL; ?>/pages/doctor/edit-consultation.php?id=<?php echo (int) $consultation['id']; ?>" class="btn btn-outline btn-sm">Voir / Modifier</a>
                            </div>
                            <?php if (!empty($consultation['reason'])): ?>
                                <p><strong>Motif :</strong> <?php echo e($consultation['reason']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($consultation['diagnosis'])): ?>
                                <p><strong>Diagnostic :</strong> <?php echo nl2br(e($consultation['diagnosis'])); ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="dashboard-section-header">
            <h2>Documents</h2>
        </div>

        <?php if (empty($documents)): ?>
            <div class="alert alert-info">Aucun document disponible.</div>
        <?php else: ?>
            <div class="document-list">
                <?php foreach ($documents as $document): ?>
                    <article class="document-card">
                        <div class="document-card-icon" aria-hidden="true">
                            <?php echo $document['mime_type'] === 'application/pdf' ? '&#128196;' : '&#128444;'; ?>
                        </div>
                        <div class="document-card-info">
                            <strong><?php echo e($document['file_name']); ?></strong>
                            <span><?php echo e(MEDICAL_DOCUMENT_TYPE_LABELS[$document['document_type']] ?? 'Document'); ?> — <?php echo e(date('d/m/Y', strtotime((string) $document['created_at']))); ?></span>
                        </div>
                        <div class="document-card-actions">
                            <a href="<?php echo BASE_URL; ?>/pages/medical/download-document.php?id=<?php echo (int) $document['id']; ?>&mode=view" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Consulter</a>
                            <a href="<?php echo BASE_URL; ?>/pages/medical/download-document.php?id=<?php echo (int) $document['id']; ?>&mode=download" class="btn btn-primary btn-sm">Télécharger</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

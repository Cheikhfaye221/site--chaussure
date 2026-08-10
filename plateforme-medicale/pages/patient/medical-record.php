<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/medical.php';

start_session_if_needed();
requireRole('patient');

$pdo = getPDOConnection();
$patientId = currentUserId();

$errors = [];
$record = fetchMedicalRecord($pdo, $patientId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session invalide. Veuillez recharger la page et réessayer.';
    }

    $bloodGroupInput = clean_input((string) ($_POST['blood_group'] ?? ''));
    $allergies = clean_input((string) ($_POST['allergies'] ?? ''));
    $chronicConditions = clean_input((string) ($_POST['chronic_conditions'] ?? ''));
    $medicalHistory = clean_input((string) ($_POST['medical_history'] ?? ''));

    $bloodGroup = in_array($bloodGroupInput, BLOOD_GROUP_OPTIONS, true) ? $bloodGroupInput : null;

    if (mb_strlen($allergies) > 1000 || mb_strlen($chronicConditions) > 1000 || mb_strlen($medicalHistory) > 2000) {
        $errors[] = 'Un des champs saisis est trop long.';
    }

    if (empty($errors)) {
        try {
            saveMedicalRecord(
                $pdo,
                $patientId,
                $bloodGroup,
                $allergies !== '' ? $allergies : null,
                $chronicConditions !== '' ? $chronicConditions : null,
                $medicalHistory !== '' ? $medicalHistory : null
            );

            set_flash_message('success', 'Vos informations médicales ont été mises à jour.');
            redirect(BASE_URL . '/pages/patient/medical-record.php');
        } catch (Throwable $exception) {
            error_log('[MedicalRecord] Échec de mise à jour : ' . $exception->getMessage());
            $errors[] = 'Une erreur est survenue lors de la mise à jour. Veuillez réessayer.';
        }
    }

    if (!empty($errors)) {
        $record = [
            'blood_group'        => $bloodGroupInput,
            'allergies'          => $allergies,
            'chronic_conditions' => $chronicConditions,
            'medical_history'    => $medicalHistory,
        ];
    }
}

$consultations = fetchConsultationsForPatient($pdo, $patientId);
$documents = fetchDocumentsForPatient($pdo, $patientId);

$pageTitle = 'Mon dossier médical';
$csrfToken = generate_csrf_token();
$hasErrors = !empty($errors);
$hasAllergies = !empty($record['allergies']);

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="profile-page">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Espace patient</span>
            <h1>Mon dossier médical</h1>
            <p>Consultez vos informations médicales et l'historique de vos consultations.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($hasAllergies): ?>
            <div class="alert alert-error medical-allergy-banner">
                &#9888;&#65039; Allergies connues : <?php echo e($record['allergies']); ?>
            </div>
        <?php endif; ?>

        <div class="medical-tabs">
            <nav class="medical-tabs-nav" role="tablist">
                <button type="button" class="is-active" data-tab="summary">Résumé</button>
                <button type="button" data-tab="consultations">Consultations</button>
                <button type="button" data-tab="history">Antécédents</button>
                <button type="button" data-tab="allergies">Allergies</button>
                <button type="button" data-tab="documents">Documents</button>
            </nav>

            <div class="medical-tab-panel is-active" data-tab-panel="summary">
                <div class="medical-summary-grid">
                    <div class="medical-summary-card">
                        <span class="medical-summary-label">Groupe sanguin</span>
                        <strong><?php echo e($record['blood_group'] ?? 'Non renseigné'); ?></strong>
                    </div>
                    <div class="medical-summary-card">
                        <span class="medical-summary-label">Consultations enregistrées</span>
                        <strong><?php echo count($consultations); ?></strong>
                    </div>
                    <div class="medical-summary-card">
                        <span class="medical-summary-label">Documents disponibles</span>
                        <strong><?php echo count($documents); ?></strong>
                    </div>
                </div>

                <details class="profile-edit-panel" <?php echo $hasErrors ? 'open' : ''; ?>>
                    <summary class="btn btn-primary">Modifier mes informations médicales</summary>

                    <form method="post" action="<?php echo BASE_URL; ?>/pages/patient/medical-record.php" class="profile-form" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                        <div class="form-group">
                            <label for="blood_group">Groupe sanguin</label>
                            <select id="blood_group" name="blood_group">
                                <option value="">Non précisé</option>
                                <?php foreach (BLOOD_GROUP_OPTIONS as $option): ?>
                                    <option value="<?php echo e($option); ?>" <?php echo ($record['blood_group'] ?? '') === $option ? 'selected' : ''; ?>>
                                        <?php echo e($option); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="allergies">Allergies connues</label>
                            <textarea id="allergies" name="allergies" rows="3" maxlength="1000" placeholder="Ex : pénicilline, arachides..."><?php echo e($record['allergies'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="chronic_conditions">Maladies chroniques</label>
                            <textarea id="chronic_conditions" name="chronic_conditions" rows="3" maxlength="1000" placeholder="Ex : diabète, hypertension..."><?php echo e($record['chronic_conditions'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="medical_history">Antécédents médicaux</label>
                            <textarea id="medical_history" name="medical_history" rows="4" maxlength="2000" placeholder="Interventions, hospitalisations, antécédents familiaux pertinents..."><?php echo e($record['medical_history'] ?? ''); ?></textarea>
                        </div>

                        <span class="field-hint">Ces informations sont utilisées par les médecins avec lesquels vous prenez rendez-vous. Elles ne remplacent pas un avis médical.</span>

                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </form>
                </details>
            </div>

            <div class="medical-tab-panel" data-tab-panel="consultations">
                <?php if (empty($consultations)): ?>
                    <div class="alert alert-info">Aucune consultation enregistrée pour le moment.</div>
                <?php else: ?>
                    <div class="appointment-list">
                        <?php foreach ($consultations as $consultation): ?>
                            <article class="appointment-card">
                                <div class="appointment-card-body">
                                    <div class="appointment-card-head">
                                        <h2>Dr <?php echo e($consultation['doctor_first_name'] . ' ' . $consultation['doctor_last_name']); ?></h2>
                                        <span class="badge badge-info"><?php echo e(date('d/m/Y', strtotime((string) $consultation['consultation_date']))); ?></span>
                                    </div>
                                    <p class="appointment-specialty"><?php echo e($consultation['specialty'] ?? 'Spécialité non renseignée'); ?></p>
                                    <?php if (!empty($consultation['reason'])): ?>
                                        <p><strong>Motif :</strong> <?php echo e($consultation['reason']); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($consultation['diagnosis'])): ?>
                                        <p><strong>Diagnostic :</strong> <?php echo nl2br(e($consultation['diagnosis'])); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($consultation['treatment_plan'])): ?>
                                        <p><strong>Plan de traitement :</strong> <?php echo nl2br(e($consultation['treatment_plan'])); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($consultation['follow_up_date'])): ?>
                                        <p><strong>Suivi prévu le :</strong> <?php echo e(date('d/m/Y', strtotime((string) $consultation['follow_up_date']))); ?></p>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="medical-tab-panel" data-tab-panel="history">
                <div class="doctor-profile-description">
                    <h2 class="profile-form-section-title">Maladies chroniques</h2>
                    <p><?php echo !empty($record['chronic_conditions']) ? nl2br(e($record['chronic_conditions'])) : 'Aucune information renseignée.'; ?></p>
                </div>
                <div class="doctor-profile-description">
                    <h2 class="profile-form-section-title">Antécédents médicaux</h2>
                    <p><?php echo !empty($record['medical_history']) ? nl2br(e($record['medical_history'])) : 'Aucune information renseignée.'; ?></p>
                </div>
            </div>

            <div class="medical-tab-panel" data-tab-panel="allergies">
                <?php if ($hasAllergies): ?>
                    <div class="alert alert-error medical-allergy-banner">
                        &#9888;&#65039; Allergies connues : <?php echo e($record['allergies']); ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">Aucune allergie connue renseignée.</div>
                <?php endif; ?>
            </div>

            <div class="medical-tab-panel" data-tab-panel="documents">
                <?php if (empty($documents)): ?>
                    <div class="alert alert-info">Aucun document médical disponible.</div>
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
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

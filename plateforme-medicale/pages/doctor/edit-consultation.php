<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/medical.php';

start_session_if_needed();

$pdo = getPDOConnection();
requireVerifiedDoctor($pdo);

$doctorId = currentUserId();
$consultationId = (int) ($_GET['id'] ?? ($_POST['id'] ?? 0));

// L'appartenance au médecin est vérifiée directement dans la requête
// SQL (WHERE ... AND doctor_id = :doctor_id) : il est impossible
// d'accéder à la consultation d'un confrère en modifiant l'identifiant
// dans l'URL.
$consultation = $consultationId > 0 ? fetchConsultationForDoctor($pdo, $consultationId, $doctorId) : null;

if ($consultation === null) {
    set_flash_message('error', 'Consultation introuvable ou vous n\'êtes pas autorisé à la modifier.');
    redirect(BASE_URL . '/pages/doctor/consultations.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session invalide. Veuillez recharger la page et réessayer.';
    }

    // Deuxième vérification d'appartenance au moment de l'enregistrement
    // (défense en profondeur : ne jamais se fier uniquement au contrôle
    // effectué lors de l'affichage du formulaire).
    $consultation = fetchConsultationForDoctor($pdo, $consultationId, $doctorId);
    if ($consultation === null) {
        set_flash_message('error', 'Consultation introuvable ou vous n\'êtes pas autorisé à la modifier.');
        redirect(BASE_URL . '/pages/doctor/consultations.php');
    }

    $reason = clean_input((string) ($_POST['reason'] ?? ''));
    $symptoms = clean_input((string) ($_POST['symptoms'] ?? ''));
    $clinicalNotes = clean_input((string) ($_POST['clinical_notes'] ?? ''));
    $diagnosis = clean_input((string) ($_POST['diagnosis'] ?? ''));
    $treatmentPlan = clean_input((string) ($_POST['treatment_plan'] ?? ''));
    $followUpDateInput = clean_input((string) ($_POST['follow_up_date'] ?? ''));
    $documentType = clean_input((string) ($_POST['document_type'] ?? 'other'));

    if ($reason === '' || mb_strlen($reason) < 3) {
        $errors[] = 'Veuillez indiquer le motif de la consultation.';
    }

    if (mb_strlen($reason) > 255) {
        $errors[] = 'Le motif est trop long (255 caractères maximum).';
    }

    foreach (['symptoms' => $symptoms, 'clinical_notes' => $clinicalNotes, 'diagnosis' => $diagnosis, 'treatment_plan' => $treatmentPlan] as $value) {
        if (mb_strlen($value) > 4000) {
            $errors[] = 'Un des champs saisis est trop long.';
            break;
        }
    }

    $followUpDate = null;
    if ($followUpDateInput !== '') {
        $followUp = DateTime::createFromFormat('Y-m-d', $followUpDateInput);
        if ($followUp === false || $followUp->format('Y-m-d') !== $followUpDateInput) {
            $errors[] = 'La date de suivi est invalide.';
        } else {
            $followUpDate = $followUp->format('Y-m-d');
        }
    }

    if (!array_key_exists($documentType, MEDICAL_DOCUMENT_TYPE_LABELS)) {
        $documentType = 'other';
    }

    $uploadedDocument = handle_medical_document_upload($_FILES['document'] ?? [], $errors);

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $pdo->prepare(
                'UPDATE consultations
                 SET reason = :reason, symptoms = :symptoms, clinical_notes = :clinical_notes,
                     diagnosis = :diagnosis, treatment_plan = :treatment_plan, follow_up_date = :follow_up_date
                 WHERE id = :id AND doctor_id = :doctor_id'
            )->execute([
                'reason'         => $reason,
                'symptoms'       => $symptoms !== '' ? $symptoms : null,
                'clinical_notes' => $clinicalNotes !== '' ? $clinicalNotes : null,
                'diagnosis'      => $diagnosis !== '' ? $diagnosis : null,
                'treatment_plan' => $treatmentPlan !== '' ? $treatmentPlan : null,
                'follow_up_date' => $followUpDate,
                'id'             => $consultationId,
                'doctor_id'      => $doctorId,
            ]);

            if ($uploadedDocument !== null) {
                $pdo->prepare(
                    'INSERT INTO medical_documents (patient_id, uploaded_by, consultation_id, document_type, file_name, stored_name, mime_type, file_size)
                     VALUES (:patient_id, :uploaded_by, :consultation_id, :document_type, :file_name, :stored_name, :mime_type, :file_size)'
                )->execute([
                    'patient_id'      => $consultation['patient_id'],
                    'uploaded_by'     => $doctorId,
                    'consultation_id' => $consultationId,
                    'document_type'   => $documentType,
                    'file_name'       => $uploadedDocument['file_name'],
                    'stored_name'     => $uploadedDocument['stored_name'],
                    'mime_type'       => $uploadedDocument['mime_type'],
                    'file_size'       => $uploadedDocument['file_size'],
                ]);
            }

            $pdo->commit();

            logAudit($pdo, $doctorId, 'update', 'consultation', $consultationId);

            set_flash_message('success', 'La consultation a été mise à jour avec succès.');
            redirect(BASE_URL . '/pages/doctor/edit-consultation.php?id=' . $consultationId);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[EditConsultation] Échec de mise à jour : ' . $exception->getMessage());
            $errors[] = 'Une erreur est survenue lors de la mise à jour. Veuillez réessayer.';
        }
    }

    if (!empty($errors)) {
        $consultation = array_merge($consultation, [
            'reason'         => $reason,
            'symptoms'       => $symptoms,
            'clinical_notes' => $clinicalNotes,
            'diagnosis'      => $diagnosis,
            'treatment_plan' => $treatmentPlan,
            'follow_up_date' => $followUpDate,
        ]);
    }
}

// Seuls les documents liés précisément à CETTE consultation sont
// affichés ici (les autres documents du patient restent visibles
// depuis pages/doctor/patient-record.php).
$consultationDocumentsStmt = $pdo->prepare(
    'SELECT id, document_type, file_name, mime_type, created_at FROM medical_documents WHERE consultation_id = :id ORDER BY created_at DESC'
);
$consultationDocumentsStmt->execute(['id' => $consultationId]);
$consultationDocuments = $consultationDocumentsStmt->fetchAll();

$pageTitle = 'Modifier la consultation';
$csrfToken = generate_csrf_token();
$documentType = $documentType ?? 'other';

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="profile-page">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Modifier la consultation</span>
            <h1><?php echo e($consultation['patient_name']); ?></h1>
            <p>Consultation du <?php echo e(date('d/m/Y à H:i', strtotime((string) $consultation['consultation_date']))); ?></p>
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

        <form method="post" action="<?php echo BASE_URL; ?>/pages/doctor/edit-consultation.php" class="profile-form" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="id" value="<?php echo (int) $consultationId; ?>">

            <div class="form-group">
                <label for="reason">Motif de la consultation</label>
                <input type="text" id="reason" name="reason" value="<?php echo e($consultation['reason'] ?? ''); ?>" maxlength="255" required>
            </div>

            <div class="form-group">
                <label for="symptoms">Symptômes</label>
                <textarea id="symptoms" name="symptoms" rows="3" maxlength="4000"><?php echo e($consultation['symptoms'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label for="clinical_notes">Notes cliniques</label>
                <textarea id="clinical_notes" name="clinical_notes" rows="4" maxlength="4000"><?php echo e($consultation['clinical_notes'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label for="diagnosis">Diagnostic</label>
                <textarea id="diagnosis" name="diagnosis" rows="3" maxlength="4000"><?php echo e($consultation['diagnosis'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label for="treatment_plan">Plan de traitement</label>
                <textarea id="treatment_plan" name="treatment_plan" rows="3" maxlength="4000"><?php echo e($consultation['treatment_plan'] ?? ''); ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="follow_up_date">Date de suivi (facultatif)</label>
                    <input type="date" id="follow_up_date" name="follow_up_date" value="<?php echo e($consultation['follow_up_date'] ?? ''); ?>">
                </div>
            </div>

            <h2 class="profile-form-section-title">Ajouter un document (facultatif)</h2>

            <div class="form-row">
                <div class="form-group">
                    <label for="document_type">Type de document</label>
                    <select id="document_type" name="document_type">
                        <?php foreach (MEDICAL_DOCUMENT_TYPE_LABELS as $value => $label): ?>
                            <option value="<?php echo e($value); ?>" <?php echo $documentType === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="document">Fichier (PDF, JPG, PNG, WEBP)</label>
                    <input type="file" id="document" name="document" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp">
                    <span class="field-hint">Taille maximale : 5 Mo.</span>
                </div>
            </div>

            <?php if (!empty($consultationDocuments)): ?>
                <div class="document-list">
                    <?php foreach ($consultationDocuments as $document): ?>
                        <article class="document-card">
                            <div class="document-card-icon" aria-hidden="true">
                                <?php echo $document['mime_type'] === 'application/pdf' ? '&#128196;' : '&#128444;'; ?>
                            </div>
                            <div class="document-card-info">
                                <strong><?php echo e($document['file_name']); ?></strong>
                                <span><?php echo e(MEDICAL_DOCUMENT_TYPE_LABELS[$document['document_type']] ?? 'Document'); ?></span>
                            </div>
                            <div class="document-card-actions">
                                <a href="<?php echo BASE_URL; ?>/pages/medical/download-document.php?id=<?php echo (int) $document['id']; ?>&mode=view" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Consulter</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
        </form>

        <div class="prescription-from-consultation">
            <h2 class="profile-form-section-title">Ordonnance</h2>
            <p>Rédigez une ordonnance liée à cette consultation. Les médicaments sont saisis manuellement.</p>
            <a
                href="<?php echo BASE_URL; ?>/pages/doctor/create-prescription.php?consultation_id=<?php echo (int) $consultationId; ?>"
                class="btn btn-primary"
            >Créer une ordonnance</a>
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

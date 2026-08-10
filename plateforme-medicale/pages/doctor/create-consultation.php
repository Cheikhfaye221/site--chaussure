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
$patientId = (int) ($_GET['patient_id'] ?? ($_POST['patient_id'] ?? 0));
$appointmentIdParam = (int) ($_GET['appointment_id'] ?? ($_POST['appointment_id'] ?? 0));

$patient = $patientId > 0 ? fetchPatientBasicInfo($pdo, $patientId) : null;

if ($patient === null) {
    set_flash_message('error', 'Patient introuvable.');
    redirect(BASE_URL . '/pages/doctor/appointments.php');
}

if (!doctorHasRelationshipWithPatient($pdo, $doctorId, $patientId)) {
    logAudit($pdo, $doctorId, 'access_denied', 'consultation', $patientId);
    set_flash_message('error', "Vous n'avez pas accès au dossier de ce patient.");
    redirect(BASE_URL . '/pages/doctor/appointments.php');
}

// L'identifiant de rendez-vous n'est retenu que s'il correspond bien à
// CE médecin et à CE patient : on ne fait jamais confiance à une valeur
// arbitraire reçue depuis le formulaire ou l'URL.
$appointment = null;
if ($appointmentIdParam > 0) {
    $appointmentStmt = $pdo->prepare(
        'SELECT id, status FROM appointments WHERE id = :id AND doctor_id = :doctor_id AND patient_id = :patient_id LIMIT 1'
    );
    $appointmentStmt->execute(['id' => $appointmentIdParam, 'doctor_id' => $doctorId, 'patient_id' => $patientId]);
    $appointment = $appointmentStmt->fetch() ?: null;
}

$errors = [];
$reason = '';
$symptoms = '';
$clinicalNotes = '';
$diagnosis = '';
$treatmentPlan = '';
$followUpDateInput = '';
$documentType = 'other';
$markCompleted = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session invalide. Veuillez recharger la page et réessayer.';
    }

    $reason = clean_input((string) ($_POST['reason'] ?? ''));
    $symptoms = clean_input((string) ($_POST['symptoms'] ?? ''));
    $clinicalNotes = clean_input((string) ($_POST['clinical_notes'] ?? ''));
    $diagnosis = clean_input((string) ($_POST['diagnosis'] ?? ''));
    $treatmentPlan = clean_input((string) ($_POST['treatment_plan'] ?? ''));
    $followUpDateInput = clean_input((string) ($_POST['follow_up_date'] ?? ''));
    $documentType = clean_input((string) ($_POST['document_type'] ?? 'other'));
    $markCompleted = isset($_POST['mark_completed']);

    if ($reason === '' || mb_strlen($reason) < 3) {
        $errors[] = 'Veuillez indiquer le motif de la consultation.';
    }

    if (mb_strlen($reason) > 255) {
        $errors[] = 'Le motif est trop long (255 caractères maximum).';
    }

    foreach (['symptoms' => $symptoms, 'clinical_notes' => $clinicalNotes, 'diagnosis' => $diagnosis, 'treatment_plan' => $treatmentPlan] as $field => $value) {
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
        } elseif ($followUp < new DateTime('today')) {
            $errors[] = 'La date de suivi ne peut pas être dans le passé.';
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

            $insertStmt = $pdo->prepare(
                'INSERT INTO consultations (patient_id, doctor_id, appointment_id, consultation_date, reason, symptoms, clinical_notes, diagnosis, treatment_plan, follow_up_date)
                 VALUES (:patient_id, :doctor_id, :appointment_id, NOW(), :reason, :symptoms, :clinical_notes, :diagnosis, :treatment_plan, :follow_up_date)'
            );
            $insertStmt->execute([
                'patient_id'     => $patientId,
                'doctor_id'      => $doctorId,
                'appointment_id' => $appointment['id'] ?? null,
                'reason'         => $reason,
                'symptoms'       => $symptoms !== '' ? $symptoms : null,
                'clinical_notes' => $clinicalNotes !== '' ? $clinicalNotes : null,
                'diagnosis'      => $diagnosis !== '' ? $diagnosis : null,
                'treatment_plan' => $treatmentPlan !== '' ? $treatmentPlan : null,
                'follow_up_date' => $followUpDate,
            ]);

            $consultationId = (int) $pdo->lastInsertId();

            if ($uploadedDocument !== null) {
                $pdo->prepare(
                    'INSERT INTO medical_documents (patient_id, uploaded_by, consultation_id, document_type, file_name, stored_name, mime_type, file_size)
                     VALUES (:patient_id, :uploaded_by, :consultation_id, :document_type, :file_name, :stored_name, :mime_type, :file_size)'
                )->execute([
                    'patient_id'      => $patientId,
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

            // L'audit ne contient jamais le contenu médical, uniquement
            // l'action effectuée et l'identifiant de la ressource créée.
            logAudit($pdo, $doctorId, 'create', 'consultation', $consultationId);

            if ($markCompleted && $appointment !== null && $appointment['status'] === 'confirmed') {
                updateAppointmentStatus($pdo, (int) $appointment['id'], 'complete', $doctorId, 'doctor');
            }

            set_flash_message('success', 'La consultation a été enregistrée avec succès.');
            redirect(BASE_URL . '/pages/doctor/patient-record.php?patient_id=' . $patientId);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[CreateConsultation] Échec d\'enregistrement : ' . $exception->getMessage());
            $errors[] = 'Une erreur est survenue lors de l\'enregistrement de la consultation. Veuillez réessayer.';
        }
    }
}

$pageTitle = 'Nouvelle consultation';
$csrfToken = generate_csrf_token();
$record = fetchMedicalRecord($pdo, $patientId);
$hasAllergies = !empty($record['allergies']);

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="profile-page">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Nouvelle consultation</span>
            <h1><?php echo e($patient['first_name'] . ' ' . $patient['last_name']); ?></h1>
            <p>Renseignez les éléments de la consultation. Ces informations seront visibles par le patient.</p>
        </div>

        <?php if ($hasAllergies): ?>
            <div class="alert alert-error medical-allergy-banner">
                &#9888;&#65039; Allergies connues : <?php echo e($record['allergies']); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="alert alert-info">
            Cet outil sert à documenter la consultation : il ne génère et ne suggère aucun diagnostic. Le jugement clinique reste entièrement de votre responsabilité.
        </div>

        <form method="post" action="<?php echo BASE_URL; ?>/pages/doctor/create-consultation.php" class="profile-form" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="patient_id" value="<?php echo (int) $patientId; ?>">
            <?php if ($appointment !== null): ?>
                <input type="hidden" name="appointment_id" value="<?php echo (int) $appointment['id']; ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="reason">Motif de la consultation</label>
                <input type="text" id="reason" name="reason" value="<?php echo e($reason); ?>" maxlength="255" required>
            </div>

            <div class="form-group">
                <label for="symptoms">Symptômes</label>
                <textarea id="symptoms" name="symptoms" rows="3" maxlength="4000"><?php echo e($symptoms); ?></textarea>
            </div>

            <div class="form-group">
                <label for="clinical_notes">Notes cliniques</label>
                <textarea id="clinical_notes" name="clinical_notes" rows="4" maxlength="4000"><?php echo e($clinicalNotes); ?></textarea>
            </div>

            <div class="form-group">
                <label for="diagnosis">Diagnostic</label>
                <textarea id="diagnosis" name="diagnosis" rows="3" maxlength="4000"><?php echo e($diagnosis); ?></textarea>
            </div>

            <div class="form-group">
                <label for="treatment_plan">Plan de traitement</label>
                <textarea id="treatment_plan" name="treatment_plan" rows="3" maxlength="4000"><?php echo e($treatmentPlan); ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="follow_up_date">Date de suivi (facultatif)</label>
                    <input type="date" id="follow_up_date" name="follow_up_date" value="<?php echo e($followUpDateInput); ?>" min="<?php echo date('Y-m-d'); ?>">
                </div>
            </div>

            <h2 class="profile-form-section-title">Document médical (facultatif)</h2>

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

            <?php if ($appointment !== null && $appointment['status'] === 'confirmed'): ?>
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="mark_completed" value="1" <?php echo $markCompleted ? 'checked' : ''; ?>>
                        <span>Marquer le rendez-vous lié comme terminé</span>
                    </label>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary">Enregistrer la consultation</button>
        </form>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

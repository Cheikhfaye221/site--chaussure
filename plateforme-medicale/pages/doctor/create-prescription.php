<?php
/**
 * MediCare Sénégal — Création d'une ordonnance (médecin vérifié)
 *
 * Accessible uniquement depuis une consultation existante appartenant
 * au médecin connecté. Aucun médicament n'est généré automatiquement.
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
$consultationId = (int) ($_GET['consultation_id'] ?? ($_POST['consultation_id'] ?? 0));

// Ownership vérifié dans la requête SQL : impossible d'utiliser la
// consultation d'un confrère en modifiant l'identifiant dans l'URL.
$consultation = $consultationId > 0
    ? fetchConsultationForDoctor($pdo, $consultationId, $doctorId)
    : null;

if ($consultation === null) {
    set_flash_message('error', 'Consultation introuvable ou vous n\'êtes pas autorisé à créer une ordonnance pour celle-ci.');
    redirect(BASE_URL . '/pages/doctor/consultations.php');
}

$patientId = (int) $consultation['patient_id'];
$errors = [];
$form = [
    'prescription_date' => date('Y-m-d'),
    'notes'             => '',
    'items'             => [
        [
            'medication_name' => '',
            'dosage'          => '',
            'frequency'       => '',
            'duration'        => '',
            'instructions'    => '',
        ],
    ],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session invalide. Veuillez recharger la page et réessayer.';
    }

    // Défense en profondeur : re-vérifier l'appartenance au moment du POST.
    $consultation = fetchConsultationForDoctor($pdo, $consultationId, $doctorId);
    if ($consultation === null) {
        set_flash_message('error', 'Consultation introuvable ou vous n\'êtes pas autorisé à créer une ordonnance pour celle-ci.');
        redirect(BASE_URL . '/pages/doctor/consultations.php');
    }

    $patientId = (int) $consultation['patient_id'];
    $notes = clean_input((string) ($_POST['notes'] ?? ''));
    $dateInput = clean_input((string) ($_POST['prescription_date'] ?? ''));
    $rawItems = $_POST['items'] ?? [];

    if (!is_array($rawItems)) {
        $rawItems = [];
    }

    $form['notes'] = $notes;
    $form['prescription_date'] = $dateInput;
    $form['items'] = [];

    foreach ($rawItems as $row) {
        if (!is_array($row)) {
            continue;
        }
        $form['items'][] = [
            'medication_name' => (string) ($row['medication_name'] ?? ''),
            'dosage'          => (string) ($row['dosage'] ?? ''),
            'frequency'       => (string) ($row['frequency'] ?? ''),
            'duration'        => (string) ($row['duration'] ?? ''),
            'instructions'    => (string) ($row['instructions'] ?? ''),
        ];
    }

    if ($form['items'] === []) {
        $form['items'][] = [
            'medication_name' => '',
            'dosage'          => '',
            'frequency'       => '',
            'duration'        => '',
            'instructions'    => '',
        ];
    }

    $prescriptionDate = null;
    if ($dateInput === '') {
        $errors[] = 'Veuillez indiquer la date de l\'ordonnance.';
    } else {
        $parsed = DateTime::createFromFormat('Y-m-d', $dateInput);
        if ($parsed === false || $parsed->format('Y-m-d') !== $dateInput) {
            $errors[] = 'La date de l\'ordonnance est invalide.';
        } else {
            $prescriptionDate = $parsed->format('Y-m-d');
        }
    }

    if (mb_strlen($notes) > 4000) {
        $errors[] = 'Les notes sont trop longues.';
    }

    $normalizedItems = [];
    validatePrescriptionItems($form['items'], $normalizedItems, $errors);

    if (empty($errors) && $prescriptionDate !== null) {
        try {
            $prescriptionId = createPrescription(
                $pdo,
                $consultationId,
                $patientId,
                $doctorId,
                $prescriptionDate,
                $notes !== '' ? $notes : null,
                $normalizedItems
            );

            logAudit($pdo, $doctorId, 'create', 'prescription', $prescriptionId);

            set_flash_message('success', 'Ordonnance créée avec succès.');
            redirect(BASE_URL . '/pages/doctor/view-prescription.php?id=' . $prescriptionId);
        } catch (Throwable $exception) {
            error_log('[CreatePrescription] Échec : ' . $exception->getMessage());
            $errors[] = 'Une erreur est survenue lors de la création. Veuillez réessayer.';
        }
    }
}

$pageTitle = 'Nouvelle ordonnance';
$csrfToken = generate_csrf_token();

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="profile-page">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Nouvelle ordonnance</span>
            <h1><?php echo e($consultation['patient_name'] ?? 'Patient'); ?></h1>
            <p>
                Consultation du
                <?php echo e(date('d/m/Y à H:i', strtotime((string) $consultation['consultation_date']))); ?>
            </p>
        </div>

        <div class="alert alert-info">
            Saisissez manuellement chaque médicament. Aucune suggestion automatique n'est proposée.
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

        <form
            method="post"
            action="<?php echo BASE_URL; ?>/pages/doctor/create-prescription.php"
            class="profile-form prescription-form"
            id="prescriptionForm"
            novalidate
        >
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="consultation_id" value="<?php echo (int) $consultationId; ?>">

            <h2 class="profile-form-section-title">Contexte</h2>

            <div class="form-row">
                <div class="form-group">
                    <label for="prescription_date">Date de l'ordonnance</label>
                    <input
                        type="date"
                        id="prescription_date"
                        name="prescription_date"
                        value="<?php echo e($form['prescription_date']); ?>"
                        required
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="notes">Notes / recommandations générales (facultatif)</label>
                <textarea id="notes" name="notes" rows="3" maxlength="4000"><?php echo e($form['notes']); ?></textarea>
            </div>

            <div class="prescription-items-header">
                <h2 class="profile-form-section-title">Médicaments prescrits</h2>
                <button type="button" class="btn btn-outline btn-sm" id="addMedicationBtn">+ Ajouter un médicament</button>
            </div>
            <p class="field-hint">Au moins un médicament est obligatoire. Dosage, fréquence et durée sont requis pour chaque ligne.</p>

            <div id="medicationRows" class="medication-rows">
                <?php foreach ($form['items'] as $index => $item): ?>
                    <fieldset class="medication-row" data-index="<?php echo (int) $index; ?>">
                        <legend>Médicament <?php echo (int) $index + 1; ?></legend>
                        <button type="button" class="btn-remove-med" aria-label="Retirer cette ligne">&times;</button>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Nom du médicament</label>
                                <input
                                    type="text"
                                    name="items[<?php echo (int) $index; ?>][medication_name]"
                                    value="<?php echo e($item['medication_name']); ?>"
                                    maxlength="255"
                                    required
                                    autocomplete="off"
                                >
                            </div>
                            <div class="form-group">
                                <label>Dosage</label>
                                <input
                                    type="text"
                                    name="items[<?php echo (int) $index; ?>][dosage]"
                                    value="<?php echo e($item['dosage']); ?>"
                                    maxlength="150"
                                    required
                                    placeholder="Ex. : 500 mg"
                                    autocomplete="off"
                                >
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Fréquence</label>
                                <input
                                    type="text"
                                    name="items[<?php echo (int) $index; ?>][frequency]"
                                    value="<?php echo e($item['frequency']); ?>"
                                    maxlength="150"
                                    required
                                    placeholder="Ex. : 3 fois par jour"
                                    autocomplete="off"
                                >
                            </div>
                            <div class="form-group">
                                <label>Durée</label>
                                <input
                                    type="text"
                                    name="items[<?php echo (int) $index; ?>][duration]"
                                    value="<?php echo e($item['duration']); ?>"
                                    maxlength="100"
                                    required
                                    placeholder="Ex. : 7 jours"
                                    autocomplete="off"
                                >
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Instructions (facultatif)</label>
                            <input
                                type="text"
                                name="items[<?php echo (int) $index; ?>][instructions]"
                                value="<?php echo e($item['instructions']); ?>"
                                maxlength="1000"
                                placeholder="Ex. : À prendre pendant les repas"
                                autocomplete="off"
                            >
                        </div>
                    </fieldset>
                <?php endforeach; ?>
            </div>

            <div class="form-actions-row">
                <a href="<?php echo BASE_URL; ?>/pages/doctor/edit-consultation.php?id=<?php echo (int) $consultationId; ?>" class="btn btn-outline">Annuler</a>
                <button type="submit" class="btn btn-primary">Enregistrer l'ordonnance</button>
            </div>
        </form>
    </div>
</section>

<template id="medicationRowTemplate">
    <fieldset class="medication-row" data-index="__INDEX__">
        <legend>Médicament __NUM__</legend>
        <button type="button" class="btn-remove-med" aria-label="Retirer cette ligne">&times;</button>
        <div class="form-row">
            <div class="form-group">
                <label>Nom du médicament</label>
                <input type="text" name="items[__INDEX__][medication_name]" maxlength="255" required autocomplete="off">
            </div>
            <div class="form-group">
                <label>Dosage</label>
                <input type="text" name="items[__INDEX__][dosage]" maxlength="150" required placeholder="Ex. : 500 mg" autocomplete="off">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Fréquence</label>
                <input type="text" name="items[__INDEX__][frequency]" maxlength="150" required placeholder="Ex. : 3 fois par jour" autocomplete="off">
            </div>
            <div class="form-group">
                <label>Durée</label>
                <input type="text" name="items[__INDEX__][duration]" maxlength="100" required placeholder="Ex. : 7 jours" autocomplete="off">
            </div>
        </div>
        <div class="form-group">
            <label>Instructions (facultatif)</label>
            <input type="text" name="items[__INDEX__][instructions]" maxlength="1000" placeholder="Ex. : À prendre pendant les repas" autocomplete="off">
        </div>
    </fieldset>
</template>
<?php
require __DIR__ . '/../../includes/footer.php';

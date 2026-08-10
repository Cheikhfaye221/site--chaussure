<?php
/**
 * MediCare Sénégal — Modification d'une ordonnance (médecin)
 *
 * Seules les ordonnances actives peuvent être modifiées.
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
$prescriptionId = (int) ($_GET['id'] ?? ($_POST['id'] ?? 0));

$prescription = $prescriptionId > 0
    ? fetchPrescriptionForDoctor($pdo, $prescriptionId, $doctorId)
    : null;

if ($prescription === null) {
    set_flash_message('error', 'Ordonnance introuvable ou vous n\'êtes pas autorisé à la modifier.');
    redirect(BASE_URL . '/pages/doctor/prescriptions.php');
}

if ((string) $prescription['status'] !== 'active') {
    set_flash_message('error', 'Seules les ordonnances actives peuvent être modifiées.');
    redirect(BASE_URL . '/pages/doctor/view-prescription.php?id=' . $prescriptionId);
}

$errors = [];
$existingItems = fetchPrescriptionItems($pdo, $prescriptionId);
$form = [
    'notes'  => (string) ($prescription['notes'] ?? ''),
    'status' => (string) $prescription['status'],
    'items'  => [],
];

foreach ($existingItems as $item) {
    $form['items'][] = [
        'medication_name' => (string) $item['medication_name'],
        'dosage'          => (string) ($item['dosage'] ?? ''),
        'frequency'       => (string) ($item['frequency'] ?? ''),
        'duration'        => (string) ($item['duration'] ?? ''),
        'instructions'    => (string) ($item['instructions'] ?? ''),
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session invalide. Veuillez recharger la page et réessayer.';
    }

    $prescription = fetchPrescriptionForDoctor($pdo, $prescriptionId, $doctorId);
    if ($prescription === null) {
        set_flash_message('error', 'Ordonnance introuvable ou vous n\'êtes pas autorisé à la modifier.');
        redirect(BASE_URL . '/pages/doctor/prescriptions.php');
    }

    if ((string) $prescription['status'] !== 'active') {
        set_flash_message('error', 'Seules les ordonnances actives peuvent être modifiées.');
        redirect(BASE_URL . '/pages/doctor/view-prescription.php?id=' . $prescriptionId);
    }

    $notes = clean_input((string) ($_POST['notes'] ?? ''));
    $newStatus = clean_input((string) ($_POST['status'] ?? 'active'));
    $rawItems = $_POST['items'] ?? [];

    if (!array_key_exists($newStatus, PRESCRIPTION_STATUS_LABELS)) {
        $errors[] = 'Statut invalide.';
        $newStatus = 'active';
    }

    if (!is_array($rawItems)) {
        $rawItems = [];
    }

    $form['notes'] = $notes;
    $form['status'] = $newStatus;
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

    if ($form['items'] === [] && $newStatus !== 'cancelled') {
        $form['items'][] = [
            'medication_name' => '',
            'dosage'          => '',
            'frequency'       => '',
            'duration'        => '',
            'instructions'    => '',
        ];
    }

    if (mb_strlen($notes) > 4000) {
        $errors[] = 'Les notes sont trop longues.';
    }

    $normalizedItems = [];
    if ($newStatus !== 'cancelled') {
        validatePrescriptionItems($form['items'], $normalizedItems, $errors);
    }

    if (empty($errors)) {
        try {
            updatePrescription(
                $pdo,
                $prescriptionId,
                $doctorId,
                $notes !== '' ? $notes : null,
                $newStatus,
                $normalizedItems
            );

            logAudit($pdo, $doctorId, 'update', 'prescription', $prescriptionId);

            set_flash_message('success', 'Ordonnance mise à jour.');
            redirect(BASE_URL . '/pages/doctor/view-prescription.php?id=' . $prescriptionId);
        } catch (Throwable $exception) {
            error_log('[EditPrescription] Échec : ' . $exception->getMessage());
            $errors[] = 'Une erreur est survenue lors de la mise à jour. Veuillez réessayer.';
        }
    }
}

$pageTitle = 'Modifier l\'ordonnance';
$csrfToken = generate_csrf_token();

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="profile-page">
    <div class="container">
        <div class="dashboard-header">
            <span class="eyebrow">Modifier l'ordonnance</span>
            <h1><?php echo e($prescription['patient_name'] ?? 'Patient'); ?></h1>
            <p>Ordonnance #<?php echo (int) $prescriptionId; ?></p>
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
            action="<?php echo BASE_URL; ?>/pages/doctor/edit-prescription.php"
            class="profile-form prescription-form"
            id="prescriptionForm"
            novalidate
        >
            <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">
            <input type="hidden" name="id" value="<?php echo (int) $prescriptionId; ?>">

            <h2 class="profile-form-section-title">Statut</h2>
            <div class="form-group">
                <label for="status">Statut de l'ordonnance</label>
                <select id="status" name="status">
                    <?php foreach (PRESCRIPTION_STATUS_LABELS as $value => $label): ?>
                        <option value="<?php echo e($value); ?>" <?php echo $form['status'] === $value ? 'selected' : ''; ?>>
                            <?php echo e($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="field-hint">Une ordonnance terminée ou annulée ne pourra plus être modifiée.</span>
            </div>

            <h2 class="profile-form-section-title">Notes</h2>
            <div class="form-group">
                <label for="notes">Notes / recommandations (facultatif)</label>
                <textarea id="notes" name="notes" rows="3" maxlength="4000"><?php echo e($form['notes']); ?></textarea>
            </div>

            <div class="prescription-items-header">
                <h2 class="profile-form-section-title">Médicaments prescrits</h2>
                <button type="button" class="btn btn-outline btn-sm" id="addMedicationBtn">+ Ajouter un médicament</button>
            </div>

            <div id="medicationRows" class="medication-rows">
                <?php foreach ($form['items'] as $index => $item): ?>
                    <fieldset class="medication-row" data-index="<?php echo (int) $index; ?>">
                        <legend>Médicament <?php echo (int) $index + 1; ?></legend>
                        <button type="button" class="btn-remove-med" aria-label="Retirer cette ligne">&times;</button>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Nom du médicament</label>
                                <input type="text" name="items[<?php echo (int) $index; ?>][medication_name]" value="<?php echo e($item['medication_name']); ?>" maxlength="255" required autocomplete="off">
                            </div>
                            <div class="form-group">
                                <label>Dosage</label>
                                <input type="text" name="items[<?php echo (int) $index; ?>][dosage]" value="<?php echo e($item['dosage']); ?>" maxlength="150" required autocomplete="off">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Fréquence</label>
                                <input type="text" name="items[<?php echo (int) $index; ?>][frequency]" value="<?php echo e($item['frequency']); ?>" maxlength="150" required autocomplete="off">
                            </div>
                            <div class="form-group">
                                <label>Durée</label>
                                <input type="text" name="items[<?php echo (int) $index; ?>][duration]" value="<?php echo e($item['duration']); ?>" maxlength="100" required autocomplete="off">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Instructions (facultatif)</label>
                            <input type="text" name="items[<?php echo (int) $index; ?>][instructions]" value="<?php echo e($item['instructions']); ?>" maxlength="1000" autocomplete="off">
                        </div>
                    </fieldset>
                <?php endforeach; ?>
            </div>

            <div class="form-actions-row">
                <a href="<?php echo BASE_URL; ?>/pages/doctor/view-prescription.php?id=<?php echo (int) $prescriptionId; ?>" class="btn btn-outline">Annuler</a>
                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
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
                <input type="text" name="items[__INDEX__][dosage]" maxlength="150" required autocomplete="off">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Fréquence</label>
                <input type="text" name="items[__INDEX__][frequency]" maxlength="150" required autocomplete="off">
            </div>
            <div class="form-group">
                <label>Durée</label>
                <input type="text" name="items[__INDEX__][duration]" maxlength="100" required autocomplete="off">
            </div>
        </div>
        <div class="form-group">
            <label>Instructions (facultatif)</label>
            <input type="text" name="items[__INDEX__][instructions]" maxlength="1000" autocomplete="off">
        </div>
    </fieldset>
</template>
<?php
require __DIR__ . '/../../includes/footer.php';

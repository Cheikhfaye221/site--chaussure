<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

start_session_if_needed();
requireRole('patient');

$pdo = getPDOConnection();
$userId = currentUserId();

/**
 * Charge les informations de profil de l'utilisateur connecté
 * (jamais celles d'un autre utilisateur : $userId provient uniquement
 * de la session, pas d'un paramètre d'URL ou de formulaire).
 */
function fetchPatientProfile(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT u.first_name, u.last_name, u.email, u.phone,
                p.date_of_birth, p.gender, p.address, p.city, p.profile_photo
         FROM users u
         LEFT JOIN patient_profiles p ON p.user_id = u.id
         WHERE u.id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $userId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : [];
}

$pageTitle = 'Mon profil';
$errors = [];
$allowedGenders = ['homme', 'femme', 'autre'];

$profile = fetchPatientProfile($pdo, $userId);
$currentPhoto = $profile['profile_photo'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session invalide. Veuillez recharger la page et réessayer.';
    }

    $firstName   = clean_input((string) ($_POST['first_name'] ?? ''));
    $lastName    = clean_input((string) ($_POST['last_name'] ?? ''));
    $email       = strtolower(clean_input((string) ($_POST['email'] ?? '')));
    $phone       = clean_input((string) ($_POST['phone'] ?? ''));
    $dateOfBirthInput = clean_input((string) ($_POST['date_of_birth'] ?? ''));
    $genderInput = clean_input((string) ($_POST['gender'] ?? ''));
    $address     = clean_input((string) ($_POST['address'] ?? ''));
    $city        = clean_input((string) ($_POST['city'] ?? ''));

    if ($firstName === '' || mb_strlen($firstName) < 2) {
        $errors[] = 'Veuillez saisir un prénom valide (2 caractères minimum).';
    }

    if ($lastName === '' || mb_strlen($lastName) < 2) {
        $errors[] = 'Veuillez saisir un nom valide (2 caractères minimum).';
    }

    if ($email === '' || !is_valid_email($email)) {
        $errors[] = 'Veuillez saisir une adresse e-mail valide.';
    } else {
        $emailCheckStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email AND id != :id LIMIT 1');
        $emailCheckStmt->execute(['email' => $email, 'id' => $userId]);
        if ($emailCheckStmt->fetch() !== false) {
            $errors[] = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
        }
    }

    if ($phone === '' || !is_valid_senegal_phone($phone)) {
        $errors[] = 'Veuillez saisir un numéro de téléphone sénégalais valide (ex : 77 123 45 67).';
    }

    $genderValue = in_array($genderInput, $allowedGenders, true) ? $genderInput : null;

    $dateOfBirthValue = null;
    if ($dateOfBirthInput !== '') {
        $dob = DateTime::createFromFormat('Y-m-d', $dateOfBirthInput);
        $dobDetails = DateTime::getLastErrors();
        $hasDateErrors = $dobDetails !== false && ($dobDetails['warning_count'] > 0 || $dobDetails['error_count'] > 0);

        if ($dob === false || $hasDateErrors) {
            $errors[] = 'La date de naissance saisie est invalide.';
        } elseif ($dob > new DateTime('today')) {
            $errors[] = 'La date de naissance ne peut pas être dans le futur.';
        } else {
            $dateOfBirthValue = $dob->format('Y-m-d');
        }
    }

    if (mb_strlen($address) > 255 || mb_strlen($city) > 100) {
        $errors[] = "L'adresse ou la ville saisie est trop longue.";
    }

    $newPhotoFilename = handle_profile_photo_upload($_FILES['profile_photo'] ?? [], $errors);

    if (empty($errors)) {
        $pdo->beginTransaction();

        try {
            $pdo->prepare(
                'UPDATE users SET first_name = :first_name, last_name = :last_name, email = :email, phone = :phone
                 WHERE id = :id'
            )->execute([
                'first_name' => $firstName,
                'last_name'  => $lastName,
                'email'      => $email,
                'phone'      => $phone,
                'id'         => $userId,
            ]);

            $pdo->prepare(
                'INSERT INTO patient_profiles (user_id, date_of_birth, gender, address, city, profile_photo)
                 VALUES (:user_id, :dob, :gender, :address, :city, :photo)
                 ON DUPLICATE KEY UPDATE
                    date_of_birth = VALUES(date_of_birth),
                    gender = VALUES(gender),
                    address = VALUES(address),
                    city = VALUES(city),
                    profile_photo = COALESCE(VALUES(profile_photo), profile_photo)'
            )->execute([
                'user_id' => $userId,
                'dob'     => $dateOfBirthValue,
                'gender'  => $genderValue,
                'address' => $address !== '' ? $address : null,
                'city'    => $city !== '' ? $city : null,
                'photo'   => $newPhotoFilename,
            ]);

            $pdo->commit();

            // Nettoyage : supprime l'ancienne photo seulement après le
            // succès de la mise à jour, si elle a été remplacée.
            if ($newPhotoFilename !== null && !empty($currentPhoto)) {
                delete_profile_photo($currentPhoto);
            }

            // Les informations affichées dans la navigation (session)
            // doivent rester synchronisées avec le profil.
            $_SESSION['user_first_name'] = $firstName;
            $_SESSION['user_last_name']  = $lastName;
            $_SESSION['user_email']      = $email;

            set_flash_message('success', 'Votre profil a été mis à jour avec succès.');
            redirect(BASE_URL . '/pages/patient/profile.php');
        } catch (Throwable $exception) {
            $pdo->rollBack();
            error_log('[PatientProfile] Échec de mise à jour : ' . $exception->getMessage());
            $errors[] = 'Une erreur est survenue lors de la mise à jour de votre profil. Veuillez réessayer.';
        }
    }

    // En cas d'erreur, on réaffiche le formulaire avec les valeurs saisies.
    if (!empty($errors)) {
        $profile = [
            'first_name'    => $firstName,
            'last_name'     => $lastName,
            'email'         => $email,
            'phone'         => $phone,
            'date_of_birth' => $dateOfBirthInput,
            'gender'        => $genderInput,
            'address'       => $address,
            'city'          => $city,
            'profile_photo' => $currentPhoto,
        ];
    }
}

$csrfToken = generate_csrf_token();
$hasErrors = !empty($errors);
$genderLabels = ['homme' => 'Homme', 'femme' => 'Femme', 'autre' => 'Autre'];

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/dashboard-nav.php';
?>
<section class="profile-page">
    <div class="container">
        <div class="profile-header-card">
            <img
                class="profile-avatar"
                src="<?php echo e(profile_photo_url($currentPhoto)); ?>"
                alt="Photo de profil"
            >
            <div class="profile-header-info">
                <h1><?php echo e(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? '')); ?></h1>
                <p class="profile-role-badge">Patient</p>
                <ul class="profile-contact-list">
                    <li>&#128222; <?php echo e($profile['phone'] ?? ''); ?></li>
                    <li>&#9993; <?php echo e($profile['email'] ?? ''); ?></li>
                </ul>
            </div>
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

        <details class="profile-edit-panel" <?php echo $hasErrors ? 'open' : ''; ?>>
            <summary class="btn btn-primary">Modifier mon profil</summary>

            <form method="post" action="<?php echo BASE_URL; ?>/pages/patient/profile.php" class="profile-form" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                <div class="form-group photo-upload-group">
                    <label for="profile_photo">Photo de profil</label>
                    <div class="photo-upload-row">
                        <img class="photo-preview" id="photoPreview" src="<?php echo e(profile_photo_url($currentPhoto)); ?>" alt="Aperçu de la photo">
                        <input type="file" id="profile_photo" name="profile_photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-preview-target="photoPreview">
                    </div>
                    <span class="field-hint">Formats acceptés : JPG, PNG, WEBP. Taille maximale : 2 Mo.</span>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">Prénom</label>
                        <input type="text" id="first_name" name="first_name" value="<?php echo e($profile['first_name'] ?? ''); ?>" required autocomplete="given-name">
                    </div>
                    <div class="form-group">
                        <label for="last_name">Nom</label>
                        <input type="text" id="last_name" name="last_name" value="<?php echo e($profile['last_name'] ?? ''); ?>" required autocomplete="family-name">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Adresse e-mail</label>
                        <input type="email" id="email" name="email" value="<?php echo e($profile['email'] ?? ''); ?>" required autocomplete="email">
                    </div>
                    <div class="form-group">
                        <label for="phone">Téléphone</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo e($profile['phone'] ?? ''); ?>" placeholder="77 123 45 67" required autocomplete="tel">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="date_of_birth">Date de naissance</label>
                        <input type="date" id="date_of_birth" name="date_of_birth" value="<?php echo e($profile['date_of_birth'] ?? ''); ?>" max="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="gender">Sexe</label>
                        <select id="gender" name="gender">
                            <option value="">Non précisé</option>
                            <?php foreach ($genderLabels as $value => $label): ?>
                                <option value="<?php echo e($value); ?>" <?php echo ($profile['gender'] ?? '') === $value ? 'selected' : ''; ?>>
                                    <?php echo e($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="address">Adresse</label>
                        <input type="text" id="address" name="address" value="<?php echo e($profile['address'] ?? ''); ?>" maxlength="255">
                    </div>
                    <div class="form-group">
                        <label for="city">Ville</label>
                        <input type="text" id="city" name="city" value="<?php echo e($profile['city'] ?? ''); ?>" maxlength="100" placeholder="Dakar">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            </form>
        </details>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

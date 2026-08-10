<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

start_session_if_needed();
requireRole('doctor');

$pdo = getPDOConnection();
$userId = currentUserId();

/**
 * Charge les informations de profil du médecin connecté (jamais celles
 * d'un autre utilisateur : $userId provient uniquement de la session).
 */
function fetchDoctorProfile(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT u.first_name, u.last_name, u.email, u.phone,
                d.specialty, d.professional_number, d.clinic_name, d.professional_address,
                d.city, d.description, d.years_of_experience, d.profile_photo,
                d.account_status, d.verification_status
         FROM users u
         LEFT JOIN doctor_profiles d ON d.user_id = u.id
         WHERE u.id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $userId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : [];
}

$pageTitle = 'Mon profil';
$errors = [];

$profile = fetchDoctorProfile($pdo, $userId);
$currentPhoto = $profile['profile_photo'] ?? null;
// Ces deux statuts ne sont JAMAIS modifiables depuis ce formulaire : ils
// sont uniquement affichés, à titre d'information. Seule l'interface
// d'administration (pages/admin/doctors.php) peut les modifier.
$verificationStatus = $profile['verification_status'] ?? 'pending';
$accountStatus = $profile['account_status'] ?? 'active';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session invalide. Veuillez recharger la page et réessayer.';
    }

    $firstName    = clean_input((string) ($_POST['first_name'] ?? ''));
    $lastName     = clean_input((string) ($_POST['last_name'] ?? ''));
    $email        = strtolower(clean_input((string) ($_POST['email'] ?? '')));
    $phone        = clean_input((string) ($_POST['phone'] ?? ''));
    $specialty    = clean_input((string) ($_POST['specialty'] ?? ''));
    $professionalNumber = clean_input((string) ($_POST['professional_number'] ?? ''));
    $clinicName   = clean_input((string) ($_POST['clinic_name'] ?? ''));
    $professionalAddress = clean_input((string) ($_POST['professional_address'] ?? ''));
    $city         = clean_input((string) ($_POST['city'] ?? ''));
    $description  = clean_input((string) ($_POST['description'] ?? ''));
    $yearsInput   = clean_input((string) ($_POST['years_of_experience'] ?? ''));

    // IMPORTANT : on ignore volontairement toute valeur "account_status"
    // ou "verification_status" qui pourrait être envoyée dans la requête
    // (falsifiée ou non) : ces champs ne sont jamais lus ici.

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

    $yearsOfExperience = null;
    if ($yearsInput !== '') {
        if (!ctype_digit($yearsInput) || (int) $yearsInput > 70) {
            $errors[] = "Le nombre d'années d'expérience est invalide.";
        } else {
            $yearsOfExperience = (int) $yearsInput;
        }
    }

    if (mb_strlen($description) > 2000) {
        $errors[] = 'La description professionnelle est trop longue (2000 caractères maximum).';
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

            // Seuls les champs professionnels "informatifs" sont mis à
            // jour ici. verification_status, account_status, verified_by
            // et verified_at ne figurent volontairement pas dans cette
            // requête : ils restent inchangés quoi qu'il arrive.
            $pdo->prepare(
                'INSERT INTO doctor_profiles
                    (user_id, specialty, professional_number, clinic_name, professional_address, city, description, years_of_experience, profile_photo)
                 VALUES
                    (:user_id, :specialty, :professional_number, :clinic_name, :professional_address, :city, :description, :years, :photo)
                 ON DUPLICATE KEY UPDATE
                    specialty = VALUES(specialty),
                    professional_number = VALUES(professional_number),
                    clinic_name = VALUES(clinic_name),
                    professional_address = VALUES(professional_address),
                    city = VALUES(city),
                    description = VALUES(description),
                    years_of_experience = VALUES(years_of_experience),
                    profile_photo = COALESCE(VALUES(profile_photo), profile_photo)'
            )->execute([
                'user_id'              => $userId,
                'specialty'            => $specialty !== '' ? $specialty : null,
                'professional_number'  => $professionalNumber !== '' ? $professionalNumber : null,
                'clinic_name'          => $clinicName !== '' ? $clinicName : null,
                'professional_address' => $professionalAddress !== '' ? $professionalAddress : null,
                'city'                 => $city !== '' ? $city : null,
                'description'          => $description !== '' ? $description : null,
                'years'                => $yearsOfExperience,
                'photo'                => $newPhotoFilename,
            ]);

            $pdo->commit();

            if ($newPhotoFilename !== null && !empty($currentPhoto)) {
                delete_profile_photo($currentPhoto);
            }

            $_SESSION['user_first_name'] = $firstName;
            $_SESSION['user_last_name']  = $lastName;
            $_SESSION['user_email']      = $email;

            set_flash_message('success', 'Votre profil a été mis à jour avec succès.');
            redirect(BASE_URL . '/pages/doctor/profile.php');
        } catch (Throwable $exception) {
            $pdo->rollBack();
            error_log('[DoctorProfile] Échec de mise à jour : ' . $exception->getMessage());
            $errors[] = 'Une erreur est survenue lors de la mise à jour de votre profil. Veuillez réessayer.';
        }
    }

    if (!empty($errors)) {
        $profile = [
            'first_name'            => $firstName,
            'last_name'             => $lastName,
            'email'                 => $email,
            'phone'                 => $phone,
            'specialty'             => $specialty,
            'professional_number'   => $professionalNumber,
            'clinic_name'           => $clinicName,
            'professional_address'  => $professionalAddress,
            'city'                  => $city,
            'description'           => $description,
            'years_of_experience'   => $yearsInput,
            'profile_photo'         => $currentPhoto,
            'account_status'        => $accountStatus,
            'verification_status'   => $verificationStatus,
        ];
    }
}

$csrfToken = generate_csrf_token();
$hasErrors = !empty($errors);

$verificationBadges = [
    'pending'  => ['label' => 'En attente de vérification', 'class' => 'badge-warning'],
    'verified' => ['label' => 'Profil vérifié', 'class' => 'badge-success'],
    'rejected' => ['label' => 'Profil refusé', 'class' => 'badge-danger'],
];
$accountStatusBadges = [
    'active'   => ['label' => 'Compte actif', 'class' => 'badge-success'],
    'inactive' => ['label' => 'Compte inactif', 'class' => 'badge-neutral'],
];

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
                <h1>Dr <?php echo e(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? '')); ?></h1>
                <p class="profile-role-badge">Médecin</p>
                <div class="profile-status-badges">
                    <span class="badge <?php echo e($verificationBadges[$verificationStatus]['class'] ?? 'badge-neutral'); ?>">
                        <?php echo e($verificationBadges[$verificationStatus]['label'] ?? $verificationStatus); ?>
                    </span>
                    <span class="badge <?php echo e($accountStatusBadges[$accountStatus]['class'] ?? 'badge-neutral'); ?>">
                        <?php echo e($accountStatusBadges[$accountStatus]['label'] ?? $accountStatus); ?>
                    </span>
                </div>
                <ul class="profile-contact-list">
                    <li>&#128222; <?php echo e($profile['phone'] ?? ''); ?></li>
                    <li>&#9993; <?php echo e($profile['email'] ?? ''); ?></li>
                </ul>
            </div>
        </div>

        <?php if ($verificationStatus === 'pending'): ?>
            <div class="alert alert-info">
                Votre profil est actuellement en cours de vérification par l'administration.
            </div>
        <?php elseif ($verificationStatus === 'rejected'): ?>
            <div class="alert alert-error">
                Votre profil n'a pas été validé par l'administration. Vérifiez vos informations professionnelles ou contactez le support.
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

        <details class="profile-edit-panel" <?php echo $hasErrors ? 'open' : ''; ?>>
            <summary class="btn btn-primary">Modifier mon profil</summary>

            <form method="post" action="<?php echo BASE_URL; ?>/pages/doctor/profile.php" class="profile-form" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                <div class="form-group photo-upload-group">
                    <label for="profile_photo">Photo de profil</label>
                    <div class="photo-upload-row">
                        <img class="photo-preview" id="photoPreview" src="<?php echo e(profile_photo_url($currentPhoto)); ?>" alt="Aperçu de la photo">
                        <input type="file" id="profile_photo" name="profile_photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-preview-target="photoPreview">
                    </div>
                    <span class="field-hint">Formats acceptés : JPG, PNG, WEBP. Taille maximale : 2 Mo.</span>
                </div>

                <h2 class="profile-form-section-title">Informations personnelles</h2>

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

                <h2 class="profile-form-section-title">Informations professionnelles</h2>

                <div class="form-row">
                    <div class="form-group">
                        <label for="specialty">Spécialité</label>
                        <input type="text" id="specialty" name="specialty" value="<?php echo e($profile['specialty'] ?? ''); ?>" placeholder="Cardiologie, pédiatrie...">
                    </div>
                    <div class="form-group">
                        <label for="professional_number">Numéro professionnel</label>
                        <input type="text" id="professional_number" name="professional_number" value="<?php echo e($profile['professional_number'] ?? ''); ?>" placeholder="Identifiant de l'Ordre des médecins">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="clinic_name">Cabinet / clinique</label>
                        <input type="text" id="clinic_name" name="clinic_name" value="<?php echo e($profile['clinic_name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="years_of_experience">Années d'expérience</label>
                        <input type="number" id="years_of_experience" name="years_of_experience" min="0" max="70" value="<?php echo e((string) ($profile['years_of_experience'] ?? '')); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="professional_address">Adresse professionnelle</label>
                        <input type="text" id="professional_address" name="professional_address" value="<?php echo e($profile['professional_address'] ?? ''); ?>" maxlength="255">
                    </div>
                    <div class="form-group">
                        <label for="city">Ville</label>
                        <input type="text" id="city" name="city" value="<?php echo e($profile['city'] ?? ''); ?>" maxlength="100" placeholder="Dakar">
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Description professionnelle</label>
                    <textarea id="description" name="description" rows="4" maxlength="2000" placeholder="Présentez votre parcours et votre pratique en quelques lignes."><?php echo e($profile['description'] ?? ''); ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            </form>
        </details>
    </div>
</section>
<?php
require __DIR__ . '/../../includes/footer.php';

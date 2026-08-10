<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

start_session_if_needed();

$pdo = getPDOConnection();
attemptRememberMeLogin($pdo);

if (isLoggedIn()) {
    redirect(getDashboardUrlForRole(currentUserRole()));
}

// Rôles pouvant être choisis publiquement à l'inscription.
// Le rôle "admin" ne peut jamais être créé depuis ce formulaire.
const PUBLIC_REGISTRATION_ROLES = ['patient', 'doctor'];

$pageTitle = 'Créer un compte';
$errors = [];
$oldInput = [
    'first_name' => '',
    'last_name'  => '',
    'email'      => '',
    'phone'      => '',
    'role'       => 'patient',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session invalide. Veuillez recharger la page et réessayer.';
    }

    $firstName       = clean_input((string) ($_POST['first_name'] ?? ''));
    $lastName        = clean_input((string) ($_POST['last_name'] ?? ''));
    $email           = strtolower(clean_input((string) ($_POST['email'] ?? '')));
    $phone           = clean_input((string) ($_POST['phone'] ?? ''));
    $password        = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');
    $requestedRole   = (string) ($_POST['role'] ?? 'patient');

    // On ne fait jamais confiance à une valeur de rôle arbitraire : seule
    // une valeur de la liste blanche ci-dessus peut être enregistrée.
    $role = in_array($requestedRole, PUBLIC_REGISTRATION_ROLES, true) ? $requestedRole : 'patient';

    $oldInput = [
        'first_name' => $firstName,
        'last_name'  => $lastName,
        'email'      => $email,
        'phone'      => $phone,
        'role'       => $role,
    ];

    if ($firstName === '' || mb_strlen($firstName) < 2) {
        $errors[] = 'Veuillez saisir un prénom valide (2 caractères minimum).';
    }

    if ($lastName === '' || mb_strlen($lastName) < 2) {
        $errors[] = 'Veuillez saisir un nom valide (2 caractères minimum).';
    }

    if ($email === '' || !is_valid_email($email)) {
        $errors[] = 'Veuillez saisir une adresse e-mail valide.';
    }

    if ($phone === '' || !is_valid_senegal_phone($phone)) {
        $errors[] = 'Veuillez saisir un numéro de téléphone sénégalais valide (ex : 77 123 45 67).';
    }

    if (!is_strong_password($password)) {
        $errors[] = 'Le mot de passe doit contenir au moins 8 caractères, avec au moins une lettre et un chiffre.';
    }

    if ($password !== $passwordConfirm) {
        $errors[] = 'Les mots de passe ne correspondent pas.';
    }

    if (empty($errors)) {
        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $checkStmt->execute(['email' => $email]);

        if ($checkStmt->fetch() !== false) {
            $errors[] = 'Un compte existe déjà avec cette adresse e-mail.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // La création du compte et de sa ligne de profil (patient ou
            // médecin) doit réussir intégralement ou pas du tout.
            $pdo->beginTransaction();

            try {
                $insertStmt = $pdo->prepare(
                    'INSERT INTO users (first_name, last_name, email, phone, password, role)
                     VALUES (:first_name, :last_name, :email, :phone, :password, :role)'
                );

                $insertStmt->execute([
                    'first_name' => $firstName,
                    'last_name'  => $lastName,
                    'email'      => $email,
                    'phone'      => $phone,
                    'password'   => $hashedPassword,
                    'role'       => $role,
                ]);

                $newUserId = (int) $pdo->lastInsertId();

                // Un médecin nouvellement inscrit démarre toujours avec un
                // statut de vérification "pending" (valeur par défaut de la
                // colonne) : il ne peut jamais se déclarer lui-même vérifié.
                if ($role === 'doctor') {
                    $pdo->prepare('INSERT INTO doctor_profiles (user_id) VALUES (:user_id)')
                        ->execute(['user_id' => $newUserId]);
                } else {
                    $pdo->prepare('INSERT INTO patient_profiles (user_id) VALUES (:user_id)')
                        ->execute(['user_id' => $newUserId]);

                    // Un dossier médical vide est créé dès l'inscription :
                    // le patient pourra le compléter depuis son espace.
                    $pdo->prepare('INSERT INTO medical_records (patient_id) VALUES (:patient_id)')
                        ->execute(['patient_id' => $newUserId]);
                }

                $pdo->commit();

                set_flash_message('success', 'Votre compte a été créé avec succès. Vous pouvez maintenant vous connecter.');
                redirect(BASE_URL . '/pages/login.php');
            } catch (Throwable $exception) {
                $pdo->rollBack();
                error_log('[Register] Échec de création de compte : ' . $exception->getMessage());
                $errors[] = 'Une erreur est survenue lors de la création de votre compte. Veuillez réessayer.';
            }
        }
    }
}

$csrfToken = generate_csrf_token();

require __DIR__ . '/../includes/header.php';
?>
<section class="auth-section">
    <div class="container">
        <div class="auth-card auth-card-wide">
            <h1>Créer un compte</h1>
            <p class="auth-subtitle">Rejoignez MediCare Sénégal en quelques instants.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo BASE_URL; ?>/pages/register.php" class="auth-form" id="registerForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                <div class="form-group">
                    <label>Je m'inscris en tant que</label>
                    <div class="role-options">
                        <label class="role-option <?php echo $oldInput['role'] === 'patient' ? 'is-selected' : ''; ?>">
                            <input type="radio" name="role" value="patient" <?php echo $oldInput['role'] === 'patient' ? 'checked' : ''; ?>>
                            <span class="role-option-icon" aria-hidden="true">&#129658;</span>
                            <span class="role-option-title">Patient</span>
                            <span class="role-option-desc">Je souhaite consulter un médecin</span>
                        </label>
                        <label class="role-option <?php echo $oldInput['role'] === 'doctor' ? 'is-selected' : ''; ?>">
                            <input type="radio" name="role" value="doctor" <?php echo $oldInput['role'] === 'doctor' ? 'checked' : ''; ?>>
                            <span class="role-option-icon" aria-hidden="true">&#129657;</span>
                            <span class="role-option-title">Médecin</span>
                            <span class="role-option-desc">Je suis un professionnel de santé</span>
                        </label>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">Prénom</label>
                        <input type="text" id="first_name" name="first_name" value="<?php echo e($oldInput['first_name']); ?>" required autocomplete="given-name">
                        <span class="field-error" data-error-for="first_name"></span>
                    </div>

                    <div class="form-group">
                        <label for="last_name">Nom</label>
                        <input type="text" id="last_name" name="last_name" value="<?php echo e($oldInput['last_name']); ?>" required autocomplete="family-name">
                        <span class="field-error" data-error-for="last_name"></span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" value="<?php echo e($oldInput['email']); ?>" required autocomplete="email">
                    <span class="field-error" data-error-for="email"></span>
                </div>

                <div class="form-group">
                    <label for="phone">Numéro de téléphone</label>
                    <input type="tel" id="phone" name="phone" value="<?php echo e($oldInput['phone']); ?>" placeholder="77 123 45 67" required autocomplete="tel">
                    <span class="field-hint">Format sénégalais, avec ou sans +221.</span>
                    <span class="field-error" data-error-for="phone"></span>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Mot de passe</label>
                        <input type="password" id="password" name="password" minlength="8" required autocomplete="new-password">
                        <span class="field-hint">8 caractères minimum, avec au moins une lettre et un chiffre.</span>
                        <span class="field-error" data-error-for="password"></span>
                    </div>

                    <div class="form-group">
                        <label for="password_confirm">Confirmer le mot de passe</label>
                        <input type="password" id="password_confirm" name="password_confirm" minlength="8" required autocomplete="new-password">
                        <span class="field-error" data-error-for="password_confirm"></span>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Créer mon compte</button>
            </form>

            <p class="auth-switch">
                Vous avez déjà un compte ?
                <a href="<?php echo BASE_URL; ?>/pages/login.php">Connectez-vous</a>
            </p>
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../includes/footer.php';

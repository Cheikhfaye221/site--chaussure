<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

start_session_if_needed();

$pageTitle = 'Créer un compte';
$errors = [];
$oldInput = [
    'first_name' => '',
    'last_name'  => '',
    'email'      => '',
    'phone'      => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session invalide. Veuillez réessayer.';
    }

    $firstName       = clean_input((string) ($_POST['first_name'] ?? ''));
    $lastName        = clean_input((string) ($_POST['last_name'] ?? ''));
    $email           = strtolower(clean_input((string) ($_POST['email'] ?? '')));
    $phone           = clean_input((string) ($_POST['phone'] ?? ''));
    $password        = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    $oldInput = [
        'first_name' => $firstName,
        'last_name'  => $lastName,
        'email'      => $email,
        'phone'      => $phone,
    ];

    if ($firstName === '' || $lastName === '') {
        $errors[] = 'Le prénom et le nom sont obligatoires.';
    }

    if ($email === '' || !is_valid_email($email)) {
        $errors[] = 'Veuillez saisir une adresse e-mail valide.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }

    if ($password !== $passwordConfirm) {
        $errors[] = 'Les mots de passe ne correspondent pas.';
    }

    if (empty($errors)) {
        $pdo = getPDOConnection();

        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $checkStmt->execute(['email' => $email]);

        if ($checkStmt->fetch() !== false) {
            $errors[] = 'Un compte existe déjà avec cette adresse e-mail.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $insertStmt = $pdo->prepare(
                'INSERT INTO users (first_name, last_name, email, phone, password, role)
                 VALUES (:first_name, :last_name, :email, :phone, :password, :role)'
            );

            $insertStmt->execute([
                'first_name' => $firstName,
                'last_name'  => $lastName,
                'email'      => $email,
                'phone'      => $phone !== '' ? $phone : null,
                'password'   => $hashedPassword,
                'role'       => 'patient',
            ]);

            set_flash_message('success', 'Votre compte a été créé avec succès. Vous pouvez maintenant vous connecter.');
            redirect_to(BASE_URL . '/pages/login.php');
        }
    }
}

$csrfToken = generate_csrf_token();

require __DIR__ . '/../includes/header.php';
?>
<section class="auth-section">
    <div class="container">
        <div class="auth-card">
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

            <form method="post" action="<?php echo BASE_URL; ?>/pages/register.php" class="auth-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">Prénom</label>
                        <input type="text" id="first_name" name="first_name" value="<?php echo e($oldInput['first_name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="last_name">Nom</label>
                        <input type="text" id="last_name" name="last_name" value="<?php echo e($oldInput['last_name']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" value="<?php echo e($oldInput['email']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="phone">Téléphone (optionnel)</label>
                    <input type="tel" id="phone" name="phone" value="<?php echo e($oldInput['phone']); ?>" placeholder="+221 77 000 00 00">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Mot de passe</label>
                        <input type="password" id="password" name="password" minlength="8" required>
                    </div>

                    <div class="form-group">
                        <label for="password_confirm">Confirmer le mot de passe</label>
                        <input type="password" id="password_confirm" name="password_confirm" minlength="8" required>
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

<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

start_session_if_needed();

if (is_logged_in()) {
    redirect_to(BASE_URL . '/public/index.php');
}

$pageTitle = 'Connexion';
$errors = [];
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session invalide. Veuillez réessayer.';
    }

    $email    = strtolower(clean_input((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $oldEmail = $email;

    if ($email === '' || !is_valid_email($email)) {
        $errors[] = 'Veuillez saisir une adresse e-mail valide.';
    }

    if ($password === '') {
        $errors[] = 'Veuillez saisir votre mot de passe.';
    }

    if (empty($errors)) {
        $pdo = getPDOConnection();

        $stmt = $pdo->prepare(
            'SELECT id, first_name, last_name, email, password, role
             FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user === false || !password_verify($password, $user['password'])) {
            $errors[] = 'Adresse e-mail ou mot de passe incorrect.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id']         = $user['id'];
            $_SESSION['user_first_name'] = $user['first_name'];
            $_SESSION['user_last_name']  = $user['last_name'];
            $_SESSION['user_role']       = $user['role'];

            set_flash_message('success', 'Bienvenue, ' . $user['first_name'] . ' !');
            redirect_to(BASE_URL . '/public/index.php');
        }
    }
}

$csrfToken = generate_csrf_token();

require __DIR__ . '/../includes/header.php';
?>
<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <h1>Se connecter</h1>
            <p class="auth-subtitle">Accédez à votre espace MediCare Sénégal.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo BASE_URL; ?>/pages/login.php" class="auth-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                <div class="form-group">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" value="<?php echo e($oldEmail); ?>" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
            </form>

            <p class="auth-switch">
                Pas encore de compte ?
                <a href="<?php echo BASE_URL; ?>/pages/register.php">Créer un compte</a>
            </p>
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../includes/footer.php';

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

$pageTitle = 'Connexion';
$errors = [];
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session invalide. Veuillez recharger la page et réessayer.';
    }

    $email      = strtolower(clean_input((string) ($_POST['email'] ?? '')));
    $password   = (string) ($_POST['password'] ?? '');
    $rememberMe = isset($_POST['remember_me']);
    $oldEmail   = $email;

    if ($email === '' || !is_valid_email($email)) {
        $errors[] = 'Veuillez saisir une adresse e-mail valide.';
    }

    if ($password === '') {
        $errors[] = 'Veuillez saisir votre mot de passe.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'SELECT id, first_name, last_name, email, password, role
             FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        // Le rôle utilisé après connexion provient uniquement de cette
        // ligne issue de la base de données : il n'est jamais lu depuis
        // le formulaire envoyé par le navigateur.
        if ($user === false || !password_verify($password, $user['password'])) {
            $errors[] = 'Adresse e-mail ou mot de passe incorrect.';
        } else {
            logUserIn($user);

            if ($rememberMe) {
                issueRememberMeToken($pdo, (int) $user['id']);
            }

            set_flash_message('success', 'Bienvenue, ' . $user['first_name'] . ' !');
            redirect(getDashboardUrlForRole($user['role']));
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

            <form method="post" action="<?php echo BASE_URL; ?>/pages/login.php" class="auth-form" id="loginForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                <div class="form-group">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" value="<?php echo e($oldEmail); ?>" required autofocus autocomplete="email">
                    <span class="field-error" data-error-for="email"></span>
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                    <span class="field-error" data-error-for="password"></span>
                </div>

                <div class="form-options">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember_me" value="1">
                        <span>Se souvenir de moi</span>
                    </label>
                    <a href="<?php echo BASE_URL; ?>/pages/forgot-password.php" class="forgot-link">Mot de passe oublié ?</a>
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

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

// IMPORTANT : à ce stade, il ne s'agit que de l'interface. Aucun e-mail
// n'est réellement envoyé. L'envoi d'un lien de réinitialisation sera
// développé dans une étape ultérieure.

$pageTitle = 'Mot de passe oublié';
$errors = [];
$submitted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Session invalide. Veuillez recharger la page et réessayer.';
    }

    $email = strtolower(clean_input((string) ($_POST['email'] ?? '')));

    if ($email === '' || !is_valid_email($email)) {
        $errors[] = 'Veuillez saisir une adresse e-mail valide.';
    }

    if (empty($errors)) {
        // Aucune vérification d'existence n'est faite ici volontairement :
        // le même message générique est affiché, que le compte existe ou
        // non, afin de ne pas révéler quels e-mails sont enregistrés.
        $submitted = true;
    }
}

$csrfToken = generate_csrf_token();

require __DIR__ . '/../includes/header.php';
?>
<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <h1>Mot de passe oublié</h1>
            <p class="auth-subtitle">
                Saisissez votre adresse e-mail, nous vous enverrons bientôt les
                instructions pour réinitialiser votre mot de passe.
            </p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($submitted): ?>
                <div class="alert alert-info">
                    Si un compte existe avec cette adresse e-mail, un message contenant
                    les instructions de réinitialisation sera bientôt envoyé.
                    Cette fonctionnalité sera activée dans une prochaine étape.
                </div>
            <?php else: ?>
                <form method="post" action="<?php echo BASE_URL; ?>/pages/forgot-password.php" class="auth-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrfToken); ?>">

                    <div class="form-group">
                        <label for="email">Adresse e-mail</label>
                        <input type="email" id="email" name="email" required autofocus autocomplete="email">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Envoyer les instructions</button>
                </form>
            <?php endif; ?>

            <p class="auth-switch">
                <a href="<?php echo BASE_URL; ?>/pages/login.php">&larr; Retour à la connexion</a>
            </p>
        </div>
    </div>
</section>
<?php
require __DIR__ . '/../includes/footer.php';

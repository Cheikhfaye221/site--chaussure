<?php

declare(strict_types=1);

/**
 * Fonctions générales et fonctions d'authentification réutilisables
 * dans tout le projet MediCare Sénégal.
 *
 * Aucune logique métier complexe ici (pas de rendez-vous, paiement,
 * dossier médical...) : uniquement des utilitaires transverses
 * (sessions, sécurité, authentification, affichage, redirections...).
 */

/**
 * URL de base du projet, calculée automatiquement à partir du dossier
 * racine du projet et de la racine web (DOCUMENT_ROOT). Cela permet au
 * projet de fonctionner quel que soit le nom du dossier dans htdocs.
 */
if (!defined('BASE_URL')) {
    $projectRoot = dirname(__DIR__);
    $documentRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $normalizedRoot = rtrim(str_replace('\\', '/', $projectRoot), '/');

    $baseUrl = '';
    if ($documentRoot !== '' && str_starts_with($normalizedRoot, $documentRoot)) {
        $baseUrl = substr($normalizedRoot, strlen($documentRoot));
    }

    define('BASE_URL', $baseUrl);
}

// Nom et durée de vie du cookie "Se souvenir de moi".
const REMEMBER_ME_COOKIE_NAME = 'medicare_remember';
const REMEMBER_ME_DURATION_DAYS = 30;

/* =====================================================================
 * SESSIONS
 * ================================================================== */

/**
 * Démarre la session PHP de façon sécurisée si elle n'est pas déjà active
 * (cookie de session HttpOnly, SameSite, et Secure si HTTPS est utilisé).
 */
function start_session_if_needed(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => BASE_URL !== '' ? BASE_URL : '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        ini_set('session.use_strict_mode', '1');
        session_name('medicare_session');
        session_start();
    }
}

/* =====================================================================
 * AFFICHAGE / SÉCURITÉ DE BASE
 * ================================================================== */

/**
 * Nettoie une chaîne de caractères provenant d'un formulaire utilisateur.
 */
function clean_input(string $data): string
{
    return trim(strip_tags($data));
}

/**
 * Échappe une valeur pour un affichage HTML sécurisé (protection XSS).
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redirige vers une autre URL du site et arrête l'exécution du script.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/* =====================================================================
 * VALIDATION DES DONNÉES DE FORMULAIRE
 * ================================================================== */

/**
 * Vérifie qu'une adresse e-mail est syntaxiquement valide.
 */
function is_valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Vérifie qu'un numéro de téléphone correspond à un format sénégalais
 * valide (mobile : 70/75/76/77/78, fixe Dakar : 33), avec ou sans
 * indicatif international (+221 / 00221), espaces et tirets tolérés.
 */
function is_valid_senegal_phone(string $phone): bool
{
    $normalized = preg_replace('/[\s.\-]/', '', $phone) ?? '';

    return (bool) preg_match('/^(?:\+221|00221)?(?:33|7[0-8])\d{7}$/', $normalized);
}

/**
 * Vérifie que le mot de passe respecte des règles minimales de sécurité :
 * au moins 8 caractères, avec au moins une lettre et un chiffre.
 */
function is_strong_password(string $password): bool
{
    if (strlen($password) < 8) {
        return false;
    }

    return (bool) preg_match('/[A-Za-z]/', $password) && (bool) preg_match('/[0-9]/', $password);
}

/* =====================================================================
 * AUTHENTIFICATION ET CONTRÔLE D'ACCÈS
 * ================================================================== */

/**
 * Indique si un utilisateur est actuellement connecté.
 */
function isLoggedIn(): bool
{
    start_session_if_needed();

    return !empty($_SESSION['user_id']);
}

/**
 * Retourne le rôle de l'utilisateur connecté, ou null si non connecté.
 * Ce rôle provient toujours de la base de données au moment de la
 * connexion : il n'est jamais recalculé à partir d'une donnée envoyée
 * par le navigateur.
 */
function currentUserRole(): ?string
{
    start_session_if_needed();

    return $_SESSION['user_role'] ?? null;
}

/**
 * Retourne l'URL du tableau de bord correspondant à un rôle donné.
 */
function getDashboardUrlForRole(?string $role): string
{
    return match ($role) {
        'doctor' => BASE_URL . '/pages/doctor/dashboard.php',
        'admin'  => BASE_URL . '/pages/admin/dashboard.php',
        default  => BASE_URL . '/pages/patient/dashboard.php',
    };
}

/**
 * Ouvre la session applicative pour un utilisateur authentifié et
 * régénère l'identifiant de session (protection contre la fixation
 * de session).
 */
function logUserIn(array $user): void
{
    start_session_if_needed();
    session_regenerate_id(true);

    $_SESSION['user_id']         = (int) $user['id'];
    $_SESSION['user_first_name'] = $user['first_name'];
    $_SESSION['user_last_name']  = $user['last_name'];
    $_SESSION['user_email']      = $user['email'];
    $_SESSION['user_role']       = $user['role'];
}

/**
 * Bloque l'accès à une page si l'utilisateur n'est pas connecté et le
 * redirige vers la page de connexion.
 */
function requireLogin(): void
{
    start_session_if_needed();

    if (!isLoggedIn()) {
        // Avant de refuser l'accès, on tente une reconnexion automatique
        // via le cookie "Se souvenir de moi" (utile pour les pages, comme
        // les tableaux de bord, qui vérifient l'accès avant d'inclure
        // includes/header.php).
        attemptRememberMeLogin(getPDOConnection());
    }

    if (!isLoggedIn()) {
        set_flash_message('error', 'Veuillez vous connecter pour accéder à cette page.');
        redirect(BASE_URL . '/pages/login.php');
    }
}

/**
 * Bloque l'accès à une page si l'utilisateur n'est pas connecté ou si
 * son rôle (stocké en session après vérification en base de données)
 * ne fait pas partie des rôles autorisés.
 *
 * @param string|string[] $allowedRoles
 */
function requireRole(string|array $allowedRoles): void
{
    requireLogin();

    $allowed = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    $role = currentUserRole();

    if (!in_array($role, $allowed, true)) {
        set_flash_message('error', "Vous n'avez pas accès à cette page.");
        redirect(getDashboardUrlForRole($role));
    }
}

/* =====================================================================
 * "SE SOUVENIR DE MOI" (jetons persistants sécurisés)
 * ================================================================== */

/**
 * Détermine le chemin et les options de sécurité communs aux cookies
 * de l'application.
 */
function cookie_options(int $expiresAt): array
{
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    return [
        'expires'  => $expiresAt,
        'path'     => BASE_URL !== '' ? BASE_URL : '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

/**
 * Crée un nouveau jeton "Se souvenir de moi" pour l'utilisateur donné,
 * l'enregistre (haché) en base de données et pose le cookie associé.
 * Le cookie ne contient jamais le mot de passe, uniquement un sélecteur
 * et un jeton aléatoire à usage unique.
 */
function issueRememberMeToken(PDO $pdo, int $userId): void
{
    $selector = bin2hex(random_bytes(9));
    $validator = bin2hex(random_bytes(32));
    $hashedValidator = hash('sha256', $validator);
    $expiresAt = date('Y-m-d H:i:s', time() + REMEMBER_ME_DURATION_DAYS * 86400);

    $stmt = $pdo->prepare(
        'INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at)
         VALUES (:user_id, :selector, :token_hash, :expires_at)'
    );
    $stmt->execute([
        'user_id'    => $userId,
        'selector'   => $selector,
        'token_hash' => $hashedValidator,
        'expires_at' => $expiresAt,
    ]);

    setcookie(
        REMEMBER_ME_COOKIE_NAME,
        $selector . ':' . $validator,
        cookie_options(time() + REMEMBER_ME_DURATION_DAYS * 86400)
    );
}

/**
 * Supprime le cookie "Se souvenir de moi" du navigateur et, si demandé,
 * les jetons correspondants en base de données.
 */
function clearRememberMeToken(?PDO $pdo = null, ?int $userId = null): void
{
    if ($pdo instanceof PDO && $userId !== null) {
        $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id')
            ->execute(['user_id' => $userId]);
    }

    setcookie(REMEMBER_ME_COOKIE_NAME, '', cookie_options(time() - 3600));
    unset($_COOKIE[REMEMBER_ME_COOKIE_NAME]);
}

/**
 * Tente de reconnecter automatiquement un visiteur à partir de son
 * cookie "Se souvenir de moi". Le jeton est systématiquement recréé
 * après usage (rotation) afin de limiter les risques en cas de vol du
 * cookie. Ne fait rien si l'utilisateur est déjà connecté.
 */
function attemptRememberMeLogin(PDO $pdo): bool
{
    start_session_if_needed();

    if (isLoggedIn()) {
        return true;
    }

    if (empty($_COOKIE[REMEMBER_ME_COOKIE_NAME])) {
        return false;
    }

    $parts = explode(':', $_COOKIE[REMEMBER_ME_COOKIE_NAME], 2);
    if (count($parts) !== 2) {
        clearRememberMeToken();
        return false;
    }

    [$selector, $validator] = $parts;

    $stmt = $pdo->prepare(
        'SELECT rt.id AS token_id, rt.user_id, rt.token_hash, rt.expires_at,
                u.id, u.first_name, u.last_name, u.email, u.role
         FROM remember_tokens rt
         INNER JOIN users u ON u.id = rt.user_id
         WHERE rt.selector = :selector
         LIMIT 1'
    );
    $stmt->execute(['selector' => $selector]);
    $token = $stmt->fetch();

    if ($token === false) {
        clearRememberMeToken();
        return false;
    }

    if (strtotime($token['expires_at']) < time()) {
        $pdo->prepare('DELETE FROM remember_tokens WHERE id = :id')->execute(['id' => $token['token_id']]);
        clearRememberMeToken();
        return false;
    }

    if (!hash_equals($token['token_hash'], hash('sha256', $validator))) {
        // Le sélecteur est correct mais pas le jeton : signe possible de
        // vol de cookie. Par précaution, on révoque tous les jetons de
        // cet utilisateur.
        $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id')
            ->execute(['user_id' => $token['user_id']]);
        clearRememberMeToken();
        return false;
    }

    logUserIn($token);

    // Rotation du jeton : l'ancien est supprimé, un nouveau est émis.
    $pdo->prepare('DELETE FROM remember_tokens WHERE id = :id')->execute(['id' => $token['token_id']]);
    issueRememberMeToken($pdo, (int) $token['user_id']);

    return true;
}

/* =====================================================================
 * PROTECTION CSRF
 * ================================================================== */

/**
 * Génère (ou récupère) un jeton CSRF pour sécuriser les formulaires.
 */
function generate_csrf_token(): string
{
    start_session_if_needed();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Vérifie la validité d'un jeton CSRF soumis dans un formulaire.
 */
function verify_csrf_token(?string $token): bool
{
    start_session_if_needed();

    return !empty($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/* =====================================================================
 * MESSAGES FLASH
 * ================================================================== */

/**
 * Enregistre un message flash (succès, erreur, info) affiché une seule fois.
 */
function set_flash_message(string $type, string $message): void
{
    start_session_if_needed();
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Récupère et vide la liste des messages flash en attente.
 */
function get_flash_messages(): array
{
    start_session_if_needed();
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);

    return $messages;
}

/**
 * Affiche les messages flash sous forme de blocs d'alerte HTML.
 */
function render_flash_messages(): void
{
    $messages = get_flash_messages();

    if (empty($messages)) {
        return;
    }

    echo '<div class="container flash-container">';
    foreach ($messages as $flash) {
        $type = in_array($flash['type'], ['success', 'error', 'info'], true) ? $flash['type'] : 'info';
        echo '<div class="alert alert-' . e($type) . '">' . e($flash['message']) . '</div>';
    }
    echo '</div>';
}

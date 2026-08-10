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
 * Retourne l'identifiant de l'utilisateur connecté, ou null si non
 * connecté. À utiliser systématiquement comme référence de "propriété"
 * d'une ressource (profil...) : on ne fait jamais confiance à un
 * identifiant fourni par le formulaire ou l'URL.
 */
function currentUserId(): ?int
{
    start_session_if_needed();

    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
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
 * PHOTOS DE PROFIL (upload sécurisé)
 * ================================================================== */

// Taille maximale acceptée pour une photo de profil (2 Mo).
const PROFILE_PHOTO_MAX_SIZE = 2 * 1024 * 1024;

// Types MIME réels autorisés (détectés côté serveur, jamais déduits du
// nom de fichier ni du type déclaré par le navigateur) et l'extension
// de fichier associée.
const PROFILE_PHOTO_ALLOWED_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

/**
 * Retourne le chemin absolu du dossier de stockage des photos de
 * profil, en le créant si nécessaire.
 */
function profile_uploads_directory(): string
{
    $dir = dirname(__DIR__) . '/public/assets/uploads/profiles';

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    return $dir;
}

/**
 * Retourne l'URL publique d'une photo de profil, ou l'avatar par défaut
 * si aucune photo n'est disponible.
 */
function profile_photo_url(?string $filename): string
{
    if ($filename === null || $filename === '') {
        return BASE_URL . '/public/assets/images/default-avatar.svg';
    }

    return BASE_URL . '/public/assets/uploads/profiles/' . rawurlencode($filename);
}

/**
 * Traite l'upload sécurisé d'une photo de profil envoyée via un champ
 * de formulaire <input type="file">.
 *
 * Sécurité appliquée :
 * - le type MIME réel du fichier est vérifié à partir de son contenu
 *   (jamais à partir de l'extension ou du type déclaré par le navigateur) ;
 * - seuls JPG, JPEG, PNG et WEBP sont acceptés ;
 * - la taille est limitée ;
 * - le fichier est confirmé comme étant une image valide (getimagesize) ;
 * - un nom de fichier totalement nouveau et aléatoire est généré :
 *   le nom fourni par l'utilisateur n'est jamais réutilisé.
 *
 * @param array         $file   Élément de $_FILES correspondant au champ.
 * @param array<string> $errors Tableau d'erreurs (passé par référence),
 *                              complété en français en cas de problème.
 *
 * @return string|null Le nom de fichier généré, ou null si aucun
 *                      fichier n'a été envoyé ou en cas d'erreur.
 */
function handle_profile_photo_upload(array $file, array &$errors): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Une erreur est survenue lors de l'envoi de la photo. Veuillez réessayer.";
        return null;
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        $errors[] = "Une erreur est survenue lors de l'envoi de la photo. Veuillez réessayer.";
        return null;
    }

    if ($file['size'] <= 0 || $file['size'] > PROFILE_PHOTO_MAX_SIZE) {
        $errors[] = 'La photo de profil ne doit pas dépasser 2 Mo.';
        return null;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = $finfo !== false ? finfo_file($finfo, $file['tmp_name']) : false;
    if ($finfo !== false) {
        finfo_close($finfo);
    }

    if ($mimeType === false || !isset(PROFILE_PHOTO_ALLOWED_TYPES[$mimeType])) {
        $errors[] = 'Formats acceptés pour la photo de profil : JPG, JPEG, PNG ou WEBP uniquement.';
        return null;
    }

    if (@getimagesize($file['tmp_name']) === false) {
        $errors[] = "Le fichier envoyé ne semble pas être une image valide.";
        return null;
    }

    $extension = PROFILE_PHOTO_ALLOWED_TYPES[$mimeType];
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    $destination = profile_uploads_directory() . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $errors[] = "Une erreur est survenue lors de l'enregistrement de la photo.";
        return null;
    }

    chmod($destination, 0644);

    return $filename;
}

/**
 * Supprime une ancienne photo de profil du disque (utilisé lorsqu'une
 * nouvelle photo la remplace). N'accepte qu'un simple nom de fichier
 * (jamais un chemin) et reste cantonné au dossier des photos de profil.
 */
function delete_profile_photo(?string $filename): void
{
    if ($filename === null || $filename === '') {
        return;
    }

    $path = profile_uploads_directory() . '/' . basename($filename);

    if (is_file($path)) {
        @unlink($path);
    }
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

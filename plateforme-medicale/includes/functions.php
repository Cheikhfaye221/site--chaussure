<?php

declare(strict_types=1);

/**
 * Fonctions générales réutilisables dans tout le projet.
 * Aucune logique métier complexe ici : uniquement des utilitaires
 * (sessions, sécurité de base, affichage, redirections...).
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

/**
 * Démarre la session PHP si elle n'est pas déjà active.
 */
function start_session_if_needed(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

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
 * Vérifie qu'une adresse e-mail est syntaxiquement valide.
 */
function is_valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Redirige vers une autre URL du site et arrête l'exécution du script.
 */
function redirect_to(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Indique si un utilisateur est actuellement connecté.
 */
function is_logged_in(): bool
{
    start_session_if_needed();
    return !empty($_SESSION['user_id']);
}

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

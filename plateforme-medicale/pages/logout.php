<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

start_session_if_needed();

if (isLoggedIn()) {
    // Révoque également les jetons "Se souvenir de moi" de cet utilisateur.
    clearRememberMeToken(getPDOConnection(), (int) $_SESSION['user_id']);
}

// Vide entièrement les données de session.
$_SESSION = [];

// Supprime le cookie de session côté navigateur.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Détruit complètement la session côté serveur.
session_destroy();

// Ouvre une nouvelle session propre uniquement pour porter le message flash.
start_session_if_needed();
session_regenerate_id(true);
set_flash_message('success', 'Vous avez été déconnecté avec succès.');

redirect(BASE_URL . '/pages/login.php');

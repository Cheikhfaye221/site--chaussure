<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/appointments.php';

start_session_if_needed();
requireLogin();

$pdo = getPDOConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf_token($_POST['csrf_token'] ?? null)) {
    markAllNotificationsRead($pdo, currentUserId());
}

$redirectTo = (string) ($_POST['redirect'] ?? $_GET['redirect'] ?? '');
$safeRedirect = ($redirectTo !== '' && str_starts_with($redirectTo, BASE_URL))
    ? $redirectTo
    : getDashboardUrlForRole(currentUserRole());

redirect($safeRedirect);

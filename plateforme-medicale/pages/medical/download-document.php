<?php

declare(strict_types=1);

define('APP_RUNNING', true);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/medical.php';

start_session_if_needed();
requireLogin();

$pdo = getPDOConnection();
$userId = currentUserId();
$role = currentUserRole();

$documentId = (int) ($_GET['id'] ?? 0);
$mode = (string) ($_GET['mode'] ?? 'download');
if (!in_array($mode, ['view', 'download'], true)) {
    $mode = 'download';
}

// AUCUN accès n'est jamais accordé sur la seule base de l'identifiant :
// fetchDocumentWithAuthorization revérifie systématiquement que
// l'utilisateur courant (patient propriétaire, ou médecin vérifié ayant
// une relation légitime avec le patient concerné) est bien autorisé.
// Le rôle "admin" n'obtient jamais d'accès via cette fonction.
$document = $documentId > 0 ? fetchDocumentWithAuthorization($pdo, $documentId, $userId, $role) : null;

if ($document === null) {
    if ($documentId > 0) {
        logAudit($pdo, $userId, 'access_denied', 'medical_document', $documentId);
    }
    set_flash_message('error', "Vous n'êtes pas autorisé à accéder à ce document.");
    redirect(getDashboardUrlForRole($role));
}

$filePath = medical_documents_directory() . '/' . basename($document['stored_name']);

if (!is_file($filePath)) {
    error_log('[DownloadDocument] Fichier introuvable sur le disque pour le document #' . $documentId);
    set_flash_message('error', 'Ce document est momentanément indisponible.');
    redirect(getDashboardUrlForRole($role));
}

logAudit($pdo, $userId, $mode === 'view' ? 'view' : 'download', 'medical_document', $documentId);

// Nom affiché au téléchargement : nettoyé des caractères qui pourraient
// perturber l'en-tête HTTP (jamais utilisé comme chemin sur le disque).
$displayName = str_replace(['"', "\r", "\n"], '', $document['file_name']);

header('Content-Type: ' . $document['mime_type']);
header('Content-Length: ' . (string) filesize($filePath));
header('X-Content-Type-Options: nosniff');
header(
    ($mode === 'view' ? 'Content-Disposition: inline; filename="' : 'Content-Disposition: attachment; filename="')
    . $displayName . '"'
);

readfile($filePath);
exit;

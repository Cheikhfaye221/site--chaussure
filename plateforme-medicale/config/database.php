<?php

declare(strict_types=1);

/**
 * Configuration et connexion à la base de données MySQL via PDO.
 *
 * Ce fichier expose une fonction getPDOConnection() qui retourne une
 * instance PDO unique (singleton) réutilisable dans tout le projet.
 *
 * En cas d'échec de connexion, aucune information technique n'est
 * révélée à l'utilisateur : l'erreur est journalisée côté serveur et
 * un message générique est affiché.
 */

const DB_HOST    = 'localhost';
const DB_NAME    = 'plateforme_medicale';
const DB_USER    = 'root';
const DB_PASS    = '';
const DB_CHARSET = 'utf8mb4';

/**
 * Retourne une connexion PDO active à la base de données.
 * La connexion est créée une seule fois puis réutilisée (pattern singleton).
 */
function getPDOConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // On ne montre jamais le message d'erreur réel à l'utilisateur.
        error_log('[Database] Échec de connexion à MySQL : ' . $e->getMessage());
        http_response_code(500);
        exit('Une erreur technique est survenue. Veuillez réessayer plus tard.');
    }

    return $pdo;
}

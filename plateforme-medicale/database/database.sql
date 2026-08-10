-- =====================================================================
-- MediCare Sénégal - Plateforme médicale
-- Script d'initialisation de la base de données (Étape 1)
-- Encodage : UTF-8 / utf8mb4
-- =====================================================================

CREATE DATABASE IF NOT EXISTS plateforme_medicale
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE plateforme_medicale;

-- ---------------------------------------------------------------------
-- Table des utilisateurs
-- Rôles gérés : patient, doctor, admin (les fonctionnalités liées aux
-- rôles doctor/admin seront développées dans une étape ultérieure).
-- Les mots de passe sont stockés hachés via password_hash() (PHP).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name    VARCHAR(100)        NOT NULL,
    last_name     VARCHAR(100)        NOT NULL,
    email         VARCHAR(150)        NOT NULL,
    phone         VARCHAR(20)         DEFAULT NULL,
    password      VARCHAR(255)        NOT NULL,
    role          ENUM('patient', 'doctor', 'admin') NOT NULL DEFAULT 'patient',
    created_at    TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

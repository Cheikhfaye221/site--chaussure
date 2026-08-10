-- =====================================================================
-- MediCare Sénégal - Plateforme médicale
-- Mise à jour du schéma pour les profils patient / médecin (Étape 3)
--
-- À exécuter UNE SEULE FOIS, après database/database.sql et
-- database/update_auth.sql.
--
-- Ce script ne supprime et ne modifie AUCUNE donnée existante : il crée
-- uniquement deux nouvelles tables séparées de la table "users", afin de
-- ne pas stocker d'informations non liées à l'authentification dans
-- cette dernière.
-- =====================================================================

USE plateforme_medicale;

-- ---------------------------------------------------------------------
-- Profil patient : informations complémentaires liées à un compte
-- "patient" (users.role = 'patient'). Relation 1-1 avec users via
-- user_id (contrainte UNIQUE + clé étrangère).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS patient_profiles (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    date_of_birth   DATE         DEFAULT NULL,
    gender          ENUM('homme', 'femme', 'autre') DEFAULT NULL,
    address         VARCHAR(255) DEFAULT NULL,
    city            VARCHAR(100) DEFAULT NULL,
    profile_photo   VARCHAR(255) DEFAULT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_patient_profiles_user (user_id),
    CONSTRAINT fk_patient_profiles_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Profil médecin : informations personnelles complémentaires et
-- informations professionnelles, ainsi que le statut de vérification.
-- Un médecin ne peut jamais modifier lui-même verification_status,
-- account_status, verified_by ou verified_at (ces colonnes ne sont
-- mises à jour que par le code de l'espace administrateur).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS doctor_profiles (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id                 INT UNSIGNED NOT NULL,
    specialty               VARCHAR(150) DEFAULT NULL,
    professional_number     VARCHAR(100) DEFAULT NULL,
    clinic_name             VARCHAR(150) DEFAULT NULL,
    professional_address    VARCHAR(255) DEFAULT NULL,
    city                    VARCHAR(100) DEFAULT NULL,
    description             TEXT         DEFAULT NULL,
    years_of_experience     SMALLINT UNSIGNED DEFAULT NULL,
    profile_photo           VARCHAR(255) DEFAULT NULL,
    account_status          ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    verification_status     ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
    verified_by             INT UNSIGNED DEFAULT NULL,
    verified_at             DATETIME     DEFAULT NULL,
    created_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_doctor_profiles_user (user_id),
    KEY idx_doctor_profiles_verification (verification_status),
    CONSTRAINT fk_doctor_profiles_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_doctor_profiles_verified_by
        FOREIGN KEY (verified_by) REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Rétrocompatibilité : crée une ligne de profil vide pour chaque compte
-- déjà existant qui n'en possède pas encore (ex. comptes créés avant
-- cette étape). Aucune donnée existante n'est modifiée ni supprimée.
-- Les nouvelles inscriptions créent désormais leur ligne de profil
-- directement depuis pages/register.php.
-- ---------------------------------------------------------------------
INSERT INTO patient_profiles (user_id)
SELECT u.id FROM users u
WHERE u.role = 'patient'
  AND NOT EXISTS (SELECT 1 FROM patient_profiles p WHERE p.user_id = u.id);

INSERT INTO doctor_profiles (user_id)
SELECT u.id FROM users u
WHERE u.role = 'doctor'
  AND NOT EXISTS (SELECT 1 FROM doctor_profiles d WHERE d.user_id = u.id);

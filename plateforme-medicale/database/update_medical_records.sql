-- =====================================================================
-- MediCare Sénégal - Plateforme médicale
-- Mise à jour du schéma pour le dossier médical et les consultations
-- (Étape 5)
--
-- À exécuter UNE SEULE FOIS, après database.sql, update_auth.sql,
-- update_profiles.sql et update_appointments.sql.
--
-- Ce script ne supprime et ne modifie AUCUNE donnée existante : il crée
-- uniquement quatre nouvelles tables.
--
-- IMPORTANT (confidentialité) : ces tables contiennent des données
-- médicales sensibles. Aucun fichier n'est stocké en base (uniquement
-- des métadonnées) ; les fichiers eux-mêmes sont stockés hors du
-- dossier public, dans storage/medical_documents/, protégé contre tout
-- accès direct par le serveur web (voir le .htaccess de ce dossier).
-- =====================================================================

USE plateforme_medicale;

-- ---------------------------------------------------------------------
-- Dossier médical de base du patient (informations que le patient est
-- autorisé à renseigner lui-même). Relation 1-1 avec users, comme
-- patient_profiles / doctor_profiles.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS medical_records (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id          INT UNSIGNED NOT NULL,
    blood_group         ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') DEFAULT NULL,
    allergies           TEXT DEFAULT NULL,
    chronic_conditions  TEXT DEFAULT NULL,
    medical_history     TEXT DEFAULT NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_medical_records_patient (patient_id),
    CONSTRAINT fk_medical_records_patient
        FOREIGN KEY (patient_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Consultations. Rédigées exclusivement par le médecin qui les crée ;
-- appointment_id est facultatif ("si disponible") pour permettre une
-- consultation de suivi sans rendez-vous formel précis, tout en exigeant
-- toujours qu'une relation médecin/patient légitime existe déjà
-- (vérifiée au niveau applicatif, jamais uniquement via cette table).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS consultations (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id          INT UNSIGNED NOT NULL,
    doctor_id           INT UNSIGNED NOT NULL,
    appointment_id      INT UNSIGNED DEFAULT NULL,
    consultation_date   DATETIME NOT NULL,
    reason              VARCHAR(255) DEFAULT NULL,
    symptoms            TEXT DEFAULT NULL,
    clinical_notes      TEXT DEFAULT NULL,
    diagnosis           TEXT DEFAULT NULL,
    treatment_plan      TEXT DEFAULT NULL,
    follow_up_date      DATE DEFAULT NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    KEY idx_consultations_patient (patient_id),
    KEY idx_consultations_doctor (doctor_id),
    CONSTRAINT fk_consultations_patient
        FOREIGN KEY (patient_id) REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_consultations_doctor
        FOREIGN KEY (doctor_id) REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_consultations_appointment
        FOREIGN KEY (appointment_id) REFERENCES appointments (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Documents médicaux : uniquement les métadonnées sont stockées ici.
-- stored_name est un nom de fichier généré aléatoirement (jamais le nom
-- d'origine) ; le fichier réel se trouve dans storage/medical_documents/.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS medical_documents (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id          INT UNSIGNED NOT NULL,
    uploaded_by         INT UNSIGNED DEFAULT NULL,
    consultation_id     INT UNSIGNED DEFAULT NULL,
    document_type       VARCHAR(50) NOT NULL DEFAULT 'other',
    file_name           VARCHAR(255) NOT NULL,
    stored_name         VARCHAR(255) NOT NULL,
    mime_type           VARCHAR(100) NOT NULL,
    file_size           INT UNSIGNED NOT NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_medical_documents_stored_name (stored_name),
    KEY idx_medical_documents_patient (patient_id),
    KEY idx_medical_documents_consultation (consultation_id),
    CONSTRAINT fk_medical_documents_patient
        FOREIGN KEY (patient_id) REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_medical_documents_uploaded_by
        FOREIGN KEY (uploaded_by) REFERENCES users (id)
        ON DELETE SET NULL,
    CONSTRAINT fk_medical_documents_consultation
        FOREIGN KEY (consultation_id) REFERENCES consultations (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Journal d'audit minimal. Ne doit JAMAIS contenir de contenu médical :
-- uniquement qui a fait quoi, sur quelle ressource, et quand.
-- Exemple de contenu valide : action="view", resource_type="medical_record",
-- resource_id=28. Ne jamais stocker de diagnostic, de note clinique, etc.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_logs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    action          VARCHAR(50) NOT NULL,
    resource_type   VARCHAR(50) NOT NULL,
    resource_id     INT UNSIGNED DEFAULT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    KEY idx_audit_logs_user (user_id),
    KEY idx_audit_logs_resource (resource_type, resource_id),
    CONSTRAINT fk_audit_logs_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Rétrocompatibilité : crée un dossier médical vide pour chaque patient
-- déjà existant qui n'en possède pas encore. Aucune donnée existante
-- n'est modifiée ni supprimée. Les nouvelles inscriptions créent
-- désormais leur dossier directement depuis pages/register.php.
-- ---------------------------------------------------------------------
INSERT INTO medical_records (patient_id)
SELECT u.id FROM users u
WHERE u.role = 'patient'
  AND NOT EXISTS (SELECT 1 FROM medical_records m WHERE m.patient_id = u.id);

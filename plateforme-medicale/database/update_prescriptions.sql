-- =====================================================================
-- MediCare Sénégal - Plateforme médicale
-- Mise à jour du schéma pour les ordonnances (Étape 6)
--
-- À exécuter UNE SEULE FOIS, après database.sql, update_auth.sql,
-- update_profiles.sql, update_appointments.sql et
-- update_medical_records.sql.
--
-- Ce script ne supprime et ne modifie AUCUNE donnée existante : il crée
-- uniquement deux nouvelles tables.
--
-- IMPORTANT : la plateforme ne génère et ne suggère jamais de contenu
-- médical (médicament, posologie, diagnostic...). Ces tables ne font
-- que stocker ce que le médecin saisit lui-même sous sa responsabilité.
-- =====================================================================

USE plateforme_medicale;

-- ---------------------------------------------------------------------
-- Ordonnances. Toujours rattachées à une consultation existante
-- (consultation_id NOT NULL) : une ordonnance ne peut être créée que
-- "depuis" une consultation autorisée, jamais de façon isolée.
-- patient_id et doctor_id sont dupliqués depuis la consultation pour
-- simplifier les requêtes de listing, comme pour la table consultations.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS prescriptions (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    consultation_id     INT UNSIGNED NOT NULL,
    patient_id          INT UNSIGNED NOT NULL,
    doctor_id           INT UNSIGNED NOT NULL,
    prescription_date   DATE NOT NULL,
    notes               TEXT DEFAULT NULL,
    status              ENUM('active', 'completed', 'cancelled') NOT NULL DEFAULT 'active',
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    KEY idx_prescriptions_patient (patient_id),
    KEY idx_prescriptions_doctor (doctor_id),
    KEY idx_prescriptions_consultation (consultation_id),
    CONSTRAINT fk_prescriptions_consultation
        FOREIGN KEY (consultation_id) REFERENCES consultations (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_prescriptions_patient
        FOREIGN KEY (patient_id) REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_prescriptions_doctor
        FOREIGN KEY (doctor_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Lignes de médicaments d'une ordonnance. Une ordonnance peut contenir
-- plusieurs médicaments : chacun est une ligne séparée (jamais
-- plusieurs médicaments concaténés dans une seule colonne).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS prescription_items (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prescription_id     INT UNSIGNED NOT NULL,
    medication_name     VARCHAR(255) NOT NULL,
    dosage              VARCHAR(150) DEFAULT NULL,
    frequency           VARCHAR(150) DEFAULT NULL,
    duration            VARCHAR(100) DEFAULT NULL,
    instructions        TEXT DEFAULT NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    KEY idx_prescription_items_prescription (prescription_id),
    CONSTRAINT fk_prescription_items_prescription
        FOREIGN KEY (prescription_id) REFERENCES prescriptions (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

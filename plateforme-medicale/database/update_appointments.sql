-- =====================================================================
-- MediCare Sénégal - Plateforme médicale
-- Mise à jour du schéma pour les rendez-vous (Étape 4)
--
-- À exécuter UNE SEULE FOIS, après database.sql, update_auth.sql et
-- update_profiles.sql.
--
-- Ce script ne supprime et ne modifie AUCUNE donnée existante : il crée
-- uniquement trois nouvelles tables.
-- =====================================================================

USE plateforme_medicale;

-- ---------------------------------------------------------------------
-- Disponibilités des médecins.
-- doctor_id référence users.id (comme patient_profiles.user_id et
-- doctor_profiles.user_id), conformément à l'architecture existante.
-- day_of_week suit la convention de PHP date('N') : 1 = lundi ... 7 =
-- dimanche. Un même jour peut avoir plusieurs créneaux (ex. matin et
-- après-midi) : plusieurs lignes peuvent donc partager le même
-- (doctor_id, day_of_week).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS doctor_availability (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    doctor_id               INT UNSIGNED NOT NULL,
    day_of_week             TINYINT UNSIGNED NOT NULL,
    start_time              TIME NOT NULL,
    end_time                TIME NOT NULL,
    consultation_duration   SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    is_available            TINYINT(1) NOT NULL DEFAULT 1,
    created_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    KEY idx_availability_doctor_day (doctor_id, day_of_week, is_available),
    CONSTRAINT fk_availability_doctor
        FOREIGN KEY (doctor_id) REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT chk_availability_day CHECK (day_of_week BETWEEN 1 AND 7),
    CONSTRAINT chk_availability_times CHECK (end_time > start_time),
    CONSTRAINT chk_availability_duration CHECK (consultation_duration BETWEEN 5 AND 240)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Rendez-vous.
-- La colonne générée "active_slot" garantit, au niveau du moteur de
-- base de données, qu'un même créneau (médecin + date + heure) ne peut
-- jamais être réservé deux fois tant qu'il est "actif" (en attente ou
-- confirmé). Un rendez-vous annulé/refusé/terminé n'occupe plus le
-- créneau, qui redevient réservable. C'est la protection ultime contre
-- les doubles réservations simultanées (au-delà des vérifications PHP).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS appointments (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id          INT UNSIGNED NOT NULL,
    doctor_id           INT UNSIGNED NOT NULL,
    appointment_date    DATE NOT NULL,
    start_time          TIME NOT NULL,
    end_time            TIME NOT NULL,
    status              ENUM('pending', 'confirmed', 'cancelled', 'completed', 'rejected') NOT NULL DEFAULT 'pending',
    reason              VARCHAR(255) DEFAULT NULL,
    patient_notes       TEXT DEFAULT NULL,
    doctor_notes        TEXT DEFAULT NULL,
    created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    active_slot         VARCHAR(60) GENERATED ALWAYS AS (
                            CASE WHEN status IN ('pending', 'confirmed')
                                 THEN CONCAT(doctor_id, '_', appointment_date, '_', start_time)
                                 ELSE NULL END
                        ) STORED,

    UNIQUE KEY uq_appointments_active_slot (active_slot),
    KEY idx_appointments_patient (patient_id, appointment_date),
    KEY idx_appointments_doctor_date (doctor_id, appointment_date),
    KEY idx_appointments_status (status),
    CONSTRAINT fk_appointments_patient
        FOREIGN KEY (patient_id) REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_appointments_doctor
        FOREIGN KEY (doctor_id) REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT chk_appointments_times CHECK (end_time > start_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Notifications internes (SMS/WhatsApp/e-mail : étape ultérieure).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    type          VARCHAR(50)  NOT NULL,
    title         VARCHAR(150) NOT NULL,
    message       VARCHAR(500) NOT NULL,
    is_read       TINYINT(1)   NOT NULL DEFAULT 0,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    KEY idx_notifications_user (user_id, is_read, created_at),
    CONSTRAINT fk_notifications_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

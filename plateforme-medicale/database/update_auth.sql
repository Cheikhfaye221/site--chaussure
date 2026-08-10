-- =====================================================================
-- MediCare Sénégal - Plateforme médicale
-- Mise à jour du schéma pour l'authentification (Étape 2)
--
-- À exécuter UNE SEULE FOIS, après database/database.sql.
-- Ce script ne supprime aucune donnée existante : il ajoute uniquement
-- les contraintes, index et la table nécessaires à l'authentification
-- complète (connexion, "Se souvenir de moi").
-- =====================================================================

USE plateforme_medicale;

-- ---------------------------------------------------------------------
-- Table users : contrainte d'unicité et index sur l'email.
-- (already créés par database.sql pour les nouvelles installations ;
-- ces instructions sont volontairement commentées pour éviter une
-- erreur "Duplicate key name" si elles existent déjà. Décommentez-les
-- uniquement si votre table users ne possède pas encore ces éléments.)
-- ---------------------------------------------------------------------
-- ALTER TABLE users ADD UNIQUE KEY uq_users_email (email);
-- ALTER TABLE users ADD INDEX idx_users_role (role);

-- ---------------------------------------------------------------------
-- Table des jetons "Se souvenir de moi".
-- Chaque ligne représente un appareil/navigateur mémorisé pour un
-- utilisateur. Le jeton lui-même n'est jamais stocké en clair : seul
-- son empreinte SHA-256 (token_hash) est enregistrée.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS remember_tokens (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    selector      VARCHAR(24)  NOT NULL,
    token_hash    VARCHAR(64)  NOT NULL,
    expires_at    DATETIME     NOT NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_remember_selector (selector),
    KEY idx_remember_user (user_id),
    CONSTRAINT fk_remember_tokens_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Index sur le rôle : utile pour les futures listes filtrées par rôle
-- (ex. liste des médecins, des patients...) dans les espaces admin.
-- Si cet index existe déjà, MySQL/MariaDB renverra une erreur : dans ce
-- cas, ignorez simplement cette instruction.
-- ---------------------------------------------------------------------
ALTER TABLE users ADD INDEX idx_users_role (role);

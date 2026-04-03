-- ============================================================
--  NAJA7 PRÉPA — Base de données complète
--  Importer ce fichier dans PhpMyAdmin
--  Charset: utf8mb4 | Engine: InnoDB
-- ============================================================

CREATE DATABASE IF NOT EXISTS `naja7prepa`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `naja7prepa`;

-- ------------------------------------------------------------
-- TABLE : utilisateurs
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `nom`           VARCHAR(100)    NOT NULL,
  `prenom`        VARCHAR(100)    NOT NULL,
  `email`         VARCHAR(191)    NOT NULL,
  `password_hash` VARCHAR(255)    NOT NULL,
  `role`          ENUM('etudiant','admin') NOT NULL DEFAULT 'etudiant',
  `filiere`       VARCHAR(100)    DEFAULT NULL,
  `actif`         TINYINT(1)      NOT NULL DEFAULT 1,
  `token_reset`   VARCHAR(64)     DEFAULT NULL,
  `token_expire`  DATETIME        DEFAULT NULL,
  `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_email` (`email`),
  INDEX `idx_role`  (`role`),
  INDEX `idx_actif` (`actif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLE : formations
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `formations` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug`        VARCHAR(50)  NOT NULL,
  `nom`         VARCHAR(100) NOT NULL,
  `description` TEXT         DEFAULT NULL,
  `prix`        DECIMAL(8,2) NOT NULL DEFAULT 800.00,
  `icone`       VARCHAR(10)  DEFAULT NULL,
  `actif`       TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLE : inscriptions
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `inscriptions` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`       INT UNSIGNED NOT NULL,
  `formation_id`  INT UNSIGNED NOT NULL,
  `statut`        ENUM('en_attente','validee','annulee') NOT NULL DEFAULT 'en_attente',
  `paye`          TINYINT(1)   NOT NULL DEFAULT 0,
  `montant`       DECIMAL(8,2) NOT NULL DEFAULT 800.00,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_formation` (`user_id`, `formation_id`),
  FOREIGN KEY (`user_id`)      REFERENCES `users`(`id`)      ON DELETE CASCADE,
  FOREIGN KEY (`formation_id`) REFERENCES `formations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLE : sessions (connexions actives)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sessions` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `token`      VARCHAR(64)  NOT NULL,
  `ip`         VARCHAR(45)  DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `expire_at`  DATETIME     NOT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_token` (`token`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_expire` (`expire_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TABLE : logs de sécurité
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `security_logs` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED DEFAULT NULL,
  `action`     VARCHAR(100) NOT NULL,
  `ip`         VARCHAR(45)  DEFAULT NULL,
  `detail`     TEXT         DEFAULT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_action` (`action`),
  INDEX `idx_ip`     (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- DONNÉES : Formations par défaut
-- ------------------------------------------------------------
INSERT INTO `formations` (`slug`, `nom`, `description`, `prix`, `icone`) VALUES
('bcg',          'BCG',            'Biologie, Chimie & Géologie',        800.00, '🧬'),
('informatique', 'Informatique',   'Programmation, BD & Structures',     800.00, '💻'),
('mathematiques','Mathématiques',  'Analyse, Algèbre & Probabilités',    800.00, '📐'),
('physique',     'Physique',       'Mécanique, Circuits & EM',           800.00, '⚡');

-- ------------------------------------------------------------
-- ADMIN par défaut — mot de passe : Admin@Naja7!2025
-- (bcrypt hash — à changer immédiatement)
-- ------------------------------------------------------------
INSERT INTO `users` (`nom`, `prenom`, `email`, `password_hash`, `role`) VALUES
('Admin', 'Naja7', 'admin@najahprepa.ma',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
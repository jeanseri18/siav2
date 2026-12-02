-- =============================================================================
-- SQL — formulaire Demande de dépense + comptes Julaya (2026-10-19)
-- =============================================================================
-- Equivalent de: 2026_10_19_170000_extend_demande_depense_form.php
-- =============================================================================

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- 1) Colonnes demandes_de_depenses
-- -----------------------------------------------------------------------------
SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'mois');
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `mois` varchar(20) NULL AFTER `motif`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'objet');
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `objet` varchar(255) NULL AFTER `mois`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'type_beneficiaire');
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `type_beneficiaire` varchar(30) NULL AFTER `objet`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'beneficiaire_id');
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `beneficiaire_id` bigint unsigned NULL AFTER `type_beneficiaire`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'beneficiaire_libelle');
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `beneficiaire_libelle` varchar(255) NULL AFTER `beneficiaire_id`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'beneficiaire_details');
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `beneficiaire_details` json NULL AFTER `beneficiaire_libelle`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'projet_id');
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `projet_id` bigint unsigned NULL AFTER `beneficiaire_details`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'mode_paiement');
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `mode_paiement` varchar(255) NULL AFTER `projet_id`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'moyen_reglement');
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `moyen_reglement` varchar(255) NULL AFTER `mode_paiement`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'banque_id');
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `banque_id` bigint unsigned NULL AFTER `moyen_reglement`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'compte_julaya_id');
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `compte_julaya_id` bigint unsigned NULL AFTER `banque_id`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'date_emission');
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `date_emission` timestamp NULL AFTER `compte_julaya_id`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 2) Lignes de dépense
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `demande_depense_lignes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `demande_depense_id` bigint unsigned NOT NULL,
  `numero_ligne` int unsigned NOT NULL DEFAULT 1,
  `description` varchar(255) NOT NULL,
  `unite` varchar(255) NULL DEFAULT NULL,
  `quantite` decimal(15,3) NOT NULL DEFAULT 1.000,
  `prix_unitaire_ht` decimal(15,2) NOT NULL DEFAULT 0.00,
  `montant_ht` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ddl_demande_fk` (`demande_depense_id`),
  CONSTRAINT `ddl_demande_fk` FOREIGN KEY (`demande_depense_id`) REFERENCES `demandes_de_depenses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3) Comptes Julaya + seed
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `comptes_julaya` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(255) NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `ordre` int unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `comptes_julaya_nom_unique` (`nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `comptes_julaya` (`nom`, `actif`, `ordre`, `created_at`, `updated_at`) VALUES
('Caisse Julaya', 1, 1, NOW(), NOW()),
('Projet PALMCI', 1, 2, NOW(), NOW()),
('Projet ADDOHA', 1, 3, NOW(), NOW()),
('Projet FPM', 1, 4, NOW(), NOW()),
('Projet AECI', 1, 5, NOW(), NOW()),
('Projet VENTES', 1, 6, NOW(), NOW()),
('SIEGE SIA', 1, 7, NOW(), NOW());

-- -----------------------------------------------------------------------------
-- 4) Modes de paiement attendus
-- -----------------------------------------------------------------------------
INSERT INTO `mode_paiements` (`nom`, `created_at`, `updated_at`)
SELECT v.nom, NOW(), NOW()
FROM (
  SELECT 'Espèce - CASH' AS nom UNION ALL
  SELECT 'Chèque' UNION ALL
  SELECT 'Virement' UNION ALL
  SELECT 'Traite' UNION ALL
  SELECT 'Mobile Money'
) v
WHERE NOT EXISTS (
  SELECT 1 FROM `mode_paiements` mp WHERE mp.nom = v.nom
);

-- -----------------------------------------------------------------------------
-- 5) Permissions comptes Julaya
-- -----------------------------------------------------------------------------
INSERT INTO `permissions` (`name`, `label`, `groupe`, `created_at`, `updated_at`)
SELECT v.name, v.label, 'comptes_julaya', NOW(), NOW()
FROM (
  SELECT 'comptes_julaya.index' AS name, 'Voir les comptes Julaya' AS label UNION ALL
  SELECT 'comptes_julaya.create', 'Créer un compte Julaya' UNION ALL
  SELECT 'comptes_julaya.edit', 'Modifier un compte Julaya' UNION ALL
  SELECT 'comptes_julaya.destroy', 'Supprimer un compte Julaya'
) v
WHERE NOT EXISTS (
  SELECT 1 FROM `permissions` p WHERE p.name = v.name
);

INSERT INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r
CROSS JOIN `permissions` p
WHERE r.name IN ('admin', 'dg', 'raf', 'comptable')
  AND p.name IN ('comptes_julaya.index', 'comptes_julaya.create', 'comptes_julaya.edit', 'comptes_julaya.destroy')
  AND NOT EXISTS (
    SELECT 1 FROM `permission_role` pr
    WHERE pr.role_id = r.id AND pr.permission_id = p.id
  );

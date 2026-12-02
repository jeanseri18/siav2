-- =============================================================================
-- SQL — migrations du 2026-10-15
-- =============================================================================
-- 2026_10_15_120000_create_planning_versions_and_workflow
-- 2026_10_15_120100_add_article_link_to_dc_and_ravitaillement
-- 2026_10_15_120200_create_rapports_journaliers_tables
-- =============================================================================

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- 1) 2026_10_15_120000 — planning_versions + lien sur plannings
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `planning_versions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `contrat_id` BIGINT UNSIGNED NOT NULL,
  `version` INT UNSIGNED NOT NULL DEFAULT 1,
  `statut` ENUM('brouillon', 'soumis', 'valide', 'refuse') NOT NULL DEFAULT 'brouillon',
  `source_version_id` BIGINT UNSIGNED NULL,
  `soumis_par` BIGINT UNSIGNED NULL,
  `soumis_at` TIMESTAMP NULL,
  `valide_par` BIGINT UNSIGNED NULL,
  `valide_at` TIMESTAMP NULL,
  `motif_refus` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `planning_versions_contrat_id_version_unique` (`contrat_id`, `version`),
  CONSTRAINT `planning_versions_contrat_id_foreign`
    FOREIGN KEY (`contrat_id`) REFERENCES `contrats` (`id`) ON DELETE CASCADE,
  CONSTRAINT `planning_versions_source_version_id_foreign`
    FOREIGN KEY (`source_version_id`) REFERENCES `planning_versions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'plannings'
    AND COLUMN_NAME = 'planning_version_id'
);

SET @sql := IF(
  @col_exists = 0,
  'ALTER TABLE `plannings` ADD COLUMN `planning_version_id` BIGINT UNSIGNED NULL AFTER `id_contrat`',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill : une version brouillon par contrat ayant déjà des tâches
INSERT INTO `planning_versions` (`contrat_id`, `version`, `statut`, `created_at`, `updated_at`)
SELECT DISTINCT p.`id_contrat`, 1, 'brouillon', NOW(), NOW()
FROM `plannings` p
WHERE p.`id_contrat` IS NOT NULL
  AND NOT EXISTS (
    SELECT 1 FROM `planning_versions` pv
    WHERE pv.`contrat_id` = p.`id_contrat` AND pv.`version` = 1
  );

UPDATE `plannings` p
INNER JOIN `planning_versions` pv
  ON pv.`contrat_id` = p.`id_contrat` AND pv.`version` = 1
SET p.`planning_version_id` = pv.`id`
WHERE p.`planning_version_id` IS NULL;

SET @fk_exists := (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'plannings'
    AND CONSTRAINT_NAME = 'plannings_planning_version_id_foreign'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);

SET @sql := IF(
  @fk_exists = 0,
  'ALTER TABLE `plannings` ADD CONSTRAINT `plannings_planning_version_id_foreign` FOREIGN KEY (`planning_version_id`) REFERENCES `planning_versions` (`id`) ON DELETE CASCADE',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 2) 2026_10_15_120100 — article_id / reference sur DC + lien ravitaillement
-- -----------------------------------------------------------------------------
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'debourse_chantiers'
    AND COLUMN_NAME = 'article_id'
);
SET @sql := IF(
  @col_exists = 0,
  'ALTER TABLE `debourse_chantiers` ADD COLUMN `article_id` BIGINT UNSIGNED NULL AFTER `rubrique_id`',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'debourse_chantiers'
    AND COLUMN_NAME = 'reference'
);
SET @sql := IF(
  @col_exists = 0,
  'ALTER TABLE `debourse_chantiers` ADD COLUMN `reference` VARCHAR(100) NULL AFTER `article_id`',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'lignes_demande_ravitaillement'
    AND COLUMN_NAME = 'debourse_chantier_id'
);
SET @sql := IF(
  @col_exists = 0,
  'ALTER TABLE `lignes_demande_ravitaillement` ADD COLUMN `debourse_chantier_id` BIGINT UNSIGNED NULL AFTER `article_id`',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -----------------------------------------------------------------------------
-- 3) 2026_10_15_120200 — rapports journaliers
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rapports_journaliers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `projet_id` BIGINT UNSIGNED NOT NULL,
  `date_rapport` DATE NOT NULL,
  `conducteur_travaux` VARCHAR(255) NULL,
  `chef_chantier` VARCHAR(255) NULL,
  `conditions_climatiques` JSON NULL,
  `statut` ENUM('brouillon', 'soumis', 'valide') NOT NULL DEFAULT 'brouillon',
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `rapports_journaliers_projet_id_date_rapport_index` (`projet_id`, `date_rapport`),
  CONSTRAINT `rapports_journaliers_projet_id_foreign`
    FOREIGN KEY (`projet_id`) REFERENCES `projets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rapport_journalier_reunions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rapport_journalier_id` BIGINT UNSIGNED NOT NULL,
  `type_reunion` VARCHAR(255) NULL,
  `lieu` VARCHAR(255) NULL,
  `heure_debut` TIME NULL,
  `heure_fin` TIME NULL,
  `participants` TEXT NULL,
  `commentaire` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `rapport_journalier_reunions_rapport_journalier_id_foreign`
    FOREIGN KEY (`rapport_journalier_id`) REFERENCES `rapports_journaliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rapport_journalier_receptions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rapport_journalier_id` BIGINT UNSIGNED NOT NULL,
  `contrat_id` BIGINT UNSIGNED NULL,
  `representant_mo` VARCHAR(255) NULL,
  `representant_bc` VARCHAR(255) NULL,
  `representant_sia` VARCHAR(255) NULL,
  `ouvrage` VARCHAR(255) NULL,
  `receptionne` VARCHAR(255) NULL,
  `details_reserves` TEXT NULL,
  `heure_debut` TIME NULL,
  `heure_fin` TIME NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `rapport_journalier_receptions_rapport_journalier_id_foreign`
    FOREIGN KEY (`rapport_journalier_id`) REFERENCES `rapports_journaliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rapport_journalier_arrets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rapport_journalier_id` BIGINT UNSIGNED NOT NULL,
  `contrat_id` BIGINT UNSIGNED NULL,
  `demande_par` VARCHAR(255) NULL,
  `demande_par_autre` VARCHAR(255) NULL,
  `motif` TEXT NULL,
  `caractere` VARCHAR(255) NULL,
  `heure_debut` TIME NULL,
  `condition_reprise` TEXT NULL,
  `heure_reprise` TIME NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `rapport_journalier_arrets_rapport_journalier_id_foreign`
    FOREIGN KEY (`rapport_journalier_id`) REFERENCES `rapports_journaliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rapport_journalier_incidents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `rapport_journalier_id` BIGINT UNSIGNED NOT NULL,
  `heure_exacte` TIME NULL,
  `lieu` VARCHAR(255) NULL,
  `type` VARCHAR(255) NULL,
  `personnes` TEXT NULL,
  `description` TEXT NULL,
  `nature_blessures` VARCHAR(255) NULL,
  `degats_materiels` TEXT NULL,
  `premiers_soins` TINYINT(1) NULL,
  `prise_en_charge_medicale` TINYINT(1) NULL,
  `lieu_prise_en_charge` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `rapport_journalier_incidents_rapport_journalier_id_foreign`
    FOREIGN KEY (`rapport_journalier_id`) REFERENCES `rapports_journaliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Marquer les migrations comme exécutées (si table migrations présente)
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_10_15_120000_create_planning_versions_and_workflow', COALESCE((SELECT MAX(batch) FROM `migrations`), 0) + 1
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_10_15_120000_create_planning_versions_and_workflow');

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_10_15_120100_add_article_link_to_dc_and_ravitaillement', COALESCE((SELECT MAX(batch) FROM `migrations`), 0) + 1
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_10_15_120100_add_article_link_to_dc_and_ravitaillement');

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_10_15_120200_create_rapports_journaliers_tables', COALESCE((SELECT MAX(batch) FROM `migrations`), 0) + 1
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_10_15_120200_create_rapports_journaliers_tables');

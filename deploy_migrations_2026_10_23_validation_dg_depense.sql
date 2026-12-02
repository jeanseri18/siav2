-- Validation DG des demandes de dépenses (après l'approbation RAF)
SET NAMES utf8mb4;

SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'statut_dg'
);
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `statut_dg` varchar(20) NOT NULL DEFAULT ''en_attente'' AFTER `statut_raf`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'valide_dg_par_id'
);
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `valide_dg_par_id` bigint unsigned NULL AFTER `raf_id`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'date_approbation_dg'
);
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `date_approbation_dg` timestamp NULL AFTER `date_approbation_raf`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses' AND COLUMN_NAME = 'commentaire_dg'
);
SET @sql := IF(@col = 0, 'ALTER TABLE `demandes_de_depenses` ADD COLUMN `commentaire_dg` text NULL AFTER `commentaire_raf`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demandes_de_depenses'
      AND CONSTRAINT_NAME = 'demandes_de_depenses_valide_dg_par_id_foreign' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @sql := IF(@fk = 0, 'ALTER TABLE `demandes_de_depenses` ADD CONSTRAINT `demandes_de_depenses_valide_dg_par_id_foreign` FOREIGN KEY (`valide_dg_par_id`) REFERENCES `users` (`id`) ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

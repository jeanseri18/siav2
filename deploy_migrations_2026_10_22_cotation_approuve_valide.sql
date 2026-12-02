-- Approbateur (RAF) et validateur (DG / admin) des demandes de cotation
SET NAMES utf8mb4;

SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demande_cotations' AND COLUMN_NAME = 'approuve_par_id'
);
SET @sql := IF(@col = 0, 'ALTER TABLE `demande_cotations` ADD COLUMN `approuve_par_id` bigint unsigned NULL AFTER `statut`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demande_cotations' AND COLUMN_NAME = 'approuve_le'
);
SET @sql := IF(@col = 0, 'ALTER TABLE `demande_cotations` ADD COLUMN `approuve_le` timestamp NULL AFTER `approuve_par_id`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demande_cotations' AND COLUMN_NAME = 'valide_par_id'
);
SET @sql := IF(@col = 0, 'ALTER TABLE `demande_cotations` ADD COLUMN `valide_par_id` bigint unsigned NULL AFTER `approuve_le`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demande_cotations' AND COLUMN_NAME = 'valide_le'
);
SET @sql := IF(@col = 0, 'ALTER TABLE `demande_cotations` ADD COLUMN `valide_le` timestamp NULL AFTER `valide_par_id`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demande_cotations'
      AND CONSTRAINT_NAME = 'demande_cotations_approuve_par_id_foreign' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @sql := IF(@fk = 0, 'ALTER TABLE `demande_cotations` ADD CONSTRAINT `demande_cotations_approuve_par_id_foreign` FOREIGN KEY (`approuve_par_id`) REFERENCES `users` (`id`) ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'demande_cotations'
      AND CONSTRAINT_NAME = 'demande_cotations_valide_par_id_foreign' AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @sql := IF(@fk = 0, 'ALTER TABLE `demande_cotations` ADD CONSTRAINT `demande_cotations_valide_par_id_foreign` FOREIGN KEY (`valide_par_id`) REFERENCES `users` (`id`) ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

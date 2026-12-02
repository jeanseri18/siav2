-- Responsable hiérarchique sur la fiche employé
SET NAMES utf8mb4;

SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'responsable_hierarchique_id'
);
SET @sql := IF(
    @col = 0,
    'ALTER TABLE `users` ADD COLUMN `responsable_hierarchique_id` bigint unsigned NULL AFTER `poste`',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND CONSTRAINT_NAME = 'users_responsable_hierarchique_id_foreign'
      AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @sql := IF(
    @fk = 0,
    'ALTER TABLE `users` ADD CONSTRAINT `users_responsable_hierarchique_id_foreign` FOREIGN KEY (`responsable_hierarchique_id`) REFERENCES `users` (`id`) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

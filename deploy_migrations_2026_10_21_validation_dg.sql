-- Validation DG des bons de commande (passage à Terminé)
SET NAMES utf8mb4;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bon_commandes' AND COLUMN_NAME = 'validee_dg_at');
SET @sql := IF(@col = 0, 'ALTER TABLE `bon_commandes` ADD COLUMN `validee_dg_at` timestamp NULL AFTER `statut`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bon_commandes' AND COLUMN_NAME = 'validee_dg_par');
SET @sql := IF(@col = 0, 'ALTER TABLE `bon_commandes` ADD COLUMN `validee_dg_par` bigint unsigned NULL AFTER `validee_dg_at`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

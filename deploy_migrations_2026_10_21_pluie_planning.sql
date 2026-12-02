-- Heures de pluie (rapport journalier) + lien tâche planning / prestation
SET NAMES utf8mb4;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'rapports_journaliers' AND COLUMN_NAME = 'pluie_heure_debut');
SET @sql := IF(@col = 0, 'ALTER TABLE `rapports_journaliers` ADD COLUMN `pluie_heure_debut` time NULL AFTER `conditions_climatiques`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'rapports_journaliers' AND COLUMN_NAME = 'pluie_heure_fin');
SET @sql := IF(@col = 0, 'ALTER TABLE `rapports_journaliers` ADD COLUMN `pluie_heure_fin` time NULL AFTER `pluie_heure_debut`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'plannings' AND COLUMN_NAME = 'prestation_id');
SET @sql := IF(@col = 0, 'ALTER TABLE `plannings` ADD COLUMN `prestation_id` bigint unsigned NULL AFTER `nom_tache_planning`', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

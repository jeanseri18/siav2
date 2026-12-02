-- =============================================================================
-- SQL — suivi des tâches (commentaires + effectifs + fin effective)
-- =============================================================================
-- 2026_10_16_120000_create_tache_commentaires_table
-- 2026_10_16_140000_add_effectif_and_fin_effective_to_taches
-- =============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `tache_commentaires` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tache_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `commentaire` TEXT NOT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `tache_commentaires_tache_id_created_at_index` (`tache_id`, `created_at`),
  CONSTRAINT `tache_commentaires_tache_id_foreign`
    FOREIGN KEY (`tache_id`) REFERENCES `taches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'taches' AND COLUMN_NAME = 'nbre_ouvriers'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `taches` ADD COLUMN `nbre_ouvriers` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `nbre_de_jr_realise`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'taches' AND COLUMN_NAME = 'nbre_aides'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `taches` ADD COLUMN `nbre_aides` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `nbre_ouvriers`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'taches' AND COLUMN_NAME = 'date_fin_effective'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `taches` ADD COLUMN `date_fin_effective` DATE NULL AFTER `date_fin`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Recalcul inclusif des jours prévisionnels
UPDATE `taches`
SET `nbre_jr_previsionnelle` = DATEDIFF(`date_fin`, `date_debut`) + 1
WHERE `date_debut` IS NOT NULL AND `date_fin` IS NOT NULL
  AND DATEDIFF(`date_fin`, `date_debut`) >= 0;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_10_16_120000_create_tache_commentaires_table', COALESCE((SELECT MAX(batch) FROM `migrations`), 0) + 1
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_10_16_120000_create_tache_commentaires_table');

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_10_16_140000_add_effectif_and_fin_effective_to_taches', COALESCE((SELECT MAX(batch) FROM `migrations`), 0) + 1
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_10_16_140000_add_effectif_and_fin_effective_to_taches');

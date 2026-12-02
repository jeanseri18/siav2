-- =============================================================================
-- SQL — 2026_10_16_160000_create_jours_feries_table
-- =============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `jours_feries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `date` DATE NOT NULL,
  `libelle` VARCHAR(255) NOT NULL,
  `annee` SMALLINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jours_feries_date_unique` (`date`),
  KEY `jours_feries_annee_index` (`annee`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_10_16_160000_create_jours_feries_table', COALESCE((SELECT MAX(batch) FROM `migrations`), 0) + 1
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_10_16_160000_create_jours_feries_table');

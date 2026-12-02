-- =============================================================================
-- SQL — 2026_10_16_120000_create_tache_commentaires_table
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

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_10_16_120000_create_tache_commentaires_table', COALESCE((SELECT MAX(batch) FROM `migrations`), 0) + 1
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_10_16_120000_create_tache_commentaires_table');

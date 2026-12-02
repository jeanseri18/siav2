-- =============================================================================
-- SQL — migrations du 2026-09-16
-- =============================================================================
-- 2026_09_16_120000_seed_categories_edit_permissions
-- 2026_09_16_140000_add_raison_sociale_to_config_global
-- =============================================================================

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- 1) 2026_09_16_120000 — permissions Modifier / Mettre à jour catégories
-- -----------------------------------------------------------------------------
INSERT INTO `permissions` (`name`, `label`, `groupe`, `created_at`, `updated_at`)
SELECT 'categories.edit', 'Categories › Edit', 'categories', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'categories.edit');

INSERT INTO `permissions` (`name`, `label`, `groupe`, `created_at`, `updated_at`)
SELECT 'categories.update', 'Categories › Update', 'categories', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'categories.update');

INSERT IGNORE INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r
JOIN `permissions` p ON p.name = 'categories.edit'
WHERE r.name IN ('raf', 'rt', 'dg', 'charge_des_achats', 'admin');

INSERT IGNORE INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r
JOIN `permissions` p ON p.name = 'categories.update'
WHERE r.name IN ('raf', 'rt', 'dg', 'charge_des_achats', 'admin');

-- -----------------------------------------------------------------------------
-- 2) 2026_09_16_140000 — colonne raison_sociale + seed SIA
-- -----------------------------------------------------------------------------
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'config_global'
    AND COLUMN_NAME = 'raison_sociale'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `config_global` ADD COLUMN `raison_sociale` varchar(255) NULL AFTER `nom_entreprise`',
  'SELECT ''raison_sociale déjà présent'' AS info'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE `config_global`
SET `raison_sociale` = 'SOCIETE D''INGENIERIE EN AFRIQUE'
WHERE (`raison_sociale` IS NULL OR `raison_sociale` = '')
  AND (
    `nom_entreprise` LIKE '%SIA%'
    OR `nom_entreprise` LIKE '%Ingenierie%'
    OR `nom_entreprise` LIKE '%Ingénierie%'
  );

-- -----------------------------------------------------------------------------
-- Marquer comme exécutées dans Laravel
-- -----------------------------------------------------------------------------
SET @mig_batch := (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT v.migration, @mig_batch
FROM (
  SELECT '2026_09_16_120000_seed_categories_edit_permissions' AS migration
  UNION ALL SELECT '2026_09_16_140000_add_raison_sociale_to_config_global'
) AS v
WHERE NOT EXISTS (
  SELECT 1 FROM `migrations` m WHERE m.migration = v.migration
);

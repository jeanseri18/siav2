-- Lignes prestation hors stock : DAP + BC + réceptions (article_id nullable + designation)
-- Idempotent

SET @db := DATABASE();

-- —— lignes_demande_approvisionnement ——
SET @has_des_dap := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'lignes_demande_approvisionnement' AND COLUMN_NAME = 'designation'
);
SET @sql := IF(@has_des_dap = 0,
  'ALTER TABLE `lignes_demande_approvisionnement` ADD COLUMN `designation` VARCHAR(500) NULL DEFAULT NULL AFTER `article_id`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk_dap := (
  SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'lignes_demande_approvisionnement' AND COLUMN_NAME = 'article_id'
    AND REFERENCED_TABLE_NAME IS NOT NULL
  LIMIT 1
);
SET @sql := IF(@fk_dap IS NOT NULL,
  CONCAT('ALTER TABLE `lignes_demande_approvisionnement` DROP FOREIGN KEY `', @fk_dap, '`'),
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

ALTER TABLE `lignes_demande_approvisionnement`
  MODIFY COLUMN `article_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL;

SET @fk_dap2 := (
  SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'lignes_demande_approvisionnement' AND COLUMN_NAME = 'article_id'
    AND REFERENCED_TABLE_NAME IS NOT NULL
  LIMIT 1
);
SET @sql := IF(@fk_dap2 IS NULL,
  'ALTER TABLE `lignes_demande_approvisionnement` ADD CONSTRAINT `lignes_dap_article_id_foreign` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE SET NULL',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- —— lignes_bon_commande + ligne_receptions (suite) ——

-- —— lignes_bon_commande.designation ——
SET @has_des := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'lignes_bon_commande' AND COLUMN_NAME = 'designation'
);
SET @sql := IF(@has_des = 0,
  'ALTER TABLE `lignes_bon_commande` ADD COLUMN `designation` VARCHAR(500) NULL DEFAULT NULL AFTER `article_id`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- —— Drop FK article_id sur lignes_bon_commande si présente ——
SET @fk_bc := (
  SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'lignes_bon_commande' AND COLUMN_NAME = 'article_id'
    AND REFERENCED_TABLE_NAME IS NOT NULL
  LIMIT 1
);
SET @sql := IF(@fk_bc IS NOT NULL,
  CONCAT('ALTER TABLE `lignes_bon_commande` DROP FOREIGN KEY `', @fk_bc, '`'),
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

ALTER TABLE `lignes_bon_commande`
  MODIFY COLUMN `article_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL;

-- Recréer FK nullOnDelete si absente
SET @fk_bc2 := (
  SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'lignes_bon_commande' AND COLUMN_NAME = 'article_id'
    AND REFERENCED_TABLE_NAME IS NOT NULL
  LIMIT 1
);
SET @sql := IF(@fk_bc2 IS NULL,
  'ALTER TABLE `lignes_bon_commande` ADD CONSTRAINT `lignes_bon_commande_article_id_foreign` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE SET NULL',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- —— ligne_receptions.article_id nullable ——
SET @fk_lr := (
  SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ligne_receptions' AND COLUMN_NAME = 'article_id'
    AND REFERENCED_TABLE_NAME IS NOT NULL
  LIMIT 1
);
SET @sql := IF(@fk_lr IS NOT NULL,
  CONCAT('ALTER TABLE `ligne_receptions` DROP FOREIGN KEY `', @fk_lr, '`'),
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

ALTER TABLE `ligne_receptions`
  MODIFY COLUMN `article_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL;

SET @fk_lr2 := (
  SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ligne_receptions' AND COLUMN_NAME = 'article_id'
    AND REFERENCED_TABLE_NAME IS NOT NULL
  LIMIT 1
);
SET @sql := IF(@fk_lr2 IS NULL,
  'ALTER TABLE `ligne_receptions` ADD CONSTRAINT `ligne_receptions_article_id_foreign` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE SET NULL',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

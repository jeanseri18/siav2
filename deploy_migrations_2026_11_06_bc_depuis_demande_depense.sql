-- Lien bon de commande ← demande de dépense (bénéficiaire fournisseur)
-- Idempotent

SET @db := DATABASE();

SET @has_col := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'bon_commandes' AND COLUMN_NAME = 'demande_depense_id'
);
SET @sql := IF(@has_col = 0,
  'ALTER TABLE `bon_commandes` ADD COLUMN `demande_depense_id` BIGINT(20) UNSIGNED NULL DEFAULT NULL AFTER `demande_cotation_id`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_fk := (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'bon_commandes'
    AND CONSTRAINT_NAME = 'bon_commandes_demande_depense_id_foreign'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @sql := IF(@has_fk = 0,
  'ALTER TABLE `bon_commandes` ADD CONSTRAINT `bon_commandes_demande_depense_id_foreign` FOREIGN KEY (`demande_depense_id`) REFERENCES `demandes_de_depenses` (`id`) ON DELETE SET NULL',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

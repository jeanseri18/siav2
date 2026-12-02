-- Cotation mixte : deux fournisseurs retenus (matériaux / transport) et portée du bon de commande
-- Idempotent

SET @db := DATABASE();

SET @has_art := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'fournisseurs_demande_cotation' AND COLUMN_NAME = 'retenu_articles'
);
SET @sql := IF(@has_art = 0,
  'ALTER TABLE `fournisseurs_demande_cotation` ADD COLUMN `retenu_articles` TINYINT(1) NOT NULL DEFAULT 0 AFTER `retenu`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_pre := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'fournisseurs_demande_cotation' AND COLUMN_NAME = 'retenu_prestations'
);
SET @sql := IF(@has_pre = 0,
  'ALTER TABLE `fournisseurs_demande_cotation` ADD COLUMN `retenu_prestations` TINYINT(1) NOT NULL DEFAULT 0 AFTER `retenu_articles`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_portee := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'bon_commandes' AND COLUMN_NAME = 'portee_lignes'
);
SET @sql := IF(@has_portee = 0,
  'ALTER TABLE `bon_commandes` ADD COLUMN `portee_lignes` VARCHAR(20) NOT NULL DEFAULT ''complet'' AFTER `demande_cotation_id`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Fournisseur déjà retenu sur une cotation d'articles seulement
UPDATE `fournisseurs_demande_cotation` f
SET f.retenu_articles = 1, f.retenu_prestations = 0
WHERE f.retenu = 1
  AND EXISTS (
    SELECT 1 FROM `lignes_demande_cotation` l
    WHERE l.demande_cotation_id = f.demande_cotation_id AND l.article_id IS NOT NULL
  )
  AND NOT EXISTS (
    SELECT 1 FROM `lignes_demande_cotation` l
    WHERE l.demande_cotation_id = f.demande_cotation_id
      AND l.article_id IS NULL
      AND l.designation IS NOT NULL
      AND TRIM(l.designation) <> ''
  );

-- Fournisseur déjà retenu sur une cotation de prestations seulement
UPDATE `fournisseurs_demande_cotation` f
SET f.retenu_articles = 0, f.retenu_prestations = 1
WHERE f.retenu = 1
  AND EXISTS (
    SELECT 1 FROM `lignes_demande_cotation` l
    WHERE l.demande_cotation_id = f.demande_cotation_id
      AND l.article_id IS NULL
      AND l.designation IS NOT NULL
      AND TRIM(l.designation) <> ''
  )
  AND NOT EXISTS (
    SELECT 1 FROM `lignes_demande_cotation` l
    WHERE l.demande_cotation_id = f.demande_cotation_id AND l.article_id IS NOT NULL
  );

-- Cotation mixte (ou sans ligne) déjà retenue : les deux rôles, pour ne pas bloquer le bon existant
UPDATE `fournisseurs_demande_cotation`
SET retenu_articles = 1, retenu_prestations = 1
WHERE retenu = 1 AND retenu_articles = 0 AND retenu_prestations = 0;

UPDATE `bon_commandes` SET portee_lignes = 'complet' WHERE portee_lignes IS NULL OR portee_lignes = '';

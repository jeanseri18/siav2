-- Rapport journalier : consommations matériaux structurées (JSON)
-- À exécuter sur la production. Ne pas relancer si la colonne existe déjà.

SET @db := DATABASE();

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE rapport_journalier_travaux ADD COLUMN consommations_json JSON NULL AFTER materiaux_commentaire',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db
      AND TABLE_NAME = 'rapport_journalier_travaux'
      AND COLUMN_NAME = 'consommations_json'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

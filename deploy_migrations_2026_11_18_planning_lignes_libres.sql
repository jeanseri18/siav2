-- Lignes de planning libres, rattachées à une catégorie et à une rubrique.
-- À exécuter sur la production. Ne pas relancer si les colonnes existent déjà.

SET @db := DATABASE();

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE plannings ADD COLUMN id_categorie BIGINT UNSIGNED NULL AFTER id_souscategorie, ADD INDEX plannings_id_categorie_index (id_categorie)',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'plannings' AND COLUMN_NAME = 'id_categorie'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE plannings ADD COLUMN ordre INT UNSIGNED NOT NULL DEFAULT 0 AFTER id_categorie',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'plannings' AND COLUMN_NAME = 'ordre'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE plannings ADD COLUMN id_rubrique BIGINT UNSIGNED NULL, ADD INDEX plannings_id_rubrique_index (id_rubrique)',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'plannings' AND COLUMN_NAME = 'id_rubrique'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

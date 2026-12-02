-- Décompte artisan : choix explicite d'appliquer ou non la TVA 18 % (par décompte).
-- À exécuter sur la production. Ne pas relancer si la colonne existe déjà.

SET @db := DATABASE();

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE decomptes ADD COLUMN appliquer_tva TINYINT(1) NULL DEFAULT NULL AFTER pourcentage',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'decomptes' AND COLUMN_NAME = 'appliquer_tva'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

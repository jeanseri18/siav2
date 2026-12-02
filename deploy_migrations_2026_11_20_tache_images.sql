-- Tâches : jusqu'à 3 photos d'évidence (image, image_2, image_3)
-- À exécuter sur la production. Ne pas relancer si les colonnes existent déjà.

SET @db := DATABASE();

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE taches ADD COLUMN image_2 VARCHAR(255) NULL AFTER image',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'taches' AND COLUMN_NAME = 'image_2'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE taches ADD COLUMN image_3 VARCHAR(255) NULL AFTER image_2',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'taches' AND COLUMN_NAME = 'image_3'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

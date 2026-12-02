-- Prestation : terminaison + reversement retenue de garantie
-- À exécuter sur la production. Ne pas relancer si les colonnes existent déjà.

SET @db := DATABASE();

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE prestation ADD COLUMN retenue_reversee_at TIMESTAMP NULL AFTER retenue_garantie',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'prestation' AND COLUMN_NAME = 'retenue_reversee_at'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE prestation ADD COLUMN montant_retenue_reversee DECIMAL(15,2) NULL AFTER retenue_reversee_at',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'prestation' AND COLUMN_NAME = 'montant_retenue_reversee'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

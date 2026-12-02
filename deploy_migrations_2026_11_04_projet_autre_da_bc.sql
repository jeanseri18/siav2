-- Hors projet / Autre sur DA et BC (BC possible depuis une DA sans projet).
-- Idempotent.

SET @db := DATABASE();

SET @exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'demande_achats' AND COLUMN_NAME = 'projet_autre'
);
SET @sql := IF(@exists = 0,
    'ALTER TABLE demande_achats ADD COLUMN projet_autre VARCHAR(255) NULL DEFAULT NULL AFTER projet_id',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'bon_commandes' AND COLUMN_NAME = 'projet_autre'
);
SET @sql := IF(@exists = 0,
    'ALTER TABLE bon_commandes ADD COLUMN projet_autre VARCHAR(255) NULL DEFAULT NULL AFTER projet_id',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

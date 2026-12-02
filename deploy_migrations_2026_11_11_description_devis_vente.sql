-- Description du devis, reprise sur le document de vente.
-- À exécuter une seule fois en production.

SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'devis' AND COLUMN_NAME = 'description'
);
SET @sql := IF(@col = 0, 'ALTER TABLE devis ADD COLUMN description TEXT NULL AFTER nom_client', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventes' AND COLUMN_NAME = 'description'
);
SET @sql := IF(@col = 0, 'ALTER TABLE ventes ADD COLUMN description TEXT NULL AFTER nom_client', 'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

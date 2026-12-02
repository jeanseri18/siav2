-- Versement artisan : mode de paiement, moyen de règlement, lien demande de dépense,
-- et indicateur TVA 18 % sur l'artisan.
-- À exécuter sur la production. Ne pas relancer si les colonnes existent déjà.

SET @db := DATABASE();

SET @sql := (
    SELECT IF(COUNT(*) = 0, 'ALTER TABLE decomptes ADD COLUMN mode_paiement VARCHAR(100) NULL', 'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'decomptes' AND COLUMN_NAME = 'mode_paiement'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(COUNT(*) = 0, 'ALTER TABLE decomptes ADD COLUMN moyen_reglement VARCHAR(100) NULL', 'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'decomptes' AND COLUMN_NAME = 'moyen_reglement'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(COUNT(*) = 0, 'ALTER TABLE decomptes ADD COLUMN banque_id BIGINT UNSIGNED NULL', 'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'decomptes' AND COLUMN_NAME = 'banque_id'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(COUNT(*) = 0, 'ALTER TABLE decomptes ADD COLUMN compte_julaya_id BIGINT UNSIGNED NULL', 'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'decomptes' AND COLUMN_NAME = 'compte_julaya_id'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(COUNT(*) = 0, 'ALTER TABLE decomptes ADD COLUMN demande_depense_id BIGINT UNSIGNED NULL', 'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'decomptes' AND COLUMN_NAME = 'demande_depense_id'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(COUNT(*) = 0, 'ALTER TABLE artisan ADD COLUMN assujetti_tva TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'artisan' AND COLUMN_NAME = 'assujetti_tva'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Avance de démarrage artisan/prestataire + remboursements sur décomptes
-- À exécuter sur la production. Ne pas relancer si les colonnes existent déjà.

SET @db := DATABASE();

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE prestation ADD COLUMN montant_avance_demarrage DECIMAL(15,2) NULL AFTER montant_retenue_reversee',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'prestation' AND COLUMN_NAME = 'montant_avance_demarrage'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE prestation ADD COLUMN date_avance_demarrage TIMESTAMP NULL AFTER montant_avance_demarrage',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'prestation' AND COLUMN_NAME = 'date_avance_demarrage'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE decomptes ADD COLUMN remboursement_avance DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER montant',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'decomptes' AND COLUMN_NAME = 'remboursement_avance'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

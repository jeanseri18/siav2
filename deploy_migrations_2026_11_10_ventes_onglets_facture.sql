-- Ventes : statut Refusée + numéro de facture de vente (FV...)
-- À exécuter une seule fois sur la base de production.

ALTER TABLE ventes
    MODIFY statut ENUM('En attente', 'Payée', 'Annulée', 'Refusée') NOT NULL DEFAULT 'En attente';

SET @col_num := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventes' AND COLUMN_NAME = 'facture_numero'
);
SET @sql_num := IF(@col_num = 0,
    'ALTER TABLE ventes ADD COLUMN facture_numero VARCHAR(32) NULL UNIQUE AFTER statut',
    'SELECT 1');
PREPARE stmt FROM @sql_num;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @col_date := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventes' AND COLUMN_NAME = 'facture_emise_at'
);
SET @sql_date := IF(@col_date = 0,
    'ALTER TABLE ventes ADD COLUMN facture_emise_at TIMESTAMP NULL AFTER facture_numero',
    'SELECT 1');
PREPARE stmt FROM @sql_date;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

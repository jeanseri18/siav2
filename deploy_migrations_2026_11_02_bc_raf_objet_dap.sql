-- Approbation RAF sur les bons de commande + objet de la demande d'approvisionnement
-- Idempotent (vérifie information_schema avant ALTER).

SET @db := DATABASE();

-- bon_commandes.approuvee_raf_at
SET @exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'bon_commandes' AND COLUMN_NAME = 'approuvee_raf_at'
);
SET @sql := IF(@exists = 0,
    'ALTER TABLE bon_commandes ADD COLUMN approuvee_raf_at TIMESTAMP NULL DEFAULT NULL AFTER statut',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- bon_commandes.approuvee_raf_par
SET @exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'bon_commandes' AND COLUMN_NAME = 'approuvee_raf_par'
);
SET @sql := IF(@exists = 0,
    'ALTER TABLE bon_commandes ADD COLUMN approuvee_raf_par BIGINT UNSIGNED NULL DEFAULT NULL AFTER approuvee_raf_at',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- demande_approvisionnements.objet_demande
SET @exists := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'demande_approvisionnements' AND COLUMN_NAME = 'objet_demande'
);
SET @sql := IF(@exists = 0,
    'ALTER TABLE demande_approvisionnements ADD COLUMN objet_demande VARCHAR(500) NULL DEFAULT NULL AFTER date_reception',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

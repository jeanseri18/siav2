-- DAP : quantités demandées / approuvées en décimal (ex. 2.3 T)
-- À exécuter sur la production. Idempotent si déjà en DECIMAL.

SET @db := DATABASE();

SET @type_dem := (
    SELECT DATA_TYPE
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db
      AND TABLE_NAME = 'lignes_demande_approvisionnement'
      AND COLUMN_NAME = 'quantite_demandee'
    LIMIT 1
);

SET @sql := IF(
    @type_dem IS NOT NULL AND @type_dem <> 'decimal',
    'ALTER TABLE `lignes_demande_approvisionnement` MODIFY `quantite_demandee` DECIMAL(15,3) NOT NULL',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @type_app := (
    SELECT DATA_TYPE
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db
      AND TABLE_NAME = 'lignes_demande_approvisionnement'
      AND COLUMN_NAME = 'quantite_approuvee'
    LIMIT 1
);

SET @sql := IF(
    @type_app IS NOT NULL AND @type_app <> 'decimal',
    'ALTER TABLE `lignes_demande_approvisionnement` MODIFY `quantite_approuvee` DECIMAL(15,3) NULL',
    'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

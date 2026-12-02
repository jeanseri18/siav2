-- Ravitaillement : statut "receptionnee" après confirmation chef chantier
-- À exécuter sur la production. Idempotent si la valeur enum existe déjà.

SET @db := DATABASE();

SET @has_receptionnee := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db
      AND TABLE_NAME = 'demandes_ravitaillement'
      AND COLUMN_NAME = 'statut'
      AND COLUMN_TYPE LIKE '%receptionnee%'
);

SET @sql := IF(
    @has_receptionnee = 0,
    'ALTER TABLE `demandes_ravitaillement` MODIFY `statut` ENUM(''en_attente'',''approuvee'',''rejetee'',''en_cours'',''livree'',''receptionnee'') NOT NULL DEFAULT ''en_attente''',
    'SELECT 1'
);

PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

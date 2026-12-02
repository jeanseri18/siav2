-- Désignation libre lorsqu'une demande de dépense n'est pas imputée à un projet
SET NAMES utf8mb4;

SET @col := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'demandes_de_depenses'
      AND COLUMN_NAME = 'projet_autre'
);
SET @sql := IF(
    @col = 0,
    'ALTER TABLE `demandes_de_depenses` ADD COLUMN `projet_autre` varchar(255) NULL AFTER `projet_id`',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

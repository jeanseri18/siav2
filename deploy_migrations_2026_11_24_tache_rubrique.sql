-- Tâches : rattachement Catégorie / Sous-catégorie / Rubrique + nature des travaux
-- À exécuter sur la production. Ne pas relancer si les colonnes existent déjà.

SET @db := DATABASE();

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE taches ADD COLUMN categorie_id BIGINT UNSIGNED NULL AFTER description',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'taches' AND COLUMN_NAME = 'categorie_id'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE taches ADD COLUMN categorie_libelle VARCHAR(255) NULL AFTER categorie_id',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'taches' AND COLUMN_NAME = 'categorie_libelle'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE taches ADD COLUMN sous_categorie_id BIGINT UNSIGNED NULL AFTER categorie_libelle',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'taches' AND COLUMN_NAME = 'sous_categorie_id'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE taches ADD COLUMN sous_categorie_libelle VARCHAR(255) NULL AFTER sous_categorie_id',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'taches' AND COLUMN_NAME = 'sous_categorie_libelle'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE taches ADD COLUMN rubrique_id BIGINT UNSIGNED NULL AFTER sous_categorie_libelle',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'taches' AND COLUMN_NAME = 'rubrique_id'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE taches ADD COLUMN rubrique_libelle VARCHAR(255) NULL AFTER rubrique_id',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'taches' AND COLUMN_NAME = 'rubrique_libelle'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE taches ADD COLUMN nature_travaux TEXT NULL AFTER rubrique_libelle',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'taches' AND COLUMN_NAME = 'nature_travaux'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Compléter le branding SIA (bon de commande PDF) sur Hostinger / MariaDB
-- Exécuter dans phpMyAdmin

-- 1) Colonne raison sociale (ignorer l'erreur si elle existe déjà)
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'config_global'
    AND COLUMN_NAME = 'raison_sociale'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `config_global` ADD COLUMN `raison_sociale` varchar(255) NULL AFTER `nom_entreprise`',
  'SELECT ''raison_sociale déjà présent'' AS info'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2) Remplir raison sociale + coordonnées manquantes pour les configs SIA
UPDATE `config_global`
SET
  `raison_sociale` = COALESCE(NULLIF(`raison_sociale`, ''), 'SOCIETE D''INGENIERIE EN AFRIQUE'),
  `nom_entreprise` = COALESCE(NULLIF(`nom_entreprise`, ''), 'SIA-Sarl'),
  `localisation` = COALESCE(NULLIF(`localisation`, ''), 'Bingerville, cité colombe 1, Ilot 20, Lot 134'),
  `adresse_postale` = COALESCE(NULLIF(`adresse_postale`, ''), '18 BP 682 Abidjan 18'),
  `tel1` = COALESCE(NULLIF(`tel1`, ''), '27 22 26 07 79'),
  `email` = COALESCE(NULLIF(`email`, ''), 'infos@sia-sarl.com'),
  `horaires_ouverture` = COALESCE(NULLIF(`horaires_ouverture`, ''), '8:00 - 17:00, tous les jours du lundi au vendredi'),
  `logo` = COALESCE(NULLIF(`logo`, ''), 'images/sia-logo.png')
WHERE `nom_entreprise` LIKE '%SIA%'
   OR `nom_entreprise` LIKE '%Ingenierie%'
   OR `nom_entreprise` LIKE '%Ingénierie%'
   OR `nom_entreprise` IS NULL
   OR `nom_entreprise` = '';

-- 3) Marquer la migration Laravel
SET @mig_batch := (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`);
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_09_16_140000_add_raison_sociale_to_config_global', @mig_batch
WHERE NOT EXISTS (
  SELECT 1 FROM `migrations` WHERE `migration` = '2026_09_16_140000_add_raison_sociale_to_config_global'
);

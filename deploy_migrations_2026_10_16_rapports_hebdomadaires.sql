-- =============================================================================
-- SQL — rapports hebdomadaires + permissions
-- 2026_10_16_180000_create_rapports_hebdomadaires_table
-- =============================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `rapports_hebdomadaires` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `projet_id` BIGINT UNSIGNED NOT NULL,
  `date_generation` DATE NOT NULL,
  `genere_par` BIGINT UNSIGNED NULL,
  `date_debut` DATE NOT NULL,
  `date_fin` DATE NOT NULL,
  `conducteur_travaux` VARCHAR(255) NULL,
  `date_soumission` TIMESTAMP NULL,
  `date_approbation` TIMESTAMP NULL,
  `approuve_par` BIGINT UNSIGNED NULL,
  `date_diffusion` TIMESTAMP NULL,
  `statut` ENUM('en_cours','soumis','approuve','diffuse') NOT NULL DEFAULT 'en_cours',
  `commentaire` TEXT NULL,
  `contenu` LONGTEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `rapports_hebdomadaires_projet_id_statut_index` (`projet_id`, `statut`),
  KEY `rapports_hebdomadaires_date_debut_date_fin_index` (`date_debut`, `date_fin`),
  CONSTRAINT `rapports_hebdomadaires_projet_id_foreign`
    FOREIGN KEY (`projet_id`) REFERENCES `projets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permissions
INSERT INTO `permissions` (`name`, `label`, `groupe`, `created_at`, `updated_at`)
SELECT 'rapports.index', 'Rapports › Voir la liste', 'rapports', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'rapports.index');

INSERT INTO `permissions` (`name`, `label`, `groupe`, `created_at`, `updated_at`)
SELECT v.name, v.label, v.groupe, NOW(), NOW()
FROM (
  SELECT 'rapports-hebdomadaires.index' AS name, 'Rapports hebdomadaires › Voir la liste' AS label, 'rapports-hebdomadaires' AS groupe
  UNION ALL SELECT 'rapports-hebdomadaires.generer', 'Rapports hebdomadaires › Générer', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.show', 'Rapports hebdomadaires › Voir le détail', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.edit', 'Rapports hebdomadaires › Modifier', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.update', 'Rapports hebdomadaires › Mettre à jour', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.commenter', 'Rapports hebdomadaires › Commenter', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.soumettre', 'Rapports hebdomadaires › Soumettre', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.approuver', 'Rapports hebdomadaires › Approuver', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.diffuser', 'Rapports hebdomadaires › Diffuser', 'rapports-hebdomadaires'
  UNION ALL SELECT 'rapports-hebdomadaires.destroy', 'Rapports hebdomadaires › Supprimer', 'rapports-hebdomadaires'
) v
WHERE NOT EXISTS (SELECT 1 FROM `permissions` p WHERE p.name = v.name);

-- Attacher aux rôles
INSERT IGNORE INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r
JOIN `permissions` p ON p.name IN (
  'rapports.index',
  'rapports-hebdomadaires.index','rapports-hebdomadaires.generer','rapports-hebdomadaires.show',
  'rapports-hebdomadaires.edit','rapports-hebdomadaires.update','rapports-hebdomadaires.commenter',
  'rapports-hebdomadaires.soumettre','rapports-hebdomadaires.diffuser','rapports-hebdomadaires.destroy'
)
WHERE r.name IN ('chef_chantier','conducteur_travaux','admin');

INSERT IGNORE INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r
JOIN `permissions` p ON p.name IN (
  'rapports.index','rapports-hebdomadaires.index','rapports-hebdomadaires.show',
  'rapports-hebdomadaires.commenter','rapports-hebdomadaires.approuver'
)
WHERE r.name IN ('rt','admin');

INSERT IGNORE INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r
JOIN `permissions` p ON p.name IN (
  'rapports.index','rapports-hebdomadaires.index','rapports-hebdomadaires.show'
)
WHERE r.name IN ('dg','gestion_projets','admin');

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_10_16_180000_create_rapports_hebdomadaires_table', COALESCE((SELECT MAX(batch) FROM `migrations`), 0) + 1
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_10_16_180000_create_rapports_hebdomadaires_table');

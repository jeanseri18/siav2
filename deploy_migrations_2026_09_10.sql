-- =============================================================================
-- SQL — migrations du 2026-09-10 uniquement
-- =============================================================================
-- 2026_09_10_100000_increase_bpu_decimal_precision_to_6
-- 2026_09_10_120000_add_budget_statut_and_revisions
-- 2026_09_10_120100_seed_budget_revision_permissions
-- 2026_09_10_140000_create_bpu_contrat_workflows_table
-- 2026_09_10_140100_seed_bpu_workflow_permissions
-- 2026_09_10_150000_increase_dqe_lignes_decimal_precision_to_6
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- 1) BPU : précision 6 décimales
-- -----------------------------------------------------------------------------
ALTER TABLE `bpus` MODIFY `qte` DECIMAL(18,6) NOT NULL DEFAULT 0;
ALTER TABLE `bpus` MODIFY `materiaux` DECIMAL(18,6) NOT NULL DEFAULT 0;
ALTER TABLE `bpus` MODIFY `main_oeuvre` DECIMAL(18,6) NOT NULL DEFAULT 0;
ALTER TABLE `bpus` MODIFY `materiel` DECIMAL(18,6) NOT NULL DEFAULT 0;
ALTER TABLE `bpus` MODIFY `debourse_sec` DECIMAL(18,6) NULL DEFAULT NULL;
ALTER TABLE `bpus` MODIFY `frais_chantier` DECIMAL(18,6) NOT NULL DEFAULT 0;
ALTER TABLE `bpus` MODIFY `frais_general` DECIMAL(18,6) NOT NULL DEFAULT 0;
ALTER TABLE `bpus` MODIFY `marge_nette` DECIMAL(18,6) NOT NULL DEFAULT 0;
ALTER TABLE `bpus` MODIFY `pu_ht` DECIMAL(18,6) NOT NULL DEFAULT 0;
ALTER TABLE `bpus` MODIFY `pu_ttc` DECIMAL(18,6) NOT NULL DEFAULT 0;
ALTER TABLE `bpus` MODIFY `taux_mo` DECIMAL(12,6) NOT NULL DEFAULT 0;
ALTER TABLE `bpus` MODIFY `taux_mat` DECIMAL(12,6) NOT NULL DEFAULT 0;
ALTER TABLE `bpus` MODIFY `taux_fc` DECIMAL(12,6) NOT NULL DEFAULT 0;
ALTER TABLE `bpus` MODIFY `taux_fg` DECIMAL(12,6) NOT NULL DEFAULT 0;
ALTER TABLE `bpus` MODIFY `taux_benefice` DECIMAL(12,6) NOT NULL DEFAULT 0;

-- -----------------------------------------------------------------------------
-- 2) Budget : statut + table révisions
-- -----------------------------------------------------------------------------
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'bu_budget_excels'
    AND COLUMN_NAME = 'statut'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `bu_budget_excels`
     ADD COLUMN `statut` varchar(20) NOT NULL DEFAULT ''en_cours'' AFTER `annee`,
     ADD COLUMN `valide_at` timestamp NULL DEFAULT NULL AFTER `statut`,
     ADD COLUMN `valide_par` bigint unsigned NULL DEFAULT NULL AFTER `valide_at`,
     ADD CONSTRAINT `bu_budget_excels_valide_par_foreign`
       FOREIGN KEY (`valide_par`) REFERENCES `users` (`id`) ON DELETE SET NULL',
  'SELECT ''bu_budget_excels.statut déjà présent'' AS info'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE `bu_budget_excels`
SET `statut` = 'en_cours'
WHERE `statut` IS NULL OR `statut` = '';

CREATE TABLE IF NOT EXISTS `bu_budget_revisions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `bu_budget_excel_id` bigint unsigned NOT NULL,
  `annee` smallint unsigned NOT NULL,
  `statut` varchar(20) NOT NULL DEFAULT 'demande',
  `motif` text NULL,
  `commentaire_decision` text NULL,
  `demande_par` bigint unsigned NOT NULL,
  `decide_par` bigint unsigned NULL DEFAULT NULL,
  `demande_at` timestamp NULL DEFAULT NULL,
  `decide_at` timestamp NULL DEFAULT NULL,
  `applique_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bu_budget_revisions_bu_budget_excel_id_statut_index` (`bu_budget_excel_id`, `statut`),
  KEY `bu_budget_revisions_demande_par_foreign` (`demande_par`),
  KEY `bu_budget_revisions_decide_par_foreign` (`decide_par`),
  CONSTRAINT `bu_budget_revisions_bu_budget_excel_id_foreign`
    FOREIGN KEY (`bu_budget_excel_id`) REFERENCES `bu_budget_excels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bu_budget_revisions_demande_par_foreign`
    FOREIGN KEY (`demande_par`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bu_budget_revisions_decide_par_foreign`
    FOREIGN KEY (`decide_par`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3) Permissions révision budget
-- -----------------------------------------------------------------------------
INSERT INTO `permissions` (`name`, `label`, `groupe`, `created_at`, `updated_at`)
SELECT 'bu-budget.valider', 'Bu Budget › Valider', 'bu-budget', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'bu-budget.valider');

INSERT INTO `permissions` (`name`, `label`, `groupe`, `created_at`, `updated_at`)
SELECT 'bu-budget.revision.demander', 'Bu Budget › Revision › Demander', 'bu-budget', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'bu-budget.revision.demander');

INSERT INTO `permissions` (`name`, `label`, `groupe`, `created_at`, `updated_at`)
SELECT 'bu-budget.revision.decider', 'Bu Budget › Revision › Decider', 'bu-budget', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'bu-budget.revision.decider');

INSERT INTO `permissions` (`name`, `label`, `groupe`, `created_at`, `updated_at`)
SELECT 'bu-budget.revision.cloturer', 'Bu Budget › Revision › Cloturer', 'bu-budget', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'bu-budget.revision.cloturer');

INSERT IGNORE INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r
JOIN `permissions` p ON p.name = 'bu-budget.valider'
WHERE r.name IN ('dg', 'admin');

INSERT IGNORE INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r
JOIN `permissions` p ON p.name = 'bu-budget.revision.demander'
WHERE r.name IN ('raf', 'admin');

INSERT IGNORE INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r
JOIN `permissions` p ON p.name = 'bu-budget.revision.decider'
WHERE r.name IN ('dg', 'admin');

INSERT IGNORE INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r
JOIN `permissions` p ON p.name = 'bu-budget.revision.cloturer'
WHERE r.name IN ('raf', 'dg', 'admin');

-- -----------------------------------------------------------------------------
-- 4) Workflow BPU contrat
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bpu_contrat_workflows` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `contrat_id` bigint unsigned NOT NULL,
  `statut` varchar(30) NOT NULL DEFAULT 'en_saisie',
  `enregistre_par` bigint unsigned NULL DEFAULT NULL,
  `enregistre_at` timestamp NULL DEFAULT NULL,
  `approuve_par` bigint unsigned NULL DEFAULT NULL,
  `approuve_at` timestamp NULL DEFAULT NULL,
  `valide_par` bigint unsigned NULL DEFAULT NULL,
  `valide_at` timestamp NULL DEFAULT NULL,
  `deverrouille_par` bigint unsigned NULL DEFAULT NULL,
  `deverrouille_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bpu_contrat_workflows_contrat_id_unique` (`contrat_id`),
  KEY `bpu_contrat_workflows_enregistre_par_foreign` (`enregistre_par`),
  KEY `bpu_contrat_workflows_approuve_par_foreign` (`approuve_par`),
  KEY `bpu_contrat_workflows_valide_par_foreign` (`valide_par`),
  KEY `bpu_contrat_workflows_deverrouille_par_foreign` (`deverrouille_par`),
  CONSTRAINT `bpu_contrat_workflows_contrat_id_foreign`
    FOREIGN KEY (`contrat_id`) REFERENCES `contrats` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bpu_contrat_workflows_enregistre_par_foreign`
    FOREIGN KEY (`enregistre_par`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bpu_contrat_workflows_approuve_par_foreign`
    FOREIGN KEY (`approuve_par`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bpu_contrat_workflows_valide_par_foreign`
    FOREIGN KEY (`valide_par`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bpu_contrat_workflows_deverrouille_par_foreign`
    FOREIGN KEY (`deverrouille_par`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5) Permissions workflow BPU
-- -----------------------------------------------------------------------------
INSERT INTO `permissions` (`name`, `label`, `groupe`, `created_at`, `updated_at`)
SELECT 'bpu.workflow.enregistrer', 'Bpu › Workflow › Enregistrer', 'bpu', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'bpu.workflow.enregistrer');

INSERT INTO `permissions` (`name`, `label`, `groupe`, `created_at`, `updated_at`)
SELECT 'bpu.workflow.approuver', 'Bpu › Workflow › Approuver', 'bpu', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'bpu.workflow.approuver');

INSERT INTO `permissions` (`name`, `label`, `groupe`, `created_at`, `updated_at`)
SELECT 'bpu.workflow.valider', 'Bpu › Workflow › Valider', 'bpu', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'bpu.workflow.valider');

INSERT INTO `permissions` (`name`, `label`, `groupe`, `created_at`, `updated_at`)
SELECT 'bpu.workflow.deverrouiller', 'Bpu › Workflow › Deverrouiller', 'bpu', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `name` = 'bpu.workflow.deverrouiller');

INSERT IGNORE INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r
JOIN `permissions` p ON p.name = 'bpu.workflow.enregistrer'
WHERE r.name IN ('rt', 'admin');

INSERT IGNORE INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r
JOIN `permissions` p ON p.name = 'bpu.workflow.approuver'
WHERE r.name IN ('raf', 'admin');

INSERT IGNORE INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r
JOIN `permissions` p ON p.name = 'bpu.workflow.valider'
WHERE r.name IN ('dg', 'admin');

INSERT IGNORE INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id FROM `roles` r
JOIN `permissions` p ON p.name = 'bpu.workflow.deverrouiller'
WHERE r.name IN ('dg', 'admin');

-- -----------------------------------------------------------------------------
-- 6) DQE lignes : précision 6 décimales
-- -----------------------------------------------------------------------------
ALTER TABLE `dqe_lignes` MODIFY `quantite` DECIMAL(18,6) NOT NULL DEFAULT 0;
ALTER TABLE `dqe_lignes` MODIFY `pu_ht` DECIMAL(18,6) NOT NULL DEFAULT 0;
ALTER TABLE `dqe_lignes` MODIFY `montant_ht` DECIMAL(18,6) NOT NULL DEFAULT 0;
ALTER TABLE `dqe_lignes` MODIFY `materiaux` DECIMAL(18,6) NULL DEFAULT 0;
ALTER TABLE `dqe_lignes` MODIFY `mo` DECIMAL(18,6) NULL DEFAULT 0;
ALTER TABLE `dqe_lignes` MODIFY `materiel` DECIMAL(18,6) NULL DEFAULT 0;
ALTER TABLE `dqe_lignes` MODIFY `frais_chantier` DECIMAL(18,6) NULL DEFAULT 0;
ALTER TABLE `dqe_lignes` MODIFY `frais_generaux` DECIMAL(18,6) NULL DEFAULT 0;
ALTER TABLE `dqe_lignes` MODIFY `benefice` DECIMAL(18,6) NULL DEFAULT 0;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- Marquer comme exécutées dans Laravel
-- -----------------------------------------------------------------------------
SET @mig_batch := (SELECT COALESCE(MAX(batch), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT v.migration, @mig_batch
FROM (
  SELECT '2026_09_10_100000_increase_bpu_decimal_precision_to_6' AS migration
  UNION ALL SELECT '2026_09_10_120000_add_budget_statut_and_revisions'
  UNION ALL SELECT '2026_09_10_120100_seed_budget_revision_permissions'
  UNION ALL SELECT '2026_09_10_140000_create_bpu_contrat_workflows_table'
  UNION ALL SELECT '2026_09_10_140100_seed_bpu_workflow_permissions'
  UNION ALL SELECT '2026_09_10_150000_increase_dqe_lignes_decimal_precision_to_6'
) AS v
WHERE NOT EXISTS (
  SELECT 1 FROM `migrations` m WHERE m.migration = v.migration
);

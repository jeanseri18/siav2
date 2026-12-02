-- Workflow rapport journalier : approbation / validation

ALTER TABLE `rapports_journaliers`
  MODIFY `statut` ENUM('brouillon','soumis','approuve','valide') NOT NULL DEFAULT 'brouillon';

-- Colonnes (ignorer l'erreur si déjà présentes)
ALTER TABLE `rapports_journaliers` ADD COLUMN `approuve_par` BIGINT UNSIGNED NULL AFTER `created_by`;
ALTER TABLE `rapports_journaliers` ADD COLUMN `valide_par` BIGINT UNSIGNED NULL AFTER `approuve_par`;
ALTER TABLE `rapports_journaliers` ADD COLUMN `date_soumission` TIMESTAMP NULL DEFAULT NULL AFTER `valide_par`;
ALTER TABLE `rapports_journaliers` ADD COLUMN `date_approbation` TIMESTAMP NULL DEFAULT NULL AFTER `date_soumission`;
ALTER TABLE `rapports_journaliers` ADD COLUMN `date_validation` TIMESTAMP NULL DEFAULT NULL AFTER `date_approbation`;

INSERT IGNORE INTO `migrations` (`migration`, `batch`)
SELECT '2026_10_19_140000_add_rj_workflow_approbation', COALESCE(MAX(`batch`), 0) + 1
FROM `migrations`;

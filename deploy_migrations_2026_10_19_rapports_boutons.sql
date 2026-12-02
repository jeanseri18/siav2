-- =============================================================================
-- SQL — rétablir droits création RJ / génération RH (2026-10-19)
-- =============================================================================

SET NAMES utf8mb4;

INSERT INTO `permissions` (`name`, `label`, `groupe`, `created_at`, `updated_at`)
SELECT v.name, v.label, v.groupe, NOW(), NOW()
FROM (
  SELECT 'rapports-journaliers.create' AS name, 'Créer un rapport journalier' AS label, 'rapports-journaliers' AS groupe UNION ALL
  SELECT 'rapports-journaliers.store', 'Enregistrer un rapport journalier', 'rapports-journaliers' UNION ALL
  SELECT 'rapports-journaliers.edit', 'Modifier un rapport journalier', 'rapports-journaliers' UNION ALL
  SELECT 'rapports-journaliers.update', 'Mettre à jour un rapport journalier', 'rapports-journaliers' UNION ALL
  SELECT 'rapports-hebdomadaires.generer', 'Générer un rapport hebdomadaire', 'rapports-hebdomadaires' UNION ALL
  SELECT 'rapports-hebdomadaires.soumettre', 'Soumettre un rapport hebdomadaire', 'rapports-hebdomadaires' UNION ALL
  SELECT 'rapports-hebdomadaires.approuver', 'Approuver un rapport hebdomadaire', 'rapports-hebdomadaires' UNION ALL
  SELECT 'rapports-hebdomadaires.diffuser', 'Diffuser un rapport hebdomadaire', 'rapports-hebdomadaires' UNION ALL
  SELECT 'rapports-hebdomadaires.index', 'Voir les rapports hebdomadaires', 'rapports-hebdomadaires' UNION ALL
  SELECT 'rapports-hebdomadaires.show', 'Voir un rapport hebdomadaire', 'rapports-hebdomadaires' UNION ALL
  SELECT 'rapports-hebdomadaires.edit', 'Modifier un rapport hebdomadaire', 'rapports-hebdomadaires' UNION ALL
  SELECT 'rapports-hebdomadaires.update', 'Mettre à jour un rapport hebdomadaire', 'rapports-hebdomadaires' UNION ALL
  SELECT 'rapports-hebdomadaires.destroy', 'Supprimer un rapport hebdomadaire', 'rapports-hebdomadaires' UNION ALL
  SELECT 'rapports-hebdomadaires.commenter', 'Commenter un rapport hebdomadaire', 'rapports-hebdomadaires'
) v
WHERE NOT EXISTS (SELECT 1 FROM `permissions` p WHERE p.name = v.name);

INSERT INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r
CROSS JOIN `permissions` p
WHERE r.name IN ('admin', 'dg')
  AND p.name IN (
    'rapports-journaliers.create', 'rapports-journaliers.store',
    'rapports-journaliers.edit', 'rapports-journaliers.update',
    'rapports-hebdomadaires.generer', 'rapports-hebdomadaires.soumettre',
    'rapports-hebdomadaires.approuver', 'rapports-hebdomadaires.diffuser',
    'rapports-hebdomadaires.index', 'rapports-hebdomadaires.show',
    'rapports-hebdomadaires.edit', 'rapports-hebdomadaires.update',
    'rapports-hebdomadaires.destroy', 'rapports-hebdomadaires.commenter'
  )
  AND NOT EXISTS (
    SELECT 1 FROM `permission_role` pr
    WHERE pr.role_id = r.id AND pr.permission_id = p.id
  );

INSERT INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r
CROSS JOIN `permissions` p
WHERE r.name IN ('chef_chantier', 'conducteur_travaux')
  AND p.name IN (
    'rapports-journaliers.create', 'rapports-journaliers.store',
    'rapports-journaliers.edit', 'rapports-journaliers.update',
    'rapports-hebdomadaires.generer', 'rapports-hebdomadaires.soumettre',
    'rapports-hebdomadaires.diffuser', 'rapports-hebdomadaires.index',
    'rapports-hebdomadaires.show', 'rapports-hebdomadaires.edit',
    'rapports-hebdomadaires.update', 'rapports-hebdomadaires.destroy',
    'rapports-hebdomadaires.commenter'
  )
  AND NOT EXISTS (
    SELECT 1 FROM `permission_role` pr
    WHERE pr.role_id = r.id AND pr.permission_id = p.id
  );

INSERT INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r
CROSS JOIN `permissions` p
WHERE r.name = 'rt'
  AND p.name IN (
    'rapports-journaliers.create', 'rapports-journaliers.store',
    'rapports-journaliers.edit', 'rapports-journaliers.update',
    'rapports-hebdomadaires.generer', 'rapports-hebdomadaires.approuver',
    'rapports-hebdomadaires.index', 'rapports-hebdomadaires.show',
    'rapports-hebdomadaires.commenter'
  )
  AND NOT EXISTS (
    SELECT 1 FROM `permission_role` pr
    WHERE pr.role_id = r.id AND pr.permission_id = p.id
  );

INSERT INTO `permission_role` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r
CROSS JOIN `permissions` p
WHERE r.name = 'gestion_projets'
  AND p.name IN (
    'rapports-journaliers.create', 'rapports-journaliers.store',
    'rapports-hebdomadaires.generer', 'rapports-hebdomadaires.index',
    'rapports-hebdomadaires.show'
  )
  AND NOT EXISTS (
    SELECT 1 FROM `permission_role` pr
    WHERE pr.role_id = r.id AND pr.permission_id = p.id
  );

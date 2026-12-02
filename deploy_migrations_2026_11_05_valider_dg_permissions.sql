-- Permissions Valider (DG) / confirm pour BC, DA, DAP, DC
-- Idempotent (information_schema + NOT EXISTS)

SET @db := DATABASE();

-- 1) Créer les permissions manquantes
INSERT INTO `permissions` (`name`, `label`, `groupe`, `created_at`, `updated_at`)
SELECT v.name, v.label, v.groupe, NOW(), NOW()
FROM (
  SELECT 'bon-commandes.valider-dg' AS name, 'Bons de commande › Valider (DG)' AS label, 'bon-commandes' AS groupe
  UNION ALL SELECT 'demande-achats.valider-dg', 'Demandes d''achat › Valider (DG)', 'demande-achats'
  UNION ALL SELECT 'demande-approvisionnements.valider-dg', 'Demandes d''approvisionnement › Valider (DG)', 'demande-approvisionnements'
  UNION ALL SELECT 'demande-cotations.valider-dg', 'Demandes de cotation › Valider (DG)', 'demande-cotations'
  UNION ALL SELECT 'bon-commandes.confirm', 'Bons de commande › Confirmer / Approuver (RAF)', 'bon-commandes'
  UNION ALL SELECT 'demande-achats.approuver', 'Demandes d''achat › Approuver', 'demande-achats'
  UNION ALL SELECT 'demande-approvisionnements.approuver', 'Demandes d''approvisionnement › Approuver', 'demande-approvisionnements'
  UNION ALL SELECT 'demande-cotations.terminate', 'Demandes de cotation › Approuver', 'demande-cotations'
) AS v
WHERE NOT EXISTS (SELECT 1 FROM `permissions` p WHERE p.name = v.name);

-- 2) Accorder au DG
SET @role_dg := (SELECT id FROM `roles` WHERE `name` = 'dg' LIMIT 1);

INSERT INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.id, @role_dg
FROM `permissions` p
WHERE @role_dg IS NOT NULL
  AND p.name IN (
    'bon-commandes.confirm',
    'bon-commandes.valider-dg',
    'demande-achats.approuver',
    'demande-achats.valider-dg',
    'demande-approvisionnements.approuver',
    'demande-approvisionnements.valider-dg',
    'demande-cotations.terminate',
    'demande-cotations.valider-dg'
  )
  AND NOT EXISTS (
    SELECT 1 FROM `permission_role` pr
    WHERE pr.permission_id = p.id AND pr.role_id = @role_dg
  );

-- 3) Accorder au RAF les droits d'approbation (pas Valider DG)
SET @role_raf := (SELECT id FROM `roles` WHERE `name` = 'raf' LIMIT 1);

INSERT INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.id, @role_raf
FROM `permissions` p
WHERE @role_raf IS NOT NULL
  AND p.name IN (
    'bon-commandes.confirm',
    'demande-achats.approuver',
    'demande-approvisionnements.approuver',
    'demande-cotations.terminate'
  )
  AND NOT EXISTS (
    SELECT 1 FROM `permission_role` pr
    WHERE pr.permission_id = p.id AND pr.role_id = @role_raf
  );

-- 4) Accorder à admin si le rôle existe
SET @role_admin := (SELECT id FROM `roles` WHERE `name` = 'admin' LIMIT 1);

INSERT INTO `permission_role` (`permission_id`, `role_id`)
SELECT p.id, @role_admin
FROM `permissions` p
WHERE @role_admin IS NOT NULL
  AND p.name IN (
    'bon-commandes.confirm',
    'bon-commandes.valider-dg',
    'demande-achats.approuver',
    'demande-achats.valider-dg',
    'demande-approvisionnements.approuver',
    'demande-approvisionnements.valider-dg',
    'demande-cotations.terminate',
    'demande-cotations.valider-dg'
  )
  AND NOT EXISTS (
    SELECT 1 FROM `permission_role` pr
    WHERE pr.permission_id = p.id AND pr.role_id = @role_admin
  );

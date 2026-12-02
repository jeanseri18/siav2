-- Permissions d'affichage menus / cards (ui.*) + rattachement fluide.
-- Idempotent. À exécuter en prod après déploiement du code.

SET @db := DATABASE();

-- Création des permissions ui.* manquantes (liste indicative ; le sync Laravel complète le reste).
INSERT INTO permissions (name, label, groupe, created_at, updated_at)
SELECT v.name, v.label, 'ui', NOW(), NOW()
FROM (
    SELECT 'ui.menu.dashboard' AS name, 'Affichage › Menu › Tableau de bord' AS label UNION ALL
    SELECT 'ui.menu.bu', 'Affichage › Menu › Business Units' UNION ALL
    SELECT 'ui.menu.projets', 'Affichage › Menu › Projets' UNION ALL
    SELECT 'ui.menu.stock', 'Affichage › Menu › Stock' UNION ALL
    SELECT 'ui.menu.tresorerie', 'Affichage › Menu › Comptabilité' UNION ALL
    SELECT 'ui.menu.ventes', 'Affichage › Menu › Vente' UNION ALL
    SELECT 'ui.menu.utilitaire', 'Affichage › Menu › Utilitaire' UNION ALL
    SELECT 'ui.menu.acces', 'Affichage › Menu › Accès' UNION ALL
    SELECT 'ui.card.stock.articles', 'Affichage › Card › Stock › Articles' UNION ALL
    SELECT 'ui.card.stock.demande_achats', 'Affichage › Card › Stock › Demandes d''achat' UNION ALL
    SELECT 'ui.card.stock.demande_cotations', 'Affichage › Card › Stock › Demandes de cotation' UNION ALL
    SELECT 'ui.card.stock.bon_commandes', 'Affichage › Card › Stock › Bons de commande' UNION ALL
    SELECT 'ui.card.stock.receptions', 'Affichage › Card › Stock › Réceptions' UNION ALL
    SELECT 'ui.card.stock.fournisseurs', 'Affichage › Card › Stock › Fournisseurs' UNION ALL
    SELECT 'ui.card.stock.demande_approvisionnements', 'Affichage › Card › Stock › Demandes d''approvisionnement'
) AS v
WHERE NOT EXISTS (
    SELECT 1 FROM permissions p WHERE p.name = v.name
);

-- Droits métier manquants souvent nécessaires au chargé des achats (sans full access).
INSERT INTO permissions (name, label, groupe, created_at, updated_at)
SELECT v.name, v.label, v.groupe, NOW(), NOW()
FROM (
    SELECT 'demande-achats.index' AS name, 'Demandes d''achat › Voir la liste' AS label, 'demande-achats' AS groupe UNION ALL
    SELECT 'demande-achats.store', 'Demandes d''achat › Enregistrer', 'demande-achats' UNION ALL
    SELECT 'demande-achats.update', 'Demandes d''achat › Mettre à jour', 'demande-achats' UNION ALL
    SELECT 'demande-approvisionnements.index', 'Demandes d''approvisionnement › Voir la liste', 'demande-approvisionnements' UNION ALL
    SELECT 'demande-cotations.index', 'Demandes de cotation › Voir la liste', 'demande-cotations' UNION ALL
    SELECT 'demande-cotations.create', 'Demandes de cotation › Créer', 'demande-cotations' UNION ALL
    SELECT 'demande-cotations.edit', 'Demandes de cotation › Modifier', 'demande-cotations' UNION ALL
    SELECT 'bon-commandes.index', 'Bons de commande › Voir la liste', 'bon-commandes' UNION ALL
    SELECT 'receptions.index', 'Réceptions › Voir la liste', 'receptions'
) AS v
WHERE NOT EXISTS (
    SELECT 1 FROM permissions p WHERE p.name = v.name
);

-- Rattacher au rôle charge_des_achats (et alias acheteur) les droits ci-dessus s'ils manquent.
SET @role_cda := (SELECT id FROM roles WHERE name = 'charge_des_achats' LIMIT 1);
SET @role_acheteur := (SELECT id FROM roles WHERE name = 'acheteur' LIMIT 1);

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_cda, p.id
FROM permissions p
WHERE @role_cda IS NOT NULL
  AND (
    p.name LIKE 'ui.menu.stock'
    OR p.name LIKE 'ui.card.stock.%'
    OR p.name IN (
        'demande-achats.index', 'demande-achats.store', 'demande-achats.update',
        'demande-approvisionnements.index',
        'demande-cotations.index', 'demande-cotations.create', 'demande-cotations.edit',
        'bon-commandes.index', 'receptions.index'
    )
);

INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_acheteur, p.id
FROM permissions p
WHERE @role_acheteur IS NOT NULL
  AND (
    p.name LIKE 'ui.menu.stock'
    OR p.name LIKE 'ui.card.stock.%'
    OR p.name IN (
        'demande-achats.index', 'demande-achats.store', 'demande-achats.update',
        'demande-approvisionnements.index',
        'demande-cotations.index', 'demande-cotations.create', 'demande-cotations.edit',
        'bon-commandes.index', 'receptions.index'
    )
);

-- Admin : toutes les permissions ui.*
SET @role_admin := (SELECT id FROM roles WHERE name = 'admin' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_admin, p.id
FROM permissions p
WHERE @role_admin IS NOT NULL AND p.name LIKE 'ui.%';

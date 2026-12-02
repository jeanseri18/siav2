-- Correctif PROD : vues / menus / cards vides après mise en ligne des portes ui.*.
--
-- Cause : les permissions ui.menu.* / ui.card.* n'avaient pas été créées ou
-- rattachées aux rôles (seuls les écrans Blade filtrent via peutVoirUi).
--
-- Ce script :
--   1) crée toutes les permissions ui.* manquantes
--   2) les rattache à chaque rôle qui a déjà un droit métier de repli
--   3) donne toutes les ui.* à admin
--   4) copie les ui.* vers les alias (acheteur, caissier, magasinier, …)
--
-- Idempotent. Ne retire aucun droit existant.
--
-- Si après exécution certains rôles restent vides : leurs droits MÉTIER
-- manquent aussi en base. Dans ce cas (SSH / artisan) :
--   php artisan tinker --execute="\\App\\Support\\PermissionCatalog::sync();"
-- (recolle aussi les droits Config/roles/*.php manquants)

SET @db := DATABASE();

-- 1) Créer les permissions ui.* manquantes
INSERT INTO permissions (name, label, groupe, created_at, updated_at)
SELECT v.name, v.label, 'ui', NOW(), NOW()
FROM (
    SELECT 'ui.menu.dashboard' AS name, 'Affichage › Menu › Tableau de bord' AS label
    UNION ALL SELECT 'ui.menu.bu', 'Affichage › Menu › BU'
    UNION ALL SELECT 'ui.menu.projets', 'Affichage › Menu › Projets'
    UNION ALL SELECT 'ui.menu.stock', 'Affichage › Menu › Stock'
    UNION ALL SELECT 'ui.menu.tresorerie', 'Affichage › Menu › Trésorerie'
    UNION ALL SELECT 'ui.menu.ventes', 'Affichage › Menu › Ventes'
    UNION ALL SELECT 'ui.menu.utilitaire', 'Affichage › Menu › Utilitaire'
    UNION ALL SELECT 'ui.menu.acces', 'Affichage › Menu › Accès'
    UNION ALL SELECT 'ui.card.stock.articles', 'Affichage › Card › Stock › Articles'
    UNION ALL SELECT 'ui.card.stock.articles_create', 'Affichage › Card › Stock › Créer article'
    UNION ALL SELECT 'ui.card.stock.demande_approvisionnements', 'Affichage › Card › Stock › Demandes d''approvisionnement'
    UNION ALL SELECT 'ui.card.stock.demande_achats', 'Affichage › Card › Stock › Demandes d''achat'
    UNION ALL SELECT 'ui.card.stock.demande_cotations', 'Affichage › Card › Stock › Demandes de cotation'
    UNION ALL SELECT 'ui.card.stock.bon_commandes', 'Affichage › Card › Stock › Bons de commande'
    UNION ALL SELECT 'ui.card.stock.receptions', 'Affichage › Card › Stock › Réceptions'
    UNION ALL SELECT 'ui.card.stock.fournisseurs', 'Affichage › Card › Stock › Fournisseurs'
    UNION ALL SELECT 'ui.card.tresorerie.caisse', 'Affichage › Card › Trésorerie › Caisse'
    UNION ALL SELECT 'ui.card.tresorerie.banque', 'Affichage › Card › Trésorerie › Banque'
    UNION ALL SELECT 'ui.card.tresorerie.budget', 'Affichage › Card › Trésorerie › Budget'
    UNION ALL SELECT 'ui.card.tresorerie.depenses', 'Affichage › Card › Trésorerie › Demandes de dépenses'
    UNION ALL SELECT 'ui.card.banque.comptes', 'Affichage › Card › Banque › Comptes'
    UNION ALL SELECT 'ui.card.banque.mouvements', 'Affichage › Card › Banque › Mouvements'
    UNION ALL SELECT 'ui.card.banque.rapprochement', 'Affichage › Card › Banque › Rapprochement'
    UNION ALL SELECT 'ui.card.banque.soldes', 'Affichage › Card › Banque › Soldes'
    UNION ALL SELECT 'ui.card.banque.julaya', 'Affichage › Card › Banque › Julaya'
    UNION ALL SELECT 'ui.card.caisse.brouillard', 'Affichage › Card › Caisse › Brouillard'
    UNION ALL SELECT 'ui.card.caisse.demande_liste', 'Affichage › Card › Caisse › Liste demandes'
    UNION ALL SELECT 'ui.card.caisse.saisir', 'Affichage › Card › Caisse › Saisir dépense'
    UNION ALL SELECT 'ui.card.caisse.approvisionner', 'Affichage › Card › Caisse › Approvisionnements'
    UNION ALL SELECT 'ui.card.caisse.demander', 'Affichage › Card › Caisse › Demander dépense'
    UNION ALL SELECT 'ui.card.caisse.approuver', 'Affichage › Card › Caisse › Approuver demandes'
    UNION ALL SELECT 'ui.card.bu.liste', 'Affichage › Card › BU › Liste'
    UNION ALL SELECT 'ui.card.bu.create', 'Affichage › Card › BU › Créer'
    UNION ALL SELECT 'ui.card.projets.liste', 'Affichage › Card › Projets › Liste'
    UNION ALL SELECT 'ui.card.projets.create', 'Affichage › Card › Projets › Créer'
    UNION ALL SELECT 'ui.card.projets.contrats', 'Affichage › Card › Projets › Contrats'
    UNION ALL SELECT 'ui.card.projets.contrats_create', 'Affichage › Card › Projets › Créer contrat'
    UNION ALL SELECT 'ui.card.ventes.liste', 'Affichage › Card › Ventes › Liste'
    UNION ALL SELECT 'ui.card.ventes.create', 'Affichage › Card › Ventes › Créer'
    UNION ALL SELECT 'ui.card.ventes.rapport', 'Affichage › Card › Ventes › Rapport'
    UNION ALL SELECT 'ui.card.ventes.clients', 'Affichage › Card › Ventes › Clients'
    UNION ALL SELECT 'ui.card.acces.users', 'Affichage › Card › Accès › Utilisateurs'
    UNION ALL SELECT 'ui.card.acces.users_create', 'Affichage › Card › Accès › Créer utilisateur'
    UNION ALL SELECT 'ui.card.acces.roles', 'Affichage › Card › Accès › Rôles'
    UNION ALL SELECT 'ui.card.utilitaire.liste', 'Affichage › Card › Utilitaire › Liste'
    UNION ALL SELECT 'ui.card.utilitaire.config', 'Affichage › Card › Utilitaire › Configuration'
) AS v
WHERE NOT EXISTS (SELECT 1 FROM permissions p WHERE p.name = v.name);

-- 2) Admin : toutes les ui.*
SET @role_admin := (SELECT id FROM roles WHERE name = 'admin' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_admin, p.id FROM permissions p
WHERE @role_admin IS NOT NULL AND p.name LIKE 'ui.%';

-- 3) Pour chaque ui.*, rattacher aux rôles ayant un fallback métier

-- ui.menu.dashboard
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('statistiques.index'))
WHERE p_ui.name = 'ui.menu.dashboard';

-- ui.menu.bu
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('bu.index', 'bu.show'))
WHERE p_ui.name = 'ui.menu.bu';

-- ui.menu.projets
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('projets.index', 'projets.show'))
WHERE p_ui.name = 'ui.menu.projets';

-- ui.menu.stock
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('articles.index', 'stock.show', 'stock.index', 'demande-approvisionnements.show', 'demande-approvisionnements.index', 'demande-achats.show', 'demande-achats.index', 'demande-cotations.show', 'demande-cotations.index', 'demande-cotasion.show', 'bon-commandes.show', 'bon-commandes.index', 'receptions.show', 'receptions.index', 'fournisseurs.show', 'fournisseurs.index'))
WHERE p_ui.name = 'ui.menu.stock';

-- ui.menu.tresorerie
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('module.budget.show', 'caisse.brouillard', 'caisse.demandeDepense', 'caisse.demande-liste', 'banques.show', 'banques.index'))
WHERE p_ui.name = 'ui.menu.tresorerie';

-- ui.menu.ventes
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('ventes.show', 'ventes.index', 'clients.index'))
WHERE p_ui.name = 'ui.menu.ventes';

-- ui.menu.utilitaire
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('config-global.index', 'references.index', 'pays.index', 'bu.index'))
WHERE p_ui.name = 'ui.menu.utilitaire';

-- ui.menu.acces
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('users.index', 'users.show', 'roles.index', 'permissions.index'))
WHERE p_ui.name = 'ui.menu.acces';

-- ui.card.stock.articles
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('stock.show', 'stock.index', 'articles.index'))
WHERE p_ui.name = 'ui.card.stock.articles';

-- ui.card.stock.articles_create
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('articles.create', 'articles.store'))
WHERE p_ui.name = 'ui.card.stock.articles_create';

-- ui.card.stock.demande_approvisionnements
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('demande-approvisionnements.show', 'demande-approvisionnements.index', 'demande-approvisionnements.create'))
WHERE p_ui.name = 'ui.card.stock.demande_approvisionnements';

-- ui.card.stock.demande_achats
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('demande-achats.show', 'demande-achats.index', 'demande-achats.create'))
WHERE p_ui.name = 'ui.card.stock.demande_achats';

-- ui.card.stock.demande_cotations
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('demande-cotations.show', 'demande-cotations.index', 'demande-cotations.create', 'demande-cotasion.show', 'demande-cotasion.create'))
WHERE p_ui.name = 'ui.card.stock.demande_cotations';

-- ui.card.stock.bon_commandes
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('bon-commandes.show', 'bon-commandes.index', 'bon-commandes.create', 'commande-bon.create'))
WHERE p_ui.name = 'ui.card.stock.bon_commandes';

-- ui.card.stock.receptions
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('receptions.show', 'receptions.index', 'receptions.create'))
WHERE p_ui.name = 'ui.card.stock.receptions';

-- ui.card.stock.fournisseurs
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('fournisseurs.show', 'fournisseurs.index'))
WHERE p_ui.name = 'ui.card.stock.fournisseurs';

-- ui.card.tresorerie.caisse
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.brouillard', 'caisse.demandeDepense', 'caisse.demande-liste', 'caisse.demandesEnAttente'))
WHERE p_ui.name = 'ui.card.tresorerie.caisse';

-- ui.card.tresorerie.banque
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('banques.show', 'banques.index', 'module.budget.show', 'banque.mouvements.index'))
WHERE p_ui.name = 'ui.card.tresorerie.banque';

-- ui.card.tresorerie.budget
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('module.budget.show', 'bu-budget.index'))
WHERE p_ui.name = 'ui.card.tresorerie.budget';

-- ui.card.tresorerie.depenses
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.demande-liste', 'caisse.demandeDepense'))
WHERE p_ui.name = 'ui.card.tresorerie.depenses';

-- ui.card.banque.comptes
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('banques.show', 'banques.index'))
WHERE p_ui.name = 'ui.card.banque.comptes';

-- ui.card.banque.mouvements
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('banque.mouvements.index', 'banques.show', 'banques.index'))
WHERE p_ui.name = 'ui.card.banque.mouvements';

-- ui.card.banque.rapprochement
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('banque.rapprochement.index', 'banques.show'))
WHERE p_ui.name = 'ui.card.banque.rapprochement';

-- ui.card.banque.soldes
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('banque.soldes.index', 'banques.show'))
WHERE p_ui.name = 'ui.card.banque.soldes';

-- ui.card.banque.julaya
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('comptes_julaya.index'))
WHERE p_ui.name = 'ui.card.banque.julaya';

-- ui.card.caisse.brouillard
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.brouillard', 'caisse.depense.create'))
WHERE p_ui.name = 'ui.card.caisse.brouillard';

-- ui.card.caisse.demande_liste
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.demande-liste', 'caisse.depense.create'))
WHERE p_ui.name = 'ui.card.caisse.demande_liste';

-- ui.card.caisse.saisir
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.saisirDepense', 'caisse.depense.create'))
WHERE p_ui.name = 'ui.card.caisse.saisir';

-- ui.card.caisse.approvisionner
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.approvisionnement', 'caisse.approvisionnerCaisse'))
WHERE p_ui.name = 'ui.card.caisse.approvisionner';

-- ui.card.caisse.demander
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.demandeDepense', 'caisse.depense.create'))
WHERE p_ui.name = 'ui.card.caisse.demander';

-- ui.card.caisse.approuver
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('caisse.demandesEnAttente', 'caisse.depense.approuver'))
WHERE p_ui.name = 'ui.card.caisse.approuver';

-- ui.card.bu.liste
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('bu.show', 'bu.index'))
WHERE p_ui.name = 'ui.card.bu.liste';

-- ui.card.bu.create
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('bu.create', 'bu.store'))
WHERE p_ui.name = 'ui.card.bu.create';

-- ui.card.projets.liste
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('projets.show', 'projets.index'))
WHERE p_ui.name = 'ui.card.projets.liste';

-- ui.card.projets.create
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('projets.create', 'projets.store'))
WHERE p_ui.name = 'ui.card.projets.create';

-- ui.card.projets.contrats
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('contrats.show', 'contrats.index'))
WHERE p_ui.name = 'ui.card.projets.contrats';

-- ui.card.projets.contrats_create
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('contrats.create', 'contrats.store', 'contrats.allcreate'))
WHERE p_ui.name = 'ui.card.projets.contrats_create';

-- ui.card.ventes.liste
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('ventes.show', 'ventes.index'))
WHERE p_ui.name = 'ui.card.ventes.liste';

-- ui.card.ventes.create
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('ventes.create', 'ventes.store'))
WHERE p_ui.name = 'ui.card.ventes.create';

-- ui.card.ventes.rapport
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('ventes.report.form', 'ventes.report.generate'))
WHERE p_ui.name = 'ui.card.ventes.rapport';

-- ui.card.ventes.clients
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('vente.clients.show', 'clients.index'))
WHERE p_ui.name = 'ui.card.ventes.clients';

-- ui.card.acces.users
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('users.show', 'users.index'))
WHERE p_ui.name = 'ui.card.acces.users';

-- ui.card.acces.users_create
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('users.create', 'users.store'))
WHERE p_ui.name = 'ui.card.acces.users_create';

-- ui.card.acces.roles
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('roles.index', 'permissions.index'))
WHERE p_ui.name = 'ui.card.acces.roles';

-- ui.card.utilitaire.liste
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('references.index', 'pays.index', 'config-global.index'))
WHERE p_ui.name = 'ui.card.utilitaire.liste';

-- ui.card.utilitaire.config
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT DISTINCT pr.role_id, p_ui.id
FROM permissions p_ui
INNER JOIN permission_role pr
  ON pr.permission_id IN (SELECT id FROM permissions WHERE name IN ('config-global.index', 'config-global.show'))
WHERE p_ui.name = 'ui.card.utilitaire.config';

-- 4) Alias historiques : copier ui.* du rôle canonique vers l'alias s'il existe
-- acheteur <- charge_des_achats ; caissier <- caisse ; magasinier <- gestionnaire_stock
SET @role_alias := (SELECT id FROM roles WHERE name = 'acheteur' LIMIT 1);
SET @role_canon := (SELECT id FROM roles WHERE name = 'charge_des_achats' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_alias, pr.permission_id
FROM permission_role pr
INNER JOIN permissions p ON p.id = pr.permission_id
WHERE @role_alias IS NOT NULL AND @role_canon IS NOT NULL
  AND pr.role_id = @role_canon AND p.name LIKE 'ui.%';

SET @role_alias := (SELECT id FROM roles WHERE name = 'caissier' LIMIT 1);
SET @role_canon := (SELECT id FROM roles WHERE name = 'caisse' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_alias, pr.permission_id
FROM permission_role pr
INNER JOIN permissions p ON p.id = pr.permission_id
WHERE @role_alias IS NOT NULL AND @role_canon IS NOT NULL
  AND pr.role_id = @role_canon AND p.name LIKE 'ui.%';

SET @role_alias := (SELECT id FROM roles WHERE name = 'magasinier' LIMIT 1);
SET @role_canon := (SELECT id FROM roles WHERE name = 'gestionnaire_stock' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_alias, pr.permission_id
FROM permission_role pr
INNER JOIN permissions p ON p.id = pr.permission_id
WHERE @role_alias IS NOT NULL AND @role_canon IS NOT NULL
  AND pr.role_id = @role_canon AND p.name LIKE 'ui.%';

SET @role_alias := (SELECT id FROM roles WHERE name = 'conducteur_des_travaux' LIMIT 1);
SET @role_canon := (SELECT id FROM roles WHERE name = 'conducteur_travaux' LIMIT 1);
INSERT IGNORE INTO permission_role (role_id, permission_id)
SELECT @role_alias, pr.permission_id
FROM permission_role pr
INNER JOIN permissions p ON p.id = pr.permission_id
WHERE @role_alias IS NOT NULL AND @role_canon IS NOT NULL
  AND pr.role_id = @role_canon AND p.name LIKE 'ui.%';


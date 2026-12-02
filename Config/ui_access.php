<?php

/**
 * Portes d'affichage UI (menus navbar + cards sous-layouts).
 *
 * - `ui` : permission dédiée cochable dans Rôles & permissions
 * - `any` : repli fluide — si l'utilisateur a AU MOINS une de ces permissions métier,
 *           la porte s'ouvre même sans la case `ui` (évite le full access)
 */
return [
    // —— Menu principal ——
    'menu.dashboard' => [
        'ui' => 'ui.menu.dashboard',
        'any' => ['statistiques.index'],
    ],
    'menu.bu' => [
        'ui' => 'ui.menu.bu',
        'any' => ['bu.index', 'bu.show'],
    ],
    'menu.projets' => [
        'ui' => 'ui.menu.projets',
        'any' => ['projets.index', 'projets.show'],
    ],
    'menu.stock' => [
        'ui' => 'ui.menu.stock',
        'any' => [
            'articles.index', 'stock.show', 'stock.index',
            'demande-approvisionnements.show', 'demande-approvisionnements.index',
            'demande-achats.show', 'demande-achats.index',
            'demande-cotations.show', 'demande-cotations.index', 'demande-cotasion.show',
            'bon-commandes.show', 'bon-commandes.index',
            'receptions.show', 'receptions.index',
            'fournisseurs.show', 'fournisseurs.index',
        ],
    ],
    'menu.tresorerie' => [
        'ui' => 'ui.menu.tresorerie',
        'any' => [
            'module.budget.show',
            'caisse.brouillard', 'caisse.demandeDepense', 'caisse.demande-liste',
            'banques.show', 'banques.index',
        ],
    ],
    'menu.ventes' => [
        'ui' => 'ui.menu.ventes',
        'any' => ['ventes.show', 'ventes.index', 'clients.index'],
    ],
    'menu.utilitaire' => [
        'ui' => 'ui.menu.utilitaire',
        'any' => ['config-global.index', 'references.index', 'pays.index', 'bu.index'],
    ],
    'menu.acces' => [
        'ui' => 'ui.menu.acces',
        'any' => ['users.index', 'users.show', 'roles.index', 'permissions.index'],
    ],

    // —— Cards Stock / Achats ——
    'card.stock.articles' => [
        'ui' => 'ui.card.stock.articles',
        'any' => ['stock.show', 'stock.index', 'articles.index'],
    ],
    'card.stock.articles_create' => [
        'ui' => 'ui.card.stock.articles_create',
        'any' => ['articles.create', 'articles.store'],
    ],
    'card.stock.demande_approvisionnements' => [
        'ui' => 'ui.card.stock.demande_approvisionnements',
        'any' => [
            'demande-approvisionnements.show',
            'demande-approvisionnements.index',
            'demande-approvisionnements.create',
        ],
    ],
    'card.stock.demande_achats' => [
        'ui' => 'ui.card.stock.demande_achats',
        'any' => [
            'demande-achats.show',
            'demande-achats.index',
            'demande-achats.create',
        ],
    ],
    'card.stock.demande_cotations' => [
        'ui' => 'ui.card.stock.demande_cotations',
        'any' => [
            'demande-cotations.show',
            'demande-cotations.index',
            'demande-cotations.create',
            'demande-cotasion.show',
            'demande-cotasion.create',
        ],
    ],
    'card.stock.bon_commandes' => [
        'ui' => 'ui.card.stock.bon_commandes',
        'any' => [
            'bon-commandes.show',
            'bon-commandes.index',
            'bon-commandes.create',
            'commande-bon.create',
        ],
    ],
    'card.stock.receptions' => [
        'ui' => 'ui.card.stock.receptions',
        'any' => [
            'receptions.show',
            'receptions.index',
            'receptions.create',
        ],
    ],
    'card.stock.fournisseurs' => [
        'ui' => 'ui.card.stock.fournisseurs',
        'any' => [
            'fournisseurs.show',
            'fournisseurs.index',
        ],
    ],

    // —— Cards Trésorerie ——
    'card.tresorerie.caisse' => [
        'ui' => 'ui.card.tresorerie.caisse',
        'any' => [
            'caisse.brouillard',
            'caisse.demandeDepense',
            'caisse.demande-liste',
            'caisse.demandesEnAttente',
        ],
    ],
    'card.tresorerie.banque' => [
        'ui' => 'ui.card.tresorerie.banque',
        'any' => [
            'banques.show',
            'banques.index',
            'module.budget.show',
            'banque.mouvements.index',
        ],
    ],
    'card.tresorerie.budget' => [
        'ui' => 'ui.card.tresorerie.budget',
        'any' => ['module.budget.show', 'bu-budget.index'],
    ],
    'card.tresorerie.depenses' => [
        'ui' => 'ui.card.tresorerie.depenses',
        'any' => ['caisse.demande-liste', 'caisse.demandeDepense'],
    ],

    // —— Cards Banque ——
    'card.banque.comptes' => [
        'ui' => 'ui.card.banque.comptes',
        'any' => ['banques.show', 'banques.index'],
    ],
    'card.banque.mouvements' => [
        'ui' => 'ui.card.banque.mouvements',
        'any' => ['banque.mouvements.index', 'banques.show', 'banques.index'],
    ],
    'card.banque.rapprochement' => [
        'ui' => 'ui.card.banque.rapprochement',
        'any' => ['banque.rapprochement.index', 'banques.show'],
    ],
    'card.banque.soldes' => [
        'ui' => 'ui.card.banque.soldes',
        'any' => ['banque.soldes.index', 'banques.show'],
    ],
    'card.banque.julaya' => [
        'ui' => 'ui.card.banque.julaya',
        'any' => ['comptes_julaya.index'],
    ],

    // —— Cards Caisse ——
    'card.caisse.brouillard' => [
        'ui' => 'ui.card.caisse.brouillard',
        'any' => ['caisse.brouillard', 'caisse.depense.create'],
    ],
    'card.caisse.demande_liste' => [
        'ui' => 'ui.card.caisse.demande_liste',
        'any' => ['caisse.demande-liste', 'caisse.depense.create'],
    ],
    'card.caisse.saisir' => [
        'ui' => 'ui.card.caisse.saisir',
        'any' => ['caisse.saisirDepense', 'caisse.depense.create'],
    ],
    'card.caisse.approvisionner' => [
        'ui' => 'ui.card.caisse.approvisionner',
        'any' => ['caisse.approvisionnement', 'caisse.approvisionnerCaisse'],
    ],
    'card.caisse.demander' => [
        'ui' => 'ui.card.caisse.demander',
        'any' => ['caisse.demandeDepense', 'caisse.depense.create'],
    ],
    'card.caisse.approuver' => [
        'ui' => 'ui.card.caisse.approuver',
        'any' => ['caisse.demandesEnAttente', 'caisse.depense.approuver'],
    ],

    // —— Cards BU / Projets / Ventes / Accès / Utilitaire ——
    'card.bu.liste' => [
        'ui' => 'ui.card.bu.liste',
        'any' => ['bu.show', 'bu.index'],
    ],
    'card.bu.create' => [
        'ui' => 'ui.card.bu.create',
        'any' => ['bu.create', 'bu.store'],
    ],
    'card.projets.liste' => [
        'ui' => 'ui.card.projets.liste',
        'any' => ['projets.show', 'projets.index'],
    ],
    'card.projets.create' => [
        'ui' => 'ui.card.projets.create',
        'any' => ['projets.create', 'projets.store'],
    ],
    'card.projets.contrats' => [
        'ui' => 'ui.card.projets.contrats',
        'any' => ['contrats.show', 'contrats.index'],
    ],
    'card.projets.contrats_create' => [
        'ui' => 'ui.card.projets.contrats_create',
        'any' => ['contrats.create', 'contrats.store', 'contrats.allcreate'],
    ],
    'card.ventes.liste' => [
        'ui' => 'ui.card.ventes.liste',
        'any' => ['ventes.show', 'ventes.index'],
    ],
    'card.ventes.create' => [
        'ui' => 'ui.card.ventes.create',
        'any' => ['ventes.create', 'ventes.store'],
    ],
    'card.ventes.rapport' => [
        'ui' => 'ui.card.ventes.rapport',
        'any' => ['ventes.report.form', 'ventes.report.generate'],
    ],
    'card.ventes.clients' => [
        'ui' => 'ui.card.ventes.clients',
        'any' => ['vente.clients.show', 'clients.index'],
    ],
    'card.acces.users' => [
        'ui' => 'ui.card.acces.users',
        'any' => ['users.show', 'users.index'],
    ],
    'card.acces.users_create' => [
        'ui' => 'ui.card.acces.users_create',
        'any' => ['users.create', 'users.store'],
    ],
    'card.acces.roles' => [
        'ui' => 'ui.card.acces.roles',
        'any' => [
            'roles.index',
            'roles.show',
            'roles.permissions.sync',
            'permissions.index',
        ],
    ],
    'card.utilitaire.liste' => [
        'ui' => 'ui.card.utilitaire.liste',
        'any' => ['references.index', 'pays.index', 'config-global.index'],
    ],
    'card.utilitaire.config' => [
        'ui' => 'ui.card.utilitaire.config',
        'any' => ['config-global.index', 'config-global.show'],
    ],
];

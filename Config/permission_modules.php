<?php

/**
 * Taxonomie métier des permissions (UI 3 niveaux).
 * Les clés `groupes` sont les préfixes techniques (permissions.groupe).
 * Couleurs réunion : Utilitaire = jaune, Client = vert.
 */
return [
    // En tête : cocher/décocher menus navbar + cards des sous-layouts
    'affichage' => [
        'label' => 'Menus & cards',
        'color' => '#033d71',
        'icon' => 'fa-th-large',
        'groupes' => [
            'ui',
        ],
    ],
    'utilitaire' => [
        'label' => 'Utilitaire',
        'color' => '#f59e0b',
        'icon' => 'fa-tools',
        'groupes' => [
            'pays', 'villes', 'communes', 'quartiers', 'secteurs', 'secteur_activites',
            'categories', 'sous_categories', 'sous-categories', 'articles',
            'unite-mesures', 'references', 'corpsmetiers', 'type-travaux',
            'regime-impositions', 'monnaies', 'modes_de_paiement', 'comptes_julaya', 'banques',
            'bu', 'config-global', 'employes',
            'bpu', 'bpus',
        ],
    ],
    'client' => [
        'label' => 'Client & partenaires',
        'color' => '#22c55e',
        'icon' => 'fa-users',
        'groupes' => [
            'clients', 'fournisseurs', 'artisans',
        ],
    ],
    'projets' => [
        'label' => 'Projets & contrats',
        'color' => '#3b82f6',
        'icon' => 'fa-folder-open',
        'groupes' => [
            'projets', 'contrats', 'documents', 'document_contrat',
            'dqe', 'prestations', 'taches', 'planning',
            'debourse-sec', 'debourse-chantier', 'frais-chantier', 'frais-generaux',
            'ligne-benefice', 'rubriques',
        ],
    ],
    'stock' => [
        'label' => 'Stock & achats',
        'color' => '#10b981',
        'icon' => 'fa-boxes',
        'groupes' => [
            'stock', 'receptions', 'transferts',
            'rapports', 'rapports-journaliers', 'rapports-hebdomadaires',
            'demande-achats', 'demandes-achat',
            'demande-approvisionnements', 'demandes-approvisionnement',
            'demande-cotations', 'demande-cotasion', 'demandes-cotation',
            'demandes-ravitaillement',
            'bon-commandes', 'commande-bon', 'demande-commande',
        ],
    ],
    'commercial' => [
        'label' => 'Commercial & ventes',
        'color' => '#06b6d4',
        'icon' => 'fa-handshake',
        'groupes' => [
            'devis', 'ventes', 'vente',
            'factures', 'facture', 'facture-contrat', 'facture-decompte',
        ],
    ],
    'tresorerie' => [
        'label' => 'Trésorerie',
        'color' => '#8b5cf6',
        'icon' => 'fa-coins',
        'groupes' => [
            'caisse', 'banque', 'bu-budget', 'module',
        ],
    ],
    'acces' => [
        'label' => 'Accès & privilèges',
        'color' => '#ef4444',
        'icon' => 'fa-user-shield',
        'groupes' => [
            'users', 'roles', 'permissions',
        ],
    ],
    'tableau_bord' => [
        'label' => 'Tableau de bord',
        'color' => '#64748b',
        'icon' => 'fa-chart-line',
        'groupes' => [
            'statistiques',
        ],
    ],
    'guides' => [
        'label' => 'Guides d\'utilisation',
        'color' => '#0ea5e9',
        'icon' => 'fa-book-open',
        'groupes' => [
            'guides',
        ],
    ],
    'autres' => [
        'label' => 'Autres',
        'color' => '#94a3b8',
        'icon' => 'fa-ellipsis-h',
        'groupes' => [], // rempli dynamiquement avec les groupes non classés
    ],
];

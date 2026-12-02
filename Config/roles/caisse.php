<?php

/**
 * CAISSE — droits stricts selon la matrice Excel (lecture utilitaire + demandes de dépense).
 */
return [
    'guides.index',
    'guides.show',

    // UTILITAIRE — Voir uniquement
    'clients.view',
    'clients.index',
    'clients.show',
    'clients.export.pdf',

    'fournisseurs.index',
    'fournisseurs.show',
    'fournisseurs.export.pdf',

    'artisans.index',
    'artisans.show',
    'artisans.export.pdf',

    'projets.index',
    'projets.show',
    'projets.export.pdf',
    'projets.change',
    'projets.select-for-contract',

    'contrats.index',
    'contrats.show',
    'contrats.export.pdf',
    'contrats.clients-by-project',
    'contrats.duplicate',

    'documents.export.pdf',
    'document_contrat.index',
    'documents.create',
    'documents.edit',
    'prestations.document',

    'corpsmetiers.index',

    'banques.index',

    'unite-mesures.index',

    'bpu.index',
    'bpu.indexuntil',
    'bpu.print',
    'bpu.export.excel',
    'bpu.export.pdf',

    'categories.index',
    'sous_categories.index',

    'bu.index',
    'bu.show',

    'articles.index',
    'articles.show',
    'articles.export.pdf',
    'articles.stock-details',
    'articles.search',

    'regime-impositions.index',
    'secteur_activites.index',
    'type-travaux.index',

    'villes.edit',
    'taches.getLocalisationsByNiveau',
    'taches.getCorpsDeMetiersByLocalisation',

    // ============================================================
    // TRESORERIE > Gestion de la caisse — ACCÈS COMPLET
    // ============================================================
    'caisse.brouillard',
    'caisse.brouillard.show',
    'caisse.brouillard.update',
    'caisse.brouillard.destroy',
    'caisse.brouillard.remiseAZero',
    'caisse.depense.create',
    'caisse.depense.approuver',
    'caisse.approvisionnement',
    'caisse.approvisionnerCaisse',
    'caisse.saisirDepense',
    'caisse.demandeDepense',
    'caisse.annulerDemandeDepense',
    'caisse.enregistrerDepensesEnCaisse',
    'caisse.voirDemandeDepensePDF',
    'caisse.demande-liste',
    'caisse.demandesEnAttente',

    // ============================================================
    // TRESORERIE > Banque — ACCÈS COMPLET
    // ============================================================
    'banques.show',
    'banques.create',
    'banques.store',
    'banques.edit',
    'banques.update',
    'banques.destroy',
    'banque.mouvements.index',
    'banque.mouvements.create',
    'banque.mouvements.store',
    'banque.mouvements.edit',
    'banque.mouvements.update',
    'banque.mouvements.destroy',
    'banque.mouvements.export.pdf',
    'banque.soldes.index',
    'banque.rapprochement.index',
    'banque.rapprochement.toggle',
];

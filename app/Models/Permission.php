<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Permission extends Model
{
    protected $fillable = [
        'name',
        'label',
        'groupe',
    ];

    /**
     * Dictionnaire FR des segments techniques → libellés compréhensibles.
     */
    public static function frenchDictionary(): array
    {
        return [
            // Actions CRUD
            'index' => 'Voir la liste',
            'show' => 'Voir le détail',
            'create' => 'Créer',
            'store' => 'Enregistrer',
            'storeLignes' => 'Enregistrer les lignes de prestation',
            'edit' => 'Modifier',
            'update' => 'Mettre à jour',
            'destroy' => 'Supprimer',
            'delete' => 'Supprimer',
            'export' => 'Exporter',
            'pdf' => 'PDF',
            'print' => 'Imprimer',
            'search' => 'Rechercher',
            'generate' => 'Générer',
            'upload' => 'Téléverser',
            'upload-image' => 'Téléverser une image',
            'cancel' => 'Annuler',
            'confirm' => 'Confirmer',
            'approve' => 'Approuver',
            'approuver' => 'Approuver',
            'reject' => 'Rejeter',
            'valider' => 'Valider',
            'toggle' => 'Basculer',
            'get' => 'Récupérer',
            'report' => 'Rapport',
            'lines' => 'Lignes',
            'rows' => 'Lignes',
            'planning' => 'Planning',
            'change' => 'Changer',
            'duplicate' => 'Dupliquer',
            'view' => 'Voir',
            'all' => 'Tous',

            // Affichage UI
            'ui' => 'Affichage (menus & cards)',
            'menu' => 'Menu',
            'card' => 'Card',
            'dashboard' => 'Tableau de bord',
            'tresorerie' => 'Trésorerie',
            'utilitaire' => 'Utilitaire',
            'acces' => 'Accès',
            'julaya' => 'Comptes Julaya',
            'brouillard' => 'Brouillard',
            'demande_liste' => 'Liste des demandes',
            'demande_achats' => 'Demandes d\'achat',
            'demande_approvisionnements' => 'Demandes d\'approvisionnement',
            'demande_cotations' => 'Demandes de cotation',
            'bon_commandes' => 'Bons de commande',
            'articles_create' => 'Nouveau article',
            'rapprochement' => 'Rapprochement',
            'soldes' => 'Soldes',
            'comptes' => 'Comptes',
            'mouvements' => 'Mouvements',
            'saisir' => 'Saisir',
            'approvisionner' => 'Approvisionner',
            'demander' => 'Demander',
            'liste' => 'Liste',
            'contrats_create' => 'Nouveau contrat',
            'users_create' => 'Nouvel utilisateur',
            'rapport' => 'Rapport',
            'roles' => 'Rôles',
            'config' => 'Configuration',

            // Modules / ressources
            'articles' => 'Articles',
            'artisans' => 'Artisans',
            'banque' => 'Banque',
            'banques' => 'Banques',
            'bon-commandes' => 'Bons de commande',
            'bpu' => 'BPU',
            'bpus' => 'BPU',
            'brouillard' => 'Brouillard de caisse',
            'bu' => 'Business Units',
            'valider' => 'Valider',
            'revision' => 'Révision',
            'demander' => 'Demander',
            'decider' => 'Décider',
            'accepter' => 'Accepter',
            'refuser' => 'Refuser',
            'cloturer' => 'Clôturer',
            'bu-budget' => 'Budget BU',
            'caisse' => 'Caisse',
            'categories' => 'Catégories',
            'clients' => 'Clients',
            'communes' => 'Communes',
            'config-global' => 'Configuration globale',
            'contrats' => 'Contrats',
            'corpsmetiers' => 'Corps de métier',
            'debourse-chantier' => 'Déboursé chantier',
            'debourse-sec' => 'Déboursé sec',
            'demande-achats' => 'Demandes d\'achat',
            'demande-approvisionnements' => 'Demandes d\'approvisionnement',
            'demande-cotations' => 'Demandes de cotation',
            'demandes-ravitaillement' => 'Demandes de ravitaillement',
            'depense' => 'Dépense',
            'devis' => 'Devis',
            'documents' => 'Documents',
            'dqe' => 'DQE',
            'employes' => 'Employés',
            'facture' => 'Facture',
            'factures' => 'Factures',
            'facture-contrat' => 'Factures contrat',
            'facture-decompte' => 'Factures décompte',
            'fournisseurs' => 'Fournisseurs',
            'frais-chantier' => 'Frais de chantier',
            'frais-generaux' => 'Frais généraux',
            'guides' => 'Guides d\'utilisation',
            'lignes' => 'Lignes',
            'modes_de_paiement' => 'Modes de paiement',
            'monnaies' => 'Monnaies',
            'mouvements' => 'Mouvements',
            'pays' => 'Pays',
            'permissions' => 'Permissions',
            'prestations' => 'Prestations',
            'projets' => 'Projets',
            'quartiers' => 'Quartiers',
            'rapprochement' => 'Rapprochement',
            'receptions' => 'Réceptions',
            'rapports' => 'Rapports',
            'rapports-journaliers' => 'Rapports journaliers',
            'rapports-hebdomadaires' => 'Rapports hebdomadaires',
            'generer' => 'Générer',
            'soumettre' => 'Soumettre',
            'diffuser' => 'Diffuser',
            'commenter' => 'Commenter',
            'references' => 'Références',
            'regime-impositions' => 'Régimes d\'imposition',
            'roles' => 'Rôles',
            'rubriques' => 'Rubriques',
            'secteurs' => 'Secteurs',
            'secteur_activites' => 'Secteurs d\'activité',
            'soldes' => 'Soldes',
            'sous_categories' => 'Sous-catégories',
            'sous-categories' => 'Sous-catégories',
            'statistiques' => 'Statistiques',
            'stock' => 'Stock',
            'taches' => 'Tâches',
            'transferts' => 'Transferts',
            'type-travaux' => 'Types de travaux',
            'unite-mesures' => 'Unités de mesure',
            'users' => 'Utilisateurs',
            'ventes' => 'Ventes',
            'villes' => 'Villes',

            // Spécifiques caisse / stock / etc.
            'approvisionnement' => 'Approvisionnement',
            'approvisionnerCaisse' => 'Approvisionner la caisse',
            'demandeDepense' => 'Demander une dépense',
            'demande-liste' => 'Liste des demandes',
            'demandesEnAttente' => 'Demandes en attente',
            'saisirDepense' => 'Saisir une dépense',
            'enregistrerDepensesEnCaisse' => 'Enregistrer les dépenses en caisse',
            'annulerDemandeDepense' => 'Annuler une demande de dépense',
            'voirDemandeDepensePDF' => 'Voir le PDF de la demande',
            'remiseAZero' => 'Remise à zéro',
            'stock-details' => 'Détails du stock',
            'indexuntil' => 'Liste (utilitaire)',
            'clients-by-project' => 'Clients par projet',
            'select-for-contract' => 'Sélectionner pour un contrat',
            'document' => 'Document',
            'document_contrat' => 'Documents contrat',
            'module' => 'Module',
            'budget' => 'Budget',
            'seuil' => 'Seuil',
            'commentaire' => 'Commentaire',
        ];
    }

    /**
     * Transforme un nom technique (ex: articles.destroy) en libellé FR.
     * Ex: "Articles › Supprimer"
     */
    public static function makeFrenchLabel(string $name): string
    {
        $dict = self::frenchDictionary();
        $parts = explode('.', $name);
        $translated = [];

        foreach ($parts as $part) {
            if (isset($dict[$part])) {
                $translated[] = $dict[$part];
            } else {
                // camelCase → mots, puis tirets/underscores → espaces
                $human = preg_replace('/([a-z])([A-Z])/', '$1 $2', $part);
                $human = str_replace(['_', '-'], ' ', (string) $human);
                $translated[] = Str::ucfirst(mb_strtolower(trim($human)));
            }
        }

        // "Module › Action" : le dernier segment est l'action principale
        if (count($translated) >= 2) {
            $action = array_pop($translated);
            $module = implode(' › ', $translated);

            return $module.' › '.$action;
        }

        return $translated[0] ?? $name;
    }

    /**
     * Libellé FR du groupe (préfixe du nom technique).
     */
    public static function makeFrenchGroupe(?string $groupe): string
    {
        if (! $groupe) {
            return 'Divers';
        }

        $dict = self::frenchDictionary();

        return $dict[$groupe] ?? Str::ucfirst(str_replace(['_', '-'], ' ', $groupe));
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'permission_role');
    }

    public function getLibelleAttribute(): string
    {
        if ($this->label && ! preg_match('/\b(Create|Destroy|Edit|Index|Show|Store|Update|Delete|Export)\b/i', $this->label)) {
            return $this->label;
        }

        return self::makeFrenchLabel($this->name);
    }

    public function getGroupeLibelleAttribute(): string
    {
        return self::makeFrenchGroupe($this->groupe);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DemandeCotation extends Model
{
    use HasFactory;

    protected $table = 'demande_cotations';

    protected $fillable = [
        'reference',
        'date_demande',
        'demande_achat_id',
        'date_expiration',
        'description',
        'objet_demande',
        'user_id',
        'statut',
        'approuve_par_id',
        'approuve_le',
        'valide_par_id',
        'valide_le',
        'conditions_generales'
    ];

    protected $casts = [
        'date_demande' => 'date',
        'date_expiration' => 'date',
        'approuve_le' => 'datetime',
        'valide_le' => 'datetime',
    ];

    public function demandeAchat()
    {
        return $this->belongsTo(DemandeAchat::class, 'demande_achat_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approuvePar()
    {
        return $this->belongsTo(User::class, 'approuve_par_id');
    }

    public function validePar()
    {
        return $this->belongsTo(User::class, 'valide_par_id');
    }

    /**
     * « Validée » est réservé à la clôture DG. L'étape RAF reste « Approuvée ».
     * Une ligne « validée » sans approbateur n'a pas été approuvée : elle reste « En cours ».
     */
    public function libelleStatut(): string
    {
        if ($this->estOuverteAuTraitement()) {
            return 'En cours';
        }

        return match ($this->statut) {
            'validée' => 'Approuvée',
            'terminée' => 'Terminée',
            'annulée', 'rejetée' => 'Refusée',
            default => ucfirst((string) $this->statut),
        };
    }

    /**
     * La date d'expiration compte pour toute la journée indiquée.
     * Le lendemain seulement, la demande est expirée. Cela n'empêche pas de la traiter.
     */
    public function estExpiree(): bool
    {
        return $this->date_expiration !== null
            && $this->date_expiration->copy()->startOfDay()->lt(now()->startOfDay());
    }

    /**
     * Encore saisissable : réponses fournisseurs, fournisseur retenu, modification, approbation.
     * Une approbation sans utilisateur enregistré ne verrouille pas le dossier.
     */
    public function estOuverteAuTraitement(): bool
    {
        if ($this->statut === 'en cours') {
            return true;
        }

        return $this->statut === 'validée' && ! $this->approuve_par_id;
    }

    /**
     * Approuvée par un utilisateur identifié, en attente de la validation DG.
     */
    public function estApprouvee(): bool
    {
        return $this->statut === 'validée' && (bool) $this->approuve_par_id;
    }

    public function fournisseurs()
    {
        return $this->hasMany(FournisseurDemandeCotation::class, 'demande_cotation_id');
    }

    public function lignes()
    {
        return $this->hasMany(LigneDemandeCotation::class, 'demande_cotation_id');
    }

    public function bonCommandes()
    {
        return $this->hasMany(BonCommande::class, 'demande_cotation_id');
    }

    public function aDesArticles(): bool
    {
        $lignes = $this->relationLoaded('lignes') ? $this->lignes : $this->lignes()->get();

        return $lignes->contains(fn ($ligne) => $ligne->article_id !== null);
    }

    public function aDesPrestations(): bool
    {
        $lignes = $this->relationLoaded('lignes') ? $this->lignes : $this->lignes()->get();

        return $lignes->contains(function ($ligne) {
            return $ligne->article_id === null && trim((string) $ligne->designation) !== '';
        });
    }

    /**
     * Articles et prestations sur la même demande : deux fournisseurs, deux bons.
     */
    public function estMixte(): bool
    {
        return $this->aDesArticles() && $this->aDesPrestations();
    }

    public function fournisseurRetenuPour(string $portee): ?FournisseurDemandeCotation
    {
        $colonne = $portee === 'prestations' ? 'retenu_prestations' : 'retenu_articles';
        $liste = $this->relationLoaded('fournisseurs') ? $this->fournisseurs : $this->fournisseurs()->get();

        return $liste->first(fn (FournisseurDemandeCotation $f) => (bool) $f->{$colonne} && (bool) $f->repondu);
    }

    public function bonActifPour(string $portee): ?BonCommande
    {
        $liste = $this->relationLoaded('bonCommandes') ? $this->bonCommandes : $this->bonCommandes()->get();

        return $liste->first(function (BonCommande $bc) use ($portee) {
            if ($bc->statut === 'annulée') {
                return false;
            }
            $valeur = $bc->portee_lignes ?: 'complet';

            return $valeur === $portee;
        });
    }

    /**
     * Approuvée (RAF) et validée (DG) : les deux champs « Approuvé par » / « Validé par » sont renseignés.
     */
    public function estApprouveeEtValidee(): bool
    {
        return (bool) $this->approuve_par_id && (bool) $this->valide_par_id;
    }

    public function aFournisseurRetenu(): bool
    {
        $this->loadMissing(['lignes', 'fournisseurs']);

        if ($this->estMixte()) {
            return $this->fournisseurRetenuPour('articles') !== null
                && $this->fournisseurRetenuPour('prestations') !== null;
        }

        return $this->fournisseurs->contains(fn (FournisseurDemandeCotation $f) => (bool) $f->retenu);
    }

    /**
     * Création de BC autorisée uniquement si fournisseur retenu + cotation approuvée et validée.
     */
    public function peutCreerBonCommande(): bool
    {
        return $this->estApprouveeEtValidee() && $this->aFournisseurRetenu();
    }

    public function messageBloquantCreationBonCommande(): string
    {
        $manquants = [];
        if (! $this->aFournisseurRetenu()) {
            $manquants[] = 'retenir un fournisseur';
        }
        if (! $this->approuve_par_id) {
            $manquants[] = 'faire approuver la cotation';
        }
        if (! $this->valide_par_id) {
            $manquants[] = 'faire valider la cotation (DG)';
        }

        if ($manquants === []) {
            return '';
        }

        return 'Pour créer un bon de commande : '.implode(', puis ', $manquants).'.';
    }

    /**
     * Actions « créer / voir le bon » selon la portée.
     * Le bouton « Créer » reste visible même si inactif (grisé côté UI).
     *
     * @return list<array{label:string,url:?string,existant:bool,actif:bool,raison:?string}>
     */
    public function actionsBonCommande(): array
    {
        $this->loadMissing(['lignes', 'fournisseurs.fournisseur', 'bonCommandes']);

        $raisonGlobale = $this->peutCreerBonCommande() ? null : $this->messageBloquantCreationBonCommande();

        if ($this->estMixte()) {
            $actions = [];
            foreach ([
                'articles' => ['creer' => 'Créer BC matériaux', 'voir' => 'Voir BC matériaux'],
                'prestations' => ['creer' => 'Créer BC transport', 'voir' => 'Voir BC transport'],
            ] as $portee => $libelles) {
                $fournisseur = $this->fournisseurRetenuPour($portee);
                $bon = $this->bonActifPour($portee);

                if ($bon) {
                    $actions[] = [
                        'label' => $libelles['voir'],
                        'url' => route('bon-commandes.show', $bon),
                        'existant' => true,
                        'actif' => true,
                        'raison' => null,
                    ];
                    continue;
                }

                $actif = $this->estApprouveeEtValidee() && $fournisseur !== null;
                $raison = $actif ? null : (
                    $fournisseur === null
                        ? 'Retenez d’abord le fournisseur pour cette portée.'
                        : $raisonGlobale
                );

                $actions[] = [
                    'label' => $libelles['creer'],
                    'url' => ($actif && $fournisseur)
                        ? route('bon-commandes.create', [
                            'fournisseur_id' => $fournisseur->fournisseur_id,
                            'demande_cotation_id' => $this->id,
                            'portee_lignes' => $portee,
                        ])
                        : null,
                    'existant' => false,
                    'actif' => $actif,
                    'raison' => $raison,
                ];
            }

            return $actions;
        }

        $fournisseur = $this->fournisseurs->first(fn (FournisseurDemandeCotation $f) => (bool) $f->retenu);
        $bon = $this->bonActifPour('complet');

        if ($bon) {
            return [[
                'label' => 'Voir le bon de commande',
                'url' => route('bon-commandes.show', $bon),
                'existant' => true,
                'actif' => true,
                'raison' => null,
            ]];
        }

        $actif = $this->peutCreerBonCommande();

        return [[
            'label' => 'Créer bon de commande',
            'url' => ($actif && $fournisseur)
                ? route('bon-commandes.create', [
                    'fournisseur_id' => $fournisseur->fournisseur_id,
                    'demande_cotation_id' => $this->id,
                    'portee_lignes' => 'complet',
                ])
                : null,
            'existant' => false,
            'actif' => $actif,
            'raison' => $raisonGlobale,
        ]];
    }

    /**
     * Cotations prêtes pour un BC : approuvées, validées, avec fournisseur retenu.
     */
    public function scopeEligiblePourBonCommande($query)
    {
        return $query
            ->whereNotNull('approuve_par_id')
            ->whereNotNull('valide_par_id')
            ->where(function ($q) {
                $q->whereHas('fournisseurs', function ($fq) {
                    $fq->where('retenu', true);
                })->orWhere(function ($q2) {
                    $q2->whereHas('fournisseurs', fn ($fq) => $fq->where('retenu_articles', true)->where('repondu', true))
                        ->whereHas('fournisseurs', fn ($fq) => $fq->where('retenu_prestations', true)->where('repondu', true));
                });
            });
    }

    public function estEligiblePourBonCommande(): bool
    {
        return $this->peutCreerBonCommande();
    }
}

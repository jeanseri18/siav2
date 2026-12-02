<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DemandeDepense extends Model
{
    use HasFactory;

    protected $table = 'demandes_de_depenses';

    protected $fillable = [
        'montant',
        'motif',
        'mois',
        'objet',
        'type_beneficiaire',
        'beneficiaire_id',
        'beneficiaire_libelle',
        'beneficiaire_details',
        'projet_id',
        'projet_autre',
        'mode_paiement',
        'moyen_reglement',
        'banque_id',
        'compte_julaya_id',
        'date_emission',
        'statut',
        'bus_id',
        'user_id',
        'responsable_hierarchique_id',
        'raf_id',
        'valide_dg_par_id',
        'statut_responsable',
        'statut_raf',
        'statut_dg',
        'date_approbation_responsable',
        'date_approbation_raf',
        'date_approbation_dg',
        'commentaire_responsable',
        'commentaire_raf',
        'commentaire_dg',
    ];

    protected $casts = [
        'beneficiaire_details' => 'array',
        'date_emission' => 'datetime',
        'date_approbation_responsable' => 'datetime',
        'date_approbation_raf' => 'datetime',
        'date_approbation_dg' => 'datetime',
        'montant' => 'decimal:2',
    ];

    public function bus()
    {
        return $this->belongsTo(BU::class, 'bus_id');
    }

    public function bu()
    {
        return $this->belongsTo(BU::class, 'bus_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function responsableHierarchique()
    {
        return $this->belongsTo(User::class, 'responsable_hierarchique_id');
    }

    public function raf()
    {
        return $this->belongsTo(User::class, 'raf_id');
    }

    public function valideParDg()
    {
        return $this->belongsTo(User::class, 'valide_dg_par_id');
    }

    public function projet(): BelongsTo
    {
        return $this->belongsTo(Projet::class, 'projet_id');
    }

    public function banque(): BelongsTo
    {
        return $this->belongsTo(Banque::class, 'banque_id');
    }

    public function compteJulaya(): BelongsTo
    {
        return $this->belongsTo(CompteJulaya::class, 'compte_julaya_id');
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(DemandeDepenseLigne::class, 'demande_depense_id')->orderBy('numero_ligne');
    }

    public function bonCommandes(): HasMany
    {
        return $this->hasMany(BonCommande::class, 'demande_depense_id');
    }

    /**
     * Demande fournisseur déjà validée par le DG : on peut en tirer un bon de commande.
     */
    public function peutGenererBonCommande(): bool
    {
        return $this->type_beneficiaire === 'fournisseur'
            && in_array($this->statut, ['valide_dg', 'validée'], true);
    }

    public function bonCommandeActif(): ?BonCommande
    {
        $liste = $this->relationLoaded('bonCommandes')
            ? $this->bonCommandes
            : $this->bonCommandes()->get();

        return $liste->first(fn (BonCommande $bc) => $bc->statut !== 'annulée');
    }

    public function valider()
    {
        $this->statut = 'validée';
        $this->save();

        BrouillardCaisse::create([
            'type' => 'sortie',
            'montant' => $this->montant,
            'motif' => $this->motif,
            'solde_cumule' => 0,
            'bus_id' => $this->bus_id,
        ]);

        BrouillardCaisse::updateSoldeCumule($this->bus_id);
    }
}

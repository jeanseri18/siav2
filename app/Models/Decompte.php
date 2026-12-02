<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Decompte extends Model
{
    use HasFactory;
    
    protected $table = 'decomptes';
    
    protected $fillable = [
        'titre',
        'montant',
        'remboursement_avance',
        'pourcentage',
        'appliquer_tva',
        'id_prestation',
        'mode_paiement',
        'moyen_reglement',
        'banque_id',
        'compte_julaya_id',
        'demande_depense_id',
    ];

    protected $casts = [
        'montant' => 'float',
        'remboursement_avance' => 'float',
        'pourcentage' => 'float',
    ];

    /**
     * Choix TVA explicite (null = décompte historique sans choix enregistré).
     */
    public function getAppliquerTvaAttribute(mixed $value): ?bool
    {
        if ($value === null) {
            return null;
        }

        return (bool) $value;
    }

    /**
     * Taux TVA à utiliser pour ce décompte (18 ou 0).
     * Si appliquer_tva est renseigné : choix explicite à la création.
     * Sinon (historique) : fallback artisan assujetti / régime fournisseur.
     */
    public function tauxTvaEffectif(?callable $legacyResolver = null): float
    {
        if ($this->appliquer_tva !== null) {
            return $this->appliquer_tva ? 18.0 : 0.0;
        }

        if ($legacyResolver) {
            return (float) $legacyResolver();
        }

        return 0.0;
    }
    
    /**
     * Relation avec la prestation
     */
    public function prestation()
    {
        return $this->belongsTo(Prestation::class, 'id_prestation');
    }

    public function banque()
    {
        return $this->belongsTo(Banque::class, 'banque_id');
    }

    public function compteJulaya()
    {
        return $this->belongsTo(CompteJulaya::class, 'compte_julaya_id');
    }

    public function demandeDepense()
    {
        return $this->belongsTo(DemandeDepense::class, 'demande_depense_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DQE extends Model
{
    use HasFactory;

    protected $table = 'dqes';

    protected $fillable = [
        'contrat_id', 'reference', 'montant_total_ht', 'montant_total_ttc',
        'coef_eloignement', 'statut', 'notes', 'date_validation', 'date_rejet'
    ];

    protected $casts = [
        'coef_eloignement' => 'decimal:4',
        'montant_total_ht' => 'decimal:2',
        'montant_total_ttc' => 'decimal:2',
    ];

    /**
     * Relation avec le contrat
     */
    public function contrat()
    {
        return $this->belongsTo(Contrat::class);
    }

    /**
     * Relation avec les lignes de DQE
     */
    public function lignes()
    {
        return $this->hasMany(DQELigne::class, 'dqe_id');
    }

    /**
     * Relation avec les déboursés
     */
    public function debourses()
    {
        return $this->hasMany(DebourseSec::class, 'dqe_id');
    }

    public function debourseSecParents()
    {
        return $this->hasMany(DebourseSecParent::class, 'dqe_id');
    }

    public function fraisChantierParents()
    {
        return $this->hasMany(FraisChantierParent::class, 'dqe_id');
    }

    public function fraisGenerauxParents()
    {
        return $this->hasMany(FraisGenerauxParent::class, 'dqe_id');
    }

    public function debourseChantierParents()
    {
        return $this->hasMany(DebourseChantierParent::class, 'dqe_id');
    }

    public function hasGeneratedDocuments(): bool
    {
        return $this->debourseSecParents()->exists()
            || $this->fraisChantierParents()->exists()
            || $this->fraisGenerauxParents()->exists()
            || $this->debourseChantierParents()->exists();
    }

    /**
     * Mettre à jour les montants totaux
     */
    public function updateTotals()
    {
        $this->montant_total_ht = $this->lignes->sum('montant_ht');
        $this->montant_total_ttc = $this->montant_total_ht * 1.18; // TVA 18%
        $this->save();
    }

    /**
     * Coefficient du contrat s'il est renseigné, sinon celui du DQE.
     */
    public function coefEloignementEffectif(): ?float
    {
        $contratCoef = $this->contrat?->coef_eloignement;
        if ($contratCoef !== null && $contratCoef !== '') {
            return (float) $contratCoef;
        }

        if ($this->coef_eloignement !== null && $this->coef_eloignement !== '') {
            return (float) $this->coef_eloignement;
        }

        return null;
    }

    public function coefEloignementDefiniAuContrat(): bool
    {
        $contratCoef = $this->contrat?->coef_eloignement;

        return $contratCoef !== null && $contratCoef !== '';
    }

    /**
     * Montant HT majoré du coefficient d'éloignement.
     */
    public function montantHtAvecEloignement(): float
    {
        $coef = $this->coefEloignementEffectif() ?? 0;

        return (float) $this->montant_total_ht * (1 + ($coef / 100));
    }

    /**
     * Montant TTC majoré du coefficient d'éloignement (feuille récapitulatif).
     */
    public function montantTtcAvecEloignement(): float
    {
        $coef = $this->coefEloignementEffectif() ?? 0;

        return (float) $this->montant_total_ttc * (1 + ($coef / 100));
    }
}
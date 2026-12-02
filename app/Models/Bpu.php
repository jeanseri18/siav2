<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bpu extends Model
{
    use HasFactory;
    
    protected $table = 'bpus';
    
    protected $fillable = [
        'code', 'designation', 'qte', 'materiaux', 'taux_mo', 'unite', 'main_oeuvre', 'taux_mat', 'materiel',
        'debourse_sec', 'taux_fc', 'frais_chantier', 'taux_fg', 'frais_general', 'taux_benefice', 'marge_nette', 'pu_ht', 'pu_ttc', 'id_rubrique', 'contrat_id'
    ];

    protected $casts = [
        'qte' => 'decimal:6',
        'materiaux' => 'decimal:6',
        'taux_mo' => 'decimal:6',
        'main_oeuvre' => 'decimal:6',
        'taux_mat' => 'decimal:6',
        'materiel' => 'decimal:6',
        'debourse_sec' => 'decimal:6',
        'taux_fc' => 'decimal:6',
        'frais_chantier' => 'decimal:6',
        'taux_fg' => 'decimal:6',
        'frais_general' => 'decimal:6',
        'taux_benefice' => 'decimal:6',
        'marge_nette' => 'decimal:6',
        'pu_ht' => 'decimal:6',
        'pu_ttc' => 'decimal:6',
    ];
    
    public function rubrique()
    {
        return $this->belongsTo(Rubrique::class, 'id_rubrique');
    }
    
    /**
     * Relation avec les lignes de DQE via la rubrique
     */
    // public function dqeLignes()
    // {
    //     return $this->hasManyThrough(DQELigne::class, Rubrique::class, 'id', 'id_rubrique', 'id_rubrique', 'id');
    // }
    
    /**
     * Relation avec le contrat
     */
    public function contrat()
    {
        return $this->belongsTo(Contrat::class);
    }
    
    /**
     * Scope pour les BPU utilitaires (globaux)
     */
    public function scopeUtilitaires($query)
    {
        return $query->whereNull('contrat_id');
    }
    
    /**
     * Scope pour les BPU d'un contrat spécifique
     */
    public function scopeContrat($query, $contratId)
    {
        return $query->where('contrat_id', $contratId);
    }
    
    /**
     * Calculer et mettre à jour les valeurs dérivées selon les formules BPU
     */
    public function updateDerivedValues()
    {
        $materiaux = (float) $this->materiaux;
        $tauxMo = (float) $this->taux_mo;
        $tauxMat = (float) $this->taux_mat;
        $tauxFc = (float) $this->taux_fc;
        $tauxFg = (float) $this->taux_fg;
        $tauxBenefice = (float) $this->taux_benefice;

        // MAIN D'ŒUVRE (MO) = % MO x MATERIAUX
        $this->main_oeuvre = round(($tauxMo / 100) * $materiaux, 6);

        // MATERIEL (MAT) = % MAT x MATERIAUX
        $this->materiel = round(($tauxMat / 100) * $materiaux, 6);

        // DEBOURSE SEC (DS) = MATERIAUX + MAIN D'ŒUVRE + MATERIEL
        $this->debourse_sec = round($materiaux + (float) $this->main_oeuvre + (float) $this->materiel, 6);

        // FRAIS CHANTIER (FC) = % FC x DS
        $this->frais_chantier = round(($tauxFc / 100) * (float) $this->debourse_sec, 6);

        // FRAIS GENERAUX (FG) = % FG x DS
        $this->frais_general = round(($tauxFg / 100) * (float) $this->debourse_sec, 6);

        // BENEFICE (B) = % B x DS
        $this->marge_nette = round(($tauxBenefice / 100) * (float) $this->debourse_sec, 6);

        // P.U HT = DS + FC + FG + B
        $this->pu_ht = round(
            (float) $this->debourse_sec
            + (float) $this->frais_chantier
            + (float) $this->frais_general
            + (float) $this->marge_nette,
            6
        );

        // Prix unitaire TTC = Prix unitaire HT * 1.18 (TVA 18%)
        $this->pu_ttc = round((float) $this->pu_ht * 1.18, 6);

        $this->save();
    }
}
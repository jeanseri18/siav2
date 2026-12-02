<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Planning extends Model
{
    use HasFactory;

    protected $fillable = [
        'id_contrat',
        'planning_version_id',
        'id_souscategorie',
        'id_categorie',
        'id_rubrique',
        'ordre',
        'nom_tache_planning',
        'prestation_id',
        'date_debut',
        'date_fin',
        'statut'
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin' => 'date'
    ];

    public function contrat()
    {
        return $this->belongsTo(Contrat::class, 'id_contrat');
    }

    public function version()
    {
        return $this->belongsTo(PlanningVersion::class, 'planning_version_id');
    }

    public function sousCategorie()
    {
        return $this->belongsTo(\App\Models\SousCategorieRubrique::class, 'id_souscategorie');
    }

    public function categorie()
    {
        return $this->belongsTo(CategorieRubrique::class, 'id_categorie');
    }

    public function rubrique()
    {
        return $this->belongsTo(Rubrique::class, 'id_rubrique');
    }

    public function prestation()
    {
        return $this->belongsTo(Prestation::class, 'prestation_id');
    }

    public function getStatutLibelleAttribute()
    {
        $statuts = [
            'non_demarre' => 'Non démarré',
            'en_cours' => 'En cours',
            'retard' => 'En retard',
            'termine' => 'Terminé'
        ];

        return $statuts[$this->statut] ?? $this->statut;
    }

    public function getStatutColorAttribute()
    {
        $colors = [
            'non_demarre' => '#6c757d',
            'en_cours' => '#0dcaf0',
            'retard' => '#dc3545',
            'termine' => '#198754'
        ];

        return $colors[$this->statut] ?? '#6c757d';
    }

    /**
     * Durée en jours ouvrables (hors dimanches et jours fériés).
     */
    public function getDureeJoursAttribute()
    {
        if ($this->date_debut && $this->date_fin) {
            return JourFerie::compterJoursOuvrables($this->date_debut, $this->date_fin);
        }

        return 0;
    }
}

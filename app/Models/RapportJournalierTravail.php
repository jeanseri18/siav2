<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RapportJournalierTravail extends Model
{
    protected $table = 'rapport_journalier_travaux';

    protected $fillable = [
        'rapport_journalier_id', 'contrat_id',
        'chef_chantier_nom', 'chef_chantier_prenom', 'chef_chantier_email', 'chef_chantier_contact',
        'corps_metier_id', 'corps_metier_libelle',
        'materiaux_disponible', 'materiaux_commentaire', 'consommations_json',
        'nbre_ouvriers', 'nbre_aides', 'travaux_executes', 'taux_realisation',
    ];

    protected $casts = [
        'taux_realisation' => 'decimal:2',
        'nbre_ouvriers' => 'integer',
        'nbre_aides' => 'integer',
        'consommations_json' => 'array',
    ];

    public function rapport(): BelongsTo
    {
        return $this->belongsTo(RapportJournalier::class, 'rapport_journalier_id');
    }

    public function contrat(): BelongsTo
    {
        return $this->belongsTo(Contrat::class, 'contrat_id');
    }

    public function corpsMetier(): BelongsTo
    {
        return $this->belongsTo(CorpMetier::class, 'corps_metier_id');
    }
}

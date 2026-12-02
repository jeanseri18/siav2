<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RapportJournalierVisiteur extends Model
{
    protected $table = 'rapport_journalier_visiteurs';

    protected $fillable = [
        'rapport_journalier_id', 'contrat_id',
        'nom', 'prenom', 'fonction', 'entreprise', 'entreprise_autre',
        'heure_debut', 'heure_fin', 'motif', 'observation',
    ];

    public function rapport(): BelongsTo
    {
        return $this->belongsTo(RapportJournalier::class, 'rapport_journalier_id');
    }

    public function contrat(): BelongsTo
    {
        return $this->belongsTo(Contrat::class, 'contrat_id');
    }
}

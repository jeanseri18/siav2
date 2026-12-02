<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RapportJournalierArret extends Model
{
    protected $table = 'rapport_journalier_arrets';

    protected $fillable = [
        'rapport_journalier_id', 'contrat_id', 'demande_par', 'demande_par_autre', 'motif',
        'caractere', 'heure_debut', 'condition_reprise', 'heure_reprise',
    ];

    public function rapport(): BelongsTo
    {
        return $this->belongsTo(RapportJournalier::class, 'rapport_journalier_id');
    }
}

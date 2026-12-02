<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RapportJournalierReception extends Model
{
    protected $table = 'rapport_journalier_receptions';

    protected $fillable = [
        'rapport_journalier_id', 'contrat_id', 'representant_mo', 'representant_bc', 'representant_sia',
        'ouvrage', 'receptionne', 'details_reserves', 'heure_debut', 'heure_fin',
    ];

    public function rapport(): BelongsTo
    {
        return $this->belongsTo(RapportJournalier::class, 'rapport_journalier_id');
    }
}

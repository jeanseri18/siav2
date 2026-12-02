<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RapportJournalierReunion extends Model
{
    protected $table = 'rapport_journalier_reunions';

    protected $fillable = [
        'rapport_journalier_id', 'type_reunion', 'lieu', 'heure_debut', 'heure_fin', 'participants', 'commentaire',
    ];

    public function rapport(): BelongsTo
    {
        return $this->belongsTo(RapportJournalier::class, 'rapport_journalier_id');
    }
}

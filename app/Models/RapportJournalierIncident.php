<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RapportJournalierIncident extends Model
{
    protected $table = 'rapport_journalier_incidents';

    protected $fillable = [
        'rapport_journalier_id', 'heure_exacte', 'lieu', 'type', 'personnes', 'description',
        'nature_blessures', 'degats_materiels', 'premiers_soins', 'prise_en_charge_medicale', 'lieu_prise_en_charge',
    ];

    protected $casts = [
        'premiers_soins' => 'boolean',
        'prise_en_charge_medicale' => 'boolean',
    ];

    public function rapport(): BelongsTo
    {
        return $this->belongsTo(RapportJournalier::class, 'rapport_journalier_id');
    }
}

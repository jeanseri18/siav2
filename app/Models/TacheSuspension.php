<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TacheSuspension extends Model
{
    protected $fillable = [
        'tache_id',
        'suspendu_le',
        'date_fin_avant',
        'reprise_le',
        'date_fin_nouvelle',
        'user_id',
    ];

    protected $casts = [
        'suspendu_le' => 'date',
        'date_fin_avant' => 'date',
        'reprise_le' => 'date',
        'date_fin_nouvelle' => 'date',
    ];

    public function tache()
    {
        return $this->belongsTo(Tache::class, 'tache_id');
    }
}

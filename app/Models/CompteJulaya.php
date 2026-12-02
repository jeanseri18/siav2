<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompteJulaya extends Model
{
    protected $table = 'comptes_julaya';

    protected $fillable = ['nom', 'actif', 'ordre'];

    protected $casts = [
        'actif' => 'boolean',
        'ordre' => 'integer',
    ];

    public function scopeActifs($query)
    {
        return $query->where('actif', true)->orderBy('ordre')->orderBy('nom');
    }
}

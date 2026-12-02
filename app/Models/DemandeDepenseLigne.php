<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemandeDepenseLigne extends Model
{
    protected $table = 'demande_depense_lignes';

    protected $fillable = [
        'demande_depense_id',
        'numero_ligne',
        'description',
        'unite',
        'quantite',
        'prix_unitaire_ht',
        'montant_ht',
    ];

    protected $casts = [
        'quantite' => 'decimal:3',
        'prix_unitaire_ht' => 'decimal:2',
        'montant_ht' => 'decimal:2',
    ];

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeDepense::class, 'demande_depense_id');
    }
}

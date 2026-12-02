<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LigneDemandeApprovisionnement extends Model
{
    use HasFactory;

    protected $table = 'lignes_demande_approvisionnement';

    protected $fillable = [
        'demande_approvisionnement_id',
        'article_id',
        'designation',
        'quantite_demandee',
        'quantite_approuvee',
        'commentaire'
    ];

    public function isPrestation(): bool
    {
        return $this->article_id === null;
    }

    public function getLibelleLigneAttribute(): string
    {
        if ($this->article) {
            return (string) $this->article->nom;
        }

        return (string) ($this->designation ?: 'Prestation');
    }

    protected $casts = [
        'quantite_demandee' => 'decimal:3',
        'quantite_approuvee' => 'decimal:3',
    ];

    public function demandeApprovisionnement()
    {
        return $this->belongsTo(DemandeApprovisionnement::class, 'demande_approvisionnement_id');
    }

    public function article()
    {
        return $this->belongsTo(Article::class, 'article_id');
    }
}
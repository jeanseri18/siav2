<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TacheCommentaire extends Model
{
    protected $table = 'tache_commentaires';

    protected $fillable = [
        'tache_id',
        'user_id',
        'commentaire',
    ];

    public function tache(): BelongsTo
    {
        return $this->belongsTo(Tache::class, 'tache_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getAuteurAttribute(): string
    {
        if (! $this->user) {
            return 'Utilisateur';
        }

        $nom = trim(($this->user->prenom ?? '').' '.($this->user->nom ?? ''));

        return $nom !== '' ? $nom : 'Utilisateur';
    }
}

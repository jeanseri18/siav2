<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RapportHebdomadaire extends Model
{
    protected $table = 'rapports_hebdomadaires';

    public const STATUT_EN_COURS = 'en_cours';
    public const STATUT_SOUMIS = 'soumis';
    public const STATUT_APPROUVE = 'approuve';
    public const STATUT_DIFFUSE = 'diffuse';

    protected $fillable = [
        'projet_id',
        'date_generation',
        'genere_par',
        'date_debut',
        'date_fin',
        'conducteur_travaux',
        'date_soumission',
        'date_approbation',
        'approuve_par',
        'date_diffusion',
        'statut',
        'commentaire',
        'contenu',
    ];

    protected $casts = [
        'date_generation' => 'date',
        'date_debut' => 'date',
        'date_fin' => 'date',
        'date_soumission' => 'datetime',
        'date_approbation' => 'datetime',
        'date_diffusion' => 'datetime',
    ];

    public function projet(): BelongsTo
    {
        return $this->belongsTo(Projet::class, 'projet_id');
    }

    public function generateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'genere_par');
    }

    public function approbateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approuve_par');
    }

    public function getStatutLabelAttribute(): string
    {
        return match ($this->statut) {
            self::STATUT_EN_COURS => 'En cours',
            self::STATUT_SOUMIS => 'Soumis',
            self::STATUT_APPROUVE => 'Approuvé',
            self::STATUT_DIFFUSE => 'Diffusé',
            default => $this->statut,
        };
    }

    public function getStatutBadgeAttribute(): string
    {
        return match ($this->statut) {
            self::STATUT_EN_COURS => 'secondary',
            self::STATUT_SOUMIS => 'info',
            self::STATUT_APPROUVE => 'success',
            self::STATUT_DIFFUSE => 'primary',
            default => 'secondary',
        };
    }

    public static function userDisplayName(?User $user): string
    {
        if (! $user) {
            return '—';
        }

        $nom = trim(($user->prenom ?? '').' '.($user->nom ?? ''));

        return $nom !== '' ? $nom : '—';
    }
}

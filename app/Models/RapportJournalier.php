<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RapportJournalier extends Model
{
    protected $table = 'rapports_journaliers';

    public const STATUT_BROUILLON = 'brouillon';
    public const STATUT_SOUMIS = 'soumis';
    public const STATUT_APPROUVE = 'approuve';
    public const STATUT_VALIDE = 'valide';

    protected $fillable = [
        'projet_id',
        'date_rapport',
        'conducteur_travaux',
        'chef_chantier',
        'conditions_climatiques',
        'pluie_heure_debut',
        'pluie_heure_fin',
        'statut',
        'created_by',
        'approuve_par',
        'valide_par',
        'date_soumission',
        'date_approbation',
        'date_validation',
    ];

    protected $casts = [
        'date_rapport' => 'date',
        'conditions_climatiques' => 'array',
        'date_soumission' => 'datetime',
        'date_approbation' => 'datetime',
        'date_validation' => 'datetime',
    ];

    public function projet(): BelongsTo
    {
        return $this->belongsTo(Projet::class, 'projet_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approuvePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approuve_par');
    }

    public function validePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    public static function userDisplayName(?User $user): string
    {
        if (! $user) {
            return '—';
        }

        $name = trim(($user->prenom ?? '').' '.($user->nom ?? ''));

        return $name !== '' ? $name : ($user->email ?: '—');
    }

    public function getStatutLabelAttribute(): string
    {
        return match ($this->statut) {
            self::STATUT_BROUILLON => 'Brouillon',
            self::STATUT_SOUMIS => 'Soumis',
            self::STATUT_APPROUVE => 'Approuvé',
            self::STATUT_VALIDE => 'Validé',
            default => ucfirst((string) $this->statut),
        };
    }

    public function reunions(): HasMany
    {
        return $this->hasMany(RapportJournalierReunion::class, 'rapport_journalier_id');
    }

    public function receptions(): HasMany
    {
        return $this->hasMany(RapportJournalierReception::class, 'rapport_journalier_id');
    }

    public function arrets(): HasMany
    {
        return $this->hasMany(RapportJournalierArret::class, 'rapport_journalier_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(RapportJournalierIncident::class, 'rapport_journalier_id');
    }

    public function travaux(): HasMany
    {
        return $this->hasMany(RapportJournalierTravail::class, 'rapport_journalier_id');
    }

    public function visiteurs(): HasMany
    {
        return $this->hasMany(RapportJournalierVisiteur::class, 'rapport_journalier_id');
    }
}

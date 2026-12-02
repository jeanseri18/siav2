<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanningVersion extends Model
{
    public const STATUT_BROUILLON = 'brouillon';
    public const STATUT_SOUMIS = 'soumis';
    public const STATUT_VALIDE = 'valide';
    public const STATUT_REFUSE = 'refuse';

    protected $fillable = [
        'contrat_id',
        'version',
        'statut',
        'source_version_id',
        'soumis_par',
        'soumis_at',
        'valide_par',
        'valide_at',
        'motif_refus',
    ];

    protected $casts = [
        'soumis_at' => 'datetime',
        'valide_at' => 'datetime',
    ];

    public function contrat(): BelongsTo
    {
        return $this->belongsTo(Contrat::class, 'contrat_id');
    }

    public function taches(): HasMany
    {
        return $this->hasMany(Planning::class, 'planning_version_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_version_id');
    }

    public function isEditable(): bool
    {
        return in_array($this->statut, [self::STATUT_BROUILLON], true);
    }

    public function getStatutLabelAttribute(): string
    {
        return [
            self::STATUT_BROUILLON => 'Brouillon',
            self::STATUT_SOUMIS => 'Soumis',
            self::STATUT_VALIDE => 'Validé',
            self::STATUT_REFUSE => 'Refusé',
        ][$this->statut] ?? $this->statut;
    }
}

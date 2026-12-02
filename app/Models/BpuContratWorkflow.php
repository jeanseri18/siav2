<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BpuContratWorkflow extends Model
{
    public const STATUT_EN_SAISIE = 'en_saisie';

    public const STATUT_ENREGISTRE_RT = 'enregistre_rt';

    public const STATUT_APPROUVE_RAF = 'approuve_raf';

    public const STATUT_VALIDE_DG = 'valide_dg';

    protected $table = 'bpu_contrat_workflows';

    protected $fillable = [
        'contrat_id',
        'statut',
        'enregistre_par',
        'enregistre_at',
        'approuve_par',
        'approuve_at',
        'valide_par',
        'valide_at',
        'deverrouille_par',
        'deverrouille_at',
    ];

    protected $casts = [
        'enregistre_at' => 'datetime',
        'approuve_at' => 'datetime',
        'valide_at' => 'datetime',
        'deverrouille_at' => 'datetime',
    ];

    public function contrat(): BelongsTo
    {
        return $this->belongsTo(Contrat::class);
    }

    public static function forContrat(int $contratId): self
    {
        return static::firstOrCreate(
            ['contrat_id' => $contratId],
            ['statut' => self::STATUT_EN_SAISIE]
        );
    }

    public function isValideDg(): bool
    {
        return $this->statut === self::STATUT_VALIDE_DG;
    }

    public function getStatutLabelAttribute(): string
    {
        return match ($this->statut) {
            self::STATUT_ENREGISTRE_RT => 'Enregistré (RT)',
            self::STATUT_APPROUVE_RAF => 'Approuvé (RAF)',
            self::STATUT_VALIDE_DG => 'Validé (DG)',
            default => 'En saisie',
        };
    }

    public function getStatutBadgeClassAttribute(): string
    {
        return match ($this->statut) {
            self::STATUT_ENREGISTRE_RT => 'warning',
            self::STATUT_APPROUVE_RAF => 'info',
            self::STATUT_VALIDE_DG => 'success',
            default => 'secondary',
        };
    }

    /**
     * Peut-on monter les lignes BPU sur un DQE ?
     */
    public function disponiblePourDqe(): bool
    {
        return $this->isValideDg();
    }

    /**
     * L'utilisateur peut-il modifier les lignes BPU de ce contrat ?
     */
    public function userCanEdit(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->role === 'admin') {
            return $this->statut !== self::STATUT_VALIDE_DG;
        }

        $role = User::normalizeRoleKey($user->role);

        return match ($this->statut) {
            self::STATUT_EN_SAISIE, self::STATUT_ENREGISTRE_RT => true,
            // Après approbation RAF : plus le collaborateur — seulement RAF / DG
            self::STATUT_APPROUVE_RAF => in_array($role, ['raf', 'dg'], true),
            // Après validation DG : personne (sauf déverrouillage DG)
            self::STATUT_VALIDE_DG => false,
            default => false,
        };
    }
}

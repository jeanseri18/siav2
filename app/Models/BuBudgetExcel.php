<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BuBudgetExcel extends Model
{
    use HasFactory;

    public const STATUT_NON_DEBUTE = 'non_debuté';

    public const STATUT_EN_COURS = 'en_cours';

    public const STATUT_VALIDE = 'valide';

    protected $table = 'bu_budget_excels';

    protected $fillable = [
        'bu_id',
        'annee',
        'statut',
        'valide_at',
        'valide_par',
    ];

    protected $casts = [
        'annee' => 'integer',
        'valide_at' => 'datetime',
    ];

    public function bu()
    {
        return $this->belongsTo(BU::class, 'bu_id');
    }

    public function values()
    {
        return $this->hasMany(BuBudgetExcelValue::class, 'bu_budget_excel_id');
    }

    public function rows()
    {
        return $this->hasMany(BuBudgetExcelRow::class, 'bu_budget_excel_id');
    }

    public function revisions()
    {
        return $this->hasMany(BuBudgetRevision::class, 'bu_budget_excel_id');
    }

    public function validePar()
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    public function revisionActive()
    {
        return $this->hasOne(BuBudgetRevision::class, 'bu_budget_excel_id')
            ->whereIn('statut', [
                BuBudgetRevision::STATUT_DEMANDE,
                BuBudgetRevision::STATUT_ACCEPTEE,
            ])
            ->latest('id');
    }

    public function revisionAcceptee()
    {
        return $this->hasOne(BuBudgetRevision::class, 'bu_budget_excel_id')
            ->where('statut', BuBudgetRevision::STATUT_ACCEPTEE)
            ->latest('id');
    }

    public function isNonDebute(): bool
    {
        return $this->statut === self::STATUT_NON_DEBUTE;
    }

    public function isEnCours(): bool
    {
        return $this->statut === self::STATUT_EN_COURS;
    }

    public function isValide(): bool
    {
        return $this->statut === self::STATUT_VALIDE;
    }

    /**
     * Éditable si non débuté / en cours, OU si une révision a été acceptée par le DG.
     */
    public function isEditable(): bool
    {
        if ($this->isNonDebute() || $this->isEnCours()) {
            return true;
        }

        return $this->revisions()
            ->where('statut', BuBudgetRevision::STATUT_ACCEPTEE)
            ->exists();
    }

    public function getStatutLabelAttribute(): string
    {
        return match ($this->statut) {
            self::STATUT_VALIDE => 'Validé',
            self::STATUT_NON_DEBUTE => 'Non débuté',
            default => 'En cours',
        };
    }

    public function getStatutBadgeClassAttribute(): string
    {
        return match ($this->statut) {
            self::STATUT_VALIDE => 'app-badge-success',
            self::STATUT_NON_DEBUTE => 'app-badge-secondary',
            default => 'app-badge-warning',
        };
    }

    /**
     * Statut initial selon le calendrier : année future = Non débuté, sinon En cours.
     */
    public static function statutInitialPourAnnee(int $annee, ?int $anneeCourante = null): string
    {
        $anneeCourante = $anneeCourante ?? (int) now()->format('Y');

        return $annee > $anneeCourante
            ? self::STATUT_NON_DEBUTE
            : self::STATUT_EN_COURS;
    }

    /**
     * Aligne Non débuté / En cours sur l'année civile (ne touche pas aux budgets validés).
     */
    public function syncStatutCalendaire(?int $anneeCourante = null): void
    {
        if ($this->isValide()) {
            return;
        }

        $attendu = self::statutInitialPourAnnee((int) $this->annee, $anneeCourante);
        if ($this->statut !== $attendu) {
            $this->forceFill(['statut' => $attendu])->save();
        }
    }
}

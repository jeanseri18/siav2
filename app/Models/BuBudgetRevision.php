<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuBudgetRevision extends Model
{
    public const STATUT_DEMANDE = 'demande';

    public const STATUT_ACCEPTEE = 'acceptee';

    public const STATUT_REFUSEE = 'refusee';

    public const STATUT_APPLIQUEE = 'appliquee';

    protected $table = 'bu_budget_revisions';

    protected $fillable = [
        'bu_budget_excel_id',
        'annee',
        'statut',
        'motif',
        'commentaire_decision',
        'demande_par',
        'decide_par',
        'demande_at',
        'decide_at',
        'applique_at',
    ];

    protected $casts = [
        'annee' => 'integer',
        'demande_at' => 'datetime',
        'decide_at' => 'datetime',
        'applique_at' => 'datetime',
    ];

    public function budget(): BelongsTo
    {
        return $this->belongsTo(BuBudgetExcel::class, 'bu_budget_excel_id');
    }

    public function demandeur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'demande_par');
    }

    public function decideur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decide_par');
    }

    public function isDemande(): bool
    {
        return $this->statut === self::STATUT_DEMANDE;
    }

    public function isAcceptee(): bool
    {
        return $this->statut === self::STATUT_ACCEPTEE;
    }

    public function getStatutLabelAttribute(): string
    {
        return match ($this->statut) {
            self::STATUT_DEMANDE => 'Demande en attente',
            self::STATUT_ACCEPTEE => 'Acceptée — révision ouverte',
            self::STATUT_REFUSEE => 'Refusée',
            self::STATUT_APPLIQUEE => 'Appliquée',
            default => $this->statut,
        };
    }
}

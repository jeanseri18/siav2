<?php

namespace App\Support;

use App\Models\BpuContratWorkflow;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class BpuWorkflowGuard
{
    public static function workflow(?int $contratId): ?BpuContratWorkflow
    {
        if (! $contratId) {
            return null;
        }

        return BpuContratWorkflow::forContrat($contratId);
    }

    public static function assertCanEdit(?int $contratId): void
    {
        // BPU utilitaires (sans contrat) : pas de workflow
        if (! $contratId) {
            return;
        }

        $wf = self::workflow($contratId);
        $user = Auth::user();

        if (! $wf->userCanEdit($user instanceof User ? $user : null)) {
            abort(403, self::lockMessage($wf));
        }
    }

    public static function assertDisponiblePourDqe(int $contratId): void
    {
        $wf = self::workflow($contratId);
        if (! $wf->disponiblePourDqe()) {
            abort(403, 'Le BPU du contrat doit d\'abord être validé par le DG avant d\'être monté sur un DQE.');
        }
    }

    public static function lockMessage(BpuContratWorkflow $wf): string
    {
        return match ($wf->statut) {
            BpuContratWorkflow::STATUT_APPROUVE_RAF => 'BPU approuvé par le RAF : le collaborateur ne peut plus modifier. Seuls le RAF ou le DG peuvent encore corriger.',
            BpuContratWorkflow::STATUT_VALIDE_DG => 'BPU validé par le DG : plus aucune modification possible. Seul le DG peut le rendre à nouveau modifiable.',
            default => 'Modification du BPU non autorisée pour votre profil à ce stade.',
        };
    }
}

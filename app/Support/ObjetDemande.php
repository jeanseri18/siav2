<?php

namespace App\Support;

use App\Models\BonCommande;
use App\Models\DemandeAchat;
use App\Models\DemandeApprovisionnement;
use App\Models\DemandeCotation;

/**
 * Héritage de « Objet de la demande » le long du flux DAP → DA → DC → BC.
 */
class ObjetDemande
{
    public static function depuisDap(?DemandeApprovisionnement $dap): ?string
    {
        $objet = trim((string) ($dap?->objet_demande ?? ''));

        return $objet !== '' ? $objet : null;
    }

    public static function depuisDa(?DemandeAchat $da): ?string
    {
        if (! $da) {
            return null;
        }

        $objet = trim((string) ($da->objet_demande ?? ''));
        if ($objet !== '') {
            return $objet;
        }

        $da->loadMissing('demandeApprovisionnement');

        return self::depuisDap($da->demandeApprovisionnement);
    }

    public static function depuisDc(?DemandeCotation $dc): ?string
    {
        if (! $dc) {
            return null;
        }

        $objet = trim((string) ($dc->objet_demande ?? ''));
        if ($objet !== '') {
            return $objet;
        }

        $dc->loadMissing('demandeAchat.demandeApprovisionnement');

        return self::depuisDa($dc->demandeAchat);
    }

    public static function depuisBc(?BonCommande $bc): ?string
    {
        if (! $bc) {
            return null;
        }

        $objet = trim((string) ($bc->objet_demande ?? ''));
        if ($objet !== '') {
            return $objet;
        }

        $bc->loadMissing([
            'demandeCotation.demandeAchat.demandeApprovisionnement',
            'demandeAchat.demandeApprovisionnement',
            'demandeApprovisionnement',
        ]);

        return self::depuisDc($bc->demandeCotation)
            ?: self::depuisDa($bc->demandeAchat)
            ?: self::depuisDap($bc->demandeApprovisionnement);
    }

    /**
     * Résout l'objet à enregistrer : saisie utilisateur, sinon héritage parent.
     */
    public static function resoudre(?string $saisi, ?string $herite): ?string
    {
        $saisi = trim((string) $saisi);
        if ($saisi !== '') {
            return $saisi;
        }

        $herite = trim((string) $herite);

        return $herite !== '' ? $herite : null;
    }
}

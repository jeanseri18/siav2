<?php

namespace App\Support;

use App\Models\BonCommande;
use App\Models\Projet;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Projet lié ou désignation libre « Hors projet / Autre ».
 */
final class ImputationProjet
{
    /**
     * @return array{0: ?int, 1: ?string} [projet_id, projet_autre]
     */
    public static function resoudre(Request $request, bool $obligatoire = false): array
    {
        $projetId = $request->input('projet_id');

        if ($projetId === 'autre' || $projetId === 'hors_projet') {
            $libelle = trim((string) $request->input('projet_autre'));
            if ($libelle === '') {
                throw ValidationException::withMessages([
                    'projet_autre' => 'Précisez la désignation hors projet (ex. : Transport matériaux, Siège SIA).',
                ]);
            }

            return [null, $libelle];
        }

        if ($projetId === null || $projetId === '') {
            if ($obligatoire) {
                throw ValidationException::withMessages([
                    'projet_id' => 'Le projet est obligatoire (ou choisissez « Hors projet »).',
                ]);
            }

            $libelle = trim((string) $request->input('projet_autre'));

            return [null, $libelle !== '' ? $libelle : null];
        }

        if (! Projet::whereKey($projetId)->exists()) {
            throw ValidationException::withMessages([
                'projet_id' => 'Projet introuvable.',
            ]);
        }

        return [(int) $projetId, null];
    }

    public static function libelleAffiche(?int $projetId, ?string $projetAutre, ?string $nomProjet = null): string
    {
        if ($nomProjet) {
            return $nomProjet;
        }
        if (filled($projetAutre)) {
            return 'Hors projet — '.$projetAutre;
        }
        if ($projetId) {
            return 'Projet #'.$projetId;
        }

        return '—';
    }

    /**
     * Libellé projet d'un BC : d'abord le BC, sinon DA / DAP / DC / demande de dépense d'origine.
     */
    public static function depuisBc(?BonCommande $bc): string
    {
        if (! $bc) {
            return '—';
        }

        $bc->loadMissing([
            'projet',
            'demandeAchat.projet',
            'demandeAchat.demandeApprovisionnement.projet',
            'demandeApprovisionnement.projet',
            'demandeCotation.demandeAchat.projet',
            'demandeCotation.demandeAchat.demandeApprovisionnement.projet',
            'demandeDepense.projet',
        ]);

        $candidats = [
            [$bc->projet_id, $bc->projet_autre, $bc->projet?->nom_projet],
            [
                $bc->demandeAchat?->projet_id,
                $bc->demandeAchat?->projet_autre,
                $bc->demandeAchat?->projet?->nom_projet,
            ],
            [
                $bc->demandeApprovisionnement?->projet_id,
                $bc->demandeApprovisionnement?->projet_autre ?? null,
                $bc->demandeApprovisionnement?->projet?->nom_projet,
            ],
            [
                $bc->demandeAchat?->demandeApprovisionnement?->projet_id,
                $bc->demandeAchat?->demandeApprovisionnement?->projet_autre ?? null,
                $bc->demandeAchat?->demandeApprovisionnement?->projet?->nom_projet,
            ],
            [
                $bc->demandeCotation?->demandeAchat?->projet_id,
                $bc->demandeCotation?->demandeAchat?->projet_autre,
                $bc->demandeCotation?->demandeAchat?->projet?->nom_projet,
            ],
            [
                $bc->demandeCotation?->demandeAchat?->demandeApprovisionnement?->projet_id,
                $bc->demandeCotation?->demandeAchat?->demandeApprovisionnement?->projet_autre ?? null,
                $bc->demandeCotation?->demandeAchat?->demandeApprovisionnement?->projet?->nom_projet,
            ],
            [
                $bc->demandeDepense?->projet_id,
                $bc->demandeDepense?->projet_autre,
                $bc->demandeDepense?->projet?->nom_projet,
            ],
        ];

        foreach ($candidats as [$projetId, $projetAutre, $nomProjet]) {
            $libelle = self::libelleAffiche(
                $projetId !== null ? (int) $projetId : null,
                $projetAutre,
                $nomProjet
            );
            if ($libelle !== '—') {
                return $libelle;
            }
        }

        return '—';
    }
}

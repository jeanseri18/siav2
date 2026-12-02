<?php

namespace App\Support;

use App\Models\JourFerie;
use App\Models\Projet;
use App\Models\RapportJournalier;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class RapportHebdomadaireSynthese
{
    /**
     * Construit une synthèse structurée à partir des RJ de la période.
     */
    public static function generer(Projet $projet, string $dateDebut, string $dateFin): array
    {
        $debut = Carbon::parse($dateDebut)->startOfDay();
        $fin = Carbon::parse($dateFin)->startOfDay();

        $journaliers = RapportJournalier::with([
            'reunions', 'receptions', 'arrets', 'incidents', 'travaux', 'visiteurs',
        ])
            ->where('projet_id', $projet->id)
            ->whereBetween('date_rapport', [$debut->toDateString(), $fin->toDateString()])
            ->orderBy('date_rapport')
            ->get();

        $feriesMap = JourFerie::mapEntre($debut, $fin);
        $joursCalendaires = $debut->diffInDays($fin) + 1;
        $joursOuvrables = JourFerie::compterJoursOuvrables($debut, $fin, $feriesMap);

        $joursAvecRj = $journaliers->pluck('date_rapport')
            ->filter()
            ->map(fn ($d) => Carbon::parse($d)->format('Y-m-d'))
            ->unique()
            ->values();

        $joursSansRj = [];
        foreach (CarbonPeriod::create($debut, $fin) as $day) {
            /** @var Carbon $day */
            if (JourFerie::estVerrouille($day, $feriesMap)) {
                continue;
            }
            $key = $day->format('Y-m-d');
            if (! $joursAvecRj->contains($key)) {
                $joursSansRj[] = $key;
            }
        }

        $climats = self::agregerClimats($journaliers);
        $reunions = self::collecterReunions($journaliers);
        $receptions = self::collecterReceptions($journaliers);
        $arrets = self::collecterArrets($journaliers);
        $incidents = self::collecterIncidents($journaliers);
        $travaux = self::collecterTravaux($journaliers);
        $visiteurs = self::collecterVisiteurs($journaliers);
        $chronologie = self::chronologie($journaliers, $debut, $fin, $feriesMap);

        $conducteurs = $journaliers->pluck('conducteur_travaux')->filter()->unique()->values()->all();
        $chefs = $journaliers->pluck('chef_chantier')->filter()->unique()->values()->all();

        $indicateurs = [
            'jours_calendaires' => $joursCalendaires,
            'jours_ouvrables' => $joursOuvrables,
            'nb_rj' => $journaliers->count(),
            'jours_couverts' => $joursAvecRj->count(),
            'jours_sans_rj' => count($joursSansRj),
            'taux_couverture' => $joursOuvrables > 0
                ? round(($joursAvecRj->count() / $joursOuvrables) * 100, 1)
                : 0,
            'nb_reunions' => $reunions->count(),
            'nb_receptions' => $receptions->count(),
            'nb_arrets' => $arrets->count(),
            'nb_incidents' => $incidents->count(),
            'nb_accidents' => $incidents->filter(fn ($r) => in_array(strtolower((string) ($r['type'] ?? '')), ['accident'], true))->count(),
            'nb_travaux' => $travaux->count(),
            'nb_lignes_travaux' => (int) $travaux->sum(fn ($t) => count($t['lignes'] ?? [])),
            'nb_visiteurs' => $visiteurs->count(),
            'effectif_ouvriers' => (int) $travaux->sum('nbre_ouvriers'),
            'effectif_aides' => (int) $travaux->sum('nbre_aides'),
            'taux_realisation_moyen' => $travaux->whereNotNull('taux_realisation')->avg('taux_realisation'),
        ];

        $alertes = self::alertes($indicateurs, $joursSansRj, $arrets, $incidents);
        $faitsMarquants = self::faitsMarquants($reunions, $receptions, $arrets, $incidents, $climats, $travaux, $visiteurs);
        $narratif = self::narratif($projet, $debut, $fin, $indicateurs, $climats, $alertes, $conducteurs, $chefs);

        return [
            'version' => 4,
            'genere_le' => now()->toIso8601String(),
            'projet' => [
                'id' => $projet->id,
                'nom' => $projet->nom,
            ],
            'periode' => [
                'debut' => $debut->toDateString(),
                'fin' => $fin->toDateString(),
                'libelle' => $debut->locale('fr')->isoFormat('D MMM').' → '.$fin->locale('fr')->isoFormat('D MMM YYYY'),
            ],
            'indicateurs' => $indicateurs,
            'narratif' => $narratif,
            'faits_marquants' => $faitsMarquants,
            'alertes' => $alertes,
            'climats' => $climats,
            'equipe' => [
                'conducteurs' => $conducteurs,
                'chefs_chantier' => $chefs,
            ],
            'jours_sans_rj' => $joursSansRj,
            'chronologie' => $chronologie,
            'reunions' => $reunions->all(),
            'receptions' => $receptions->all(),
            'arrets' => $arrets->all(),
            'incidents' => $incidents->all(),
            'travaux' => $travaux->all(),
            'visiteurs' => $visiteurs->all(),
            'rapports_journaliers_ids' => $journaliers->pluck('id')->all(),
            // compat ancienne vue
            'nb_rapports_journaliers' => $journaliers->count(),
            'resume' => $journaliers->map(fn ($r) => [
                'date' => optional($r->date_rapport)->format('Y-m-d'),
                'conducteur' => $r->conducteur_travaux,
                'chef' => $r->chef_chantier,
                'statut' => $r->statut,
                'climats' => $r->conditions_climatiques ?? [],
            ])->values()->all(),
        ];
    }

    private static function agregerClimats(Collection $journaliers): array
    {
        $counts = [];
        foreach ($journaliers as $rj) {
            foreach ((array) ($rj->conditions_climatiques ?? []) as $c) {
                $c = trim((string) $c);
                if ($c === '') {
                    continue;
                }
                $counts[$c] = ($counts[$c] ?? 0) + 1;
            }
        }
        arsort($counts);
        $total = array_sum($counts) ?: 1;

        return collect($counts)->map(fn ($n, $label) => [
            'label' => $label,
            'count' => $n,
            'pct' => round(($n / $total) * 100, 1),
        ])->values()->all();
    }

    private static function collecterReunions(Collection $journaliers): Collection
    {
        $rows = collect();
        foreach ($journaliers as $rj) {
            foreach ($rj->reunions as $r) {
                $rows->push([
                    'date' => optional($rj->date_rapport)->format('Y-m-d'),
                    'type_reunion' => $r->type_reunion,
                    'lieu' => $r->lieu,
                    'heure_debut' => $r->heure_debut ? substr((string) $r->heure_debut, 0, 5) : null,
                    'heure_fin' => $r->heure_fin ? substr((string) $r->heure_fin, 0, 5) : null,
                    'participants' => $r->participants,
                    'commentaire' => $r->commentaire,
                ]);
            }
        }

        return $rows;
    }

    private static function collecterReceptions(Collection $journaliers): Collection
    {
        $rows = collect();
        foreach ($journaliers as $rj) {
            foreach ($rj->receptions as $r) {
                $rows->push([
                    'date' => optional($rj->date_rapport)->format('Y-m-d'),
                    'ouvrage' => $r->ouvrage,
                    'receptionne' => $r->receptionne,
                    'details_reserves' => $r->details_reserves,
                    'representant_mo' => $r->representant_mo,
                    'representant_bc' => $r->representant_bc,
                    'representant_sia' => $r->representant_sia,
                ]);
            }
        }

        return $rows;
    }

    private static function collecterArrets(Collection $journaliers): Collection
    {
        $rows = collect();
        foreach ($journaliers as $rj) {
            foreach ($rj->arrets as $r) {
                $rows->push([
                    'date' => optional($rj->date_rapport)->format('Y-m-d'),
                    'demande_par' => $r->demande_par,
                    'motif' => $r->motif,
                    'caractere' => $r->caractere,
                    'heure_debut' => $r->heure_debut ? substr((string) $r->heure_debut, 0, 5) : null,
                    'heure_reprise' => $r->heure_reprise ? substr((string) $r->heure_reprise, 0, 5) : null,
                    'condition_reprise' => $r->condition_reprise,
                ]);
            }
        }

        return $rows;
    }

    private static function collecterIncidents(Collection $journaliers): Collection
    {
        $rows = collect();
        foreach ($journaliers as $rj) {
            foreach ($rj->incidents as $r) {
                $rows->push([
                    'date' => optional($rj->date_rapport)->format('Y-m-d'),
                    'heure_exacte' => $r->heure_exacte ? substr((string) $r->heure_exacte, 0, 5) : null,
                    'lieu' => $r->lieu,
                    'type' => $r->type,
                    'personnes' => $r->personnes,
                    'description' => $r->description,
                    'nature_blessures' => $r->nature_blessures,
                    'degats_materiels' => $r->degats_materiels,
                ]);
            }
        }

        return $rows;
    }

    private static function chronologie(Collection $journaliers, Carbon $debut, Carbon $fin, array $feriesMap): array
    {
        $byDate = $journaliers->keyBy(fn ($r) => optional($r->date_rapport)->format('Y-m-d'));
        $out = [];

        foreach (CarbonPeriod::create($debut, $fin) as $day) {
            /** @var Carbon $day */
            $key = $day->format('Y-m-d');
            $locked = JourFerie::estVerrouille($day, $feriesMap);
            $rj = $byDate->get($key);

            $out[] = [
                'date' => $key,
                'date_fr' => $day->format('d/m'),
                'jour' => $day->locale('fr')->isoFormat('ddd'),
                'locked' => $locked,
                'lock_reason' => $day->isSunday() ? 'Dimanche' : ($feriesMap[$key] ?? null),
                'has_rj' => (bool) $rj,
                'statut' => $rj?->statut,
                'climats' => $rj?->conditions_climatiques ?? [],
                'nb_reunions' => $rj ? $rj->reunions->count() : 0,
                'nb_receptions' => $rj ? $rj->receptions->count() : 0,
                'nb_arrets' => $rj ? $rj->arrets->count() : 0,
                'nb_incidents' => $rj ? $rj->incidents->count() : 0,
                'nb_travaux' => $rj ? $rj->travaux->count() : 0,
                'nb_visiteurs' => $rj ? $rj->visiteurs->count() : 0,
            ];
        }

        return $out;
    }

    private static function collecterTravaux(Collection $journaliers): Collection
    {
        $rows = collect();
        foreach ($journaliers as $rj) {
            $date = optional($rj->date_rapport)->format('Y-m-d');
            foreach ($rj->travaux as $r) {
                $lignes = self::lignesTravauxDepuisConsommations($r->consommations_json ?? []);

                // Anciens RJ sans consommations structurées : une ligne de repli.
                if ($lignes === []) {
                    $com = trim((string) ($r->travaux_executes ?? ''));
                    $taux = $r->taux_realisation !== null ? (float) $r->taux_realisation : null;
                    if ($com !== '' || $taux !== null) {
                        $lignes[] = self::ligneTravauxChemin([
                            'categorie_libelle' => '',
                            'sous_categorie_libelle' => '',
                            'rubrique_libelle' => '',
                            'commentaire' => $com,
                            'taux_avancement' => $taux,
                        ]);
                    }
                }

                $rows->push([
                    'date' => $date,
                    'corps_metier' => $r->corps_metier_libelle ?: 'Corps de métier',
                    'materiaux_disponible' => $r->materiaux_disponible,
                    'nbre_ouvriers' => (int) $r->nbre_ouvriers,
                    'nbre_aides' => (int) $r->nbre_aides,
                    'travaux_executes' => $r->travaux_executes,
                    'taux_realisation' => $r->taux_realisation !== null ? (float) $r->taux_realisation : null,
                    'chef' => trim(($r->chef_chantier_nom ?? '').' '.($r->chef_chantier_prenom ?? '')),
                    'lignes' => $lignes,
                ]);
            }
        }

        return $rows
            ->sortBy(fn ($row) => mb_strtolower((string) ($row['corps_metier'] ?? '')).'|'.($row['date'] ?? ''))
            ->values();
    }

    /**
     * Transforme les consommations RJ en lignes
     * « Catégorie\Sous-catégorie\Rubrique\Commentaire\taux ».
     *
     * @param  mixed  $consommations
     * @return list<array{categorie:string,sous_categorie:string,rubrique:string,commentaire:string,taux:?float,chemin:string}>
     */
    private static function lignesTravauxDepuisConsommations($consommations): array
    {
        if (! is_array($consommations)) {
            return [];
        }

        $out = [];
        foreach ($consommations as $bloc) {
            if (! is_array($bloc)) {
                continue;
            }
            $ligne = self::ligneTravauxChemin($bloc);
            if (($ligne['chemin'] ?? '') === '') {
                continue;
            }
            $out[] = $ligne;
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $bloc
     * @return array{categorie:string,sous_categorie:string,rubrique:string,commentaire:string,taux:?float,chemin:string}
     */
    private static function ligneTravauxChemin(array $bloc): array
    {
        $cat = trim((string) ($bloc['categorie_libelle'] ?? ''));
        $sous = trim((string) ($bloc['sous_categorie_libelle'] ?? ''));
        $rub = trim((string) ($bloc['rubrique_libelle'] ?? ''));
        $com = trim((string) ($bloc['commentaire'] ?? ''));
        $tauxRaw = $bloc['taux_avancement'] ?? null;
        $taux = ($tauxRaw !== null && $tauxRaw !== '') ? (float) $tauxRaw : null;
        $tauxStr = $taux !== null ? number_format($taux, 1, ',', ' ').' %' : '';

        $parts = array_values(array_filter(
            [$cat, $sous, $rub, $com, $tauxStr],
            fn ($p) => $p !== ''
        ));

        return [
            'categorie' => $cat,
            'sous_categorie' => $sous,
            'rubrique' => $rub,
            'commentaire' => $com,
            'taux' => $taux,
            'chemin' => implode('\\', $parts),
        ];
    }

    private static function collecterVisiteurs(Collection $journaliers): Collection
    {
        $rows = collect();
        foreach ($journaliers as $rj) {
            foreach ($rj->visiteurs as $r) {
                $rows->push([
                    'date' => optional($rj->date_rapport)->format('Y-m-d'),
                    'nom' => trim(($r->prenom ?? '').' '.($r->nom ?? '')),
                    'fonction' => $r->fonction,
                    'entreprise' => $r->entreprise,
                    'motif' => $r->motif,
                    'observation' => $r->observation,
                    'heure_debut' => $r->heure_debut ? substr((string) $r->heure_debut, 0, 5) : null,
                    'heure_fin' => $r->heure_fin ? substr((string) $r->heure_fin, 0, 5) : null,
                ]);
            }
        }

        return $rows;
    }

    private static function alertes(array $ind, array $joursSansRj, Collection $arrets, Collection $incidents): array
    {
        $alertes = [];

        if ($ind['nb_rj'] === 0) {
            $alertes[] = [
                'niveau' => 'warning',
                'texte' => 'Aucun rapport journalier sur la période — synthèse limitée.',
            ];
        }

        if ($ind['jours_sans_rj'] > 0 && $ind['nb_rj'] > 0) {
            $alertes[] = [
                'niveau' => 'info',
                'texte' => $ind['jours_sans_rj'].' jour(s) ouvrable(s) sans rapport journalier'
                    .' ('.collect($joursSansRj)->map(fn ($d) => Carbon::parse($d)->format('d/m'))->take(5)->implode(', ')
                    .($ind['jours_sans_rj'] > 5 ? '…' : '').').',
            ];
        }

        if ($ind['nb_arrets'] > 0) {
            $alertes[] = [
                'niveau' => 'warning',
                'texte' => $ind['nb_arrets'].' arrêt(s) de travaux signalé(s) sur la période.',
            ];
        }

        if ($ind['nb_incidents'] > 0) {
            $alertes[] = [
                'niveau' => $ind['nb_accidents'] > 0 ? 'danger' : 'warning',
                'texte' => $ind['nb_incidents'].' incident(s)/accident(s) dont '.$ind['nb_accidents'].' accident(s).',
            ];
        }

        if ($ind['taux_couverture'] >= 100 && $ind['nb_rj'] > 0) {
            $alertes[] = [
                'niveau' => 'success',
                'texte' => 'Couverture complète des jours ouvrables — excellent suivi documentaire.',
            ];
        }

        return $alertes;
    }

    private static function faitsMarquants(
        Collection $reunions,
        Collection $receptions,
        Collection $arrets,
        Collection $incidents,
        array $climats,
        Collection $travaux,
        Collection $visiteurs
    ): array {
        $faits = [];

        if ($reunions->isNotEmpty()) {
            $faits[] = $reunions->count().' réunion(s) de chantier tenues.';
        }
        if ($receptions->isNotEmpty()) {
            $avecReserve = $receptions->filter(fn ($r) => in_array($r['receptionne'] ?? '', [
                'avec réserve', 'Réceptionné avec réserve',
            ], true))->count();
            $faits[] = $receptions->count().' réception(s) d\'ouvrage'
                .($avecReserve ? " dont {$avecReserve} avec réserve" : '').'.';
        }
        if ($arrets->isNotEmpty()) {
            $premier = $arrets->first();
            $faits[] = 'Arrêt notable le '.Carbon::parse($premier['date'])->format('d/m')
                .' — '.($premier['motif'] ?: 'motif non précisé').'.';
        }
        if ($incidents->isNotEmpty()) {
            $faits[] = 'Vigilance HSE : '.$incidents->count().' événement(s) à traiter / capitaliser.';
        }
        if ($travaux->isNotEmpty()) {
            $moy = $travaux->whereNotNull('taux_realisation')->avg('taux_realisation');
            $faits[] = $travaux->count().' ligne(s) de travaux réalisés'
                .($moy !== null ? ' — taux moyen '.round((float) $moy, 1).' %' : '').'.';
        }
        if ($visiteurs->isNotEmpty()) {
            $faits[] = $visiteurs->count().' visiteur(s) accueilli(s) sur chantier.';
        }
        if (! empty($climats)) {
            $top = $climats[0];
            $faits[] = 'Climat dominant : '.$top['label'].' ('.$top['pct'].' %).';
        }
        if (empty($faits)) {
            $faits[] = 'Semaine sans événement majeur déclaré dans les rapports journaliers.';
        }

        return $faits;
    }

    private static function narratif(
        Projet $projet,
        Carbon $debut,
        Carbon $fin,
        array $ind,
        array $climats,
        array $alertes,
        array $conducteurs,
        array $chefs
    ): string {
        $periode = $debut->locale('fr')->isoFormat('D MMMM').' au '.$fin->locale('fr')->isoFormat('D MMMM YYYY');
        $climatTxt = ! empty($climats)
            ? 'Conditions climatiques dominantes : '.$climats[0]['label'].'.'
            : 'Conditions climatiques non renseignées.';

        $equipe = [];
        if ($conducteurs) {
            $equipe[] = 'conducteur(s) '.implode(', ', $conducteurs);
        }
        if ($chefs) {
            $equipe[] = 'chef(s) de chantier '.implode(', ', $chefs);
        }
        $equipeTxt = $equipe ? 'Encadrement : '.implode(' ; ', $equipe).'.' : '';

        $activite = sprintf(
            'Sur %d jour(s) ouvrable(s), %d rapport(s) journalier(s) ont été consolidés (couverture %.0f %%); '
            .'%d réunion(s), %d réception(s), %d arrêt(s), %d incident(s)/accident(s), '
            .'%d ligne(s) de travaux et %d visiteur(s) recensés.',
            $ind['jours_ouvrables'],
            $ind['nb_rj'],
            $ind['taux_couverture'],
            $ind['nb_reunions'],
            $ind['nb_receptions'],
            $ind['nb_arrets'],
            $ind['nb_incidents'],
            $ind['nb_travaux'] ?? 0,
            $ind['nb_visiteurs'] ?? 0
        );

        $ton = 'La période s\'est déroulée sans alerte majeure.';
        foreach ($alertes as $a) {
            if (($a['niveau'] ?? '') === 'danger') {
                $ton = 'Attention particulière requise suite à un ou plusieurs accidents signalés.';
                break;
            }
            if (($a['niveau'] ?? '') === 'warning' && str_contains($a['texte'] ?? '', 'arrêt')) {
                $ton = 'La productivité a pu être affectée par des arrêts de travaux.';
            }
        }

        return trim(sprintf(
            'Synthèse hebdomadaire du projet « %s » pour la période du %s. %s %s %s %s',
            $projet->nom,
            $periode,
            $activite,
            $climatTxt,
            $equipeTxt,
            $ton
        ));
    }
}

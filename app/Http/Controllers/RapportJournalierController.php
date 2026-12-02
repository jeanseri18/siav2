<?php

namespace App\Http\Controllers;

use App\Models\Contrat;
use App\Models\CorpMetier;
use App\Models\DebourseChantier;
use App\Models\DebourseChantierParent;
use App\Models\Prestation;
use App\Models\Projet;
use App\Models\RapportJournalier;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RapportJournalierController extends Controller
{
    private function projetCourant(): ?Projet
    {
        $projetId = session('projet_id');

        return $projetId ? Projet::find($projetId) : null;
    }

    private function corpsMetiersDuProjet(Projet $projet)
    {
        $contratIds = Contrat::where('id_projet', $projet->id)->pluck('id');
        $ids = Prestation::whereIn('id_contrat', $contratIds)
            ->whereNotNull('corps_metier_id')
            ->distinct()
            ->pluck('corps_metier_id');

        return CorpMetier::whereIn('id', $ids)->orderBy('nom')->get();
    }

    private function conducteurDuProjet(Projet $projet): ?string
    {
        $projet->loadMissing('conducteurTravaux');
        $user = $projet->conducteurTravaux;
        if (! $user) {
            return null;
        }

        return trim(($user->prenom ?? '').' '.($user->nom ?? '')) ?: ($user->email ?: null);
    }

    /**
     * Chefs chantier distincts issus des contrats du projet.
     */
    private function chefsChantierDuProjet(Projet $projet): Collection
    {
        $contrats = Contrat::with('chefChantier')
            ->where('id_projet', $projet->id)
            ->whereNotNull('chef_chantier_id')
            ->get();

        $byUser = [];
        foreach ($contrats as $contrat) {
            $chef = $contrat->chefChantier;
            if (! $chef) {
                continue;
            }
            $id = $chef->id;
            if (! isset($byUser[$id])) {
                $byUser[$id] = [
                    'user' => $chef,
                    'nom' => trim(($chef->prenom ?? '').' '.($chef->nom ?? '')),
                    'email' => $chef->email,
                    'telephone' => $chef->telephone,
                    'contrats' => [],
                ];
            }
            $byUser[$id]['contrats'][] = $contrat->ref_contrat ?: ('#'.$contrat->id);
        }

        return collect($byUser)->values();
    }

    private function libelleChefsChantier(Collection $chefs): ?string
    {
        if ($chefs->isEmpty()) {
            return null;
        }

        $label = $chefs->map(fn ($row) => $row['nom'] ?: 'Chef chantier')->implode(' ; ');

        return \Illuminate\Support\Str::limit($label, 250, '…');
    }

    public function index()
    {
        $projet = $this->projetCourant();
        if (! $projet) {
            return redirect()->route('projets.index')
                ->with('error', 'Sélectionnez un projet pour accéder aux rapports journaliers.');
        }

        return redirect()->route('rapports.index', ['tab' => 'journaliers']);
    }

    public function create()
    {
        $projet = $this->projetCourant();
        if (! $projet) {
            return redirect()->route('projets.index')
                ->with('error', 'Sélectionnez un projet.');
        }

        $contrats = Contrat::with('chefChantier')->where('id_projet', $projet->id)->orderBy('ref_contrat')->get();
        $corpsMetiers = $this->corpsMetiersDuProjet($projet);
        $conducteurAuto = $this->conducteurDuProjet($projet);
        $chefsChantier = $this->chefsChantierDuProjet($projet);
        $creePar = Auth::user();

        return view('rapports_journaliers.create', compact(
            'projet', 'contrats', 'corpsMetiers', 'conducteurAuto', 'chefsChantier', 'creePar'
        ));
    }

    public function store(Request $request)
    {
        $projet = $this->projetCourant();
        if (! $projet) {
            return back()->withInput()->withErrors(['error' => 'Aucun projet sélectionné.']);
        }

        $data = $this->validateRapport($request);
        $climat = $this->climatPayload($request, $data);
        $chefsChantier = $this->chefsChantierDuProjet($projet);

        DB::beginTransaction();
        try {
            $rapport = RapportJournalier::create([
                'projet_id' => $projet->id,
                'date_rapport' => $data['date_rapport'],
                'conducteur_travaux' => $this->conducteurDuProjet($projet),
                'chef_chantier' => $this->libelleChefsChantier($chefsChantier),
                'conditions_climatiques' => $climat['conditions'],
                'pluie_heure_debut' => $climat['debut'],
                'pluie_heure_fin' => $climat['fin'],
                'statut' => $data['statut'] ?? 'brouillon',
                'created_by' => Auth::id(),
            ]);

            $this->syncChildren($rapport, $request);
            DB::commit();

            return redirect()->route('rapports-journaliers.show', $rapport)
                ->with('success', 'Rapport journalier créé.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function show(RapportJournalier $rapports_journalier)
    {
        $rapport = $rapports_journalier->load([
            'reunions', 'receptions', 'arrets', 'incidents', 'travaux', 'visiteurs',
            'projet.conducteurTravaux', 'createdBy',
        ]);
        $projet = $rapport->projet;
        $chefsChantier = $projet ? $this->chefsChantierDuProjet($projet) : collect();

        return view('rapports_journaliers.show', compact('rapport', 'projet', 'chefsChantier'));
    }

    public function edit(RapportJournalier $rapports_journalier)
    {
        $rapport = $rapports_journalier->load([
            'reunions', 'receptions', 'arrets', 'incidents', 'travaux', 'visiteurs', 'createdBy',
        ]);
        $projet = $rapport->projet;
        $contrats = Contrat::with('chefChantier')->where('id_projet', $projet->id)->orderBy('ref_contrat')->get();
        $corpsMetiers = $this->corpsMetiersDuProjet($projet);
        $conducteurAuto = $this->conducteurDuProjet($projet);
        $chefsChantier = $this->chefsChantierDuProjet($projet);
        $creePar = $rapport->createdBy;

        return view('rapports_journaliers.edit', compact(
            'rapport', 'projet', 'contrats', 'corpsMetiers', 'conducteurAuto', 'chefsChantier', 'creePar'
        ));
    }

    public function update(Request $request, RapportJournalier $rapports_journalier)
    {
        $data = $this->validateRapport($request);
        $climat = $this->climatPayload($request, $data);
        $projet = $rapports_journalier->projet;
        $chefsChantier = $projet ? $this->chefsChantierDuProjet($projet) : collect();

        DB::beginTransaction();
        try {
            $rapports_journalier->update([
                'date_rapport' => $data['date_rapport'],
                'conducteur_travaux' => $projet ? $this->conducteurDuProjet($projet) : $rapports_journalier->conducteur_travaux,
                'chef_chantier' => $this->libelleChefsChantier($chefsChantier) ?? $rapports_journalier->chef_chantier,
                'conditions_climatiques' => $climat['conditions'],
                'pluie_heure_debut' => $climat['debut'],
                'pluie_heure_fin' => $climat['fin'],
                'statut' => $data['statut'] ?? $rapports_journalier->statut,
            ]);

            $rapports_journalier->reunions()->delete();
            $rapports_journalier->receptions()->delete();
            $rapports_journalier->arrets()->delete();
            $rapports_journalier->incidents()->delete();
            $rapports_journalier->travaux()->delete();
            $rapports_journalier->visiteurs()->delete();
            $this->syncChildren($rapports_journalier, $request);

            DB::commit();

            return redirect()->route('rapports-journaliers.show', $rapports_journalier)
                ->with('success', 'Rapport journalier mis à jour.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy(RapportJournalier $rapports_journalier)
    {
        if ($rapports_journalier->statut !== RapportJournalier::STATUT_BROUILLON) {
            return back()->with('error', 'Seuls les brouillons peuvent être supprimés.');
        }

        $rapports_journalier->delete();

        return redirect()->route('rapports.index', ['tab' => 'journaliers'])
            ->with('success', 'Rapport journalier supprimé.');
    }

    public function soumettre(RapportJournalier $rapports_journalier)
    {
        if ($rapports_journalier->statut !== RapportJournalier::STATUT_BROUILLON) {
            return back()->with('error', 'Seul un brouillon peut être soumis.');
        }

        $rapports_journalier->update([
            'statut' => RapportJournalier::STATUT_SOUMIS,
            'date_soumission' => now(),
        ]);

        return back()->with('success', 'Rapport soumis.');
    }

    public function approuver(RapportJournalier $rapports_journalier)
    {
        if ($rapports_journalier->statut !== RapportJournalier::STATUT_SOUMIS) {
            return back()->with('error', 'Seul un rapport soumis peut être approuvé.');
        }

        $rapports_journalier->update([
            'statut' => RapportJournalier::STATUT_APPROUVE,
            'approuve_par' => Auth::id(),
            'date_approbation' => now(),
        ]);

        return back()->with('success', 'Rapport approuvé.');
    }

    public function valider(RapportJournalier $rapports_journalier)
    {
        if ($rapports_journalier->statut !== RapportJournalier::STATUT_APPROUVE) {
            return back()->with('error', 'Seul un rapport approuvé peut être validé.');
        }

        $rapports_journalier->update([
            'statut' => RapportJournalier::STATUT_VALIDE,
            'valide_par' => Auth::id(),
            'date_validation' => now(),
        ]);

        return back()->with('success', 'Rapport validé.');
    }

    private function climatPayload(Request $request, array $data): array
    {
        $choix = $data['condition_climatique'] ?? null;
        $orageux = 'Pluvieux orageux (arrêt des travaux)';
        if ($choix === $orageux) {
            $debut = $request->input('pluie_heure_debut');
            $fin = $request->input('pluie_heure_fin');
            if (! $debut || ! $fin) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'pluie_heure_debut' => 'Indiquez l\'heure de début et l\'heure de fin de la pluie.',
                ]);
            }
            if ($fin <= $debut) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'pluie_heure_fin' => 'L\'heure de fin doit être après l\'heure de début.',
                ]);
            }

            return ['conditions' => [$choix], 'debut' => $debut, 'fin' => $fin];
        }

        return ['conditions' => $choix ? [$choix] : [], 'debut' => null, 'fin' => null];
    }

    /**
     * Hiérarchie Catégorie > Sous-catégorie > Rubrique > lignes articles
     * issue du déboursé chantier du contrat.
     */
    public function debourseHierarchie(Contrat $contrat)
    {
        $parentIds = DebourseChantierParent::where('contrat_id', $contrat->id)->pluck('id');
        $lignes = DebourseChantier::with(['rubrique.sousCategorie.categorie', 'article'])
            ->whereIn('parent_id', $parentIds)
            ->whereNotNull('rubrique_id')
            ->orderBy('id')
            ->get();

        $categories = [];
        foreach ($lignes as $ligne) {
            $rubrique = $ligne->rubrique;
            $sous = $rubrique?->sousCategorie;
            $cat = $sous?->categorie;
            if (! $rubrique || ! $sous || ! $cat) {
                continue;
            }

            $catId = (int) $cat->id;
            $sousId = (int) $sous->id;
            $rubId = (int) $rubrique->id;

            if (! isset($categories[$catId])) {
                $categories[$catId] = [
                    'id' => $catId,
                    'nom' => $cat->nom ?? ('Catégorie #'.$catId),
                    'sous_categories' => [],
                ];
            }
            if (! isset($categories[$catId]['sous_categories'][$sousId])) {
                $categories[$catId]['sous_categories'][$sousId] = [
                    'id' => $sousId,
                    'nom' => $sous->nom ?? ('Sous-catégorie #'.$sousId),
                    'rubriques' => [],
                ];
            }
            if (! isset($categories[$catId]['sous_categories'][$sousId]['rubriques'][$rubId])) {
                $categories[$catId]['sous_categories'][$sousId]['rubriques'][$rubId] = [
                    'id' => $rubId,
                    'nom' => $rubrique->nom ?? ('Rubrique #'.$rubId),
                    'articles' => [],
                ];
            }

            $categories[$catId]['sous_categories'][$sousId]['rubriques'][$rubId]['articles'][] = [
                'debourse_ligne_id' => $ligne->id,
                'article_id' => $ligne->article_id,
                'designation' => $ligne->designation
                    ?: ($ligne->article?->designation ?? $ligne->article?->nom ?? 'Article'),
                'unite' => $ligne->unite ?: ($ligne->article?->unite ?? ''),
                'quantite_prevue' => (float) ($ligne->quantite ?? 0),
            ];
        }

        $payload = array_values(array_map(function (array $cat) {
            $cat['sous_categories'] = array_values(array_map(function (array $sous) {
                $sous['rubriques'] = array_values($sous['rubriques']);

                return $sous;
            }, $cat['sous_categories']));

            return $cat;
        }, $categories));

        $contrat->loadMissing('chefChantier');
        $chef = $contrat->chefChantier;

        return response()->json([
            'success' => true,
            'contrat_id' => $contrat->id,
            'chef' => [
                'nom' => $chef->nom ?? '',
                'prenom' => $chef->prenom ?? '',
                'email' => $chef->email ?? '',
                'contact' => $chef->telephone ?? '',
            ],
            'categories' => $payload,
        ]);
    }

    private function validateRapport(Request $request): array
    {
        $data = $request->validate([
            'date_rapport' => 'required|date',
            'statut' => 'nullable|in:brouillon,soumis,approuve,valide',
            'condition_climatique' => 'nullable|string|max:80',
            'pluie_heure_debut' => 'nullable|date_format:H:i',
            'pluie_heure_fin' => 'nullable|date_format:H:i',
            'reunions' => 'nullable|array',
            'receptions' => 'nullable|array',
            'arrets' => 'nullable|array',
            'incidents' => 'nullable|array',
            'travaux' => 'nullable|array',
            'travaux.*.contrat_id' => 'nullable|integer',
            'travaux.*.corps_metier_id' => 'nullable|integer',
            'travaux.*.materiaux_disponible' => 'nullable|string|max:50',
            'travaux.*.taux_realisation' => 'nullable|numeric|min:0|max:100',
            'travaux.*.consommations' => 'nullable|array',
            'visiteurs' => 'nullable|array',
        ]);

        foreach ($request->input('travaux', []) as $index => $row) {
            if ($this->rowEmpty($row, ['contrat_id', 'corps_metier_id', 'materiaux_disponible', 'taux_realisation', 'travaux_executes', 'chef_chantier_nom'])) {
                continue;
            }
            foreach (['contrat_id' => 'Contrat', 'corps_metier_id' => 'Corps de métier', 'materiaux_disponible' => 'Matériaux disponibles', 'taux_realisation' => 'Taux de réalisation'] as $field => $label) {
                if ($row[$field] === null || $row[$field] === '') {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "travaux.$index.$field" => "Le champ « $label » est obligatoire pour chaque ligne de travaux.",
                    ]);
                }
            }
        }

        return $data;
    }

    private function syncChildren(RapportJournalier $rapport, Request $request): void
    {
        foreach ($request->input('reunions', []) as $row) {
            if ($this->rowEmpty($row, ['type_reunion', 'lieu', 'commentaire', 'participants'])) {
                continue;
            }
            $rapport->reunions()->create([
                'type_reunion' => $row['type_reunion'] ?? null,
                'lieu' => $row['lieu'] ?? null,
                'heure_debut' => $row['heure_debut'] ?? null,
                'heure_fin' => $row['heure_fin'] ?? null,
                'participants' => $row['participants'] ?? null,
                'commentaire' => $row['commentaire'] ?? null,
            ]);
        }

        foreach ($request->input('receptions', []) as $row) {
            if ($this->rowEmpty($row, ['ouvrage', 'receptionne', 'details_reserves'])) {
                continue;
            }
            $rapport->receptions()->create([
                'contrat_id' => $row['contrat_id'] ?? null,
                'representant_mo' => $row['representant_mo'] ?? null,
                'representant_bc' => $row['representant_bc'] ?? null,
                'representant_sia' => $row['representant_sia'] ?? null,
                'ouvrage' => $row['ouvrage'] ?? null,
                'receptionne' => $row['receptionne'] ?? null,
                'details_reserves' => $row['details_reserves'] ?? null,
                'heure_debut' => $row['heure_debut'] ?? null,
                'heure_fin' => $row['heure_fin'] ?? null,
            ]);
        }

        foreach ($request->input('arrets', []) as $row) {
            if ($this->rowEmpty($row, ['motif', 'demande_par', 'condition_reprise'])) {
                continue;
            }
            $rapport->arrets()->create([
                'contrat_id' => $row['contrat_id'] ?? null,
                'demande_par' => $row['demande_par'] ?? null,
                'demande_par_autre' => $row['demande_par_autre'] ?? null,
                'motif' => $row['motif'] ?? null,
                'caractere' => $row['caractere'] ?? null,
                'heure_debut' => $row['heure_debut'] ?? null,
                'condition_reprise' => $row['condition_reprise'] ?? null,
                'heure_reprise' => $row['heure_reprise'] ?? null,
            ]);
        }

        foreach ($request->input('incidents', []) as $row) {
            if ($this->rowEmpty($row, ['description', 'lieu', 'type', 'personnes'])) {
                continue;
            }
            $rapport->incidents()->create([
                'heure_exacte' => $row['heure_exacte'] ?? null,
                'lieu' => $row['lieu'] ?? null,
                'type' => $row['type'] ?? null,
                'personnes' => $row['personnes'] ?? null,
                'description' => $row['description'] ?? null,
                'nature_blessures' => $row['nature_blessures'] ?? null,
                'degats_materiels' => $row['degats_materiels'] ?? null,
                'premiers_soins' => isset($row['premiers_soins']) && $row['premiers_soins'] !== ''
                    ? (bool) $row['premiers_soins'] : null,
                'prise_en_charge_medicale' => isset($row['prise_en_charge_medicale']) && $row['prise_en_charge_medicale'] !== ''
                    ? (bool) $row['prise_en_charge_medicale'] : null,
                'lieu_prise_en_charge' => $row['lieu_prise_en_charge'] ?? null,
            ]);
        }

        foreach ($request->input('travaux', []) as $row) {
            if ($this->rowEmpty($row, ['travaux_executes', 'corps_metier_id', 'chef_chantier_nom', 'materiaux_disponible', 'contrat_id', 'taux_realisation'])) {
                continue;
            }
            $corpsId = $row['corps_metier_id'] ?? null;
            $corpsLibelle = null;
            if ($corpsId) {
                $corpsLibelle = CorpMetier::find($corpsId)?->nom;
            }

            $consommations = $this->normaliserConsommations($row['consommations'] ?? []);
            $materiauxResume = $this->resumeMateriaux($consommations);
            $travauxResume = $this->resumeTravauxExecutes($consommations);

            $rapport->travaux()->create([
                'contrat_id' => $row['contrat_id'] ?? null,
                'chef_chantier_nom' => $row['chef_chantier_nom'] ?? null,
                'chef_chantier_prenom' => $row['chef_chantier_prenom'] ?? null,
                'chef_chantier_email' => $row['chef_chantier_email'] ?? null,
                'chef_chantier_contact' => $row['chef_chantier_contact'] ?? null,
                'corps_metier_id' => $corpsId ?: null,
                'corps_metier_libelle' => $corpsLibelle,
                'materiaux_disponible' => $row['materiaux_disponible'] ?? null,
                'materiaux_commentaire' => $materiauxResume ?: ($row['materiaux_commentaire'] ?? null),
                'consommations_json' => $consommations,
                'nbre_ouvriers' => (int) ($row['nbre_ouvriers'] ?? 0),
                'nbre_aides' => (int) ($row['nbre_aides'] ?? 0),
                'travaux_executes' => $travauxResume ?: ($row['travaux_executes'] ?? null),
                'taux_realisation' => $row['taux_realisation'] !== '' && $row['taux_realisation'] !== null
                    ? $row['taux_realisation'] : null,
            ]);
        }

        foreach ($request->input('visiteurs', []) as $row) {
            if ($this->rowEmpty($row, ['nom', 'prenom', 'fonction', 'entreprise', 'motif'])) {
                continue;
            }
            $rapport->visiteurs()->create([
                'contrat_id' => $row['contrat_id'] ?? null,
                'nom' => $row['nom'] ?? null,
                'prenom' => $row['prenom'] ?? null,
                'fonction' => $row['fonction'] ?? null,
                'entreprise' => $row['entreprise'] ?? null,
                'entreprise_autre' => $row['entreprise_autre'] ?? null,
                'heure_debut' => $row['heure_debut'] ?? null,
                'heure_fin' => $row['heure_fin'] ?? null,
                'motif' => $row['motif'] ?? null,
                'observation' => $row['observation'] ?? null,
            ]);
        }
    }

    private function rowEmpty(array $row, array $keys): bool
    {
        foreach ($keys as $key) {
            if (! empty(trim((string) ($row[$key] ?? '')))) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, mixed>  $raw
     * @return list<array<string, mixed>>
     */
    private function normaliserConsommations(array $raw): array
    {
        $out = [];
        foreach ($raw as $bloc) {
            if (! is_array($bloc)) {
                continue;
            }

            $isAutre = ! empty($bloc['is_autre']) || $bloc['is_autre'] === '1' || $bloc['is_autre'] === 1;
            $rubriqueId = $bloc['rubrique_id'] ?? null;
            $rubriqueLibelle = trim((string) ($bloc['rubrique_libelle'] ?? ''));

            // Rubrique « Autre » : libellé libre, matériaux optionnels
            if ($isAutre || (! $rubriqueId && $rubriqueLibelle !== '')) {
                $isAutre = true;
            }

            if (! $isAutre && ! $rubriqueId) {
                continue;
            }
            if ($isAutre && $rubriqueLibelle === '') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'travaux' => 'Le libellé est obligatoire pour une tâche « Autre ».',
                ]);
            }

            $articles = [];
            foreach ($bloc['articles'] ?? [] as $art) {
                if (! is_array($art)) {
                    continue;
                }
                $selected = ! empty($art['selected']) || ! empty($art['checked']);
                $qte = $art['quantite'] ?? null;
                if (! $selected) {
                    continue;
                }
                if ($qte === null || $qte === '' || (float) $qte <= 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'travaux' => 'Pour chaque article coché, la quantité consommée est obligatoire.',
                    ]);
                }
                $articles[] = [
                    'debourse_ligne_id' => isset($art['debourse_ligne_id']) ? (int) $art['debourse_ligne_id'] : null,
                    'article_id' => isset($art['article_id']) && $art['article_id'] !== '' ? (int) $art['article_id'] : null,
                    'designation' => $art['designation'] ?? '',
                    'unite' => $art['unite'] ?? '',
                    'quantite' => round((float) $qte, 2),
                ];
            }

            if (! $isAutre && $articles === []) {
                continue;
            }

            $out[] = [
                'categorie_id' => isset($bloc['categorie_id']) && $bloc['categorie_id'] !== '' ? (int) $bloc['categorie_id'] : null,
                'categorie_libelle' => $bloc['categorie_libelle'] ?? ($isAutre ? 'Autre' : ''),
                'sous_categorie_id' => isset($bloc['sous_categorie_id']) && $bloc['sous_categorie_id'] !== '' ? (int) $bloc['sous_categorie_id'] : null,
                'sous_categorie_libelle' => $bloc['sous_categorie_libelle'] ?? ($isAutre ? 'Autre' : ''),
                'rubrique_id' => $rubriqueId !== null && $rubriqueId !== '' ? (int) $rubriqueId : null,
                'rubrique_libelle' => $rubriqueLibelle,
                'is_autre' => $isAutre,
                'articles' => $articles,
                'commentaire' => $bloc['commentaire'] ?? '',
                'taux_avancement' => isset($bloc['taux_avancement']) && $bloc['taux_avancement'] !== ''
                    ? (float) $bloc['taux_avancement']
                    : null,
            ];
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $consommations
     */
    private function resumeMateriaux(array $consommations): ?string
    {
        if ($consommations === []) {
            return null;
        }
        $parts = [];
        foreach ($consommations as $bloc) {
            $path = trim(implode(' / ', array_filter([
                $bloc['categorie_libelle'] ?? null,
                $bloc['sous_categorie_libelle'] ?? null,
                $bloc['rubrique_libelle'] ?? null,
            ])));
            $arts = collect($bloc['articles'] ?? [])
                ->map(fn ($a) => ($a['designation'] ?? 'Article').' × '.($a['quantite'] ?? 0).' '.($a['unite'] ?? ''))
                ->implode(', ');
            $parts[] = trim($path.($arts ? ' : '.$arts : ''));
        }

        return implode(' | ', array_filter($parts)) ?: null;
    }

    /**
     * @param  list<array<string, mixed>>  $consommations
     */
    private function resumeTravauxExecutes(array $consommations): ?string
    {
        if ($consommations === []) {
            return null;
        }
        $parts = [];
        foreach ($consommations as $bloc) {
            $path = trim(implode(' / ', array_filter([
                $bloc['categorie_libelle'] ?? null,
                $bloc['sous_categorie_libelle'] ?? null,
                $bloc['rubrique_libelle'] ?? null,
            ])));
            $taux = $bloc['taux_avancement'] ?? null;
            $com = trim((string) ($bloc['commentaire'] ?? ''));
            $line = $path;
            if ($taux !== null && $taux !== '') {
                $line .= ' — '.number_format((float) $taux, 1, ',', ' ').' %';
            }
            if ($com !== '') {
                $line .= ' — '.$com;
            }
            $parts[] = $line;
        }

        return implode("\n", array_filter($parts)) ?: null;
    }
}

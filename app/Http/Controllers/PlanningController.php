<?php

namespace App\Http\Controllers;

use App\Models\CategorieRubrique;
use App\Models\Contrat;
use App\Models\DQE;
use App\Models\DQELigne;
use App\Models\JourFerie;
use App\Models\Planning;
use App\Models\SousCategorieRubrique;
use App\Models\PlanningVersion;
use App\Models\Prestation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PlanningController extends Controller
{
    public function index()
    {
        $contratId = session('contrat_id');
        if (! $contratId) {
            return redirect()->route('contrats.index')->with('error', 'Veuillez sélectionner un contrat');
        }

        $contrat = Contrat::findOrFail($contratId);
        $this->assurerColonneRubrique();
        $version = $this->resolveActiveVersion((int) $contratId);

        $dqes = DQE::where('contrat_id', $contratId)
            ->whereIn('statut', ['validé', 'approuvé'])
            ->get();

        $categories = collect();
        foreach ($dqes as $dqe) {
            foreach (CategorieRubrique::where('id_qe', $dqe->id)->orderBy('id')->get() as $categorie) {
                $categories->put($categorie->id, $categorie);
            }
        }

        $aColonneCategorie = Schema::hasColumn('plannings', 'id_categorie');
        $aColonneOrdre = Schema::hasColumn('plannings', 'ordre');
        $planningsQuery = Planning::with(['prestation.corpMetier', 'sousCategorie.categorie'])
            ->where('planning_version_id', $version->id);
        if ($aColonneOrdre) {
            $planningsQuery->orderBy('ordre');
        }
        $plannings = $planningsQuery->orderBy('id')->get();

        foreach ($plannings as $planning) {
            $parent = $planning->sousCategorie->categorie ?? null;
            if (!$parent || $categories->has($parent->id)) {
                continue;
            }
            $memeNom = $categories->first(
                fn ($categorie) => mb_strtolower(trim($categorie->nom)) === mb_strtolower(trim($parent->nom))
            );
            if (!$memeNom) {
                $categories->put($parent->id, $parent);
            }
        }
        $categories = $categories->sortBy('id')->values();

        $parNom = $categories->keyBy(fn ($categorie) => mb_strtolower(trim($categorie->nom)));
        $lignesParCategorie = [];
        foreach ($categories as $categorie) {
            $lignesParCategorie[$categorie->id] = collect();
        }
        $lignesSansCategorie = collect();
        foreach ($plannings as $planning) {
            $categorieId = $aColonneCategorie ? $planning->id_categorie : null;
            if ($categorieId && isset($lignesParCategorie[$categorieId])) {
                $lignesParCategorie[$categorieId]->push($planning);
                continue;
            }
            $parent = $planning->sousCategorie->categorie ?? null;
            if ($parent && isset($lignesParCategorie[$parent->id])) {
                $lignesParCategorie[$parent->id]->push($planning);
                continue;
            }
            $nomParent = mb_strtolower(trim((string) ($parent->nom ?? '')));
            if ($nomParent !== '' && $parNom->has($nomParent)) {
                $lignesParCategorie[$parNom[$nomParent]->id]->push($planning);
                continue;
            }
            $lignesSansCategorie->push($planning);
        }

        $sousDirects = SousCategorieRubrique::with(['rubriques' => function ($query) {
            $query->orderBy('id');
        }])
            ->whereIn('id_session', $categories->pluck('id'))
            ->orderBy('id')
            ->get()
            ->groupBy('id_session');

        $sousParCategorie = [];
        foreach ($categories as $categorie) {
            $liste = $sousDirects->get($categorie->id, collect());
            if ($liste->isEmpty()) {
                $autresIds = CategorieRubrique::query()
                    ->whereRaw('LOWER(TRIM(nom)) = ?', [mb_strtolower(trim($categorie->nom))])
                    ->where('id', '!=', $categorie->id)
                    ->pluck('id');
                if ($autresIds->isNotEmpty()) {
                    $liste = SousCategorieRubrique::with(['rubriques' => function ($query) {
                        $query->orderBy('id');
                    }])
                        ->whereIn('id_session', $autresIds)
                        ->orderBy('id')
                        ->get();
                }
            }
            $sousParCategorie[$categorie->id] = $liste;
        }

        $lignesParRubrique = [];
        $rubriqueDansCategorie = [];
        foreach ($sousParCategorie as $categorieId => $sousListe) {
            foreach ($sousListe as $sousCategorie) {
                foreach ($sousCategorie->rubriques as $rubrique) {
                    $lignesParRubrique[$rubrique->id] = collect();
                    $rubriqueDansCategorie[$rubrique->id] = $categorieId;
                }
            }
        }

        $aColonneRubrique = Schema::hasColumn('plannings', 'id_rubrique');
        $nomsVersRubrique = [];
        if ($lignesParRubrique !== []) {
            $lignesDqe = DQELigne::query()
                ->whereIn('id_rubrique', array_keys($lignesParRubrique))
                ->get(['id_rubrique', 'designation']);
            foreach ($lignesDqe as $ligne) {
                $categorieId = $rubriqueDansCategorie[$ligne->id_rubrique] ?? null;
                $nom = mb_strtolower(trim((string) $ligne->designation));
                if ($categorieId && $nom !== '') {
                    $nomsVersRubrique[$categorieId.'|'.$nom] = $ligne->id_rubrique;
                }
            }
        }

        $resteParCategorie = [];
        foreach ($categories as $categorie) {
            $resteParCategorie[$categorie->id] = collect();
        }
        foreach ($lignesParCategorie as $categorieId => $lignes) {
            foreach ($lignes as $planning) {
                $rubriqueId = ($aColonneRubrique && $planning->id_rubrique && isset($lignesParRubrique[$planning->id_rubrique]))
                    ? (int) $planning->id_rubrique
                    : null;
                if (! $rubriqueId) {
                    $nom = mb_strtolower(trim((string) $planning->nom_tache_planning));
                    $rubriqueId = $nomsVersRubrique[$categorieId.'|'.$nom] ?? null;
                }
                if ($rubriqueId && (int) ($rubriqueDansCategorie[$rubriqueId] ?? 0) === (int) $categorieId) {
                    $lignesParRubrique[$rubriqueId]->push($planning);
                    continue;
                }
                $resteParCategorie[$categorieId]->push($planning);
            }
        }
        $lignesParCategorie = $resteParCategorie;

        $prestations = Prestation::with(['corpMetier', 'artisan'])
            ->where('id_contrat', $contratId)
            ->orderBy('prestation_titre')
            ->get()
            ->groupBy(fn ($p) => $p->corpMetier->nom ?? 'Sans corps de métier');

        // L'année affichée va de janvier à décembre. Si des tâches débordent
        // sur une autre année, cette année entière est ajoutée. L'ouverture
        // visuelle sur le mois en cours est faite dans la page, sans retirer
        // les autres mois.
        $dateDebut = Carbon::now()->startOfYear();
        $dateFin = Carbon::now()->endOfYear();
        $firstTaskStart = $plannings->min('date_debut');
        $lastTaskEnd = $plannings->max('date_fin');
        if ($firstTaskStart) {
            $startYear = Carbon::parse($firstTaskStart)->startOfYear();
            if ($startYear->lt($dateDebut)) {
                $dateDebut = $startYear;
            }
        }
        if ($lastTaskEnd) {
            $endYear = Carbon::parse($lastTaskEnd)->endOfYear();
            if ($endYear->gt($dateFin)) {
                $dateFin = $endYear;
            }
        }

        $feriesMap = JourFerie::mapEntre($dateDebut, $dateFin);
        $jours = $this->genererJours($dateDebut, $dateFin, $feriesMap);
        $canEdit = $version->isEditable();
        $isRt = Auth::user()->role === 'rt' || Auth::user()->hasPermission('planning.valider');
        $versions = PlanningVersion::where('contrat_id', $contratId)->orderByDesc('version')->get();
        $anneeFeries = (int) $dateDebut->year;

        return view('planning.index', compact(
            'contrat', 'categories', 'sousParCategorie', 'plannings', 'lignesParCategorie', 'lignesParRubrique', 'lignesSansCategorie', 'prestations', 'jours', 'dateDebut', 'dateFin',
            'version', 'canEdit', 'isRt', 'versions', 'feriesMap', 'anneeFeries'
        ));
    }

    private function assurerColonneRubrique(): void
    {
        try {
            if (Schema::hasColumn('plannings', 'id_rubrique')) {
                return;
            }
            Schema::table('plannings', function (Blueprint $table) {
                $table->unsignedBigInteger('id_rubrique')->nullable();
                $table->index('id_rubrique');
            });
        } catch (\Throwable $e) {
            // La page reste utilisable. Le script SQL de déploiement ajoute la colonne.
        }
    }

    private function resolveActiveVersion(int $contratId): PlanningVersion
    {
        $version = PlanningVersion::where('contrat_id', $contratId)
            ->whereIn('statut', [PlanningVersion::STATUT_BROUILLON, PlanningVersion::STATUT_SOUMIS])
            ->orderByDesc('version')
            ->first();

        if ($version) {
            return $version;
        }

        $validated = PlanningVersion::where('contrat_id', $contratId)
            ->where('statut', PlanningVersion::STATUT_VALIDE)
            ->orderByDesc('version')
            ->first();

        if ($validated) {
            return $validated;
        }

        return PlanningVersion::create([
            'contrat_id' => $contratId,
            'version' => 1,
            'statut' => PlanningVersion::STATUT_BROUILLON,
        ]);
    }

    private function genererJours($dateDebut, $dateFin, array $feriesMap = [])
    {
        $jours = [];
        $current = $dateDebut->copy();
        $moisActuel = '';
        $semaineNum = 1;

        while ($current <= $dateFin) {
            $mois = $current->locale('fr')->translatedFormat('F');
            $numSemaine = '';
            if ($current->dayOfWeek == 1) {
                $numSemaine = 'S'.$semaineNum;
                $semaineNum++;
            }

            $key = $current->format('Y-m-d');
            $isSunday = $current->isSunday();
            $isHoliday = array_key_exists($key, $feriesMap);
            $isLocked = $isSunday || $isHoliday;

            $jours[] = [
                'date' => $current->copy(),
                'jour' => $current->format('d'),
                'jourSemaine' => $current->dayOfWeek,
                'mois' => $mois,
                'moisChange' => ($mois !== $moisActuel),
                'isWeekend' => $current->isWeekend(),
                'isSunday' => $isSunday,
                'isHoliday' => $isHoliday,
                'isLocked' => $isLocked,
                'holidayLabel' => $isHoliday ? $feriesMap[$key] : null,
                'lockReason' => $isSunday ? 'Dimanche' : ($isHoliday ? $feriesMap[$key] : null),
                'numSemaine' => $numSemaine,
            ];

            $moisActuel = $mois;
            $current->addDay();
        }

        return $jours;
    }

    public function store(Request $request)
    {
        $contratId = session('contrat_id');
        if (! $contratId) {
            return response()->json(['success' => false, 'message' => 'Aucun contrat sélectionné'], 400);
        }

        $this->assurerColonneRubrique();
        $version = $this->resolveActiveVersion((int) $contratId);
        if (! $version->isEditable()) {
            return response()->json(['success' => false, 'message' => 'Ce planning est verrouillé.'], 422);
        }

        $request->validate([
            'id_categorie' => 'nullable|integer',
            'id_souscategorie' => 'nullable|integer',
            'id_rubrique' => 'nullable|integer',
            'prestation_id' => 'nullable|integer',
            'nom_tache_planning' => 'required|string|max:255',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after_or_equal:date_debut',
            'statut' => 'required|in:non_demarre,en_cours,retard,termine',
        ]);

        $attributs = [
            'id_contrat' => $contratId,
            'planning_version_id' => $version->id,
            'id_souscategorie' => $request->id_souscategorie,
            'nom_tache_planning' => $request->nom_tache_planning,
            'prestation_id' => $request->prestation_id,
            'date_debut' => $request->date_debut,
            'date_fin' => $request->date_fin,
            'statut' => $request->statut,
        ];

        if (Schema::hasColumn('plannings', 'id_categorie')) {
            $attributs['id_categorie'] = $request->id_categorie;
        } elseif ($request->id_categorie && ! $request->id_souscategorie) {
            $attributs['id_souscategorie'] = SousCategorieRubrique::where('id_session', $request->id_categorie)
                ->orderBy('id')
                ->value('id');
        }

        if (Schema::hasColumn('plannings', 'id_rubrique')) {
            $attributs['id_rubrique'] = $request->id_rubrique ?: null;
        }

        if (Schema::hasColumn('plannings', 'ordre')) {
            $ordreQuery = Planning::where('planning_version_id', $version->id);
            if ($request->id_rubrique && Schema::hasColumn('plannings', 'id_rubrique')) {
                $ordreQuery->where('id_rubrique', $request->id_rubrique);
            } elseif ($request->id_categorie && Schema::hasColumn('plannings', 'id_categorie')) {
                $ordreQuery->where('id_categorie', $request->id_categorie);
            }
            $attributs['ordre'] = (int) $ordreQuery->max('ordre') + 1;
        }

        $planning = Planning::create($attributs);

        return response()->json([
            'success' => true,
            'message' => 'Tâche de planning créée avec succès',
            'planning' => $planning,
        ]);
    }

    public function update(Request $request, Planning $planning)
    {
        $version = $planning->version;
        if (! $version || ! $version->isEditable()) {
            return response()->json(['success' => false, 'message' => 'Ce planning est verrouillé.'], 422);
        }

        $request->validate([
            'nom_tache_planning' => 'required|string|max:255',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after_or_equal:date_debut',
            'statut' => 'nullable|in:non_demarre,en_cours,retard,termine',
        ]);

        $planning->update($request->only([
            'nom_tache_planning', 'date_debut', 'date_fin', 'statut',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Planning mis à jour avec succès',
            'planning' => $planning->fresh(),
        ]);
    }

    public function destroy(Planning $planning)
    {
        $version = $planning->version;
        if (! $version || ! $version->isEditable()) {
            return response()->json(['success' => false, 'message' => 'Ce planning est verrouillé.'], 422);
        }

        $planning->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tâche de planning supprimée avec succès',
        ]);
    }

    public function soumettre(Request $request)
    {
        $contratId = session('contrat_id');
        $version = $this->resolveActiveVersion((int) $contratId);

        if ($version->statut !== PlanningVersion::STATUT_BROUILLON) {
            return back()->with('error', 'Seuls les brouillons peuvent être soumis.');
        }
        if ($version->taches()->count() === 0) {
            return back()->with('error', 'Ajoutez au moins une tâche avant de soumettre.');
        }

        $version->update([
            'statut' => PlanningVersion::STATUT_SOUMIS,
            'soumis_par' => Auth::id(),
            'soumis_at' => now(),
        ]);

        return back()->with('success', 'Planning soumis pour validation du Responsable technique.');
    }

    public function valider(Request $request)
    {
        $user = Auth::user();
        if ($user->role !== 'rt' && ! $user->hasPermission('planning.valider')) {
            abort(403);
        }

        $contratId = session('contrat_id');
        $version = PlanningVersion::where('contrat_id', $contratId)
            ->where('statut', PlanningVersion::STATUT_SOUMIS)
            ->orderByDesc('version')
            ->firstOrFail();

        $version->update([
            'statut' => PlanningVersion::STATUT_VALIDE,
            'valide_par' => Auth::id(),
            'valide_at' => now(),
        ]);

        return back()->with('success', 'Planning validé. Il ne peut plus être modifié.');
    }

    public function refuser(Request $request)
    {
        $user = Auth::user();
        if ($user->role !== 'rt' && ! $user->hasPermission('planning.valider')) {
            abort(403);
        }

        $request->validate(['motif_refus' => 'nullable|string|max:1000']);

        $contratId = session('contrat_id');
        $version = PlanningVersion::where('contrat_id', $contratId)
            ->where('statut', PlanningVersion::STATUT_SOUMIS)
            ->orderByDesc('version')
            ->firstOrFail();

        // Mise à jour refusée : suppression pure et simple de la version
        if ($version->source_version_id) {
            $version->taches()->delete();
            $version->delete();

            return back()->with('success', 'Planning de mise à jour refusé et supprimé.');
        }

        $version->update([
            'statut' => PlanningVersion::STATUT_BROUILLON,
            'motif_refus' => $request->motif_refus,
            'soumis_par' => null,
            'soumis_at' => null,
        ]);

        return back()->with('success', 'Planning renvoyé en brouillon pour corrections.');
    }

    public function miseAJour(Request $request)
    {
        $contratId = session('contrat_id');
        $validated = PlanningVersion::where('contrat_id', $contratId)
            ->where('statut', PlanningVersion::STATUT_VALIDE)
            ->orderByDesc('version')
            ->first();

        if (! $validated) {
            return back()->with('error', 'Aucun planning validé à mettre à jour.');
        }

        $existingDraft = PlanningVersion::where('contrat_id', $contratId)
            ->whereIn('statut', [PlanningVersion::STATUT_BROUILLON, PlanningVersion::STATUT_SOUMIS])
            ->exists();
        if ($existingDraft) {
            return back()->with('error', 'Une version de mise à jour est déjà en cours.');
        }

        DB::transaction(function () use ($contratId, $validated) {
            $next = ((int) PlanningVersion::where('contrat_id', $contratId)->max('version')) + 1;
            $newVersion = PlanningVersion::create([
                'contrat_id' => $contratId,
                'version' => $next,
                'statut' => PlanningVersion::STATUT_BROUILLON,
                'source_version_id' => $validated->id,
            ]);

            foreach ($validated->taches as $task) {
                Planning::create([
                    'id_contrat' => $contratId,
                    'planning_version_id' => $newVersion->id,
                    'id_souscategorie' => $task->id_souscategorie,
                    'nom_tache_planning' => $task->nom_tache_planning,
                    'date_debut' => $task->date_debut,
                    'date_fin' => $task->date_fin,
                    'statut' => $task->statut,
                ]);
            }
        });

        return back()->with('success', 'Nouvelle version de planning créée. Effectuez vos modifications puis soumettez-la.');
    }

    public function updateField(Request $request, Planning $planning)
    {
        $version = $planning->version;
        if (! $version || ! $version->isEditable()) {
            return response()->json(['success' => false, 'message' => 'Ce planning est verrouillé.'], 422);
        }

        $field = $request->input('field');
        $value = $request->input('value');

        if ($field === 'statut') {
            $request->validate(['value' => 'required|in:non_demarre,en_cours,retard,termine']);
            $planning->statut = $value;
        } elseif (in_array($field, ['date_debut', 'date_fin'], true)) {
            $request->validate(['value' => 'required|date']);
            $planning->{$field} = $value;
        } else {
            return response()->json(['success' => false, 'message' => 'Champ invalide'], 400);
        }

        $planning->save();

        return response()->json([
            'success' => true,
            'message' => 'Planning mis à jour avec succès',
            'planning' => $planning->fresh(),
        ]);
    }
}

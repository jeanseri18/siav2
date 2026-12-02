<?php
namespace App\Http\Controllers;

use App\Models\Prestation;
use App\Models\Artisan;
use App\Models\ClientFournisseur;
use App\Models\Contrat;
use App\Models\CorpMetier;
use App\Models\ComptePrestation;
use App\Models\DQE;
use App\Models\DQELigne;
use App\Models\CategorieRubrique;
use App\Models\SousCategorieRubrique;
use App\Models\Rubrique;
use App\Models\Banque;
use App\Models\CompteJulaya;
use App\Models\Decompte;
use App\Models\DemandeDepense;
use App\Models\LignePrestation;
use App\Models\ModePaiement;
use App\Models\RegimeImposition;
use App\Http\Controllers\Concerns\ExportsListPdf;
use App\Support\DemandeDepenseFormData;
use App\Support\PdfBranding;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PrestationController extends Controller
{
    use ExportsListPdf;

    public function index(Request $request)
    {
        $onglet = $request->get('onglet', 'en_cours');
        if (! in_array($onglet, ['en_cours', 'termine', 'refuse'], true)) {
            $onglet = 'en_cours';
        }

        $contrat = session('contrat_id') ? Contrat::find(session('contrat_id')) : null;
        $all = Prestation::with(['artisan', 'fournisseur', 'contrat', 'corpMetier'])
            ->when($contrat, fn ($q) => $q->where('id_contrat', $contrat->id))
            ->orderByDesc('created_at')
            ->get();

        $counts = [
            'en_cours' => $all->filter(fn (Prestation $p) => $p->ongletStatut() === 'en_cours')->count(),
            'termine' => $all->filter(fn (Prestation $p) => $p->ongletStatut() === 'termine')->count(),
            'refuse' => $all->filter(fn (Prestation $p) => $p->ongletStatut() === 'refuse')->count(),
        ];

        $prestations = $all->filter(fn (Prestation $p) => $p->ongletStatut() === $onglet)->values();

        // Aligner le taux affiché sur la moyenne des « Taux avanc. » des lignes.
        foreach ($prestations as $prestation) {
            $this->updateTauxAvancementPrestation($prestation);
        }

        return view('prestations.index', compact('prestations', 'contrat', 'onglet', 'counts'));
    }

    public function exportListePdf()
    {
        $contratId = session('contrat_id');
        $prestations = Prestation::with(['artisan', 'fournisseur', 'contrat', 'corpMetier'])
            ->when($contratId, fn ($q) => $q->where('id_contrat', $contratId))
            ->orderByDesc('created_at')
            ->get();

        $rows = [];
        foreach ($prestations as $prestation) {
            $prestataire = $prestation->artisan?->nom
                ?? $prestation->fournisseur?->nom_raison_sociale
                ?? '—';
            $rows[] = [
                $prestataire,
                $prestation->contrat?->ref_contrat ?? '—',
                $prestation->corpMetier?->nom ?? '—',
                $prestation->prestation_titre ?? '—',
                number_format((float) ($prestation->montant ?? 0), 0, ',', ' ').' FCFA',
                ($prestation->taux_avancement ?? 0).'%',
                $prestation->statut ?? '—',
            ];
        }

        return $this->streamListPdf(
            'Liste des prestations',
            ['Prestataire', 'Contrat', 'Corps de métier', 'Prestation', 'Montant', 'Avancement', 'Statut'],
            $rows,
            'liste-prestations'
        );
    }

    public function create() {
        $projet_id = session('projet_id');
        $contratSession = session('contrat_id');
        $contrats = $contratSession
            ? Contrat::where('id', $contratSession)->get()
            : Contrat::where('id_projet', $projet_id)->get();
        $artisans = Artisan::with('corpMetier')->orderBy('nom')->orderBy('prenoms')->get();
        $fournisseurs = ClientFournisseur::where('type', 'Fournisseur')->get();
        $corpMetiers = CorpMetier::all();
        return view('prestations.create', compact('contrats', 'artisans', 'fournisseurs', 'corpMetiers'));
    }

    public function store(Request $request) {
        $prestataireAssigne = $request->filled('id_artisan') || $request->filled('fournisseur_id');

        $request->validate([
            'id_artisan' => 'nullable|exists:artisan,id',
            'fournisseur_id' => 'nullable|exists:client_fournisseurs,id',
            'id_contrat' => 'required',
            'corps_metier_id' => 'nullable|exists:corp_metiers,id',
            'prestation_titre' => 'required',
            'detail' => 'required',
            'taux_avancement' => 'nullable|integer|min:0|max:100',
            'retenue_garantie' => 'required|numeric|min:0|max:100',
            'date_debut' => ($prestataireAssigne ? 'required' : 'nullable').'|date',
            'date_fin' => ($prestataireAssigne ? 'required' : 'nullable').'|date|after_or_equal:date_debut',
        ], [
            'retenue_garantie.required' => 'La retenue de garantie est obligatoire.',
            'date_debut.required' => 'La date de début est obligatoire lorsque un artisan ou prestataire est affecté.',
            'date_fin.required' => 'La date de fin est obligatoire lorsque un artisan ou prestataire est affecté.',
            'date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
        ]);
    
        // Le montant est calculé plus tard, à partir des lignes de prestation.
        Prestation::create([
            'id_artisan' => $request->id_artisan ?: null,
            'fournisseur_id' => $request->fournisseur_id ?: null,
            'id_contrat' => $request->id_contrat,
            'corps_metier_id' => $request->corps_metier_id,
            'prestation_titre' => $request->prestation_titre,
            'detail' => $request->detail,
            'montant' => 0,
            'taux_avancement' => $request->taux_avancement ?? 0,
            'date_debut' => $prestataireAssigne ? $request->date_debut : null,
            'date_fin' => $prestataireAssigne ? $request->date_fin : null,
            'retenue_garantie' => $request->retenue_garantie,
            'statut' => 'en cours',
        ]);
    
        return redirect()->route('prestations.index')->with('success', 'Prestation ajoutée avec succès');
    }

    public function show(Prestation $prestation)
    {
        $prestation->load(['artisan.corpMetier', 'fournisseur', 'contrat', 'corpMetier']);
        $this->synchroniserTauxAvancementGeneral($prestation);
        $prestation->refresh();

        return view('prestations.show', compact('prestation'));
    }

    public function edit(Prestation $prestation) {
        $projet_id = session('projet_id');
        $contrats = Contrat::where('id_projet', $projet_id)->get();
        $artisans = Artisan::with('corpMetier')->orderBy('nom')->orderBy('prenoms')->get();
        $fournisseurs = ClientFournisseur::where('type', 'Fournisseur')->get();
        $corpMetiers = CorpMetier::all();
        $prestation->loadMissing('artisan.corpMetier');

        // Charger les données DQE hiérarchiques
        $categories = CategorieRubrique::with(['sousCategories.rubriques.dqeLignes'])->get();
        $dqes = DQE::with(['lignes.rubrique.sousCategorie.categorie'])->get();

        return view('prestations.edit', compact('prestation', 'contrats', 'artisans', 'fournisseurs', 'corpMetiers', 'categories', 'dqes'));
    }

    public function update(Request $request, Prestation $prestation) {
        $prestataireAssigne = $request->filled('id_artisan') || $request->filled('fournisseur_id');

        $request->validate([
            'id_artisan' => 'nullable|exists:artisan,id',
            'fournisseur_id' => 'nullable|exists:client_fournisseurs,id',
            'id_contrat' => 'required',
            'corps_metier_id' => 'nullable|exists:corp_metiers,id',
            'prestation_titre' => 'required',
            'detail' => 'required',
            'taux_avancement' => 'nullable|integer|min:0|max:100',
            'statut' => 'required|string',
            'retenue_garantie' => 'required|numeric|min:0|max:100',
            'date_debut' => ($prestataireAssigne ? 'required' : 'nullable').'|date',
            'date_fin' => ($prestataireAssigne ? 'required' : 'nullable').'|date|after_or_equal:date_debut',
        ], [
            'retenue_garantie.required' => 'La retenue de garantie est obligatoire.',
            'date_debut.required' => 'La date de début est obligatoire lorsque un artisan ou prestataire est affecté.',
            'date_fin.required' => 'La date de fin est obligatoire lorsque un artisan ou prestataire est affecté.',
            'date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
        ]);

        $prestation->update([
            'id_artisan' => $request->id_artisan ?: null,
            'fournisseur_id' => $request->fournisseur_id ?: null,
            'id_contrat' => $request->id_contrat,
            'corps_metier_id' => $request->corps_metier_id,
            'prestation_titre' => $request->prestation_titre,
            'detail' => $request->detail,
            'statut' => $this->normaliserStatutPrestation($request->statut),
            'date_debut' => $prestataireAssigne ? $request->date_debut : null,
            'date_fin' => $prestataireAssigne ? $request->date_fin : null,
            'retenue_garantie' => $request->retenue_garantie,
        ]);

        return redirect()->route('prestations.index')->with('success', 'Prestation mise à jour');
    }

    public function storeAvanceDemarrage(Request $request, Prestation $prestation)
    {
        $user = Auth::user();
        $autorise = $user
            && (
                in_array(strtolower((string) $user->role), ['admin', 'dg', 'raf'], true)
                || $user->hasPermission('prestations.edit')
            );

        if (! $autorise) {
            abort(403, 'Accès refusé.');
        }

        if (! $prestation->aPrestataireAssigne()) {
            return redirect()->back()->with('error', 'Affectez d’abord un artisan ou un prestataire avant d’octroyer une avance de démarrage.');
        }

        if ($prestation->estRefusee()) {
            return redirect()->back()->with('error', 'Impossible d’octroyer une avance sur une prestation refusée.');
        }

        $validated = $request->validate([
            'montant_avance_demarrage' => 'required|numeric|min:1',
            'date_avance_demarrage' => 'nullable|date',
        ], [
            'montant_avance_demarrage.required' => 'Le montant de l’avance de démarrage est obligatoire.',
            'montant_avance_demarrage.min' => 'Le montant de l’avance doit être supérieur à 0.',
        ]);

        $dejaRembourse = $prestation->totalRembourseAvance();
        $nouveauMontant = round((float) $validated['montant_avance_demarrage'], 2);
        if ($nouveauMontant < $dejaRembourse) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Le montant de l’avance ne peut pas être inférieur aux remboursements déjà enregistrés ('
                    .number_format($dejaRembourse, 2, ',', ' ').' FCFA).');
        }

        $prestation->update([
            'montant_avance_demarrage' => $nouveauMontant,
            'date_avance_demarrage' => $validated['date_avance_demarrage'] ?? ($prestation->date_avance_demarrage ?? now()),
        ]);

        return redirect()
            ->route('prestations.voirDetail', $prestation->id)
            ->with('success', 'Avance de démarrage enregistrée. Le suivi des remboursements est disponible sur le détail de la prestation.');
    }

    public function terminer(Prestation $prestation)
    {
        $user = Auth::user();
        $autorise = $user
            && (
                in_array(strtolower((string) $user->role), ['admin', 'dg', 'raf'], true)
                || $user->hasPermission('prestations.edit')
                || $user->hasPermission('prestations.terminer')
            );

        if (! $autorise) {
            abort(403, 'Accès refusé.');
        }

        if ($prestation->estTerminee()) {
            return redirect()
                ->route('prestations.index', ['onglet' => 'termine'])
                ->with('info', 'Cette prestation est déjà terminée.');
        }

        if ($prestation->estRefusee()) {
            return redirect()->back()->with('error', 'Une prestation refusée ne peut pas être terminée.');
        }

        $montantRetenue = $this->montantRetenueGarantieTotale($prestation);

        $prestation->update([
            'statut' => 'terminée',
            'taux_avancement' => 100,
            'retenue_reversee_at' => now(),
            'montant_retenue_reversee' => $montantRetenue,
        ]);

        return redirect()
            ->route('prestations.voirDetail', $prestation->id)
            ->with('success', 'Prestation terminée. Le reversement de la retenue de garantie est disponible.');
    }

    public function voirReversementRetenue(Prestation $prestation)
    {
        if (! $prestation->hasReversementRetenue()) {
            abort(404, 'Aucun reversement de retenue pour cette prestation.');
        }

        $prestation->load([
            'artisan',
            'fournisseur',
            'contrat.projet',
            'corpMetier',
        ]);

        $montant = $prestation->montant_retenue_reversee !== null
            ? (float) $prestation->montant_retenue_reversee
            : $this->montantRetenueGarantieTotale($prestation);

        $tauxGarantie = $prestation->retenue_garantie !== null
            ? (float) $prestation->retenue_garantie
            : (float) ($prestation->contrat?->taux_garantie ?? 10);

        $buId = session('selected_bu') ? (int) session('selected_bu') : null;
        $pdfBranding = PdfBranding::forBu($buId);

        $pdf = Pdf::loadView('prestations.reversement-retenue-pdf', [
            'prestation' => $prestation,
            'montant' => $montant,
            'tauxGarantie' => $tauxGarantie,
            'dateReversement' => $prestation->retenue_reversee_at ?? now(),
            'pdfBranding' => $pdfBranding,
            'configGlobal' => $pdfBranding['config'],
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans');

        return $pdf->stream('Reversement_retenue_garantie_'.$prestation->id.'.pdf');
    }

    public function destroy(Prestation $prestation) {
        $prestation->delete();
        return redirect()->route('prestations.index')->with('success', 'Prestation supprimée');
    }

    /**
     * Récupérer la liste des artisans disponibles
     */
    public function getArtisansDisponibles(Prestation $prestation)
    {
        $artisans = Artisan::with('corpMetier')
            ->orderBy('nom')
            ->orderBy('prenoms')
            ->get()
            ->map(function (Artisan $artisan) {
                $corps = $artisan->corpMetier->nom ?? ($artisan->fonction ?: 'Sans corps de métier');
                $label = trim(implode(' ', array_filter([
                    $artisan->civilite,
                    $artisan->nom,
                    $artisan->prenoms,
                ]))).' — '.$corps;

                return [
                    'id' => $artisan->id,
                    'nom' => $artisan->nom,
                    'prenoms' => $artisan->prenoms,
                    'civilite' => $artisan->civilite,
                    'corps_metier' => $corps,
                    'label' => $label,
                ];
            });

        $fournisseurs = ClientFournisseur::where('type', 'Fournisseur')
            ->orderBy('nom_raison_sociale')
            ->get(['id', 'nom_raison_sociale', 'prenoms', 'telephone'])
            ->map(function ($fournisseur) {
                $label = trim(($fournisseur->nom_raison_sociale ?? '').' '.($fournisseur->prenoms ?? ''));

                return [
                    'id' => $fournisseur->id,
                    'nom_raison_sociale' => $fournisseur->nom_raison_sociale,
                    'prenoms' => $fournisseur->prenoms,
                    'label' => $label !== '' ? $label : ('Fournisseur #'.$fournisseur->id),
                ];
            });

        return response()->json([
            'artisans' => $artisans,
            'fournisseurs' => $fournisseurs,
        ]);
    }

    /**
     * Affecter un artisan à une prestation
     */
    public function affecterArtisan(Request $request, Prestation $prestation)
    {
        try {
            $request->validate([
                'id_artisan' => 'required',
                'date_affectation' => 'nullable|date',
                'date_debut' => 'required|date',
                'date_fin' => 'required|date|after_or_equal:date_debut',
            ], [
                'date_debut.required' => 'Précisez la date de début de la prestation.',
                'date_fin.required' => 'Précisez la date de fin de la prestation.',
                'date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?: 'Données invalides.',
                'errors' => $e->errors(),
            ], 422);
        }

        // Déterminer si c'est un artisan ou un fournisseur
        $selectedOption = $request->id_artisan;
        $typePrestataire = $request->input('type_prestataire_hidden');
        
        // Réinitialiser les deux champs
        $updateData = [
            'id_artisan' => null,
            'fournisseur_id' => null,
            'date_affectation' => $request->date_affectation ?? now()->format('Y-m-d'),
            'date_debut' => $request->date_debut,
            'date_fin' => $request->date_fin,
        ];
        
        // Selon le type sélectionné, affecter le bon prestataire
        if ($typePrestataire === 'artisan') {
            $updateData['id_artisan'] = $selectedOption;
        } elseif ($typePrestataire === 'fournisseur') {
            $updateData['fournisseur_id'] = $selectedOption;
        }

        $prestation->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Prestataire affecté avec succès'
        ]);
    }

    /**
     * Récupérer les détails d'une prestation
     */
    public function getDetails(Prestation $prestation)
    {
        $prestation->load(['artisan', 'contrat', 'corpMetier', 'comptes']);
        
        return view('prestations.partials.details', compact('prestation'))->render();
    }

    /**
     * Ajouter un compte à une prestation
     */
    public function ajouterCompte(Request $request, Prestation $prestation)
    {
        $request->validate([
            'type_compte' => 'required|in:materiel,main_oeuvre,transport,autres',
            'montant' => 'required|numeric|min:0',
            'description' => 'required|string|max:1000',
            'date_compte' => 'required|date'
        ]);

        $compte = $prestation->comptes()->create([
            'type_compte' => $request->type_compte,
            'montant' => $request->montant,
            'description' => $request->description,
            'date_compte' => $request->date_compte,
            'created_by' => auth()->id()
        ]);

        // Calculer et mettre à jour le taux d'avancement
        $this->updateTauxAvancement($prestation);

        return response()->json([
            'success' => true,
            'message' => 'Compte ajouté avec succès',
            'compte' => $compte,
            'taux_avancement' => $prestation->fresh()->taux_avancement
        ]);
    }



    /**
     * Récupérer les informations de l'artisan actuel et la liste des artisans disponibles
     */
    public function getArtisanInfo(Prestation $prestation)
    {
        $prestation->loadMissing('artisan.corpMetier');
        $actuel = $prestation->artisan;
        $artisanActuel = $actuel
            ? trim(implode(' ', array_filter([
                $actuel->civilite,
                $actuel->nom,
                $actuel->prenoms,
            ]))).' — '.($actuel->corpMetier->nom ?? ($actuel->fonction ?: 'Sans corps de métier'))
            : null;

        $artisansDisponibles = Artisan::with('corpMetier')
            ->when($prestation->id_artisan, fn ($q) => $q->where('id', '!=', $prestation->id_artisan))
            ->orderBy('nom')
            ->orderBy('prenoms')
            ->get()
            ->map(function (Artisan $artisan) {
                $corps = $artisan->corpMetier->nom ?? ($artisan->fonction ?: 'Sans corps de métier');
                $label = trim(implode(' ', array_filter([
                    $artisan->civilite,
                    $artisan->nom,
                    $artisan->prenoms,
                ]))).' — '.$corps;

                return [
                    'id' => $artisan->id,
                    'nom' => $artisan->nom,
                    'prenoms' => $artisan->prenoms,
                    'label' => $label,
                ];
            });

        return response()->json([
            'artisan_actuel' => $artisanActuel,
            'artisans_disponibles' => $artisansDisponibles,
        ]);
    }

    /**
     * Remplacer l'artisan d'une prestation
     */
    public function remplacerArtisan(Request $request, Prestation $prestation)
    {
        $request->validate([
            'id_artisan' => 'required|exists:artisan,id',
            'motif_remplacement' => 'nullable|string|max:500'
        ]);

        $ancienArtisan = $prestation->artisan;
        
        $prestation->update([
            'id_artisan' => $request->id_artisan,
            'motif_remplacement' => $request->motif_remplacement,
            'date_remplacement' => now()
        ]);

        // Log du changement d'artisan (optionnel)
        \Log::info('Remplacement d\'artisan', [
            'prestation_id' => $prestation->id,
            'ancien_artisan' => $ancienArtisan ? $ancienArtisan->nom : 'Aucun',
            'nouvel_artisan' => $prestation->fresh()->artisan->nom,
            'motif' => $request->motif_remplacement,
            'user_id' => auth()->id()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Artisan remplacé avec succès'
        ]);
    }

    /**
     * Mettre à jour le taux d'avancement d'une prestation
     * basé sur le total des comptes par rapport au montant de la prestation
     */
    private function updateTauxAvancement(Prestation $prestation)
    {
        // Calculer le total des comptes
        $totalComptes = $prestation->comptes()->sum('montant');
        
        // Calculer le taux d'avancement (sans limitation à 100%)
        $tauxAvancement = 0;
        if ($prestation->montant > 0) {
            $tauxAvancement = round(($totalComptes / $prestation->montant) * 100, 2);
        }
        
        // Mettre à jour la prestation
        $prestation->update([
            'taux_avancement' => $tauxAvancement
        ]);
        
        return $tauxAvancement;
    }



    /**
     * Générer un document pour la prestation
     */
    public function document(Prestation $prestation)
    {
        $prestation->load(['artisan', 'fournisseur', 'contrat', 'corpMetier', 'comptes']);
        
        return view('prestations.document', compact('prestation'));
    }

    /**
     * Afficher la page de création des lignes de prestation
     */
    public function lignes(Prestation $prestation)
    {
        $prestation->load(['artisan', 'fournisseur', 'contrat', 'corpMetier']);

        $lignesExistantes = \App\Models\LignePrestation::where('id_prestation', $prestation->id)
            ->orderBy('id')
            ->get()
            ->groupBy(fn ($ligne) => (string) ($ligne->id_rubrique ?? '0'));
        
        // Récupérer le premier DQE validé du contrat
        $dqe = DQE::where('contrat_id', $prestation->id_contrat)
                  ->whereIn('statut', ['Validé', 'validé'])
                  ->orderBy('date_validation', 'asc')
                  ->first();
        
        // Récupérer les catégories avec leurs sous-catégories et rubriques
        $categories = [];
        if ($dqe) {
            $categories = CategorieRubrique::where('id_qe', $dqe->id)
                ->with(['sousCategories.rubriques.dqeLignes'])
                ->orderBy('id', 'asc')
                ->get();
        }
        
        // Récupérer les unités de mesure
        $unites = \App\Models\UniteMesure::orderBy('nom', 'asc')->get();
        
        $rubriqueIds = collect($categories)->flatMap(function ($categorie) {
            return collect($categorie->sousCategories ?? [])->flatMap(function ($sousCategorie) {
                return collect($sousCategorie->rubriques ?? [])->pluck('id');
            });
        })->map(fn ($id) => (string) $id)->all();

        $lignesOrphelines = $lignesExistantes
            ->reject(fn ($lignes, $rubriqueId) => in_array((string) $rubriqueId, $rubriqueIds, true))
            ->flatten(1);

        return view('prestations.lignes', compact('prestation', 'dqe', 'categories', 'unites', 'lignesExistantes', 'lignesOrphelines'));
    }

    /**
     * Enregistrer les lignes de prestation
     */
    public function storeLignes(Request $request, Prestation $prestation)
    {
        if (! auth()->user()->hasPermission('prestations.storeLignes')) {
            return redirect()->route('prestations.lignes', $prestation)
                ->with('error', 'Vous n\'avez pas le droit d\'enregistrer les lignes de prestation.');
        }

        $lignes = collect($request->input('lignes', []))
            ->filter(function ($ligne) {
                return is_array($ligne)
                    && filled($ligne['designation'] ?? null)
                    && filled($ligne['unite'] ?? null)
                    && ($ligne['quantite'] ?? '') !== ''
                    && ($ligne['cout_unitaire'] ?? '') !== ''
                    && ! empty($ligne['id_rubrique']);
            })
            ->all();

        if ($lignes === []) {
            return redirect()->route('prestations.lignes', $prestation)
                ->with('error', 'Aucune ligne complète à enregistrer. Renseignez au moins une désignation, une unité, une quantité et un coût unitaire.');
        }

        $request->merge(['lignes' => $lignes]);

        $request->validate([
            'lignes' => 'required|array',
            'lignes.*.designation' => 'required|string',
            'lignes.*.unite' => 'required|string',
            'lignes.*.quantite' => 'required|numeric|min:0',
            'lignes.*.cout_unitaire' => 'required|numeric|min:0',
            'lignes.*.id_rubrique' => 'required|exists:rubriques,id'
        ]);

        $idsConserves = [];
        foreach ($request->lignes as $ligneData) {
            $payload = [
                'designation' => $ligneData['designation'],
                'unite' => $ligneData['unite'],
                'quantite' => $ligneData['quantite'],
                'cout_unitaire' => $ligneData['cout_unitaire'],
                'id_rubrique' => $ligneData['id_rubrique'],
                'id_prestation' => $prestation->id,
            ];

            $ligne = null;
            if (! empty($ligneData['id'])) {
                $ligne = \App\Models\LignePrestation::where('id_prestation', $prestation->id)
                    ->where('id', $ligneData['id'])
                    ->first();
            }

            if ($ligne) {
                $ligne->update($payload);
            } else {
                $ligne = \App\Models\LignePrestation::create($payload);
            }

            $ligne->calculerMontants();
            $idsConserves[] = $ligne->id;
        }

        \App\Models\LignePrestation::where('id_prestation', $prestation->id)
            ->when($idsConserves !== [], fn ($q) => $q->whereNotIn('id', $idsConserves))
            ->delete();

        $prestation->recalculerMontantDepuisLignes();

        return redirect()->route('prestations.lignes', $prestation->id)
            ->with('success', 'Lignes de prestation enregistrées avec succès');
    }

    /**
     * Afficher les lignes de prestation
     */
    public function voirLignes(Prestation $prestation)
    {
        $prestation->load(['artisan', 'fournisseur', 'contrat', 'corpMetier']);
        $this->synchroniserTauxAvancementGeneral($prestation);
        $prestation->refresh();
        
        // Récupérer les lignes de prestation avec leurs relations
        $lignes = \App\Models\LignePrestation::where('id_prestation', $prestation->id)
            ->with(['rubrique.sousCategorie.categorie'])
            ->orderBy('id_rubrique')
            ->get();
        
        // Organiser les lignes par hiérarchie
        $lignesParHierarchie = [];
        foreach ($lignes as $ligne) {
            if ($ligne->rubrique) {
                $categorie = $ligne->rubrique->sousCategorie->categorie ?? null;
                $sousCategorie = $ligne->rubrique->sousCategorie ?? null;
                $rubrique = $ligne->rubrique;
                
                if ($categorie && $sousCategorie && $rubrique) {
                    $catId = $categorie->id;
                    $sousCatId = $sousCategorie->id;
                    $rubId = $rubrique->id;
                    
                    if (!isset($lignesParHierarchie[$catId])) {
                        $lignesParHierarchie[$catId] = [
                            'categorie' => $categorie,
                            'sous_categories' => []
                        ];
                    }
                    
                    if (!isset($lignesParHierarchie[$catId]['sous_categories'][$sousCatId])) {
                        $lignesParHierarchie[$catId]['sous_categories'][$sousCatId] = [
                            'sous_categorie' => $sousCategorie,
                            'rubriques' => []
                        ];
                    }
                    
                    if (!isset($lignesParHierarchie[$catId]['sous_categories'][$sousCatId]['rubriques'][$rubId])) {
                        $lignesParHierarchie[$catId]['sous_categories'][$sousCatId]['rubriques'][$rubId] = [
                            'rubrique' => $rubrique,
                            'lignes' => []
                        ];
                    }
                    
                    $lignesParHierarchie[$catId]['sous_categories'][$sousCatId]['rubriques'][$rubId]['lignes'][] = $ligne;
                }
            }
        }
        
        $optionsVersement = $this->optionsVersement();

        $tauxTvaBeneficiaire = $this->tauxTvaBeneficiaire($prestation);
        $beneficiaireSoumisTva = $tauxTvaBeneficiaire > 0;

        return view('prestations.voir-lignes', compact(
            'prestation',
            'lignesParHierarchie',
            'optionsVersement',
            'beneficiaireSoumisTva',
            'tauxTvaBeneficiaire'
        ));
    }

    public function voirDetail(Prestation $prestation)
    {
        $prestation->load(['artisan', 'fournisseur', 'contrat', 'corpMetier']);
        $this->synchroniserTauxAvancementGeneral($prestation);
        $prestation->refresh();

        $lignes = \App\Models\LignePrestation::where('id_prestation', $prestation->id)
            ->with(['rubrique.sousCategorie.categorie'])
            ->orderBy('id_rubrique')
            ->get();

        $lignesParHierarchie = [];
        foreach ($lignes as $ligne) {
            if (! $ligne->rubrique) {
                continue;
            }
            $categorie = $ligne->rubrique->sousCategorie->categorie ?? null;
            $sousCategorie = $ligne->rubrique->sousCategorie ?? null;
            $rubrique = $ligne->rubrique;

            if (! $categorie || ! $sousCategorie || ! $rubrique) {
                continue;
            }

            $catId = $categorie->id;
            $sousCatId = $sousCategorie->id;
            $rubId = $rubrique->id;

            if (! isset($lignesParHierarchie[$catId])) {
                $lignesParHierarchie[$catId] = [
                    'categorie' => $categorie,
                    'sous_categories' => [],
                ];
            }
            if (! isset($lignesParHierarchie[$catId]['sous_categories'][$sousCatId])) {
                $lignesParHierarchie[$catId]['sous_categories'][$sousCatId] = [
                    'sous_categorie' => $sousCategorie,
                    'rubriques' => [],
                ];
            }
            if (! isset($lignesParHierarchie[$catId]['sous_categories'][$sousCatId]['rubriques'][$rubId])) {
                $lignesParHierarchie[$catId]['sous_categories'][$sousCatId]['rubriques'][$rubId] = [
                    'rubrique' => $rubrique,
                    'lignes' => [],
                ];
            }

            $lignesParHierarchie[$catId]['sous_categories'][$sousCatId]['rubriques'][$rubId]['lignes'][] = $ligne;
        }

        $optionsVersement = $this->optionsVersement();

        return view('prestations.detail', compact('prestation', 'lignesParHierarchie', 'optionsVersement'));
    }

    /**
     * Valider les paiements des lignes de prestation
     */
    public function validerPaiements(Request $request, Prestation $prestation)
    {
        $paiements = $request->input('paiements', []);
        
        if (empty($paiements)) {
            return redirect()->back()->with('error', 'Aucun paiement à valider');
        }

        // TVA uniquement si le bénéficiaire est soumis ET si l'utilisateur coche la case
        $prestation->loadMissing(['artisan', 'fournisseur', 'decomptes']);
        $soumisTva = $this->tauxTvaBeneficiaire($prestation) > 0;
        $appliquerTva = $soumisTva && $request->boolean('appliquer_tva');

        $resteAvance = $prestation->resteAvanceDemarrage();
        $remboursementAvance = 0.0;
        if ($prestation->aAvanceDemarrage()) {
            $request->validate([
                'remboursement_avance' => 'required|numeric|min:0|max:'.$resteAvance,
            ], [
                'remboursement_avance.required' => 'Indiquez la quote-part de l’avance de démarrage remboursée sur ce décompte (0 si aucun remboursement).',
                'remboursement_avance.max' => 'Le remboursement ne peut pas dépasser le reste à rembourser ('
                    .number_format($resteAvance, 2, ',', ' ').' FCFA).',
            ]);
            $remboursementAvance = round((float) $request->input('remboursement_avance'), 2);
        }
        
        $totalMontantDecompte = 0;
        $nombreLignesPayees = 0;
        
        // Parcourir chaque paiement
        foreach ($paiements as $ligneId => $tauxPaiement) {
            if (empty($tauxPaiement) || $tauxPaiement <= 0) {
                continue;
            }
            
            $ligne = \App\Models\LignePrestation::find($ligneId);
            
            if ($ligne && $ligne->id_prestation == $prestation->id) {
                // Additionner le taux de paiement au taux d'avancement actuel
                $nouveauTaux = $ligne->taux_avancement + $tauxPaiement;
                
                // Limiter à 100% maximum
                if ($nouveauTaux > 100) {
                    $nouveauTaux = 100;
                }
                
                $ligne->taux_avancement = $nouveauTaux;
                
                // Recalculer les montants selon le nouveau taux
                $ligne->montant_paye = ($ligne->montant * $nouveauTaux) / 100;
                $ligne->montant_reste = $ligne->montant - $ligne->montant_paye;
                
                $ligne->save();
                
                // Calculer le montant payé pour ce décompte (basé sur le taux de paiement)
                $montantPaiementLigne = ($ligne->montant * $tauxPaiement) / 100;
                $totalMontantDecompte += $montantPaiementLigne;
                $nombreLignesPayees++;
            }
        }
        
        if ($nombreLignesPayees > 0) {
            // Mettre à jour le taux d'avancement général de la prestation
            // (moyenne de tous les « Taux avanc. » des lignes).
            $tauxGeneral = $this->updateTauxAvancementPrestation($prestation);

            // Créer un décompte (HT) ; TVA optionnelle selon le choix utilisateur
            \App\Models\Decompte::create([
                'titre' => 'Décompte du ' . now()->format('d/m/Y'),
                'montant' => $totalMontantDecompte,
                'remboursement_avance' => $remboursementAvance,
                'pourcentage' => $tauxGeneral,
                'appliquer_tva' => $appliquerTva,
                'id_prestation' => $prestation->id
            ]);

            $msgTva = $appliquerTva ? ' (TVA 18 % appliquée)' : ' (sans TVA)';
            $msgAvance = $remboursementAvance > 0
                ? ' — Remboursement avance : '.number_format($remboursementAvance, 2, ',', ' ').' FCFA'
                : '';
            
            return redirect()->route('prestations.voirLignes', $prestation->id)
                ->with('success', "Paiements validés avec succès. Décompte créé : " . number_format($totalMontantDecompte, 2, ',', ' ') . " FCFA".$msgTva.$msgAvance);
        }
        
        return redirect()->back()->with('warning', 'Aucun paiement valide à traiter');
    }
    
    /**
     * Taux d'avancement général = somme des « Taux avanc. » / nombre de lignes.
     */
    private function calculerTauxAvancementGeneral(Prestation $prestation): float
    {
        $lignes = \App\Models\LignePrestation::where('id_prestation', $prestation->id)->get();
        $nb = $lignes->count();
        if ($nb === 0) {
            return 0.0;
        }

        return round((float) $lignes->sum(fn ($l) => (float) $l->taux_avancement) / $nb, 2);
    }

    /**
     * Mettre à jour le taux d'avancement général de la prestation.
     */
    private function updateTauxAvancementPrestation(Prestation $prestation): float
    {
        $tauxAvancement = $this->calculerTauxAvancementGeneral($prestation);
        $prestation->taux_avancement = $tauxAvancement;
        $prestation->save();

        return $tauxAvancement;
    }

    /**
     * Aligne le taux général prestation (+ décompte unique) sur :
     * somme(Taux avanc. lignes) / nombre de lignes.
     * Corrige aussi l’ancien calcul (moyenne des seules lignes payées → ex. 50 %,
     * ou montant payé / montant → ex. 16 %).
     */
    private function synchroniserTauxAvancementGeneral(Prestation $prestation): void
    {
        $taux = $this->updateTauxAvancementPrestation($prestation);

        $decomptes = Decompte::where('id_prestation', $prestation->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        if ($decomptes->count() === 1) {
            $decomptes->first()->update(['pourcentage' => $taux]);

            return;
        }

        // Plusieurs décomptes : le plus récent reflète le cumul actuel (moyenne des lignes).
        if ($decomptes->isNotEmpty()) {
            $decomptes->last()->update(['pourcentage' => $taux]);
        }
    }

    /**
     * PDF — Fiche de versement artisan
     */
    public function voirDecompte(Prestation $prestation, $decompteId)
    {
        $decompte = Decompte::findOrFail($decompteId);

        if ($decompte->id_prestation != $prestation->id) {
            abort(403, 'Accès non autorisé');
        }

        $this->assurerColonnesVersement();
        $decompte->load(['banque', 'compteJulaya']);

        $prestation->load([
            'artisan',
            'fournisseur',
            'contrat.projet.commune',
            'contrat.projet.quartier',
            'contrat.projet.secteurLocalisation',
            'corpMetier',
        ]);

        $buId = session('selected_bu') ? (int) session('selected_bu') : null;
        $pdfBranding = PdfBranding::forBu($buId);
        $fiche = $this->buildFicheVersementData($prestation, $decompte);

        $pdf = Pdf::loadView('prestations.decompte-pdf', [
            'prestation' => $prestation,
            'decompte' => $decompte,
            'pdfBranding' => $pdfBranding,
            'configGlobal' => $pdfBranding['config'],
            'fiche' => $fiche,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans');

        $filename = sprintf(
            'Fiche_versement_artisan_%03d.pdf',
            $fiche['numero_decompte']
        );

        return $pdf->stream($filename);
    }

    /**
     * PDF — Attachement des travaux (exécution contrat / décompte artisan)
     */
    public function voirAttachementTravaux(Prestation $prestation, $decompteId)
    {
        $decompte = Decompte::findOrFail($decompteId);

        if ($decompte->id_prestation != $prestation->id) {
            abort(403, 'Accès non autorisé');
        }

        $prestation->load(['artisan', 'fournisseur', 'contrat', 'corpMetier']);

        $buId = session('selected_bu') ? (int) session('selected_bu') : null;
        $pdfBranding = PdfBranding::forBu($buId);
        $attachement = $this->buildAttachementTravauxData($prestation, $decompte, $pdfBranding);

        $pdf = Pdf::loadView('prestations.attachement-travaux-pdf', [
            'prestation' => $prestation,
            'decompte' => $decompte,
            'pdfBranding' => $pdfBranding,
            'configGlobal' => $pdfBranding['config'],
            'attachement' => $attachement,
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('defaultFont', 'DejaVu Sans');

        $filename = sprintf(
            'Attachement_travaux_%02d.pdf',
            $attachement['numero_attachement']
        );

        return $pdf->stream($filename);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAttachementTravauxData(Prestation $prestation, Decompte $decompte, array $pdfBranding): array
    {
        $contrat = $prestation->contrat;
        $tauxIncrement = (float) $decompte->pourcentage;
        $tauxTva = $this->tauxTvaDecompte($prestation, $decompte);

        $decomptes = Decompte::where('id_prestation', $prestation->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $indexDecompte = $decomptes->search(fn (Decompte $d) => $d->id === $decompte->id);
        $numeroAttachement = ($indexDecompte === false) ? 1 : (int) $indexDecompte + 1;

        $codesPrix = [];
        if ($contrat) {
            $dqe = DQE::where('contrat_id', $contrat->id)
                ->where('statut', 'validé')
                ->latest('updated_at')
                ->first()
                ?? DQE::where('contrat_id', $contrat->id)->latest('updated_at')->first();

            if ($dqe) {
                $codesPrix = DQELigne::where('dqe_id', $dqe->id)
                    ->whereNotNull('code')
                    ->pluck('code', 'id_rubrique')
                    ->toArray();
            }
        }

        $lignes = LignePrestation::where('id_prestation', $prestation->id)
            ->with(['rubrique.sousCategorie.categorie'])
            ->orderBy('id_rubrique')
            ->orderBy('id')
            ->get();

        $groupes = [];
        $compteurPrix = 1;

        foreach ($lignes as $ligne) {
            $categorie = $ligne->rubrique?->sousCategorie?->categorie;
            $catId = $categorie?->id ?? 0;
            $catNom = $categorie?->nom ?? 'AUTRES TRAVAUX';

            if (! isset($groupes[$catId])) {
                $groupes[$catId] = [
                    'code' => str_pad((string) (count($groupes) * 100), 3, '0', STR_PAD_LEFT),
                    'label' => $catNom,
                    'lignes' => [],
                    'totaux' => $this->emptyAttachementTotaux(),
                ];
            }

            $montantHt = (float) $ligne->montant;
            $tauxCumul = (float) $ligne->taux_avancement;
            $tauxM = min($tauxIncrement, max(0, $tauxCumul));
            $tauxM1 = max(0, $tauxCumul - $tauxM);
            $montantM1 = $montantHt * $tauxM1 / 100;
            $montantM = $montantHt * $tauxM / 100;
            $montantCumul = (float) ($ligne->montant_paye ?: ($montantHt * $tauxCumul / 100));

            $numeroPrix = $codesPrix[$ligne->id_rubrique]
                ?? str_pad((string) $compteurPrix, 3, '0', STR_PAD_LEFT);
            $compteurPrix++;

            $ligneData = [
                'numero_prix' => $numeroPrix,
                'designation' => $ligne->designation,
                'unite' => $ligne->unite ?: 'U',
                'quantite' => (float) $ligne->quantite,
                'prix_unitaire' => (float) $ligne->cout_unitaire,
                'montant_total_ht' => $montantHt,
                'taux_m1' => $tauxM1,
                'taux_m' => $tauxM,
                'taux_cumul' => $tauxCumul,
                'montant_m1' => $montantM1,
                'montant_m' => $montantM,
                'montant_cumul' => $montantCumul,
            ];

            $groupes[$catId]['lignes'][] = $ligneData;
            $groupes[$catId]['totaux'] = $this->addAttachementTotaux(
                $groupes[$catId]['totaux'],
                $ligneData
            );
        }

        if (empty($groupes)) {
            $montantHt = (float) $decompte->montant;
            $groupes[0] = [
                'code' => '000',
                'label' => 'TRAVAUX EXECUTES',
                'lignes' => [[
                    'numero_prix' => '001',
                    'designation' => $decompte->titre ?: 'Travaux exécutés',
                    'unite' => 'Ff',
                    'quantite' => 1,
                    'prix_unitaire' => $montantHt,
                    'montant_total_ht' => $montantHt,
                    'taux_m1' => 0,
                    'taux_m' => $tauxIncrement,
                    'taux_cumul' => $tauxIncrement,
                    'montant_m1' => 0,
                    'montant_m' => $montantHt,
                    'montant_cumul' => $montantHt,
                ]],
                'totaux' => [
                    'montant_total_ht' => $montantHt,
                    'montant_m1' => 0,
                    'montant_m' => $montantHt,
                    'montant_cumul' => $montantHt,
                ],
            ];
        }

        $series = array_values($groupes);
        foreach ($series as $i => &$serie) {
            $serie['code'] = str_pad((string) ($i * 100), 3, '0', STR_PAD_LEFT);
        }
        unset($serie);

        $sousTotalGeneral = $this->emptyAttachementTotaux();
        foreach ($series as $serie) {
            $sousTotalGeneral = $this->addAttachementTotaux($sousTotalGeneral, [
                'montant_total_ht' => $serie['totaux']['montant_total_ht'],
                'montant_m1' => $serie['totaux']['montant_m1'],
                'montant_m' => $serie['totaux']['montant_m'],
                'montant_cumul' => $serie['totaux']['montant_cumul'],
            ]);
        }

        // Montant HT de période = montant figé du décompte (pas le % moyen × toutes les lignes).
        $totalHtPeriode = round((float) $decompte->montant, 2);
        if ($totalHtPeriode <= 0) {
            $totalHtPeriode = (float) ($sousTotalGeneral['montant_m'] ?? 0);
        }
        $montantTva = $totalHtPeriode * $tauxTva / 100;
        $totalTtc = $totalHtPeriode + $montantTva;

        $prestataireNom = '—';
        $corpsMetier = $prestation->corpMetier?->nom ?? '—';
        if ($prestation->artisan) {
            $prestataireNom = trim(($prestation->artisan->nom ?? '') . ' ' . ($prestation->artisan->prenoms ?? ''));
            $corpsMetier = $prestation->corpMetier?->nom ?? $prestation->artisan->fonction ?? $corpsMetier;
        } elseif ($prestation->fournisseur) {
            $prestataireNom = $prestation->fournisseur->nom_raison_sociale ?? '—';
        }

        return [
            'numero_attachement' => $numeroAttachement,
            'numero_label' => str_pad((string) $numeroAttachement, 2, '0', STR_PAD_LEFT),
            'date' => $decompte->created_at?->format('d/m/Y') ?? now()->format('d/m/Y'),
            'titulaire' => $pdfBranding['nom_entreprise'],
            'contrat_ref' => $contrat?->ref_contrat ?? '—',
            'contrat_libelle' => $contrat?->nom_contrat ?? '—',
            'attachement_titre' => $prestation->prestation_titre,
            'objet' => sprintf(
                'DECOMPTE N°%d - %s',
                $numeroAttachement,
                strtoupper($prestation->prestation_titre ?? 'PRESTATION')
            ),
            'prestataire' => $prestataireNom,
            'corps_metier' => strtoupper($corpsMetier),
            'series' => $series,
            'sous_total_general' => $sousTotalGeneral,
            'total_ht' => $totalHtPeriode,
            'taux_tva' => $tauxTva,
            'montant_tva' => $montantTva,
            'total_ttc' => $totalTtc,
        ];
    }

    /**
     * @return array<string, float>
     */
    private function emptyAttachementTotaux(): array
    {
        return [
            'montant_total_ht' => 0.0,
            'montant_m1' => 0.0,
            'montant_m' => 0.0,
            'montant_cumul' => 0.0,
        ];
    }

    /**
     * @param  array<string, float>  $totaux
     * @param  array<string, mixed>  $ligne
     * @return array<string, float>
     */
    private function addAttachementTotaux(array $totaux, array $ligne): array
    {
        $totaux['montant_total_ht'] += (float) ($ligne['montant_total_ht'] ?? 0);
        $totaux['montant_m1'] += (float) ($ligne['montant_m1'] ?? 0);
        $totaux['montant_m'] += (float) ($ligne['montant_m'] ?? 0);
        $totaux['montant_cumul'] += (float) ($ligne['montant_cumul'] ?? 0);

        return $totaux;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFicheVersementData(Prestation $prestation, Decompte $decompte): array
    {
        $contrat = $prestation->contrat;
        $projet = $contrat?->projet;

        $lignes = LignePrestation::where('id_prestation', $prestation->id)->get();
        $montantContratHt = (float) ($lignes->sum('montant') ?: ($prestation->montant ?? $contrat?->montant ?? 0));
        $tauxGarantie = $prestation->retenue_garantie !== null
            ? (float) $prestation->retenue_garantie
            : (float) ($contrat?->taux_garantie ?? 10);
        $tauxTva = $this->tauxTvaDecompte($prestation, $decompte);

        $decomptes = Decompte::where('id_prestation', $prestation->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $indexDecompte = $decomptes->search(fn (Decompte $d) => $d->id === $decompte->id);
        $numeroDecompte = ($indexDecompte === false) ? 1 : (int) $indexDecompte + 1;

        $lignesTravaux = [];
        $totalTravauxHtCalcule = 0.0;
        $tauxPrecedentMoyen = 0.0;
        $tauxActuelMoyen = 0.0;
        $lignesAvecMontant = 0;

        foreach ($lignes as $ligne) {
            $tauxActuel = (float) $ligne->taux_avancement;
            $tauxPrecedent = max(0, $tauxActuel - (float) $decompte->pourcentage);
            // Approximation d’affichage : le % moyen du décompte ne s’applique
            // pas forcément à toutes les lignes (seules celles payées comptent).
            $montantLigne = (float) $ligne->montant * (float) $decompte->pourcentage / 100;

            if ($montantLigne <= 0 && $tauxActuel <= 0) {
                continue;
            }

            $lignesTravaux[] = [
                'libelle' => $ligne->designation,
                'taux_precedent' => $tauxPrecedent,
                'taux_actuel' => $tauxActuel,
                'unite' => $ligne->unite ?: 'Ff',
                'quantite' => (float) $ligne->quantite ?: 1,
                'prix_unitaire' => (float) $ligne->cout_unitaire,
                'montant' => $montantLigne,
            ];

            $totalTravauxHtCalcule += $montantLigne;
            $tauxPrecedentMoyen += $tauxPrecedent;
            $tauxActuelMoyen += $tauxActuel;
            $lignesAvecMontant++;
        }

        // Source de vérité : montant HT figé à la création du décompte
        // (somme réelle des lignes payées), pas le % moyen × toutes les lignes.
        $totalTravauxHt = round((float) $decompte->montant, 2);
        if ($totalTravauxHt <= 0) {
            $totalTravauxHt = round($totalTravauxHtCalcule, 2);
        } elseif ($totalTravauxHtCalcule > 0 && abs($totalTravauxHtCalcule - $totalTravauxHt) > 0.01) {
            $coef = $totalTravauxHt / $totalTravauxHtCalcule;
            foreach ($lignesTravaux as &$ligneTravail) {
                $ligneTravail['montant'] = round((float) $ligneTravail['montant'] * $coef, 2);
            }
            unset($ligneTravail);
        }

        if ($lignesAvecMontant > 0) {
            $tauxPrecedentMoyen /= $lignesAvecMontant;
            $tauxActuelMoyen /= $lignesAvecMontant;
        } else {
            $tauxActuelMoyen = (float) ($decompte->pourcentage ?? 0);
            $tauxPrecedentMoyen = max(0, (float) ($prestation->taux_avancement ?? 0) - $tauxActuelMoyen);
        }

        $prestation->loadMissing(['fournisseur', 'artisan', 'contrat.client']);

        $tauxPpsi = ($prestation->artisan && $prestation->artisan->ppsi) ? 2.0 : 0.0;
        $montantRetenue = $totalTravauxHt * $tauxGarantie / 100;
        $montantPenalites = 0.0;
        $montantPpsi = $totalTravauxHt * $tauxPpsi / 100;
        // Quote-part saisie à la création du décompte (avance artisan/prestataire)
        $montantRecuperationAvances = (float) ($decompte->remboursement_avance ?? 0);
        if ($montantRecuperationAvances <= 0 && $contrat && (float) $contrat->avance_demarrage > 0 && $numeroDecompte === 1) {
            // Compatibilité anciens décomptes / contrats sans avance prestation
            $montantRecuperationAvances = min((float) $contrat->avance_demarrage, $totalTravauxHt);
        }

        $totalHtRegler = $totalTravauxHt - $montantRetenue - $montantPenalites - $montantPpsi - $montantRecuperationAvances;
        $montantTva = $totalHtRegler * $tauxTva / 100;
        $totalNetTtc = $totalHtRegler + $montantTva;

        $totalDecomptesPercus = 0.0;
        $totalRetenueGarantie = 0.0;
        $totalPpsi = 0.0;

        foreach ($decomptes as $index => $item) {
            if ($index + 1 > $numeroDecompte) {
                break;
            }

            $travaux = $item->id === $decompte->id
                ? $totalTravauxHt
                : $this->travauxHtPourDecompte($lignes, $item);
            $retenue = $travaux * $tauxGarantie / 100;
            $ppsi = $travaux * $tauxPpsi / 100;
            // Net perçu = travaux HT − retenue garantie − PPSI
            $totalDecomptesPercus += ($travaux - $retenue - $ppsi);
            $totalRetenueGarantie += $retenue;
            $totalPpsi += $ppsi;
        }

        // Reste = montant prestation − (nets perçus + retenues + PPSI)
        $resteAPercevoir = max(0, $montantContratHt - $totalDecomptesPercus - $totalRetenueGarantie - $totalPpsi);

        $localisationParts = array_filter([
            $projet?->commune?->nom,
            $projet?->quartier?->nom,
            $projet?->secteurLocalisation?->nom,
        ]);
        $localisation = $localisationParts
            ? implode(' - ', $localisationParts)
            : ($contrat?->nom_projet ?? '—');

        $dateDebutSource = $prestation->date_debut
            ?? ($contrat?->date_debut ? Carbon::parse($contrat->date_debut) : null);
        $dateFinSource = $prestation->date_fin
            ?? ($contrat?->date_fin ? Carbon::parse($contrat->date_fin) : null);

        $delaiExecution = '—';
        if ($dateDebutSource && $dateFinSource) {
            $mois = max(1, (int) round($dateDebutSource->copy()->startOfDay()->diffInMonths($dateFinSource->copy()->startOfDay(), false)));
            if ($mois < 1) {
                $jours = max(1, (int) $dateDebutSource->copy()->startOfDay()->diffInDays($dateFinSource->copy()->startOfDay(), false));
                $delaiExecution = $jours.' JOUR'.($jours > 1 ? 'S' : '');
            } else {
                $delaiExecution = $mois.' MOIS';
            }
        }

        $user = auth()->user();
        $saisiPar = $user?->nom_complet ?: ($user?->email ?? '—');

        $modePaiement = $decompte->mode_paiement
            ?: ($prestation->fournisseur?->mode_paiement
            ?? $contrat?->client?->mode_paiement
            ?? '—');
        $moyenReglement = $decompte->moyen_reglement ?: '—';
        if ($decompte->moyen_reglement === 'BANQUE' && $decompte->banque) {
            $moyenReglement = 'BANQUE — '.$decompte->banque->nom;
        } elseif ($decompte->moyen_reglement === 'JULAYA' && $decompte->compteJulaya) {
            $moyenReglement = 'JULAYA — '.$decompte->compteJulaya->nom;
        }

        return [
            'numero_decompte' => $numeroDecompte,
            'numero_decompte_label' => str_pad((string) $numeroDecompte, 3, '0', STR_PAD_LEFT),
            'montant_contrat_ht' => $montantContratHt,
            'montant_avenant_ht' => null,
            'montant_total_contrat_ht' => $montantContratHt,
            'date_emission' => $decompte->created_at?->format('d/m/Y') ?? now()->format('d/m/Y'),
            'saisi_par' => $saisiPar,
            'projet' => $projet?->nom_projet ?? ($contrat?->nom_projet ?? '—'),
            'contrat' => $contrat?->nom_contrat ?? '—',
            'localisation' => $localisation,
            'date_debut' => $dateDebutSource ? $dateDebutSource->format('d/m/Y') : '—',
            'date_fin' => $dateFinSource ? $dateFinSource->format('d/m/Y') : '—',
            'delai_execution' => $delaiExecution,
            'taux_garantie' => $tauxGarantie,
            'taux_ppsi' => $tauxPpsi,
            'lignes_travaux' => $lignesTravaux,
            'travaux_supplementaires' => 0.0,
            'retenue' => [
                'taux_precedent' => $tauxPrecedentMoyen,
                'taux_actuel' => $tauxActuelMoyen,
                'montant' => $montantRetenue,
            ],
            'montant_penalites' => $montantPenalites,
            'montant_ppsi' => $montantPpsi,
            'montant_recuperation_avances' => $montantRecuperationAvances,
            'total_ht_regler' => $totalHtRegler,
            'taux_tva' => $tauxTva,
            'montant_tva' => $montantTva,
            'total_net_ttc' => $totalNetTtc,
            'mode_paiement' => $modePaiement,
            'moyen_reglement' => $moyenReglement,
            'total_decomptes_percus' => $totalDecomptesPercus,
            'total_retenue_garantie' => $totalRetenueGarantie,
            'total_ppsi' => $totalPpsi,
            'reste_a_percevoir' => $resteAPercevoir,
        ];
    }

    public function enregistrerVersement(Request $request, Prestation $prestation, $decompteId)
    {
        $decompte = Decompte::findOrFail($decompteId);
        if ((int) $decompte->id_prestation !== (int) $prestation->id) {
            abort(403, 'Accès non autorisé');
        }

        $this->assurerColonnesVersement();

        $validated = $request->validate([
            'mode_paiement' => 'required|string|max:100',
            'banque_id' => 'nullable|integer',
            'compte_julaya_id' => 'nullable|integer',
            'action' => 'required|in:pdf,demande',
        ]);

        $moyen = DemandeDepenseFormData::resolveMoyenReglement($validated['mode_paiement']);
        if ($moyen === 'BANQUE' && empty($validated['banque_id'])) {
            return redirect()->back()->withInput()->with('error', 'Veuillez sélectionner une banque.');
        }
        if ($moyen === 'JULAYA' && empty($validated['compte_julaya_id'])) {
            return redirect()->back()->withInput()->with('error', 'Veuillez sélectionner un compte Julaya.');
        }

        $decompte->update([
            'mode_paiement' => $validated['mode_paiement'],
            'moyen_reglement' => $moyen ?: null,
            'banque_id' => $moyen === 'BANQUE' ? ($validated['banque_id'] ?? null) : null,
            'compte_julaya_id' => $moyen === 'JULAYA' ? ($validated['compte_julaya_id'] ?? null) : null,
        ]);

        if ($validated['action'] === 'demande') {
            return $this->creerDemandeDepenseDepuisDecompte($prestation, $decompte->fresh());
        }

        return redirect()->route('prestations.voirDecompte', [$prestation->id, $decompte->id]);
    }

    /**
     * Recalcule et corrige le montant des demandes de dépense encore en circuit,
     * liées à un décompte (ex. ancien bug : % moyen × toutes les lignes).
     *
     * @param  \Illuminate\Support\Collection<int, DemandeDepense>|iterable<DemandeDepense>  $demandes
     */
    public function corrigerMontantsDemandesDepuisDecomptes($demandes): void
    {
        $ids = collect($demandes)->pluck('id')->filter()->unique()->values()->all();
        if ($ids === []) {
            return;
        }

        $statutsModifiables = ['en_attente_responsable', 'approuve_responsable', 'approuve_raf'];
        $decomptes = Decompte::with(['prestation.artisan', 'prestation.fournisseur', 'prestation.contrat'])
            ->whereIn('demande_depense_id', $ids)
            ->get();

        foreach ($decomptes as $decompte) {
            $demande = collect($demandes)->firstWhere('id', $decompte->demande_depense_id);
            if (! $demande || ! in_array($demande->statut, $statutsModifiables, true)) {
                continue;
            }
            $prestation = $decompte->prestation;
            if (! $prestation) {
                continue;
            }

            $fiche = $this->buildFicheVersementData($prestation, $decompte);
            $montant = round((float) $fiche['total_net_ttc'], 2);
            if ($montant <= 0 || abs((float) $demande->montant - $montant) <= 0.01) {
                continue;
            }

            $objet = 'Décompte n° '.$fiche['numero_decompte_label'].' — '.($prestation->prestation_titre ?: 'Prestation');
            $description = $objet.'. Retenue de garantie déduite'
                .($fiche['taux_tva'] > 0 ? ', TVA '.$fiche['taux_tva'].' % incluse.' : '.');

            $demande->update([
                'montant' => $montant,
                'motif' => $objet,
                'objet' => $objet,
            ]);
            $demande->montant = $montant;
            $demande->motif = $objet;
            $demande->objet = $objet;

            $ligne = $demande->relationLoaded('lignes')
                ? $demande->lignes->first()
                : $demande->lignes()->first();
            if ($ligne) {
                $ligne->update([
                    'description' => $description,
                    'prix_unitaire_ht' => $montant,
                    'montant_ht' => $montant,
                    'quantite' => 1,
                ]);
            }
        }
    }

    private function creerDemandeDepenseDepuisDecompte(Prestation $prestation, Decompte $decompte)
    {
        $fiche = $this->buildFicheVersementData($prestation, $decompte);
        $montant = round((float) $fiche['total_net_ttc'], 2);
        if ($montant <= 0) {
            return redirect()->back()->with('error', 'Le montant à verser est nul.');
        }

        $objet = 'Décompte n° '.$fiche['numero_decompte_label'].' — '.($prestation->prestation_titre ?: 'Prestation');
        $description = $objet.'. Retenue de garantie déduite'
            .($fiche['taux_tva'] > 0 ? ', TVA '.$fiche['taux_tva'].' % incluse.' : '.');

        // Demande déjà liée : recalculer le montant si encore modifiable (bug ancien calcul % × toutes lignes).
        if ($decompte->demande_depense_id) {
            $demandeExistante = DemandeDepense::with('lignes')->find($decompte->demande_depense_id);
            if ($demandeExistante) {
                $statutsModifiables = ['en_attente_responsable', 'approuve_responsable', 'approuve_raf'];
                if (in_array($demandeExistante->statut, $statutsModifiables, true)
                    && abs((float) $demandeExistante->montant - $montant) > 0.01) {
                    DB::transaction(function () use ($demandeExistante, $montant, $objet, $description, $decompte) {
                        $demandeExistante->update([
                            'montant' => $montant,
                            'motif' => $objet,
                            'objet' => $objet,
                            'mode_paiement' => $decompte->mode_paiement ?: $demandeExistante->mode_paiement,
                            'moyen_reglement' => $decompte->moyen_reglement ?: $demandeExistante->moyen_reglement,
                            'banque_id' => $decompte->banque_id ?: $demandeExistante->banque_id,
                            'compte_julaya_id' => $decompte->compte_julaya_id ?: $demandeExistante->compte_julaya_id,
                        ]);
                        $ligne = $demandeExistante->lignes->first();
                        if ($ligne) {
                            $ligne->update([
                                'description' => $description,
                                'prix_unitaire_ht' => $montant,
                                'montant_ht' => $montant,
                                'quantite' => 1,
                            ]);
                        } else {
                            $demandeExistante->lignes()->create([
                                'numero_ligne' => 1,
                                'description' => $description,
                                'unite' => 'Ff',
                                'quantite' => 1,
                                'prix_unitaire_ht' => $montant,
                                'montant_ht' => $montant,
                            ]);
                        }
                    });

                    return redirect()->back()->with(
                        'success',
                        'Montant de la demande de dépense corrigé : '.number_format($montant, 0, ',', ' ').' FCFA.'
                    );
                }

                return redirect()->back()->with(
                    'success',
                    'Une demande de dépense existe déjà pour ce versement. Elle figure dans les demandes en cours.'
                );
            }
        }

        $buId = session('selected_bu');
        if (! $buId) {
            return redirect()->route('select.bu')->withErrors(['error' => 'Sélectionnez une BU avant de créer la demande de dépense.']);
        }

        $user = Auth::user();
        $responsableId = $user?->responsable_hierarchique_id;
        if (! $responsableId && in_array($user?->role, ['admin', 'dg', 'raf'], true)) {
            $responsableId = $user->id;
        }
        if (! $responsableId) {
            return redirect()->back()->with('error', 'Aucun responsable hiérarchique n\'est indiqué sur votre fiche. La demande de dépense ne peut pas être créée.');
        }

        $prestation->loadMissing(['artisan', 'fournisseur', 'contrat.projet']);
        if ($prestation->artisan) {
            $type = 'artisan';
            $beneficiaireId = $prestation->artisan->id;
            $libelle = trim(($prestation->artisan->prenoms ?? '').' '.($prestation->artisan->nom ?? ''));
            $details = [
                'nom' => $prestation->artisan->nom,
                'prenom' => $prestation->artisan->prenoms,
                'corps_metier' => $prestation->corpMetier?->nom,
                'tel' => $prestation->artisan->tel1 ?: $prestation->artisan->tel2,
            ];
        } elseif ($prestation->fournisseur) {
            $type = 'fournisseur';
            $beneficiaireId = $prestation->fournisseur->id;
            $libelle = trim(($prestation->fournisseur->nom_raison_sociale ?? '').' '.($prestation->fournisseur->prenoms ?? ''));
            $details = [
                'raison_sociale' => $prestation->fournisseur->nom_raison_sociale,
                'tel' => $prestation->fournisseur->telephone,
            ];
        } else {
            return redirect()->back()->with('error', 'Cette prestation n\'a ni artisan ni prestataire.');
        }

        $moisNoms = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
        ];
        $projet = $prestation->contrat?->projet;

        DB::transaction(function () use (
            $buId, $responsableId, $type, $beneficiaireId, $libelle, $details,
            $montant, $moisNoms, $objet, $description, $decompte, $projet, $prestation
        ) {
            $demande = DemandeDepense::create([
                'bus_id' => $buId,
                'user_id' => Auth::id(),
                'montant' => $montant,
                'motif' => $objet,
                'mois' => $moisNoms[(int) date('n')] ?? 'Janvier',
                'objet' => $objet,
                'type_beneficiaire' => $type,
                'beneficiaire_id' => $beneficiaireId,
                'beneficiaire_libelle' => $libelle,
                'beneficiaire_details' => $details,
                'projet_id' => $projet?->id,
                'projet_autre' => $projet ? null : ($prestation->contrat?->nom_contrat),
                'mode_paiement' => $decompte->mode_paiement,
                'moyen_reglement' => $decompte->moyen_reglement,
                'banque_id' => $decompte->banque_id,
                'compte_julaya_id' => $decompte->compte_julaya_id,
                'date_emission' => now(),
                'responsable_hierarchique_id' => $responsableId,
                'statut' => 'en_attente_responsable',
                'statut_responsable' => 'en_attente',
                'statut_raf' => 'en_attente',
            ]);

            $demande->lignes()->create([
                'numero_ligne' => 1,
                'description' => $description,
                'unite' => 'Ff',
                'quantite' => 1,
                'prix_unitaire_ht' => $montant,
                'montant_ht' => $montant,
            ]);

            $decompte->update(['demande_depense_id' => $demande->id]);
        });

        return redirect()->back()
            ->with('success', 'Demande de dépense créée. Elle est dans Demandes de dépenses, onglet En cours.');
    }

    /**
     * TVA du décompte :
     * - jamais si artisan / prestataire non soumis à la TVA ;
     * - sinon : choix explicite appliquer_tva sur le décompte (historique = soumis ⇒ TVA).
     */
    private function tauxTvaDecompte(Prestation $prestation, Decompte $decompte): float
    {
        $tauxBeneficiaire = $this->tauxTvaBeneficiaire($prestation);
        if ($tauxBeneficiaire <= 0) {
            return 0.0;
        }

        if ($decompte->appliquer_tva !== null) {
            return $decompte->appliquer_tva ? $tauxBeneficiaire : 0.0;
        }

        return $tauxBeneficiaire;
    }

    private function tauxTvaBeneficiaire(Prestation $prestation): float
    {
        $prestation->loadMissing(['artisan', 'fournisseur']);

        if ($prestation->artisan) {
            return $prestation->artisan->assujetti_tva ? 18.0 : 0.0;
        }

        $regimeNom = mb_strtolower(trim((string) ($prestation->fournisseur?->regime_imposition ?? '')));
        if ($regimeNom === '') {
            return 0.0;
        }

        $regimes = RegimeImposition::query()->get();
        $regime = $regimes->first(function (RegimeImposition $regime) use ($regimeNom) {
            return mb_strtolower(trim((string) $regime->nom)) === $regimeNom
                || mb_strtolower(trim((string) $regime->ref)) === $regimeNom;
        });
        if (! $regime) {
            return 0.0;
        }

        $taux = (float) preg_replace('/[^0-9.]/', '', (string) $regime->tva);

        return $taux > 0 ? $taux : 0.0;
    }

    /**
     * Montant HT des travaux de ce décompte, sur la même base que la ligne
     * « Retenue de garantie » du document.
     * Toujours le montant enregistré à la création (pas un recalcul % × lignes).
     */
    private function travauxHtPourDecompte($lignes, Decompte $decompte): float
    {
        $montant = round((float) $decompte->montant, 2);
        if ($montant > 0) {
            return $montant;
        }

        $total = 0.0;
        foreach ($lignes as $ligne) {
            $montantLigne = (float) $ligne->montant * (float) $decompte->pourcentage / 100;
            if ($montantLigne <= 0 && (float) $ligne->taux_avancement <= 0) {
                continue;
            }
            $total += $montantLigne;
        }

        return round($total, 2);
    }

    private function normaliserStatutPrestation(?string $statut): string
    {
        $s = mb_strtolower(trim((string) $statut));

        return match (true) {
            in_array($s, ['terminée', 'terminee', 'terminé', 'termine'], true) => 'terminée',
            in_array($s, ['annulée', 'annulee', 'refusée', 'refusee', 'rejetée', 'rejetee', 'refusé', 'refuse'], true) => 'annulée',
            in_array($s, ['en attente', 'attente'], true) => 'en attente',
            default => 'en cours',
        };
    }

    private function montantRetenueGarantieTotale(Prestation $prestation): float
    {
        $prestation->loadMissing('contrat');
        $tauxGarantie = $prestation->retenue_garantie !== null
            ? (float) $prestation->retenue_garantie
            : (float) ($prestation->contrat?->taux_garantie ?? 10);

        $lignes = LignePrestation::where('id_prestation', $prestation->id)->get();
        $decomptes = Decompte::where('id_prestation', $prestation->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        if ($decomptes->isEmpty()) {
            $base = (float) ($lignes->sum('montant') ?: ($prestation->montant ?? 0));

            return round($base * $tauxGarantie / 100, 2);
        }

        $total = 0.0;
        foreach ($decomptes as $decompte) {
            $travaux = $this->travauxHtPourDecompte($lignes, $decompte);
            $total += $travaux * $tauxGarantie / 100;
        }

        return round($total, 2);
    }

    private function optionsVersement(): array
    {
        $buId = session('selected_bu');
        $banques = Banque::query()->orderBy('nom');
        if ($buId) {
            $banques->where(function ($query) use ($buId) {
                $query->where('bu_id', $buId)->orWhereNull('bu_id');
            });
        }

        return [
            'modes' => ModePaiement::orderBy('nom')->get(['id', 'nom']),
            'banques' => $banques->get(['id', 'nom']),
            'comptesJulaya' => CompteJulaya::actifs()->get(['id', 'nom']),
        ];
    }

    private function assurerColonnesVersement(): void
    {
        try {
            $ajouts = [];
            foreach ([
                'mode_paiement' => fn ($table) => $table->string('mode_paiement')->nullable(),
                'moyen_reglement' => fn ($table) => $table->string('moyen_reglement')->nullable(),
                'banque_id' => fn ($table) => $table->unsignedBigInteger('banque_id')->nullable(),
                'compte_julaya_id' => fn ($table) => $table->unsignedBigInteger('compte_julaya_id')->nullable(),
                'demande_depense_id' => fn ($table) => $table->unsignedBigInteger('demande_depense_id')->nullable(),
            ] as $colonne => $ajout) {
                if (! Schema::hasColumn('decomptes', $colonne)) {
                    $ajouts[$colonne] = $ajout;
                }
            }
            if ($ajouts !== []) {
                Schema::table('decomptes', function ($table) use ($ajouts) {
                    foreach ($ajouts as $ajout) {
                        $ajout($table);
                    }
                });
            }
            if (Schema::hasTable('artisan') && ! Schema::hasColumn('artisan', 'assujetti_tva')) {
                Schema::table('artisan', function ($table) {
                    $table->boolean('assujetti_tva')->default(false);
                });
            }
        } catch (\Throwable $e) {
            // Le script SQL de déploiement ajoute les mêmes colonnes.
        }
    }
}

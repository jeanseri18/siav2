<?php

namespace App\Http\Controllers;

use App\Models\DemandeRavitaillement;
use App\Models\LigneDemandeRavitaillement;
use App\Models\Contrat;
use App\Models\User;
use App\Models\ClientFournisseur;
use App\Models\Article;
use App\Models\UniteMesure;
use App\Models\StockProjet;
use App\Models\DebourseChantier;
use App\Models\DebourseChantierParent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DemandeRavitaillementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $onglet = $request->get('onglet', 'en_cours');
        if (! in_array($onglet, ['en_cours', 'livre', 'rejete'], true)) {
            $onglet = 'en_cours';
        }

        $query = DemandeRavitaillement::with(['contrat', 'demandeur', 'approbateur'])
            ->orderBy('created_at', 'desc');

        if ($onglet === 'livre') {
            $query->whereIn('statut', ['livree', 'receptionnee']);
        } elseif ($onglet === 'rejete') {
            $query->where('statut', 'rejetee');
        } else {
            $query->whereNotIn('statut', ['livree', 'receptionnee', 'rejetee']);
        }

        $counts = [
            'en_cours' => DemandeRavitaillement::whereNotIn('statut', ['livree', 'receptionnee', 'rejetee'])->count(),
            'livre' => DemandeRavitaillement::whereIn('statut', ['livree', 'receptionnee'])->count(),
            'rejete' => DemandeRavitaillement::where('statut', 'rejetee')->count(),
        ];

        $demandes = $query->paginate(15)->appends(['onglet' => $onglet]);

        return view('demandes_ravitaillement.index', compact('demandes', 'onglet', 'counts'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $contratSessionId = session('contrat_id');

        if (! $contratSessionId) {
            return redirect()->route('demandes-ravitaillement.index')
                ->with('error', 'Aucun contrat sélectionné en session. Veuillez sélectionner un contrat.');
        }

        $contrat = Contrat::findOrFail($contratSessionId);
        $dcParents = DebourseChantierParent::with(['lignes.rubrique.sousCategorie.categorie', 'dqe'])
            ->where('contrat_id', $contratSessionId)
            ->whereIn('statut', [
                DebourseChantierParent::STATUT_VALIDE,
                DebourseChantierParent::STATUT_SOUMIS,
                DebourseChantierParent::STATUT_BROUILLON,
            ])
            ->orderByDesc('id')
            ->get();

        // Préférer le DC validé s'il existe
        $dcParent = $dcParents->first(fn ($p) => $p->statut === DebourseChantierParent::STATUT_VALIDE)
            ?? $dcParents->first();

        if (! $dcParent || $dcParent->lignes->isEmpty()) {
            return redirect()->route('demandes-ravitaillement.index')
                ->with('error', 'Aucun déboursé chantier avec lignes disponible pour ce contrat.');
        }

        // Quantités déjà demandées (non rejetées) par ligne DC
        $dejaDemandees = LigneDemandeRavitaillement::query()
            ->whereNotNull('debourse_chantier_id')
            ->whereHas('demandeRavitaillement', function ($q) use ($contratSessionId) {
                $q->where('contrat_id', $contratSessionId)
                    ->whereNotIn('statut', ['rejetee']);
            })
            ->selectRaw('debourse_chantier_id, SUM(quantite_demandee) as total')
            ->groupBy('debourse_chantier_id')
            ->pluck('total', 'debourse_chantier_id');

        $lignesDc = $dcParent->lignes->map(function ($ligne) use ($dejaDemandees) {
            $article = null;
            if ($ligne->article_id) {
                $article = Article::with('uniteMesure')->find($ligne->article_id);
            }
            if (! $article) {
                $article = Article::with('uniteMesure')
                    ->where(function ($q) use ($ligne) {
                        $q->where('nom', $ligne->designation);
                        if (! empty($ligne->reference)) {
                            $q->orWhere('reference', $ligne->reference);
                        }
                    })
                    ->first();
            }

            $consomme = (float) ($dejaDemandees[$ligne->id] ?? 0);
            $maxRestant = max(0, (float) $ligne->quantite - $consomme);

            return [
                'dc_ligne_id' => $ligne->id,
                'article_id' => $article?->id,
                'reference' => $ligne->reference ?: ($article?->reference ?? ''),
                'designation' => $ligne->designation,
                'unite' => $ligne->unite,
                'unite_mesure_id' => $article?->unite_mesure_id,
                'qte_prevue' => (float) $ligne->quantite,
                'qte_deja' => $consomme,
                'qte_max' => $maxRestant,
                'rubrique' => $ligne->rubrique,
            ];
        })->filter(fn ($l) => $l['article_id'] && $l['qte_max'] > 0)->values();

        return view('demandes_ravitaillement.create', compact(
            'contrat', 'contratSessionId', 'dcParent', 'lignesDc'
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $contratId = session('contrat_id');
        
        if (!$contratId) {
            return back()->withInput()->withErrors(['error' => 'Aucun contrat sélectionné en session.']);
        }
        
        $request->validate([
            'reference' => 'required|string|max:255|unique:demandes_ravitaillement',
            'objet' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priorite' => 'required|in:basse,normale,haute,urgente',
            'date_demande' => 'required|date',
            'date_livraison_souhaitee' => 'nullable|date|after_or_equal:date_demande',
            'commentaires' => 'nullable|string',
            'lignes' => 'required|array|min:1',
            'lignes.*.selected' => 'nullable',
            'lignes.*.article_id' => 'nullable|exists:articles,id',
            'lignes.*.debourse_chantier_id' => 'nullable|exists:debourse_chantiers,id',
            'lignes.*.quantite_demandee' => 'nullable|numeric|min:0',
            'lignes.*.unite_mesure_id' => 'nullable|exists:unite_mesures,id',
        ], [
            'date_livraison_souhaitee.after_or_equal' => 'La date de livraison souhaitée ne peut pas être antérieure à la date de demande.',
        ]);

        $contratId = session('contrat_id');
        if (! $contratId) {
            return back()->withInput()->withErrors(['error' => 'Aucun contrat sélectionné en session.']);
        }

        $selectedLignes = collect($request->lignes)
            ->filter(fn ($l) => ! empty($l['selected']) && (float) ($l['quantite_demandee'] ?? 0) > 0)
            ->values();

        if ($selectedLignes->isEmpty()) {
            return back()->withInput()->withErrors(['error' => 'Cochez au moins une ligne et saisissez une quantité souhaitée.']);
        }

        foreach ($selectedLignes as $ligne) {
            if (empty($ligne['article_id']) || empty($ligne['debourse_chantier_id'])) {
                return back()->withInput()->withErrors(['error' => 'Ligne invalide : article ou déboursé manquant.']);
            }
        }

        DB::beginTransaction();

        try {
            foreach ($selectedLignes as $ligne) {
                $dc = DebourseChantier::findOrFail($ligne['debourse_chantier_id']);
                $deja = (float) LigneDemandeRavitaillement::query()
                    ->where('debourse_chantier_id', $dc->id)
                    ->whereHas('demandeRavitaillement', function ($q) use ($contratId) {
                        $q->where('contrat_id', $contratId)->whereNotIn('statut', ['rejetee']);
                    })
                    ->sum('quantite_demandee');

                $qte = (float) $ligne['quantite_demandee'];
                if (($deja + $qte) - 0.0001 > (float) $dc->quantite) {
                    throw new \Exception(
                        "Quantité trop élevée pour « {$dc->designation} » (max restant: ".max(0, $dc->quantite - $deja).').'
                    );
                }
            }

            $demande = DemandeRavitaillement::create([
                'reference' => $request->reference,
                'objet' => $request->objet,
                'description' => $request->description,
                'statut' => 'en_attente',
                'priorite' => $request->priorite,
                'date_demande' => $request->date_demande,
                'date_livraison_souhaitee' => $request->date_livraison_souhaitee,
                'contrat_id' => $contratId,
                'demandeur_id' => Auth::id(),
                'commentaires' => $request->commentaires,
            ]);

            foreach ($selectedLignes as $ligne) {
                LigneDemandeRavitaillement::create([
                    'demande_ravitaillement_id' => $demande->id,
                    'article_id' => $ligne['article_id'],
                    'debourse_chantier_id' => $ligne['debourse_chantier_id'],
                    'quantite_demandee' => $ligne['quantite_demandee'],
                    'unite_mesure_id' => $ligne['unite_mesure_id'] ?? null,
                ]);
            }

            if (\Illuminate\Support\Facades\Schema::hasColumn('demandes_ravitaillement', 'montant_estime')) {
                $demande->update(['montant_estime' => 0]);
            }

            DB::commit();

            return redirect()->route('demandes-ravitaillement.index')
                ->with('success', 'Demande de ravitaillement créée avec succès.');
        } catch (\Exception $e) {
            DB::rollback();

            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $demandeRavitaillement = DemandeRavitaillement::with(['contrat.client', 'demandeur', 'approbateur', 'lignes.article.uniteMesure', 'lignes.uniteMesure'])
                ->findOrFail($id);
            
            return view('demandes_ravitaillement.show', compact('demandeRavitaillement'));
        } catch (\Exception $e) {
            return redirect()->route('demandes-ravitaillement.index')
                ->with('error', 'Demande de ravitaillement non trouvée.');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        try {
            $demandeRavitaillement = DemandeRavitaillement::with(['lignes.article', 'lignes.uniteMesure'])
                ->findOrFail($id);
                
            if ($demandeRavitaillement->statut !== 'en_attente') {
                return redirect()->route('demandes-ravitaillement.show', $demandeRavitaillement->id)
                    ->with('error', 'Seules les demandes en attente peuvent être modifiées.');
            }
            $contrats = Contrat::with('client')->get();
            $articles = Article::with('uniteMesure')->get();
            $unitesMesure = UniteMesure::all();
            $contratSessionId = session('contrat_id');
            
            return view('demandes_ravitaillement.edit', compact('demandeRavitaillement', 'contrats', 'articles', 'unitesMesure', 'contratSessionId'));
        } catch (\Exception $e) {
            return redirect()->route('demandes-ravitaillement.index')
                ->with('error', 'Erreur lors du chargement de la demande: ' . $e->getMessage());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $demandeRavitaillement = DemandeRavitaillement::findOrFail($id);
        
        if ($demandeRavitaillement->statut !== 'en_attente') {
            return redirect()->route('demandes-ravitaillement.show', $demandeRavitaillement->id)
                ->with('error', 'Seules les demandes en attente peuvent être modifiées.');
        }
        
        $contratId = session('contrat_id');
        
        if (!$contratId) {
            return back()->withInput()->withErrors(['error' => 'Aucun contrat sélectionné en session.']);
        }
        
        $request->validate([
            'reference' => 'required|string|max:255|unique:demandes_ravitaillement,reference,' . $demandeRavitaillement->id,
            'objet' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priorite' => 'required|in:basse,normale,haute,urgente',
            'date_demande' => 'required|date',
            'date_livraison_souhaitee' => 'nullable|date|after_or_equal:date_demande',
            'commentaires' => 'nullable|string',
            'lignes' => 'required|array|min:1',
            'lignes.*.article_id' => 'required|exists:articles,id',
            'lignes.*.quantite_demandee' => 'required|numeric|min:0.001',
            'lignes.*.unite_mesure_id' => 'nullable|exists:unite_mesures,id'
        ], [
            'date_livraison_souhaitee.after_or_equal' => 'La date de livraison souhaitée ne peut pas être antérieure à la date de demande.',
        ]);
        
        DB::beginTransaction();
        
        try {
            $demandeRavitaillement->update([
                'reference' => $request->reference,
                'objet' => $request->objet,
                'description' => $request->description,
                'priorite' => $request->priorite,
                'date_demande' => $request->date_demande,
                'date_livraison_souhaitee' => $request->date_livraison_souhaitee,
                'contrat_id' => $contratId,
                'commentaires' => $request->commentaires
            ]);
            
            // Supprimer les anciennes lignes
            $demandeRavitaillement->lignes()->delete();
            
            // Créer les nouvelles lignes
            foreach ($request->lignes as $ligne) {
                LigneDemandeRavitaillement::create([
                    'demande_ravitaillement_id' => $demandeRavitaillement->id,
                    'article_id' => $ligne['article_id'],
                    'quantite_demandee' => $ligne['quantite_demandee'],
                    'unite_mesure_id' => $ligne['unite_mesure_id'] ?? null
                ]);
            }
            
            // Pas de calcul de montant pour les demandes internes
            $demandeRavitaillement->update(['montant_estime' => 0]);
            
            DB::commit();
            
            return redirect()->route('demandes-ravitaillement.show', $demandeRavitaillement->id)
                ->with('success', 'Demande de ravitaillement mise à jour avec succès.');
                
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withInput()->withErrors(['error' => 'Erreur lors de la mise à jour de la demande.']);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DemandeRavitaillement $demandeRavitaillement)
    {
        if ($demandeRavitaillement->statut !== 'en_attente') {
            return redirect()->route('demandes-ravitaillement.index')
                ->with('error', 'Seules les demandes en attente peuvent être supprimées.');
        }
        
        try {
            $demandeRavitaillement->delete();
            
            return redirect()->route('demandes-ravitaillement.index')
                ->with('success', 'Demande de ravitaillement supprimée avec succès.');
                
        } catch (\Exception $e) {
            return redirect()->route('demandes-ravitaillement.index')
                ->with('error', 'Erreur lors de la suppression de la demande.');
        }
    }
    
    /**
     * Approuver une demande de ravitaillement
     */
    public function approuver(Request $request, DemandeRavitaillement $demandeRavitaillement)
    {
        if ($demandeRavitaillement->statut !== 'en_attente') {
            return back()->with('error', 'Cette demande ne peut plus être approuvée.');
        }
        
        $request->validate([
            'commentaires' => 'nullable|string'
        ]);
        
        DB::beginTransaction();
        
        try {
            // Mettre à jour le statut de la demande
            $demandeRavitaillement->update([
                'statut' => 'approuvee',
                'approbateur_id' => Auth::id(),
                'commentaires' => $request->commentaires
            ]);
            
            // Initialiser les quantités approuvées (par défaut = demandées)
            foreach ($demandeRavitaillement->lignes as $ligne) {
                $ligne->update([
                    'quantite_approuvee' => $ligne->quantite_demandee,
                    'quantite_livree' => 0
                ]);
            }
            
            DB::commit();
            
            return back()->with('success', 'Demande approuvée avec succès. En attente de livraison.');
            
        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Erreur lors de l\'approbation: ' . $e->getMessage());
        }
    }

    /**
     * Livrer une demande de ravitaillement (Gestionnaire de stock)
     */
    public function livrer(Request $request, DemandeRavitaillement $demandeRavitaillement)
    {
        if ($demandeRavitaillement->statut !== 'approuvee' && $demandeRavitaillement->statut !== 'en_cours') {
            return back()->with('error', 'Seules les demandes approuvées ou en cours peuvent être livrées.');
        }

        $request->validate([
            'lignes' => 'required|array',
            'lignes.*.id' => 'required|exists:lignes_demande_ravitaillement,id',
            'lignes.*.quantite_a_livrer' => 'required|numeric|min:0',
            'date_livraison' => 'required|date',
            'commentaires' => 'nullable|string'
        ]);

        DB::beginTransaction();

        try {
            $toutLivre = true;

            foreach ($request->lignes as $data) {
                $ligne = LigneDemandeRavitaillement::findOrFail($data['id']);
                $quantiteALivrer = $data['quantite_a_livrer'];

                if ($quantiteALivrer > 0) {
                    // Vérifier le stock disponible dans le projet
                    $stock = StockProjet::where('id_projet', $demandeRavitaillement->contrat->id_projet)
                        ->where('article_id', $ligne->article_id)
                        ->first();

                    if (!$stock || $stock->quantite < $quantiteALivrer) {
                        throw new \Exception("Stock insuffisant pour l'article " . $ligne->article->nom);
                    }

                    // Décrémenter le stock
                    $quantiteAvant = $stock->quantite;
                    $stock->decrement('quantite', $quantiteALivrer);
                    
                    // Enregistrer le mouvement de stock (Sortie)
                    \App\Models\MouvementStock::create([
                        'stock_projet_id' => $stock->id,
                        'type_mouvement' => 'sortie', // Ravitaillement = Sortie vers chantier
                        'quantite' => -$quantiteALivrer,
                        'quantite_avant' => $quantiteAvant,
                        'quantite_apres' => $stock->quantite,
                        'date_mouvement' => $request->date_livraison,
                        'user_id' => Auth::id(),
                        'reference_mouvement' => 'RAV-' . $demandeRavitaillement->reference,
                        'commentaires' => 'Livraison pour demande ravitaillement ' . $demandeRavitaillement->reference
                    ]);

                    // Mettre à jour la ligne
                    $ligne->quantite_livree += $quantiteALivrer;
                    $ligne->save();
                }

                if ($ligne->quantite_livree < $ligne->quantite_approuvee) {
                    $toutLivre = false;
                }
            }

            $demandeRavitaillement->update([
                'statut' => $toutLivre ? 'livree' : 'en_cours',
                'date_livraison_effective' => $request->date_livraison,
                'commentaires' => $demandeRavitaillement->commentaires . "\n" . $request->commentaires
            ]);

            DB::commit();

            return back()->with('success', 'Livraison enregistrée avec succès.');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Erreur lors de la livraison: ' . $e->getMessage());
        }
    }

    /**
     * Réceptionner une livraison (Chef de chantier)
     */
    public function receptionner(Request $request, DemandeRavitaillement $demandeRavitaillement)
    {
        if (! in_array($demandeRavitaillement->statut, ['livree', 'en_cours'], true)) {
            return back()->with('error', 'Seules les demandes livrées (ou en cours de livraison) peuvent être réceptionnées.');
        }

        // Normaliser les décimales saisies avec une virgule (ex. 100,000 → 100.000)
        $lignesInput = collect($request->input('lignes', []))->map(function ($row) {
            if (isset($row['quantite_recue']) && is_string($row['quantite_recue'])) {
                $row['quantite_recue'] = str_replace([' ', ','], ['', '.'], $row['quantite_recue']);
            }

            return $row;
        })->all();
        $request->merge(['lignes' => $lignesInput]);

        $request->validate([
            'lignes' => 'required|array|min:1',
            'lignes.*.id' => 'required|exists:lignes_demande_ravitaillement,id',
            'lignes.*.quantite_recue' => 'required|numeric|min:0',
            'lignes.*.motif_retour' => 'nullable|string|max:500',
            'date_reception' => 'required|date',
        ]);

        DB::beginTransaction();

        try {
            $receptionDetails = [
                'date' => $request->date_reception,
                'user_id' => Auth::id(),
                'items' => [],
            ];

            $retourNecessaire = false;

            foreach ($request->lignes as $data) {
                $ligne = LigneDemandeRavitaillement::where('demande_ravitaillement_id', $demandeRavitaillement->id)
                    ->findOrFail($data['id']);

                if ((float) $ligne->quantite_livree <= 0) {
                    continue;
                }

                $quantiteRecue = min((float) $data['quantite_recue'], (float) $ligne->quantite_livree);
                $quantiteRetournee = max(0, (float) $ligne->quantite_livree - $quantiteRecue);
                $motif = trim((string) ($data['motif_retour'] ?? ''));

                if ($quantiteRetournee > 0 && $motif === '') {
                    throw new \Exception('Un motif est obligatoire pour l\'article « '.($ligne->article->nom ?? $ligne->id).' » (écart entre livré et reçu).');
                }

                $ligne->update([
                    'quantite_recue' => $quantiteRecue,
                    'quantite_retournee' => $quantiteRetournee,
                    'retour_valide' => $quantiteRetournee <= 0,
                    'commentaires' => $motif !== ''
                        ? trim(($ligne->commentaires ? $ligne->commentaires."\n" : '').'Réception: '.$motif)
                        : $ligne->commentaires,
                ]);

                $receptionDetails['items'][$ligne->id] = [
                    'recu' => $quantiteRecue,
                    'retour' => $quantiteRetournee,
                    'motif' => $motif !== '' ? $motif : null,
                ];

                if ($quantiteRetournee > 0) {
                    $retourNecessaire = true;
                }
            }

            if ($receptionDetails['items'] === []) {
                throw new \Exception('Aucune ligne livrée à réceptionner.');
            }

            $newComment = 'RECEPTION_LOG: '.json_encode($receptionDetails);

            // Les quantités reçues sont déjà enregistrées : elles déduisent immédiatement
            // « Ravitaillement en cours » (livré − reçu). Le statut receptionnee masque aussi le formulaire.
            $statutCible = $this->supportsReceptionneeStatut() ? 'receptionnee' : $demandeRavitaillement->statut;

            $demandeRavitaillement->update([
                'statut' => $statutCible,
                'commentaires' => trim(($demandeRavitaillement->commentaires ? $demandeRavitaillement->commentaires."\n" : '').$newComment),
            ]);

            DB::commit();

            return redirect()
                ->route('demandes-ravitaillement.show', $demandeRavitaillement)
                ->with(
                    'success',
                    'Réception confirmée. La quantité a été déduite du « Ravitaillement en cours ».'
                    .($retourNecessaire ? ' Des articles refusés doivent être réintégrés au stock par le gestionnaire.' : '')
                );
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Erreur lors de la réception: '.$e->getMessage());
        }
    }

    /**
     * Valider le retour en stock (Gestionnaire de stock)
     */
    public function validerRetour(Request $request, DemandeRavitaillement $demandeRavitaillement)
    {
        // Cette fonction analyse les commentaires pour trouver les retours non traités
        // C'est un peu "hacky" sans table dédiée, mais ça évite la migration.
        
        DB::beginTransaction();

        try {
            // Logique simplifiée: On suppose que le gestionnaire valide manuellement les quantités à réintégrer
            // via un formulaire qui liste les articles.
            
            $request->validate([
                'lignes' => 'required|array',
                'lignes.*.article_id' => 'required|exists:articles,id',
                'lignes.*.quantite_retour' => 'required|numeric|min:0'
            ]);
            
            foreach ($request->lignes as $data) {
                if ($data['quantite_retour'] > 0) {
                    $stock = StockProjet::where('id_projet', $demandeRavitaillement->contrat->id_projet)
                        ->where('article_id', $data['article_id'])
                        ->first();

                    if ($stock) {
                        $quantiteAvant = $stock->quantite;
                        $stock->increment('quantite', $data['quantite_retour']);

                        // Enregistrer le mouvement de stock (Entrée/Retour)
                        \App\Models\MouvementStock::create([
                            'stock_projet_id' => $stock->id,
                            'type_mouvement' => 'retour_chantier',
                            'quantite' => $data['quantite_retour'],
                            'quantite_avant' => $quantiteAvant,
                            'quantite_apres' => $stock->quantite,
                            'date_mouvement' => now(),
                            'user_id' => Auth::id(),
                            'reference_mouvement' => 'RET-RAV-' . $demandeRavitaillement->reference,
                            'commentaires' => 'Retour suite à refus sur demande ' . $demandeRavitaillement->reference
                        ]);
                    }

                    LigneDemandeRavitaillement::where('demande_ravitaillement_id', $demandeRavitaillement->id)
                        ->where('article_id', $data['article_id'])
                        ->where('retour_valide', false)
                        ->update(['retour_valide' => true]);
                }
            }

            DB::commit();

            return back()->with('success', 'Retours validés et réintégrés au stock.');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Erreur lors de la validation du retour: ' . $e->getMessage());
        }
    }
    
    /**
     * Rejeter une demande de ravitaillement
     */
    public function rejeter(Request $request, DemandeRavitaillement $demandeRavitaillement)
    {
        if ($demandeRavitaillement->statut !== 'en_attente') {
            return back()->with('error', 'Cette demande ne peut plus être rejetée.');
        }
        
        $request->validate([
            'motif_rejet' => 'required|string'
        ]);
        
        $demandeRavitaillement->update([
            'statut' => 'rejetee',
            'approbateur_id' => Auth::id(),
            'motif_rejet' => $request->motif_rejet
        ]);
        
        return back()->with('success', 'Demande rejetée.');
    }
    
    /**
     * Marquer une demande comme livrée
     */
    public function marquerLivree(Request $request, DemandeRavitaillement $demandeRavitaillement)
    {
        if ($demandeRavitaillement->statut !== 'approuvee') {
            return back()->with('error', 'Seules les demandes approuvées peuvent être marquées comme livrées.');
        }
        
        $request->validate([
            'date_livraison_effective' => 'required|date',
            'montant_reel' => 'nullable|numeric|min:0',
            'commentaires' => 'nullable|string'
        ]);
        
        $demandeRavitaillement->update([
            'statut' => 'livree',
            'date_livraison_effective' => $request->date_livraison_effective,
            'montant_reel' => $request->montant_reel,
            'commentaires' => $request->commentaires
        ]);
        
        return back()->with('success', 'Demande marquée comme livrée avec succès.');
    }

    /**
     * True si l'ENUM statut accepte « receptionnee » (évite un rollback si la migration n'est pas passée).
     */
    private function supportsReceptionneeStatut(): bool
    {
        try {
            $column = DB::select("SHOW COLUMNS FROM demandes_ravitaillement LIKE 'statut'");
            $type = strtolower((string) ($column[0]->Type ?? ''));

            return str_contains($type, 'receptionnee');
        } catch (\Throwable $e) {
            return false;
        }
    }
}

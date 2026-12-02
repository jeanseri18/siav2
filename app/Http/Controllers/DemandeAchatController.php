<?php

namespace App\Http\Controllers;

use App\Models\DemandeAchat;
use App\Models\LigneDemandeAchat;
use App\Models\Projet;
use App\Models\Article;
use App\Models\Reference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Support\ImputationProjet;
use App\Support\PdfBranding;
use Barryvdh\DomPDF\Facade\Pdf as PDF;

class DemandeAchatController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $all = DemandeAchat::with(['user', 'projet', 'lignes.article', 'demandeApprovisionnement'])
            ->withCount('demandeCotations')
            ->get();

        $onglet = $request->get('onglet', 'en_cours');
        if (! in_array($onglet, ['en_cours', 'termine', 'refuse'], true)) {
            $onglet = 'en_cours';
        }

        $counts = [
            'en_cours' => $all->whereIn('statut', ['en attente', 'approuvée'])->count(),
            'termine' => $all->where('statut', 'traitée')->count(),
            'refuse' => $all->where('statut', 'rejetée')->count(),
        ];

        $demandes = match ($onglet) {
            'termine' => $all->where('statut', 'traitée')->values(),
            'refuse' => $all->where('statut', 'rejetée')->values(),
            default => $all->whereIn('statut', ['en attente', 'approuvée'])->values(),
        };

        return view('demande_achats.index', compact('demandes', 'all', 'onglet', 'counts'));
    }

    public function exportListePdf()
    {
        $buId = session('selected_bu') ? (int) session('selected_bu') : null;
        $demandes = $this->demandesAchatForListing($buId);
        $pdfBranding = PdfBranding::forBu($buId);

        $pdf = PDF::loadView('demande_achats.liste-export', [
            'demandes' => $demandes,
            'pdfBranding' => $pdfBranding,
            'documentTitle' => 'Liste des demandes d\'achat',
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('defaultFont', 'DejaVu Sans');

        return $pdf->stream('liste-demandes-achat-'.now()->format('Y-m-d').'.pdf', ['Attachment' => false]);
    }

    private function demandesAchatForListing(?int $buId = null)
    {
        $query = DemandeAchat::with(['user', 'projet', 'approbateur', 'lignes'])
            ->withCount('lignes')
            ->orderByDesc('date_demande')
            ->orderByDesc('id');

        if ($buId) {
            $query->whereHas('projet', fn ($q) => $q->where('bu_id', $buId));
        }

        return $query->get();
    }

    public function create(Request $request)
    {
        $projets = Projet::all();
        $articles = Article::with(['categorie', 'uniteMesure'])->get();
        $preselectDap = $request->filled('demande_approvisionnement_id')
            ? (int) $request->query('demande_approvisionnement_id')
            : null;
        $demandesApprovisionnement = \App\Models\DemandeApprovisionnement::with(['projet', 'lignes.article.uniteMesure'])
            ->where('statut', 'terminée')
            ->where(function ($q) use ($preselectDap) {
                $q->whereDoesntHave('demandeAchats');
                if ($preselectDap) {
                    $q->orWhere('id', $preselectDap);
                }
            })
            ->orderByDesc('date_demande')
            ->get();
        $demandeApprovisionnementPreselectId = $request->filled('demande_approvisionnement_id')
            ? (int) $request->query('demande_approvisionnement_id')
            : null;

        $lignesParDemande = [];
        foreach ($demandesApprovisionnement as $demande) {
            $lignesParDemande[$demande->id] = $demande->lignes->map(function ($ligne) {
                $qte = (float) ($ligne->quantite_approuvee ?: $ligne->quantite_demandee);

                return [
                    'article_id' => $ligne->article_id,
                    'designation' => $ligne->article?->nom ?? ($ligne->designation ?? ''),
                    'reference' => $ligne->article?->reference ?? '',
                    'quantite' => max(0.001, $qte),
                    'unite_mesure' => $ligne->article?->uniteMesure?->ref ?? ($ligne->article_id ? 'Unité' : 'Forfait'),
                ];
            })->values();
        }

        $preselectDemande = $demandeApprovisionnementPreselectId
            ? $demandesApprovisionnement->firstWhere('id', $demandeApprovisionnementPreselectId)
            : null;
        $preselectProjetId = $preselectDemande?->projet_id;
        $preselectObjetDemande = \App\Support\ObjetDemande::depuisDap($preselectDemande);
        $preselectLignes = $demandeApprovisionnementPreselectId
            ? ($lignesParDemande[$demandeApprovisionnementPreselectId] ?? collect())
            : collect();

        return view('demande_achats.create', compact(
            'projets',
            'articles',
            'demandesApprovisionnement',
            'demandeApprovisionnementPreselectId',
            'lignesParDemande',
            'preselectProjetId',
            'preselectObjetDemande',
            'preselectLignes'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date_demande' => 'required|date',
            'demande_approvisionnement_id' => 'nullable|exists:demande_approvisionnements,id',
            'projet_id' => 'nullable|string',
            'projet_autre' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'objet_demande' => 'required|string|max:500',
            'priorite' => 'required|in:basse,normale,haute,urgente',
            'date_besoin' => 'nullable|date|after_or_equal:date_demande',
            'designation' => 'required|array',
            'designation.*' => 'required|string',
            'article_id' => 'nullable|array',
            'article_id.*' => 'nullable|exists:articles,id',
            'quantite' => 'required|array',
            'quantite.*' => 'integer|min:1',
            'unite_mesure' => 'required|array',
            'unite_mesure.*' => 'string',
            'prix_estime' => 'nullable|array',
            'prix_estime.*' => 'nullable|numeric|min:0',
            'specifications' => 'nullable|array',
            'specifications.*' => 'nullable|string'
        ]);

        [$projetId, $projetAutre] = ImputationProjet::resoudre($request, false);

        $dapLiee = null;
        if ($request->filled('demande_approvisionnement_id')) {
            $dapLiee = \App\Models\DemandeApprovisionnement::find($request->demande_approvisionnement_id);
            if (! $dapLiee || $dapLiee->statut !== 'terminée') {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Seule une demande d\'approvisionnement validée par le DG peut être liée à une demande d\'achat.');
            }
        }

        $objetDemande = \App\Support\ObjetDemande::resoudre(
            $request->objet_demande,
            \App\Support\ObjetDemande::depuisDap($dapLiee)
        );

        // Générer la référence
        $lastReference = Reference::where('nom', 'Code Demande Achat')
            ->latest('created_at')
            ->first();
        
        // Générer la nouvelle référence
        $newReference = $lastReference ? $lastReference->ref : 'DAC_0000';
        $newReference = 'DAC_' . now()->format('YmdHis');

        // Créer la demande
        $demande = DemandeAchat::create([
            'reference' => $newReference,
            'date_demande' => $request->date_demande,
            'demande_approvisionnement_id' => $request->demande_approvisionnement_id,
            'projet_id' => $projetId,
            'projet_autre' => $projetAutre,
            'description' => $request->description,
            'objet_demande' => $objetDemande,
            'priorite' => $request->priorite,
            'date_besoin' => $request->date_besoin,
            'user_id' => Auth::id(),
            'statut' => 'en attente'
        ]);

        // Ajouter les lignes de la demande
        for ($i = 0; $i < count($request->designation); $i++) {
            if ($request->designation[$i] && $request->quantite[$i] > 0) {
                LigneDemandeAchat::create([
                    'demande_achat_id' => $demande->id,
                    'article_id' => $request->article_id[$i] ?? null,
                    'designation' => $request->designation[$i],
                    'quantite' => $request->quantite[$i],
                    'unite_mesure' => $request->unite_mesure[$i],
                    'prix_estime' => isset($request->prix_estime[$i]) ? $request->prix_estime[$i] : null,
                    'specifications' => $request->specifications[$i] ?? null,
                    'commentaire' => $request->commentaire[$i] ?? null
                ]);
            }
        }

        // Enregistrer la référence
        Reference::create([
            'nom' => 'Code Demande Achat',
            'ref' => $newReference
        ]);

        return redirect()->route('demande-achats.index')
            ->with('success', 'Demande d\'achat créée avec succès');
    }

    public function show(DemandeAchat $demandeAchat)
    {
        $demandeAchat->load(['user', 'projet', 'approbateur', 'lignes.article']);
        $demandeAchat->loadCount('demandeCotations');
        return view('demande_achats.show', compact('demandeAchat'));
    }

    public function edit(DemandeAchat $demandeAchat)
    {
        if ($demandeAchat->statut !== 'en attente') {
            return redirect()->route('demande-achats.show', $demandeAchat)
                ->with('error', 'Impossible de modifier une demande qui n\'est pas en attente');
        }

        $projets = Projet::all();
        $articles = Article::with(['categorie', 'uniteMesure'])->get();
        $demandeAchat->load(['lignes.article']);
        
        return view('demande_achats.edit', compact('demandeAchat', 'projets', 'articles'));
    }

    public function update(Request $request, DemandeAchat $demandeAchat)
    {
        if ($demandeAchat->statut !== 'en attente') {
            return redirect()->route('demande-achats.show', $demandeAchat)
                ->with('error', 'Impossible de modifier une demande qui n\'est pas en attente');
        }

        $request->validate([
            'date_demande' => 'required|date',
            'projet_id' => 'nullable|string',
            'projet_autre' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'objet_demande' => 'required|string|max:500',
            'priorite' => 'required|in:basse,normale,haute,urgente',
            'date_besoin' => 'nullable|date|after_or_equal:date_demande',
            'designation' => 'required|array',
            'designation.*' => 'required|string',
            'article_id' => 'nullable|array',
            'article_id.*' => 'nullable|exists:articles,id',
            'quantite' => 'required|array',
            'quantite.*' => 'integer|min:1',
            'unite_mesure' => 'required|array',
            'unite_mesure.*' => 'string',
            'prix_estime' => 'nullable|array',
            'prix_estime.*' => 'nullable|numeric|min:0',
            'specifications' => 'nullable|array',
            'specifications.*' => 'nullable|string'
        ]);

        [$projetId, $projetAutre] = ImputationProjet::resoudre($request, false);

        // Mettre à jour la demande
        $demandeAchat->update([
            'date_demande' => $request->date_demande,
            'projet_id' => $projetId,
            'projet_autre' => $projetAutre,
            'description' => $request->description,
            'objet_demande' => $request->objet_demande,
            'priorite' => $request->priorite,
            'date_besoin' => $request->date_besoin
        ]);

        // Supprimer les anciennes lignes
        $demandeAchat->lignes()->delete();

        // Ajouter les nouvelles lignes
        for ($i = 0; $i < count($request->designation); $i++) {
            if ($request->designation[$i] && $request->quantite[$i] > 0) {
                LigneDemandeAchat::create([
                    'demande_achat_id' => $demandeAchat->id,
                    'article_id' => $request->article_id[$i] ?? null,
                    'designation' => $request->designation[$i],
                    'quantite' => $request->quantite[$i],
                    'unite_mesure' => $request->unite_mesure[$i],
                    'prix_estime' => isset($request->prix_estime[$i]) ? $request->prix_estime[$i] : null,
                    'specifications' => $request->specifications[$i] ?? null,
                    'commentaire' => $request->commentaire[$i] ?? null
                ]);
            }
        }

        return redirect()->route('demande-achats.index')
            ->with('success', 'Demande d\'achat mise à jour avec succès');
    }

    /**
     * API pour récupérer les articles d'une demande d'achat
     */
    public function getArticles($id)
    {
        $demandeAchat = DemandeAchat::with(['lignes.article', 'projet', 'demandeApprovisionnement'])->findOrFail($id);

        $articles = $demandeAchat->lignes->map(function ($ligne) {
            return [
                'article_id' => $ligne->article_id,
                'designation' => $ligne->designation,
                'quantite' => $ligne->quantite,
                'unite_mesure' => $ligne->unite_mesure,
                'prix_estime' => $ligne->prix_estime,
                'specifications' => $ligne->specifications,
                'commentaire' => $ligne->commentaire,
                'reference' => $ligne->article ? $ligne->article->reference : null,
            ];
        });

        return response()->json([
            'articles' => $articles,
            'demande_achat_id' => $demandeAchat->id,
            'demande_approvisionnement_id' => $demandeAchat->demande_approvisionnement_id,
            'projet_id' => $demandeAchat->projet_id,
            'projet_autre' => $demandeAchat->projet_autre,
            'objet_demande' => \App\Support\ObjetDemande::depuisDa($demandeAchat),
        ]);
    }

    public function destroy(DemandeAchat $demandeAchat)
    {
        if ($demandeAchat->statut !== 'en attente') {
            return redirect()->route('demande-achats.index')
                ->with('error', 'Impossible de supprimer une demande qui n\'est pas en attente');
        }

        // Supprimer les lignes de la demande
        $demandeAchat->lignes()->delete();
        
        // Supprimer la demande
        $demandeAchat->delete();

        return redirect()->route('demande-achats.index')
            ->with('success', 'Demande d\'achat supprimée avec succès');
    }

    public function approve(Request $request, DemandeAchat $demandeAchat)
    {
        if (! $this->peutValiderAchat()) {
            return redirect()->route('demande-achats.show', $demandeAchat)
                ->with('error', 'Vous n\'avez pas les permissions nécessaires pour approuver cette demande.');
        }

        if ($demandeAchat->statut !== 'en attente') {
            return redirect()->route('demande-achats.show', $demandeAchat)
                ->with('error', 'Cette demande ne peut pas être approuvée');
        }

        // Mettre à jour le statut de la demande
        $demandeAchat->update([
            'statut' => 'approuvée',
            'approved_by' => Auth::id()
        ]);

        return redirect()->back()
            ->with('success', 'Demande approuvée. Elle reste en cours jusqu\'à la validation du DG ou de l\'administrateur.');
    }

    public function validerDg(DemandeAchat $demandeAchat)
    {
        if (! Auth::user()?->peutValiderDemandeAchatDg()) {
            return back()->with('error', 'Vous n\'avez pas les permissions nécessaires pour valider cette approbation.');
        }
        if ($demandeAchat->statut !== 'approuvée') {
            return back()->with('error', 'Seule une demande déjà approuvée peut être validée.');
        }

        $demandeAchat->update(['statut' => 'traitée']);

        return back()->with('success', 'Demande validée. Elle passe au statut Terminé.');
    }

    public function reject(Request $request, DemandeAchat $demandeAchat)
    {
        if (! $this->peutValiderAchat()) {
            return redirect()->route('demande-achats.show', $demandeAchat)
                ->with('error', 'Vous n\'avez pas les permissions nécessaires pour rejeter cette demande.');
        }

        if (! in_array($demandeAchat->statut, ['en attente', 'approuvée'], true)) {
            return redirect()->route('demande-achats.show', $demandeAchat)
                ->with('error', 'Cette demande ne peut plus être refusée.');
        }

        $request->validate([
            'motif_rejet' => 'required|string'
        ]);

        // Mettre à jour le statut de la demande
        $demandeAchat->update([
            'statut' => 'rejetée',
            'motif_rejet' => $request->motif_rejet,
            'approved_by' => Auth::id()
        ]);

        return redirect()->back()
            ->with('success', 'Demande d\'achat refusée.');
    }

    private function peutValiderAchat(): bool
    {
        return (bool) Auth::user()?->peutApprouverDemandeAchat();
    }

    /**
     * Exporter une demande d'achat en PDF
     */
    public function exportPDF($id)
    {
        $demandeAchat = DemandeAchat::with([
            'user.bus', 
            'projet', 
            'approbateur', 
            'lignes.article'
        ])->findOrFail($id);

        $buId = $demandeAchat->projet?->bu_id ?? (session('selected_bu') ? (int) session('selected_bu') : null);
        $pdfBranding = PdfBranding::forBu($buId);
        
        $pdf = PDF::loadView('demande_achats.pdf', compact('demandeAchat', 'pdfBranding'))
            ->setPaper('a4', 'portrait');
        
        return $pdf->download('Demande_Achat_' . $demandeAchat->reference . '.pdf');
    }
}
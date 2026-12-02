<?php

namespace App\Http\Controllers;

use App\Models\Projet;
use App\Models\Article;
use App\Models\Reference;
use App\Models\DemandeApprovisionnement;
use App\Models\LigneDemandeApprovisionnement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Support\PdfBranding;
use Barryvdh\DomPDF\Facade\Pdf as PDF;

class DemandeApprovisionnementController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $all = DemandeApprovisionnement::with(['user', 'projet', 'lignes.article', 'demandeAchats'])
            ->withCount('demandeAchats')
            ->get();

        $onglet = $request->get('onglet', 'en_cours');
        if (! in_array($onglet, ['en_cours', 'termine', 'refuse'], true)) {
            $onglet = 'en_cours';
        }

        $counts = [
            'en_cours' => $all->whereIn('statut', ['en attente', 'approuvée'])->count(),
            'termine' => $all->where('statut', 'terminée')->count(),
            'refuse' => $all->where('statut', 'rejetée')->count(),
        ];

        $demandes = match ($onglet) {
            'termine' => $all->where('statut', 'terminée')->values(),
            'refuse' => $all->where('statut', 'rejetée')->values(),
            default => $all->whereIn('statut', ['en attente', 'approuvée'])->values(),
        };

        return view('demande_approvisionnements.index', compact('demandes', 'all', 'onglet', 'counts'));
    }

    public function exportListePdf()
    {
        $buId = session('selected_bu') ? (int) session('selected_bu') : null;
        $demandes = $this->demandesApprovisionnementForListing($buId);
        $pdfBranding = PdfBranding::forBu($buId);

        $pdf = PDF::loadView('demande_approvisionnements.liste-export', [
            'demandes' => $demandes,
            'pdfBranding' => $pdfBranding,
            'documentTitle' => 'Liste des demandes d\'approvisionnement',
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('defaultFont', 'DejaVu Sans');

        return $pdf->stream('liste-demandes-approvisionnement-'.now()->format('Y-m-d').'.pdf', ['Attachment' => false]);
    }

    private function demandesApprovisionnementForListing(?int $buId = null)
    {
        $query = DemandeApprovisionnement::with(['user', 'projet', 'approbateur', 'lignes'])
            ->withCount('lignes')
            ->orderByDesc('date_demande')
            ->orderByDesc('id');

        if ($buId) {
            $query->whereHas('projet', fn ($q) => $q->where('bu_id', $buId));
        }

        return $query->get();
    }

    public function create()
    {
        $projets = Projet::all();
        $articles = Article::with('categorie')->get();
        return view('demande_approvisionnements.create', compact('projets', 'articles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date_demande' => 'required|date',
            'date_reception' => 'nullable|date|after_or_equal:date_demande',
            'objet_demande' => 'required|string|max:500',
            'projet_id' => 'nullable|exists:projets,id',
            'initiateur' => 'nullable|string',
            'article_id' => 'nullable|array',
            'article_id.*' => 'nullable|exists:articles,id',
            'quantite_demandee' => 'required|array',
            'quantite_demandee.*' => 'numeric|min:0.001',
            'designation' => 'nullable|array',
            'designation.*' => 'nullable|string|max:500',
            'unite' => 'nullable|array',
        ]);

        $lignesValides = $this->normaliserLignesDap($request);
        if ($lignesValides === []) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Ajoutez au moins une ligne : article stock ou prestation (désignation libre).');
        }

        // Générer la référence
        $lastReference = Reference::where('nom', 'Code Demande Approvisionnement')
            ->latest('created_at')
            ->first();
        
        // Générer la nouvelle référence
        $newReference = $lastReference ? $lastReference->ref : 'DA_0000';
        $newReference = 'DA_' . now()->format('YmdHis');

        // Créer la demande
        $demande = DemandeApprovisionnement::create([
            'reference' => $newReference,
            'date_demande' => $request->date_demande,
            'date_reception' => $request->date_reception,
            'objet_demande' => $request->objet_demande,
            'projet_id' => $request->projet_id,
            'initiateur' => $request->initiateur ?? Auth::user()->nom_complet,
            'user_id' => Auth::id(),
            'statut' => 'en attente'
        ]);

        foreach ($lignesValides as $ligne) {
            LigneDemandeApprovisionnement::create([
                'demande_approvisionnement_id' => $demande->id,
                'article_id' => $ligne['article_id'],
                'designation' => $ligne['designation'],
                'quantite_demandee' => $ligne['quantite_demandee'],
                'commentaire' => $ligne['commentaire'],
            ]);
        }

        // Enregistrer la référence
        Reference::create([
            'nom' => 'Code Demande Approvisionnement',
            'ref' => $newReference
        ]);

        return redirect()->route('demande-approvisionnements.index')
            ->with('success', 'Demande d\'approvisionnement créée avec succès');
    }

    public function show(DemandeApprovisionnement $demandeApprovisionnement)
    {
        $demandeApprovisionnement->load(['user', 'projet', 'approbateur', 'lignes.article.uniteMesure']);
        $demandeApprovisionnement->loadCount('demandeAchats');
        return view('demande_approvisionnements.show', compact('demandeApprovisionnement'));
    }

    public function edit(DemandeApprovisionnement $demandeApprovisionnement)
    {
        if ($demandeApprovisionnement->statut !== 'en attente') {
            return redirect()->route('demande-approvisionnements.show', $demandeApprovisionnement)
                ->with('error', 'Impossible de modifier une demande qui n\'est pas en attente');
        }

        $projets = Projet::all();
        $articles = Article::with('categorie')->get();
        $demandeApprovisionnement->load(['lignes.article']);
        
        return view('demande_approvisionnements.edit', compact('demandeApprovisionnement', 'projets', 'articles'));
    }

    public function update(Request $request, DemandeApprovisionnement $demandeApprovisionnement)
    {
        if ($demandeApprovisionnement->statut !== 'en attente') {
            return redirect()->route('demande-approvisionnements.show', $demandeApprovisionnement)
                ->with('error', 'Impossible de modifier une demande qui n\'est pas en attente');
        }

        $request->validate([
            'date_demande' => 'required|date',
            'projet_id' => 'nullable|exists:projets,id',
            'objet_demande' => 'required|string|max:500',
            'article_id' => 'nullable|array',
            'article_id.*' => 'nullable|exists:articles,id',
            'quantite_demandee' => 'required|array',
            'quantite_demandee.*' => 'numeric|min:0.001',
            'designation' => 'nullable|array',
            'designation.*' => 'nullable|string|max:500',
        ]);

        $lignesValides = $this->normaliserLignesDap($request);
        if ($lignesValides === []) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Ajoutez au moins une ligne : article stock ou prestation (désignation libre).');
        }

        // Mettre à jour la demande
        $demandeApprovisionnement->update([
            'date_demande' => $request->date_demande,
            'projet_id' => $request->projet_id,
            'objet_demande' => $request->objet_demande,
        ]);

        // Supprimer les anciennes lignes
        $demandeApprovisionnement->lignes()->delete();

        foreach ($lignesValides as $ligne) {
            LigneDemandeApprovisionnement::create([
                'demande_approvisionnement_id' => $demandeApprovisionnement->id,
                'article_id' => $ligne['article_id'],
                'designation' => $ligne['designation'],
                'quantite_demandee' => $ligne['quantite_demandee'],
                'commentaire' => $ligne['commentaire'],
            ]);
        }

        return redirect()->route('demande-approvisionnements.show', $demandeApprovisionnement)
            ->with('success', 'Demande d\'approvisionnement mise à jour avec succès');
    }

    public function destroy(DemandeApprovisionnement $demandeApprovisionnement)
    {
        if ($demandeApprovisionnement->statut !== 'en attente') {
            return redirect()->route('demande-approvisionnements.index')
                ->with('error', 'Impossible de supprimer une demande qui n\'est pas en attente');
        }

        // Supprimer les lignes de la demande
        $demandeApprovisionnement->lignes()->delete();
        
        // Supprimer la demande
        $demandeApprovisionnement->delete();

        return redirect()->route('demande-approvisionnements.index')
            ->with('success', 'Demande d\'approvisionnement supprimée avec succès');
    }

    public function approve(Request $request, DemandeApprovisionnement $demandeApprovisionnement)
    {
        if (! Auth::user()?->peutApprouverDemandeApprovisionnement()) {
            return redirect()->back()
                ->with('error', 'Vous n\'avez pas les permissions nécessaires pour approuver cette demande.');
        }

        if ($demandeApprovisionnement->statut !== 'en attente') {
            return redirect()->route('demande-approvisionnements.show', $demandeApprovisionnement)
                ->with('error', 'Cette demande ne peut pas être approuvée');
        }

        $lignesASupprimer = array_filter((array) $request->input('lignes_a_supprimer', []));
        if ($lignesASupprimer !== []) {
            $demandeApprovisionnement->lignes()->whereIn('id', $lignesASupprimer)->delete();
        }

        $demandeApprovisionnement->load('lignes');
        if ($demandeApprovisionnement->lignes->isEmpty()) {
            return redirect()->route('demande-approvisionnements.show', $demandeApprovisionnement)
                ->with('error', 'Impossible d\'approuver : la demande ne contient plus aucune ligne d\'article.');
        }

        // Depuis la liste, aucune quantité n'est envoyée : on reprend la quantité demandée.
        $quantites = (array) $request->input('quantite_approuvee', []);
        foreach ($demandeApprovisionnement->lignes as $ligne) {
            $brut = $quantites[$ligne->id] ?? $quantites[(string) $ligne->id] ?? $ligne->quantite_demandee;
            if (is_string($brut)) {
                $brut = str_replace([' ', ','], ['', '.'], $brut);
            }
            $qte = max(0, (float) $brut);
            $ligne->update([
                'quantite_approuvee' => $qte,
            ]);
        }

        $demandeApprovisionnement->update([
            'statut' => 'approuvée',
            'approved_by' => Auth::id(),
        ]);

        return redirect()->back()
            ->with('success', 'Demande approuvée. Elle reste en cours jusqu\'à la validation du DG ou de l\'administrateur.');
    }

    public function validerDg(DemandeApprovisionnement $demandeApprovisionnement)
    {
        if (! Auth::user()?->peutValiderDemandeApprovisionnementDg()) {
            return back()->with('error', 'Vous n\'avez pas les permissions nécessaires pour valider cette approbation.');
        }
        if ($demandeApprovisionnement->statut !== 'approuvée') {
            return back()->with('error', 'Seule une demande déjà approuvée peut être validée.');
        }

        $demandeApprovisionnement->update(['statut' => 'terminée']);

        return back()->with('success', 'Demande validée. Elle passe au statut Terminé.');
    }

    public function reject(Request $request, DemandeApprovisionnement $demandeApprovisionnement)
    {
        $user = Auth::user();
        $peutRejeter = $user
            && (
                $user->peutApprouverDemandeApprovisionnement()
                || $user->hasPermission('demande-approvisionnements.reject')
                || $user->hasPermission('demande-approvisionnements.rejeter')
            );
        if (! $peutRejeter) {
            return redirect()->back()
                ->with('error', 'Vous n\'avez pas les permissions nécessaires pour refuser cette demande.');
        }

        if (! in_array($demandeApprovisionnement->statut, ['en attente', 'approuvée'], true)) {
            return redirect()->back()
                ->with('error', 'Cette demande ne peut plus être refusée.');
        }

        $request->validate([
            'motif_rejet' => 'required|string'
        ]);

        // Mettre à jour le statut de la demande
        $demandeApprovisionnement->update([
            'statut' => 'rejetée',
            'motif_rejet' => $request->motif_rejet,
            'approved_by' => Auth::id()
        ]);

        return redirect()->back()
            ->with('success', 'Demande d\'approvisionnement refusée.');
    }

    /**
     * @return list<array{article_id:?int,designation:?string,quantite_demandee:float,commentaire:?string}>
     */
    private function normaliserLignesDap(Request $request): array
    {
        $articleIds = (array) $request->input('article_id', []);
        $quantites = (array) $request->input('quantite_demandee', []);
        $designations = (array) $request->input('designation', []);
        $commentaires = (array) $request->input('commentaire', []);
        $out = [];

        $max = max(count($articleIds), count($quantites), count($designations));
        for ($i = 0; $i < $max; $i++) {
            $brut = $quantites[$i] ?? 0;
            if (is_string($brut)) {
                $brut = str_replace([' ', ','], ['', '.'], $brut);
            }
            $qte = (float) $brut;
            if ($qte <= 0) {
                continue;
            }
            $articleId = $articleIds[$i] ?? null;
            $articleId = ($articleId === '' || $articleId === null) ? null : (int) $articleId;
            $designation = trim((string) ($designations[$i] ?? ''));

            if ($articleId === null && $designation === '') {
                continue;
            }

            $out[] = [
                'article_id' => $articleId,
                'designation' => $articleId ? null : $designation,
                'quantite_demandee' => $qte,
                'commentaire' => $commentaires[$i] ?? null,
            ];
        }

        return $out;
    }

    /**
     * Exporter une demande d'approvisionnement en PDF
     */
    public function exportPDF($id)
    {
        $demandeApprovisionnement = DemandeApprovisionnement::with([
            'user.bus', 
            'projet', 
            'approbateur', 
            'lignes.article.uniteMesure'
        ])->findOrFail($id);

        $buId = $demandeApprovisionnement->projet?->bu_id ?? (session('selected_bu') ? (int) session('selected_bu') : null);
        $pdfBranding = PdfBranding::forBu($buId);
        
        $pdf = PDF::loadView('demande_approvisionnements.pdf', compact('demandeApprovisionnement', 'pdfBranding'))
            ->setPaper('a4', 'portrait');
        
        return $pdf->download('Demande_Approvisionnement_' . $demandeApprovisionnement->reference . '.pdf');
    }
}
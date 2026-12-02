<?php

namespace App\Http\Controllers;

use App\Models\DemandeCotation;
use App\Models\LigneDemandeCotation;
use App\Models\FournisseurDemandeCotation;
use App\Models\DemandeAchat;
use App\Models\ClientFournisseur;
use App\Models\Article;
use App\Models\Reference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Concerns\ExportsListPdf;
use App\Support\PdfBranding;
use Barryvdh\DomPDF\Facade\Pdf as PDF;

class DemandeCotationController extends Controller
{
    use ExportsListPdf;

    public function index(\Illuminate\Http\Request $request)
    {
        $all = DemandeCotation::with(['user', 'approuvePar', 'validePar', 'demandeAchat.demandeApprovisionnement', 'fournisseurs.fournisseur', 'lignes', 'bonCommandes'])
            ->withCount('bonCommandes')
            ->get();

        $onglet = $request->get('onglet', 'en_cours');
        if (! in_array($onglet, ['en_cours', 'termine', 'refuse'], true)) {
            $onglet = 'en_cours';
        }

        $counts = [
            'en_cours' => $all->whereIn('statut', ['en cours', 'validée'])->count(),
            'termine' => $all->where('statut', 'terminée')->count(),
            'refuse' => $all->whereIn('statut', ['annulée', 'rejetée'])->count(),
        ];

        $demandes = match ($onglet) {
            'termine' => $all->where('statut', 'terminée')->values(),
            'refuse' => $all->whereIn('statut', ['annulée', 'rejetée'])->values(),
            default => $all->whereIn('statut', ['en cours', 'validée'])->values(),
        };

        return view('demande_cotations.index', compact('demandes', 'all', 'onglet', 'counts'));
    }

    public function exportListePdf()
    {
        $demandes = DemandeCotation::with(['demandeAchat', 'fournisseurs', 'approuvePar', 'validePar'])
            ->orderByDesc('date_demande')
            ->get();

        $rows = [];
        foreach ($demandes as $demande) {
            $rows[] = [
                $demande->reference,
                $demande->date_demande?->format('d/m/Y') ?? '—',
                $demande->date_expiration?->format('d/m/Y') ?? '—',
                (string) $demande->fournisseurs->count(),
                $demande->demandeAchat?->reference ?? '—',
                $demande->libelleStatut(),
                $demande->approuvePar?->nom_complet ?: '—',
                $demande->validePar?->nom_complet ?: '—',
            ];
        }

        return $this->streamListPdf(
            'Liste des demandes de cotation',
            ['Référence', 'Date', 'Expiration', 'Nb fournisseurs', 'Demande achat', 'Statut', 'Approuvé par', 'Validé par'],
            $rows,
            'liste-demandes-cotation'
        );
    }

    public function create(Request $request)
    {
        // Uniquement les DA validées (traitées) n'ayant pas déjà servi à créer une DC active.
        $demandesAchat = DemandeAchat::with('demandeApprovisionnement')
            ->where('statut', 'traitée')
            ->whereDoesntHave('demandeCotations', function ($query) {
                $query->whereNotIn('statut', ['annulée', 'rejetée']);
            })
            ->orderByDesc('date_demande')
            ->get();
        $fournisseurs = ClientFournisseur::where('type', 'Fournisseur')->where('statut', 'Actif')->get();
        $articles = Article::all();
        $preselectDa = $request->filled('demande_achat_id')
            ? $demandesAchat->firstWhere('id', (int) $request->demande_achat_id)
            : null;
        $preselectObjetDemande = \App\Support\ObjetDemande::depuisDa($preselectDa);

        return view('demande_cotations.create', compact('demandesAchat', 'fournisseurs', 'articles', 'preselectObjetDemande'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date_demande' => 'required|date',
            'date_expiration' => 'required|date|after:date_demande',
            'demande_achat_id' => 'nullable|exists:demande_achats,id',
            'description' => 'nullable|string',
            'objet_demande' => 'required|string|max:500',
            'conditions_generales' => 'nullable|string',
            'fournisseur_id' => 'required|array',
            'fournisseur_id.*' => 'exists:client_fournisseurs,id',
            'designation' => 'required|array',
            'designation.*' => 'required|string',
            'article_id' => 'nullable|array',
            'article_id.*' => 'nullable|exists:articles,id',
            'quantite' => 'required|array',
            'quantite.*' => 'integer|min:1',
            'unite_mesure' => 'required|array',
            'unite_mesure.*' => 'string',
            'specifications' => 'nullable|array',
            'specifications.*' => 'nullable|string'
        ]);

        $achatLie = null;
        if ($request->filled('demande_achat_id')) {
            $achatLie = DemandeAchat::with('demandeApprovisionnement')->find($request->demande_achat_id);
            if (! $achatLie || $achatLie->statut !== 'traitée') {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Seule une demande d\'achat validée par le DG peut être liée à une demande de cotation.');
            }
            if (! $achatLie->peutAssocierNouvelleDemandeCotation()) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Cette demande d\'achat a déjà servi à créer une demande de cotation.');
            }
        }

        $objetDemande = \App\Support\ObjetDemande::resoudre(
            $request->objet_demande,
            \App\Support\ObjetDemande::depuisDa($achatLie)
        );

        // Générer la référence
        $lastReference = Reference::where('nom', 'Code Demande Cotation')
            ->latest('created_at')
            ->first();
        
        // Générer la nouvelle référence
        $newReference = $lastReference ? $lastReference->ref : 'DC_0000';
        $newReference = 'DC_' . now()->format('YmdHis');

        // Créer la demande
        $demande = DemandeCotation::create([
            'reference' => $newReference,
            'date_demande' => $request->date_demande,
            'date_expiration' => $request->date_expiration,
            'demande_achat_id' => $request->demande_achat_id,
            'description' => $request->description,
            'objet_demande' => $objetDemande,
            'conditions_generales' => $request->conditions_generales,
            'user_id' => Auth::id(),
            'statut' => 'en cours'
        ]);

        // Ajouter les fournisseurs
        foreach ($request->fournisseur_id as $fournisseurId) {
            FournisseurDemandeCotation::create([
                'demande_cotation_id' => $demande->id,
                'fournisseur_id' => $fournisseurId
            ]);
        }

        // Ajouter les lignes de la demande
        for ($i = 0; $i < count($request->designation); $i++) {
            if ($request->designation[$i] && $request->quantite[$i] > 0) {
                LigneDemandeCotation::create([
                    'demande_cotation_id' => $demande->id,
                    'article_id' => $request->article_id[$i] ?? null,
                    'designation' => $request->designation[$i],
                    'quantite' => $request->quantite[$i],
                    'unite_mesure' => $request->unite_mesure[$i],
                    'specifications' => $request->specifications[$i] ?? null
                ]);
            }
        }

        // Enregistrer la référence
        Reference::create([
            'nom' => 'Code Demande Cotation',
            'ref' => $newReference
        ]);

        return redirect()->route('demande-cotations.index')
            ->with('success', 'Demande de cotation créée avec succès');
    }

    public function show(DemandeCotation $demandeCotation)
    {
        $demandeCotation->load(['user', 'approuvePar', 'validePar', 'demandeAchat', 'fournisseurs.fournisseur', 'lignes.article', 'bonCommandes']);
        $demandeCotation->loadCount('bonCommandes');
        return view('demande_cotations.show', compact('demandeCotation'));
    }

    public function edit(DemandeCotation $demandeCotation)
    {
        if (! $demandeCotation->estOuverteAuTraitement()) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'Impossible de modifier une demande qui n\'est plus en cours de traitement.');
        }

        $demandesAchat = DemandeAchat::with('demandeApprovisionnement')
            ->where('statut', 'traitée')
            ->where(function ($query) use ($demandeCotation) {
                $query->whereDoesntHave('demandeCotations', function ($q) {
                    $q->whereNotIn('statut', ['annulée', 'rejetée']);
                });
                if ($demandeCotation->demande_achat_id) {
                    $query->orWhere('id', $demandeCotation->demande_achat_id);
                }
            })
            ->orderByDesc('date_demande')
            ->get();
        $fournisseurs = ClientFournisseur::where('type', 'Fournisseur')->where('statut', 'Actif')->get();
        $articles = Article::all();

        $demandeCotation->load(['fournisseurs.fournisseur', 'lignes.article']);

        return view('demande_cotations.edit', compact('demandeCotation', 'demandesAchat', 'fournisseurs', 'articles'));
    }

    public function update(Request $request, DemandeCotation $demandeCotation)
    {
        if (! $demandeCotation->estOuverteAuTraitement()) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'Impossible de modifier une demande qui n\'est plus en cours de traitement.');
        }

        $request->validate([
            'date_demande' => 'required|date',
            'date_expiration' => 'required|date|after:date_demande',
            'demande_achat_id' => 'nullable|exists:demande_achats,id',
            'description' => 'nullable|string',
            'objet_demande' => 'required|string|max:500',
            'conditions_generales' => 'nullable|string',
            'fournisseur_id' => 'required|array',
            'fournisseur_id.*' => 'exists:client_fournisseurs,id',
            'designation' => 'required|array',
            'designation.*' => 'required|string',
            'article_id' => 'nullable|array',
            'article_id.*' => 'nullable|exists:articles,id',
            'quantite' => 'required|array',
            'quantite.*' => 'integer|min:1',
            'unite_mesure' => 'required|array',
            'unite_mesure.*' => 'string',
            'specifications' => 'nullable|array',
            'specifications.*' => 'nullable|string'
        ]);

        if ($request->filled('demande_achat_id')) {
            $achatLie = DemandeAchat::find($request->demande_achat_id);
            if (! $achatLie || $achatLie->statut !== 'traitée') {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Seule une demande d\'achat validée par le DG peut être liée à une demande de cotation.');
            }
            if (! $achatLie->peutAssocierNouvelleDemandeCotation((int) $demandeCotation->id)) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Cette demande d\'achat a déjà servi à créer une autre demande de cotation.');
            }
        }

        $demandeCotation->update([
            'date_demande' => $request->date_demande,
            'date_expiration' => $request->date_expiration,
            'demande_achat_id' => $request->demande_achat_id,
            'description' => $request->description,
            'objet_demande' => $request->objet_demande,
            'conditions_generales' => $request->conditions_generales,
        ]);

        // Articles : remplacement simple (pas de réponses liées).
        $demandeCotation->lignes()->delete();
        for ($i = 0; $i < count($request->designation); $i++) {
            if ($request->designation[$i] && $request->quantite[$i] > 0) {
                LigneDemandeCotation::create([
                    'demande_cotation_id' => $demandeCotation->id,
                    'article_id' => $request->article_id[$i] ?? null,
                    'designation' => $request->designation[$i],
                    'quantite' => $request->quantite[$i],
                    'unite_mesure' => $request->unite_mesure[$i],
                    'specifications' => $request->specifications[$i] ?? null,
                ]);
            }
        }

        // Fournisseurs : synchroniser SANS écraser les réponses déjà saisies.
        $this->synchroniserFournisseursCotation(
            $demandeCotation,
            collect($request->fournisseur_id)->map(fn ($id) => (int) $id)->unique()->values()->all()
        );

        return redirect()->route('demande-cotations.show', $demandeCotation)
            ->with('success', 'Demande de cotation mise à jour. Les réponses fournisseurs déjà enregistrées ont été conservées.');
    }

    public function destroy(DemandeCotation $demandeCotation)
    {
        if (! $demandeCotation->estOuverteAuTraitement()) {
            return redirect()->route('demande-cotations.index')
                ->with('error', 'Impossible de supprimer une demande qui n\'est plus en cours de traitement.');
        }

        // Supprimer les lignes de la demande
        $demandeCotation->lignes()->delete();
        
        // Supprimer les fournisseurs de la demande
        $demandeCotation->fournisseurs()->delete();
        
        // Supprimer la demande
        $demandeCotation->delete();

        return redirect()->route('demande-cotations.index')
            ->with('success', 'Demande de cotation supprimée avec succès');
    }

    public function valider(DemandeCotation $demandeCotation)
    {
        $user = Auth::user();
        if (! $user?->peutApprouverDemandeCotation()) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'Vous n\'avez pas les permissions nécessaires pour valider cette demande.');
        }

        if (! $demandeCotation->estOuverteAuTraitement()) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'Seule une demande encore en cours de traitement peut être approuvée.');
        }

        $nbReponses = $demandeCotation->fournisseurs()->where('repondu', true)->count();
        if ($nbReponses < 1) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'Impossible d\'approuver : aucune réponse fournisseur n\'est enregistrée. Cliquez d\'abord sur « Enregistrer réponse ».');
        }

        $demandeCotation->loadMissing('lignes');
        if ($demandeCotation->estMixte()) {
            $materiaux = $demandeCotation->fournisseurs()->where('retenu_articles', true)->where('repondu', true)->exists();
            $transport = $demandeCotation->fournisseurs()->where('retenu_prestations', true)->where('repondu', true)->exists();
            if (! $materiaux || ! $transport) {
                return redirect()->route('demande-cotations.show', $demandeCotation)
                    ->with('error', 'Impossible d\'approuver : retenez le fournisseur des matériaux et celui du transport.');
            }
        } elseif (! $demandeCotation->fournisseurs()->where('retenu', true)->where('repondu', true)->exists()) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'Impossible d\'approuver : retenez d\'abord un fournisseur (bouton « Retenir ») parmi ceux qui ont répondu.');
        }

        $demandeCotation->update([
            'statut' => 'validée',
            'approuve_par_id' => $user->id,
            'approuve_le' => now(),
        ]);

        return redirect()->route('demande-cotations.show', $demandeCotation)
            ->with('success', 'Demande approuvée. Le document n\'est plus modifiable jusqu\'à la validation (DG) ou un refus.');
    }

    public function terminate(DemandeCotation $demandeCotation)
    {
        if (! Auth::user()?->peutValiderDemandeCotationDg()) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'Vous n\'avez pas les permissions nécessaires pour clôturer cette demande.');
        }

        if (! $demandeCotation->estApprouvee()) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'La demande doit d\'abord être approuvée avant la validation du DG.');
        }

        $demandeCotation->update([
            'statut' => 'terminée',
            'valide_par_id' => Auth::id(),
            'valide_le' => now(),
        ]);

        return redirect()->route('demande-cotations.show', $demandeCotation)
            ->with('success', 'Demande de cotation terminée avec succès');
    }

    public function cancel(DemandeCotation $demandeCotation)
    {
        if (! Auth::user()?->peutApprouverDemandeCotation()) {
            return redirect()->back()
                ->with('error', 'Vous n\'avez pas les permissions nécessaires pour refuser cette demande.');
        }

        if (! in_array($demandeCotation->statut, ['en cours', 'validée'], true)) {
            return redirect()->back()
                ->with('error', 'Cette demande ne peut plus être refusée.');
        }

        $demandeCotation->update([
            'statut' => 'annulée'
        ]);

        return redirect()->back()
            ->with('success', 'Demande de cotation refusée.');
    }

    public function saveFournisseurResponse(Request $request, DemandeCotation $demandeCotation, FournisseurDemandeCotation $fournisseurDemandeCotation)
    {
        $this->assertFournisseurLigneBelongs($demandeCotation, $fournisseurDemandeCotation);

        if (! $demandeCotation->estOuverteAuTraitement()) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'La demande est approuvée ou validée : les réponses fournisseurs ne sont plus modifiables.');
        }

        if ($uploadTropGros = $this->detecterUploadTropVolumineux($request)) {
            return $this->redirectFournisseurModal($demandeCotation, $fournisseurDemandeCotation, 'response')
                ->with('error', $uploadTropGros);
        }

        // Toute personne autorisée à enregistrer une réponse peut aussi la corriger tant que la DC est ouverte.
        if ($fournisseurDemandeCotation->repondu
            && ! Auth::user()->hasPermission('demande-cotations.save-fournisseur-response')
            && (int) $demandeCotation->user_id !== (int) Auth::id()
            && ! in_array(strtolower((string) Auth::user()->role), ['admin', 'dg', 'raf', 'charge_des_achats', 'acheteur'], true)
        ) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'Vous n\'avez pas le droit de corriger une réponse déjà enregistrée.');
        }

        // Accepte montants saisis avec espaces / virgules (ex. 1 699 790 ou 1699790,50).
        if ($request->filled('montant_total') && is_string($request->input('montant_total'))) {
            $montantNormalise = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], $request->input('montant_total'));
            $request->merge(['montant_total' => $montantNormalise]);
        }

        $validator = \Illuminate\Support\Facades\Validator::make(
            $request->all(),
            [
                'date_reponse' => 'required|date',
                'montant_total' => 'required|numeric|min:0',
                'commentaire' => 'nullable|string|max:5000',
                'devis_fichier' => $this->reglesFichierProforma(false),
            ],
            $this->messagesValidationProforma()
        );

        if ($validator->fails()) {
            return $this->redirectFournisseurModal($demandeCotation, $fournisseurDemandeCotation, 'response')
                ->withErrors($validator)
                ->withInput();
        }

        $data = [
            'repondu' => true,
            'date_reponse' => $request->date_reponse,
            'montant_total' => $request->montant_total,
            'commentaire' => $request->commentaire,
        ];

        if ($request->hasFile('devis_fichier')) {
            $fichier = $request->file('devis_fichier');
            if (! $fichier->isValid()) {
                return $this->redirectFournisseurModal($demandeCotation, $fournisseurDemandeCotation, 'response')
                    ->withInput()
                    ->with('error', 'Le fichier proforma n\'a pas pu être reçu (taille ou type incorrect). PDF, JPEG ou PNG, max. 10 Mo.');
            }
            if ($fournisseurDemandeCotation->devis_fichier) {
                Storage::disk('public')->delete($fournisseurDemandeCotation->devis_fichier);
            }
            $data['devis_fichier'] = $fichier->store('cotations_devis', 'public');
            $data['devis_fichier_nom'] = $fichier->getClientOriginalName();
        }

        $fournisseurDemandeCotation->update($data);

        return redirect()->route('demande-cotations.show', $demandeCotation)
            ->with('success', 'Réponse du fournisseur enregistrée avec succès');
    }

    /**
     * Afficher ou télécharger le devis / pièce jointe fournisseur (PDF / image).
     * Utiliser ?download=1 pour forcer le téléchargement (en-tête Content-Disposition: attachment).
     */
    public function showFournisseurDevis(Request $request, DemandeCotation $demandeCotation, FournisseurDemandeCotation $fournisseurDemandeCotation)
    {
        $this->assertFournisseurLigneBelongs($demandeCotation, $fournisseurDemandeCotation);

        if (! $fournisseurDemandeCotation->devis_fichier) {
            abort(404);
        }

        if (! Storage::disk('public')->exists($fournisseurDemandeCotation->devis_fichier)) {
            abort(404);
        }

        $nom = $fournisseurDemandeCotation->devis_fichier_nom ?: basename($fournisseurDemandeCotation->devis_fichier);

        if ($request->boolean('download')) {
            return Storage::disk('public')->download($fournisseurDemandeCotation->devis_fichier, $nom);
        }

        return Storage::disk('public')->response($fournisseurDemandeCotation->devis_fichier, $nom, [], 'inline');
    }

    /**
     * Ajouter ou remplacer le devis d’une réponse déjà enregistrée.
     */
    public function uploadFournisseurDevis(Request $request, DemandeCotation $demandeCotation, FournisseurDemandeCotation $fournisseurDemandeCotation)
    {
        $this->assertFournisseurLigneBelongs($demandeCotation, $fournisseurDemandeCotation);

        if (! $this->statutPermetMiseAJourPieceJointeFournisseur($demandeCotation)) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'Impossible de modifier la pièce jointe : la demande est annulée ou n\'est plus modifiable.');
        }

        if (! $fournisseurDemandeCotation->repondu) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'Enregistrez d\'abord la réponse du fournisseur (montant, date).');
        }

        if ($uploadTropGros = $this->detecterUploadTropVolumineux($request)) {
            return $this->redirectFournisseurModal($demandeCotation, $fournisseurDemandeCotation, 'upload')
                ->with('error', $uploadTropGros);
        }

        $validator = \Illuminate\Support\Facades\Validator::make(
            $request->all(),
            ['devis_fichier' => $this->reglesFichierProforma(true)],
            $this->messagesValidationProforma()
        );

        if ($validator->fails()) {
            return $this->redirectFournisseurModal($demandeCotation, $fournisseurDemandeCotation, 'upload')
                ->withErrors($validator);
        }

        $file = $request->file('devis_fichier');
        if (! $file || ! $file->isValid()) {
            return $this->redirectFournisseurModal($demandeCotation, $fournisseurDemandeCotation, 'upload')
                ->with('error', 'Le fichier proforma n\'a pas pu être reçu (taille ou type incorrect). PDF, JPEG ou PNG, max. 10 Mo.');
        }

        if ($fournisseurDemandeCotation->devis_fichier) {
            Storage::disk('public')->delete($fournisseurDemandeCotation->devis_fichier);
        }

        $fournisseurDemandeCotation->update([
            'devis_fichier' => $file->store('cotations_devis', 'public'),
            'devis_fichier_nom' => $file->getClientOriginalName(),
        ]);

        return redirect()->route('demande-cotations.show', $demandeCotation)
            ->with('success', 'Proforma / pièce jointe enregistrée (la ligne fournisseur est conservée).');
    }

    /**
     * Supprimer la pièce jointe (fichier sur disque + champs en base).
     */
    public function destroyFournisseurDevis(DemandeCotation $demandeCotation, FournisseurDemandeCotation $fournisseurDemandeCotation)
    {
        $this->assertFournisseurLigneBelongs($demandeCotation, $fournisseurDemandeCotation);

        if (! $this->statutPermetMiseAJourPieceJointeFournisseur($demandeCotation)) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'Impossible de supprimer la pièce jointe : la demande est annulée ou n\'est plus modifiable.');
        }

        if (! $fournisseurDemandeCotation->repondu) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'Aucune réponse fournisseur enregistrée pour cette ligne.');
        }

        if ($fournisseurDemandeCotation->devis_fichier) {
            Storage::disk('public')->delete($fournisseurDemandeCotation->devis_fichier);
        }

        $fournisseurDemandeCotation->update([
            'devis_fichier' => null,
            'devis_fichier_nom' => null,
        ]);

        return redirect()->route('demande-cotations.show', $demandeCotation)
            ->with('success', 'Pièce jointe supprimée.');
    }

    public function selectFournisseur(Request $request, DemandeCotation $demandeCotation, FournisseurDemandeCotation $fournisseurDemandeCotation)
    {
        $this->assertFournisseurLigneBelongs($demandeCotation, $fournisseurDemandeCotation);

        if (! $demandeCotation->estOuverteAuTraitement()) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'La demande est approuvée ou validée : le fournisseur retenu ne peut plus être modifié.');
        }

        if (!$fournisseurDemandeCotation->repondu) {
            return redirect()->route('demande-cotations.show', $demandeCotation)
                ->with('error', 'Impossible de sélectionner un fournisseur qui n\'a pas répondu');
        }

        $demandeCotation->loadMissing('lignes');
        $portee = (string) $request->input('portee', 'complet');
        if (! in_array($portee, ['articles', 'prestations', 'complet'], true)) {
            $portee = 'complet';
        }

        if ($demandeCotation->estMixte()) {
            if (! in_array($portee, ['articles', 'prestations'], true)) {
                return redirect()->route('demande-cotations.show', $demandeCotation)
                    ->with('error', 'Précisez s\'il s\'agit du fournisseur des matériaux ou du transport.');
            }
            $colonne = $portee === 'prestations' ? 'retenu_prestations' : 'retenu_articles';
            $dejaRetenuIci = (bool) $fournisseurDemandeCotation->{$colonne};

            // Second clic sur le même rôle = retirer le choix (tant que non validée).
            if ($dejaRetenuIci && $request->boolean('retirer')) {
                $fournisseurDemandeCotation->update([$colonne => false]);
                $message = $portee === 'prestations'
                    ? 'Choix transport retiré.'
                    : 'Choix matériaux retiré.';
            } else {
                $demandeCotation->fournisseurs()->where('id', '!=', $fournisseurDemandeCotation->id)->update([
                    $colonne => false,
                ]);
                $fournisseurDemandeCotation->update([$colonne => true]);
                $message = $portee === 'prestations'
                    ? 'Fournisseur retenu pour le transport.'
                    : 'Fournisseur retenu pour les matériaux.';
            }

            $demandeCotation->fournisseurs()->get()->each(function (FournisseurDemandeCotation $ligne) {
                $retenu = (bool) $ligne->retenu_articles || (bool) $ligne->retenu_prestations;
                if ((bool) $ligne->retenu !== $retenu) {
                    $ligne->update(['retenu' => $retenu]);
                }
            });
        } else {
            if ($fournisseurDemandeCotation->retenu && $request->boolean('retirer')) {
                $fournisseurDemandeCotation->update([
                    'retenu' => false,
                    'retenu_articles' => false,
                    'retenu_prestations' => false,
                ]);
                $message = 'Fournisseur retiré de la sélection.';
            } else {
                $demandeCotation->fournisseurs()->update([
                    'retenu' => false,
                    'retenu_articles' => false,
                    'retenu_prestations' => false,
                ]);
                $flags = ['retenu' => true, 'retenu_articles' => false, 'retenu_prestations' => false];
                if ($demandeCotation->aDesPrestations() && ! $demandeCotation->aDesArticles()) {
                    $flags['retenu_prestations'] = true;
                } else {
                    $flags['retenu_articles'] = true;
                }
                $fournisseurDemandeCotation->update($flags);
                $message = 'Fournisseur sélectionné avec succès';
            }
        }

        return redirect()->route('demande-cotations.show', $demandeCotation)
            ->with('success', $message);
    }

    /**
     * Exporter une demande de cotation en PDF
     */
    public function exportPDF($id)
    {
        $demandeCotation = DemandeCotation::with([
            'user.bus', 
            'demandeAchat.projet', 
            'lignes.article', 
            'fournisseurs.fournisseur'
        ])->findOrFail($id);

        $buId = $demandeCotation->demandeAchat?->projet?->bu_id ?? (session('selected_bu') ? (int) session('selected_bu') : null);
        $pdfBranding = PdfBranding::forBu($buId);
        
        $pdf = PDF::loadView('demande_cotations.pdf', compact('demandeCotation', 'pdfBranding'))
            ->setPaper('a4', 'portrait');
        
        return $pdf->download('Demande_Cotation_' . $demandeCotation->reference . '.pdf');
    }

    protected function assertFournisseurLigneBelongs(DemandeCotation $demandeCotation, FournisseurDemandeCotation $fournisseurDemandeCotation): void
    {
        abort_unless(
            (int) $fournisseurDemandeCotation->demande_cotation_id === (int) $demandeCotation->id,
            404
        );
    }

    /**
     * Statuts où l’on peut ajouter ou remplacer le fichier devis d’un fournisseur (réponse déjà enregistrée).
     */
    protected function statutPermetMiseAJourPieceJointeFournisseur(DemandeCotation $demandeCotation): bool
    {
        return $demandeCotation->estOuverteAuTraitement();
    }

    /**
     * Validation basée sur l’extension (évite les faux refus MIME de mimes:).
     *
     * @return list<string|\Closure>
     */
    protected function reglesFichierProforma(bool $obligatoire): array
    {
        return [
            $obligatoire ? 'required' : 'nullable',
            'file',
            'max:10240',
            function (string $attribute, $value, \Closure $fail): void {
                if (! $value) {
                    return;
                }
                $ext = strtolower((string) $value->getClientOriginalExtension());
                if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                    $fail('Formats acceptés pour la proforma : PDF, JPEG ou PNG.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messagesValidationProforma(): array
    {
        return [
            'date_reponse.required' => 'Indiquez la date de réponse du fournisseur.',
            'montant_total.required' => 'Indiquez le montant total de la proforma.',
            'montant_total.numeric' => 'Le montant doit être un nombre (sans lettres).',
            'devis_fichier.required' => 'Sélectionnez un fichier proforma (PDF, JPEG ou PNG).',
            'devis_fichier.file' => 'Le fichier proforma est invalide.',
            'devis_fichier.max' => 'La proforma ne doit pas dépasser 10 Mo.',
            'devis_fichier.mimes' => 'Formats acceptés : PDF, JPEG, PNG.',
            'devis_fichier.extensions' => 'Formats acceptés : PDF, JPEG, PNG.',
        ];
    }

    protected function redirectFournisseurModal(
        DemandeCotation $demandeCotation,
        FournisseurDemandeCotation $fournisseurDemandeCotation,
        string $type
    ) {
        return redirect()
            ->route('demande-cotations.show', $demandeCotation)
            ->with('open_fournisseur_modal', [
                'type' => $type,
                'id' => (int) $fournisseurDemandeCotation->id,
            ])
            ->withFragment('fournisseur-' . $fournisseurDemandeCotation->id);
    }

    /**
     * Quand post_max_size est dépassé, PHP vide $_POST : l’utilisateur croit que « rien ne se passe ».
     */
    protected function detecterUploadTropVolumineux(Request $request): ?string
    {
        $contentLength = (int) $request->server('CONTENT_LENGTH', 0);
        if ($contentLength <= 0) {
            return null;
        }

        $postMax = $this->tailleIniEnOctets((string) ini_get('post_max_size'));
        if ($postMax > 0 && $contentLength > $postMax && count($request->all()) === 0) {
            return 'Le fichier est trop volumineux pour le serveur (limite d’envoi dépassée). Utilisez un PDF/image de moins de 10 Mo.';
        }

        return null;
    }

    protected function tailleIniEnOctets(string $valeur): int
    {
        $valeur = trim($valeur);
        if ($valeur === '') {
            return 0;
        }
        $unite = strtolower(substr($valeur, -1));
        $nombre = (float) $valeur;
        return (int) match ($unite) {
            'g' => $nombre * 1024 * 1024 * 1024,
            'm' => $nombre * 1024 * 1024,
            'k' => $nombre * 1024,
            default => (float) $valeur,
        };
    }

    /**
     * Conserve les réponses (montant, devis, retenu…) des fournisseurs toujours sélectionnés.
     * N'ajoute que les nouveaux ; ne supprime que ceux retirés de la sélection.
     *
     * @param  list<int>  $fournisseurIds
     */
    protected function synchroniserFournisseursCotation(DemandeCotation $demandeCotation, array $fournisseurIds): void
    {
        $fournisseurIds = array_values(array_unique(array_map('intval', $fournisseurIds)));
        $existants = $demandeCotation->fournisseurs()->get()->keyBy(fn (FournisseurDemandeCotation $f) => (int) $f->fournisseur_id);

        foreach ($existants as $fournisseurId => $ligne) {
            if (! in_array((int) $fournisseurId, $fournisseurIds, true)) {
                if ($ligne->devis_fichier) {
                    Storage::disk('public')->delete($ligne->devis_fichier);
                }
                $ligne->delete();
            }
        }

        foreach ($fournisseurIds as $fournisseurId) {
            if ($existants->has($fournisseurId)) {
                continue;
            }
            FournisseurDemandeCotation::create([
                'demande_cotation_id' => $demandeCotation->id,
                'fournisseur_id' => $fournisseurId,
                'repondu' => false,
                'retenu' => false,
                'retenu_articles' => false,
                'retenu_prestations' => false,
            ]);
        }
    }
}
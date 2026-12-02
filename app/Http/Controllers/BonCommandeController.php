<?php

namespace App\Http\Controllers;

use App\Models\BonCommande;
use App\Models\LigneBonCommande;
use App\Models\ClientFournisseur;
use App\Models\DemandeApprovisionnement;
use App\Models\DemandeAchat;
use App\Models\DemandeCotation;
use App\Models\DemandeDepense;
use App\Models\FournisseurDemandeCotation;
use App\Models\Projet;
use App\Models\Article;
use App\Models\Reference;
use App\Models\ModePaiement;
use App\Models\Monnaie;
use App\Models\RegimeImposition;
use App\Http\Controllers\Concerns\ExportsListPdf;
use App\Support\ImputationProjet;
use App\Support\PdfBranding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf as PDF;

class BonCommandeController extends Controller
{
    use ExportsListPdf;

    public function index(\Illuminate\Http\Request $request)
    {
        $all = BonCommande::with([
            'fournisseur',
            'user',
            'projet',
            'demandeApprovisionnement.projet',
            'demandeAchat.projet',
            'demandeAchat.demandeApprovisionnement.projet',
            'demandeCotation.demandeAchat.projet',
            'demandeCotation.demandeAchat.demandeApprovisionnement.projet',
            'demandeDepense.projet',
        ])->get();

        $onglet = $request->get('onglet', 'en_cours');
        if (! in_array($onglet, ['en_cours', 'termine', 'refuse'], true)) {
            $onglet = 'en_cours';
        }

        $estRefuse = fn (BonCommande $bc) => in_array($bc->statut, ['annulée', 'rejetée'], true);
        $estTermine = fn (BonCommande $bc) => ! $estRefuse($bc) && (
            $bc->validee_dg_at !== null || in_array($bc->statut, ['livrée', 'reçu'], true)
        );

        $counts = [
            'en_cours' => $all->reject(fn (BonCommande $bc) => $estTermine($bc) || $estRefuse($bc))->count(),
            'termine' => $all->filter($estTermine)->count(),
            'refuse' => $all->filter($estRefuse)->count(),
        ];

        $bonCommandes = match ($onglet) {
            'termine' => $all->filter($estTermine)->values(),
            'refuse' => $all->filter($estRefuse)->values(),
            default => $all->reject(fn (BonCommande $bc) => $estTermine($bc) || $estRefuse($bc))->values(),
        };

        $tauxTvaParFournisseur = $this->tauxTvaParFournisseur(
            $all->pluck('fournisseur')->filter()->unique('id')->values()
        );

        return view('bon_commandes.index', compact('bonCommandes', 'all', 'onglet', 'counts', 'tauxTvaParFournisseur'));
    }

    public function exportListePdf()
    {
        $bonCommandes = BonCommande::with(['fournisseur', 'user'])
            ->orderByDesc('date_commande')
            ->get();
        $tauxTvaParFournisseur = $this->tauxTvaParFournisseur(
            $bonCommandes->pluck('fournisseur')->filter()->unique('id')->values()
        );

        $rows = [];
        foreach ($bonCommandes as $bonCommande) {
            $taux = (float) ($tauxTvaParFournisseur[(string) $bonCommande->fournisseur_id] ?? 0);
            $ht = (float) ($bonCommande->montant_total ?? 0);
            $tva = $ht * $taux / 100;
            $rows[] = [
                $bonCommande->reference,
                $bonCommande->date_commande?->format('d/m/Y') ?? '—',
                $bonCommande->fournisseur?->nom_raison_sociale ?? '—',
                trim(($bonCommande->user->prenom ?? '').' '.($bonCommande->user->nom ?? '')) ?: '—',
                number_format($ht, 0, ',', ' ').' FCFA',
                rtrim(rtrim(number_format($taux, 2, ',', ' '), '0'), ',').' %',
                number_format($tva, 0, ',', ' ').' FCFA',
                number_format($ht + $tva, 0, ',', ' ').' FCFA',
                $bonCommande->fournisseur?->mode_paiement ?: ($bonCommande->mode_reglement ?: '—'),
                $bonCommande->fournisseur?->delai_paiement ?: ($bonCommande->conditions_paiement ?: '—'),
                $bonCommande->statut ?? '—',
            ];
        }

        return $this->streamListPdf(
            'Liste des bons de commande',
            ['Référence', 'Date', 'Fournisseur', 'Créé par', 'Montant HT', 'Taux TVA', 'Montant TVA', 'Montant total', 'Mode de règlement', 'Condition de paiement', 'Statut'],
            $rows,
            'liste-bons-commande'
        );
    }

    public function create(Request $request)
    {
        if ($request->filled('demande_approvisionnement_id')) {
            if (DemandeAchat::where('demande_approvisionnement_id', $request->demande_approvisionnement_id)->exists()) {
                return redirect()->route('demande-approvisionnements.show', $request->demande_approvisionnement_id)
                    ->with('error', 'Une demande d\'achat existe déjà pour cette demande d\'approvisionnement. Le bon de commande se fait après la cotation, à partir de la demande d\'achat ou de la demande de cotation.');
            }
        }

        if ($request->filled('demande_achat_id')) {
            $da = DemandeAchat::find($request->demande_achat_id);
            if ($da && ! $da->peutAssocierNouveauBonCommande(
                $request->filled('demande_cotation_id') ? (int) $request->demande_cotation_id : null
            )) {
                return redirect()->route('demande-achats.show', $da)
                    ->with('error', 'Un bon de commande actif existe déjà pour cette demande d\'achat (créé ou validé). Création d\'un second bon impossible tant qu\'il n\'est pas annulé.');
            }
        }

        $depenseLancee = null;
        if ($request->filled('demande_depense_id')) {
            $depenseLancee = DemandeDepense::with(['lignes', 'projet'])->find($request->demande_depense_id);
            if (! $depenseLancee || ! $depenseLancee->peutGenererBonCommande()) {
                return redirect()->route('caisse.demande-liste')
                    ->with('error', 'Seule une demande de dépense fournisseur validée par le DG peut générer un bon de commande.');
            }
            $bcExistant = BonCommande::where('demande_depense_id', $depenseLancee->id)
                ->where('statut', '!=', 'annulée')
                ->first();
            if ($bcExistant) {
                return redirect()->route('bon-commandes.show', $bcExistant)
                    ->with('error', 'Un bon de commande existe déjà pour cette demande de dépense.');
            }
        }

        $fournisseurs = ClientFournisseur::where('type', 'Fournisseur')->where('statut', 'Actif')->get();
        if ($depenseLancee) {
            $fournisseurs = $this->assurerModeleDansListe(
                $fournisseurs,
                ClientFournisseur::find($depenseLancee->beneficiaire_id)
            );
        }
        $tauxTvaParFournisseur = $this->tauxTvaParFournisseur($fournisseurs);
        $fournisseursPaiementMap = $fournisseurs->mapWithKeys(function (ClientFournisseur $f) use ($tauxTvaParFournisseur) {
            return [
                (string) $f->id => [
                    'mode_paiement' => $f->mode_paiement,
                    'delai_reglement' => $this->normalizeDelaiPourSelect($f->delai_paiement),
                    'taux_tva' => $tauxTvaParFournisseur[(string) $f->id] ?? 0,
                ],
            ];
        });
        // Inclure les DAP sans DA, ou avec au moins une DA approuvée (sinon la DAP disparaît du <select>
        // alors que le flux DC → DA la référence encore, et le préremplissage JS ne peut pas s’afficher).
        $demandesAppro = DemandeApprovisionnement::where('statut', 'approuvée')
            ->where(function ($q) {
                $q->whereDoesntHave('demandeAchats')
                    ->orWhereHas('demandeAchats', function ($q2) {
                        $q2->whereIn('statut', ['approuvée', 'traitée']);
                    });
            })
            ->get();
        $demandesAchat = DemandeAchat::whereIn('statut', ['approuvée', 'traitée'])
            ->whereDoesntHave('bonCommandes', function ($q) {
                $q->where('statut', '!=', 'annulée');
            })
            ->get();
        $demandesCotation = DemandeCotation::with('demandeAchat.demandeApprovisionnement')
            ->eligiblePourBonCommande()
            ->whereDoesntHave('bonCommandes')
            ->get();
        $projets = Projet::all();
        $modesPaiement = ModePaiement::all();
        $articles = Article::with('uniteMesure')->get();

        $prefill = [];
        if ($request->filled('demande_cotation_id')) {
            $cotationLancee = $demandesCotation->firstWhere('id', (int) $request->demande_cotation_id)
                ?? DemandeCotation::with('demandeAchat.demandeApprovisionnement')->find($request->demande_cotation_id);
            if ($cotationLancee && $cotationLancee->estEligiblePourBonCommande()) {
                $cotationLancee->loadMissing('lignes');
                $portee = (string) $request->input('portee_lignes', 'complet');
                if ($cotationLancee->estMixte() && ! in_array($portee, ['articles', 'prestations'], true)) {
                    return redirect()->route('demande-cotations.show', $cotationLancee)
                        ->with('error', 'Choisissez « Créer BC matériaux » ou « Créer BC transport ».');
                }
                if (! $cotationLancee->estMixte()) {
                    $portee = 'complet';
                }
                if (! $demandesCotation->contains('id', $cotationLancee->id)) {
                    $demandesCotation->push($cotationLancee);
                }
                $prefill = $this->prefillDepuisCotation($cotationLancee, $portee);
                $prefill['portee_lignes'] = $portee;
                $prefill['demande_cotation_id'] = $cotationLancee->id;
                $demandesAchat = $this->assurerModeleDansListe($demandesAchat, $cotationLancee->demandeAchat);
                $demandesAppro = $this->assurerModeleDansListe($demandesAppro, $cotationLancee->demandeAchat?->demandeApprovisionnement);
            }
        } elseif ($request->filled('demande_achat_id')) {
            $daLancee = $demandesAchat->firstWhere('id', (int) $request->demande_achat_id)
                ?? DemandeAchat::with(['projet', 'demandeApprovisionnement'])->find($request->demande_achat_id);
            if ($daLancee && in_array($daLancee->statut, ['approuvée', 'traitée'], true)) {
                $demandesAchat = $this->assurerModeleDansListe($demandesAchat, $daLancee);
                $demandesAppro = $this->assurerModeleDansListe($demandesAppro, $daLancee->demandeApprovisionnement);
                $prefill = $this->prefillDepuisDa($daLancee);
            }
        } elseif ($depenseLancee) {
            $prefill = $this->prefillDepuisDepense($depenseLancee);
        }

        return view('bon_commandes.create', compact('fournisseurs', 'fournisseursPaiementMap', 'tauxTvaParFournisseur', 'demandesAppro', 'demandesAchat', 'demandesCotation', 'projets', 'modesPaiement', 'articles', 'prefill'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'fournisseur_id' => 'required|exists:client_fournisseurs,id',
            'date_commande' => 'required|date',
            'date_livraison_prevue' => 'nullable|date|after_or_equal:date_commande',
            'conditions_paiement' => 'nullable|string',
            'notes' => 'nullable|string',
            'objet_demande' => 'required|string|max:500',
            'mode_reglement' => 'nullable|string',
            'delai_reglement' => 'nullable|string',
            'article_id' => 'nullable|array',
            'article_id.*' => 'nullable|exists:articles,id',
            'designation' => 'nullable|array',
            'designation.*' => 'nullable|string|max:500',
            'quantite' => 'required|array',
            'quantite.*' => 'integer|min:1',
            'prix_unitaire' => 'required|array',
            'prix_unitaire.*' => 'numeric|min:0',
        ]);

        $porteeLignes = $this->porteeDemandee($request);
        $lignesBc = $this->filtrerLignesSelonPortee($this->normaliserLignesBonCommande($request), $porteeLignes);
        if ($lignesBc === []) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Ajoutez au moins une ligne article ou prestation (désignation + quantité + prix).');
        }

        if ($request->filled('demande_cotation_id')) {
            $cotation = DemandeCotation::with(['lignes', 'fournisseurs'])->find($request->demande_cotation_id);
            if ($cotation && ! $cotation->peutCreerBonCommande()) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', $cotation->messageBloquantCreationBonCommande()
                        ?: 'La demande de cotation doit avoir un fournisseur retenu, être approuvée et validée.');
            }
            if ($cotation && $cotation->estMixte()) {
                if (! in_array($porteeLignes, ['articles', 'prestations'], true)) {
                    return redirect()->back()
                        ->withInput()
                        ->with('error', 'Précisez s\'il s\'agit du bon matériaux ou du bon transport.');
                }
                $attendu = $cotation->fournisseurRetenuPour($porteeLignes);
                if (! $attendu || (int) $request->fournisseur_id !== (int) $attendu->fournisseur_id) {
                    return redirect()->back()
                        ->withInput()
                        ->with('error', $porteeLignes === 'prestations'
                            ? 'Le fournisseur du bon doit être celui retenu pour le transport.'
                            : 'Le fournisseur du bon doit être celui retenu pour les matériaux.');
                }
            } else {
                $porteeLignes = 'complet';
                $lignesBc = $this->normaliserLignesBonCommande($request);
            }
            if ($this->bonExistePourPortee((int) $request->demande_cotation_id, $porteeLignes)) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Un bon de commande actif existe déjà pour cette portée sur la demande de cotation.');
            }
        }

        $demandeDepenseId = null;
        if ($request->filled('demande_depense_id')) {
            $depense = DemandeDepense::find($request->demande_depense_id);
            if (! $depense || ! $depense->peutGenererBonCommande()) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Seule une demande de dépense fournisseur validée par le DG peut générer un bon de commande.');
            }
            if ((int) $request->fournisseur_id !== (int) $depense->beneficiaire_id) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Le fournisseur du bon de commande doit être le bénéficiaire de la demande de dépense.');
            }
            if (BonCommande::where('demande_depense_id', $depense->id)->where('statut', '!=', 'annulée')->exists()) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Un bon de commande existe déjà pour cette demande de dépense.');
            }
            $demandeDepenseId = $depense->id;
        }

        if ($request->filled('demande_approvisionnement_id')
            && ! $request->filled('demande_cotation_id')
            && ! $request->filled('demande_achat_id')) {
            if (DemandeAchat::where('demande_approvisionnement_id', $request->demande_approvisionnement_id)->exists()) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Une demande d\'achat existe déjà pour cette demande d\'approvisionnement. Le bon de commande ne peut pas être créé directement depuis la demande d\'approvisionnement.');
            }
        }

        $liens = $this->liensHeritesDeLaCotation($request->input('demande_cotation_id'));
        $demandeAchatId = $request->input('demande_achat_id') ?: $liens['demande_achat_id'];
        $demandeApproId = $request->input('demande_approvisionnement_id') ?: $liens['demande_approvisionnement_id'];
        [$projetId, $projetAutre] = $this->resoudreProjetBonCommande($request, $liens, $demandeAchatId);
        $conditionsPaiement = $request->input('conditions_paiement')
            ?: $this->composerConditionsPaiement($request->input('mode_reglement'), $request->input('delai_reglement'));

        if ($demandeAchatId) {
            $da = DemandeAchat::find($demandeAchatId);
            if ($da && ! $da->peutAssocierNouveauBonCommande(
                $request->filled('demande_cotation_id') ? (int) $request->demande_cotation_id : null
            )) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Un bon de commande actif existe déjà pour cette demande d\'achat. Pour un second fournisseur, passez par une nouvelle cotation.');
            }
        }

        $objetHerite = null;
        if ($demandeDepenseId) {
            $depenseObjet = DemandeDepense::find($demandeDepenseId);
            $objetHerite = $depenseObjet?->objet ?: $depenseObjet?->motif;
        } elseif ($request->filled('demande_cotation_id')) {
            $objetHerite = \App\Support\ObjetDemande::depuisDc(DemandeCotation::find($request->demande_cotation_id));
        } elseif ($demandeAchatId) {
            $objetHerite = \App\Support\ObjetDemande::depuisDa(DemandeAchat::with('demandeApprovisionnement')->find($demandeAchatId));
        } elseif ($demandeApproId) {
            $objetHerite = \App\Support\ObjetDemande::depuisDap(DemandeApprovisionnement::find($demandeApproId));
        }
        $objetDemande = \App\Support\ObjetDemande::resoudre($request->objet_demande, $objetHerite);

        // Générer la référence
        $lastReference = Reference::where('nom', 'Code bon de commande')
            ->latest('created_at')
            ->first();
        
        // Générer la nouvelle référence
        $newReference = $lastReference ? $lastReference->ref : 'PO_0000';
        $newReference = 'PO_' . now()->format('YmdHis');

        $montantTotal = 0;
        foreach ($lignesBc as $ligne) {
            $montantBrut = $ligne['quantite'] * $ligne['prix_unitaire'];
            $montantRemise = $montantBrut * ($ligne['remise'] / 100);
            $montantTotal += $montantBrut - $montantRemise;
        }

        // Créer le bon de commande
        $bonCommande = BonCommande::create([
            'reference' => $newReference,
            'date_commande' => $request->date_commande,
            'fournisseur_id' => $request->fournisseur_id,
            'demande_approvisionnement_id' => $demandeApproId,
            'demande_achat_id' => $demandeAchatId,
            'projet_id' => $projetId,
            'projet_autre' => $projetAutre,
            'demande_cotation_id' => $request->demande_cotation_id ?: null,
            'portee_lignes' => $porteeLignes,
            'demande_depense_id' => $demandeDepenseId,
            'user_id' => Auth::id(),
            'montant_total' => $montantTotal,
            'date_livraison_prevue' => $request->date_livraison_prevue,
            'conditions_paiement' => $conditionsPaiement,
            'notes' => $request->notes,
            'objet_demande' => $objetDemande,
            'mode_reglement' => $request->mode_reglement,
            'delai_reglement' => $request->delai_reglement,
            'lieu_livraison' => $request->lieu_livraison,
            'statut' => 'en attente'
        ]);

        foreach ($lignesBc as $ligne) {
            LigneBonCommande::create([
                'bon_commande_id' => $bonCommande->id,
                'article_id' => $ligne['article_id'],
                'designation' => $ligne['designation'],
                'quantite' => $ligne['quantite'],
                'prix_unitaire' => $ligne['prix_unitaire'],
                'remise' => $ligne['remise'],
                'quantite_livree' => 0,
                'commentaire' => $ligne['commentaire'],
            ]);
        }

        // Enregistrer la référence
        Reference::create([
            'nom' => 'Code Bon Commande',
            'ref' => $newReference
        ]);

        return redirect()->route('bon-commandes.index')
            ->with('success', 'Bon de commande créé avec succès');
    }

    public function show(BonCommande $bonCommande)
    {
        $this->completerLiensBonCommande($bonCommande);
        $this->completerReglementDepuisFournisseur($bonCommande);
        $bonCommande->load([
            'fournisseur',
            'user',
            'approuveParRaf',
            'valideParDg',
            'demandeApprovisionnement',
            'demandeAchat.demandeApprovisionnement',
            'demandeCotation.fournisseurs',
            'demandeCotation.demandeAchat.demandeApprovisionnement',
            'lignes.article.uniteMesure',
        ]);
        $tauxTva = $this->tauxTvaParFournisseur(collect([$bonCommande->fournisseur]))[(string) $bonCommande->fournisseur_id] ?? 0;

        return view('bon_commandes.show', compact('bonCommande', 'tauxTva'));
    }

    public function edit(BonCommande $bonCommande)
    {
        if ($bonCommande->statut !== 'en attente') {
            return redirect()->route('bon-commandes.show', $bonCommande)
                ->with('error', 'Impossible de modifier un bon de commande qui n\'est pas en attente');
        }

        $this->completerLiensBonCommande($bonCommande);
        $bonCommande->load(['demandeCotation.demandeAchat.demandeApprovisionnement', 'fournisseur']);

        $fournisseurs = ClientFournisseur::where('type', 'Fournisseur')->where('statut', 'Actif')->get();
        if ($bonCommande->fournisseur && ! $fournisseurs->contains('id', $bonCommande->fournisseur_id)) {
            $fournisseurs->push($bonCommande->fournisseur);
        }
        $demandesAppro = DemandeApprovisionnement::where('statut', 'approuvée')
            ->where(function ($q) use ($bonCommande) {
                $q->whereDoesntHave('demandeAchats');
                if ($bonCommande->demande_approvisionnement_id) {
                    $q->orWhere('id', $bonCommande->demande_approvisionnement_id);
                }
            })
            ->get();
        $demandesAchat = DemandeAchat::whereIn('statut', ['approuvée', 'traitée'])
            ->whereDoesntHave('bonCommandes', function ($q2) use ($bonCommande) {
                $q2->where('statut', '!=', 'annulée')
                    ->where('bon_commandes.id', '!=', $bonCommande->id);
            })
            ->get();
        $demandesCotation = DemandeCotation::with('demandeAchat')
            ->eligiblePourBonCommande()
            ->where(function ($q) use ($bonCommande) {
                $q->whereDoesntHave('bonCommandes');
                if ($bonCommande->demande_cotation_id) {
                    $q->orWhere('id', $bonCommande->demande_cotation_id);
                }
            })
            ->get();
        $projets = Projet::all();
        $modesPaiement = ModePaiement::all();
        $articles = Article::with('uniteMesure')->get();
        
        $bonCommande->load(['lignes.article']);
        $tauxTvaParFournisseur = $this->tauxTvaParFournisseur($fournisseurs);
        $prefill = [];
        $cotationLiee = $bonCommande->demandeCotation;
        if ($cotationLiee && in_array($cotationLiee->statut, ['validée', 'terminée'], true)) {
            $prefill = $this->prefillDepuisCotation($cotationLiee);
            $demandesAchat = $this->assurerModeleDansListe($demandesAchat, $cotationLiee->demandeAchat);
            $demandesAppro = $this->assurerModeleDansListe($demandesAppro, $cotationLiee->demandeAchat?->demandeApprovisionnement);
        }
        
        return view('bon_commandes.edit', compact('bonCommande', 'fournisseurs', 'tauxTvaParFournisseur', 'demandesAppro', 'demandesAchat', 'demandesCotation', 'projets', 'modesPaiement', 'articles', 'prefill'));
    }

    public function update(Request $request, BonCommande $bonCommande)
    {
        if ($bonCommande->statut !== 'en attente') {
            return redirect()->route('bon-commandes.show', $bonCommande)
                ->with('error', 'Impossible de modifier un bon de commande qui n\'est pas en attente');
        }

        $request->validate([
            'fournisseur_id' => 'required|exists:client_fournisseurs,id',
            'date_commande' => 'required|date',
            'date_livraison_prevue' => 'nullable|date|after_or_equal:date_commande',
            'conditions_paiement' => 'nullable|string',
            'notes' => 'nullable|string',
            'objet_demande' => 'required|string|max:500',
            'mode_reglement' => 'nullable|string',
            'delai_reglement' => 'nullable|string',
            'article_id' => 'nullable|array',
            'article_id.*' => 'nullable|exists:articles,id',
            'designation' => 'nullable|array',
            'designation.*' => 'nullable|string|max:500',
            'quantite' => 'required|array',
            'quantite.*' => 'integer|min:1',
            'prix_unitaire' => 'required|array',
            'prix_unitaire.*' => 'numeric|min:0',
        ]);

        $porteeExistante = $bonCommande->portee_lignes ?: 'complet';
        $lignesBc = $this->filtrerLignesSelonPortee($this->normaliserLignesBonCommande($request), $porteeExistante);
        if ($lignesBc === []) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Ajoutez au moins une ligne article ou prestation (désignation + quantité + prix).');
        }

        if ($request->filled('demande_cotation_id')
            && $this->bonExistePourPortee((int) $request->demande_cotation_id, $porteeExistante, (int) $bonCommande->id)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Un bon de commande actif existe déjà pour cette portée sur la demande de cotation.');
        }

        if ($request->filled('demande_approvisionnement_id')
            && ! $request->filled('demande_cotation_id')
            && ! $request->filled('demande_achat_id')) {
            $dapId = (int) $request->demande_approvisionnement_id;
            if (DemandeAchat::where('demande_approvisionnement_id', $dapId)->exists()) {
                $currentId = $bonCommande->demande_approvisionnement_id ? (int) $bonCommande->demande_approvisionnement_id : null;
                if ($currentId !== $dapId) {
                    return redirect()->back()
                        ->withInput()
                        ->with('error', 'Cette demande d\'approvisionnement a déjà une demande d\'achat : le bon de commande doit suivre le circuit achat / cotation.');
                }
            }
        }

        // Conflit DA : seulement si BC direct (sans cotation) — les BC via cotations distinctes sont autorisés.
        if ($request->filled('demande_achat_id') && ! $request->filled('demande_cotation_id')) {
            $daId = (int) $request->demande_achat_id;
            $conflit = BonCommande::where('demande_achat_id', $daId)
                ->where('statut', '!=', 'annulée')
                ->where('id', '!=', $bonCommande->id)
                ->exists();
            if ($conflit) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Cette demande d\'achat a déjà un autre bon de commande actif.');
            }
        }

        $montantTotal = 0;
        foreach ($lignesBc as $ligne) {
            $montantBrut = $ligne['quantite'] * $ligne['prix_unitaire'];
            $montantRemise = $montantBrut * ($ligne['remise'] / 100);
            $montantTotal += $montantBrut - $montantRemise;
        }

        $liens = $this->liensHeritesDeLaCotation($request->input('demande_cotation_id'));
        $demandeAchatId = $request->input('demande_achat_id') ?: $liens['demande_achat_id'];
        $demandeApproId = $request->input('demande_approvisionnement_id') ?: $liens['demande_approvisionnement_id'];
        [$projetId, $projetAutre] = $this->resoudreProjetBonCommande($request, $liens, $demandeAchatId);
        $conditionsPaiement = $request->input('conditions_paiement')
            ?: $this->composerConditionsPaiement($request->input('mode_reglement'), $request->input('delai_reglement'));

        // Mettre à jour le bon de commande
        $bonCommande->update([
            'date_commande' => $request->date_commande,
            'fournisseur_id' => $request->fournisseur_id,
            'demande_approvisionnement_id' => $demandeApproId,
            'demande_achat_id' => $demandeAchatId,
            'projet_id' => $projetId,
            'projet_autre' => $projetAutre,
            'demande_cotation_id' => $request->demande_cotation_id ?: null,
            'montant_total' => $montantTotal,
            'date_livraison_prevue' => $request->date_livraison_prevue,
            'conditions_paiement' => $conditionsPaiement,
            'notes' => $request->notes,
            'objet_demande' => $request->objet_demande,
            'mode_reglement' => $request->mode_reglement,
            'delai_reglement' => $request->delai_reglement,
            'lieu_livraison' => $request->lieu_livraison
        ]);

        // Supprimer les anciennes lignes
        $bonCommande->lignes()->delete();

        foreach ($lignesBc as $ligne) {
            LigneBonCommande::create([
                'bon_commande_id' => $bonCommande->id,
                'article_id' => $ligne['article_id'],
                'designation' => $ligne['designation'],
                'quantite' => $ligne['quantite'],
                'prix_unitaire' => $ligne['prix_unitaire'],
                'remise' => $ligne['remise'],
                'quantite_livree' => 0,
                'commentaire' => $ligne['commentaire'],
            ]);
        }

        return redirect()->route('bon-commandes.show', $bonCommande)
            ->with('success', 'Bon de commande mis à jour avec succès');
    }

    public function destroy(BonCommande $bonCommande)
    {
        if ($bonCommande->statut !== 'en attente') {
            return redirect()->route('bon-commandes.index')
                ->with('error', 'Impossible de supprimer un bon de commande qui n\'est pas en attente');
        }

        // Supprimer les lignes du bon de commande
        $bonCommande->lignes()->delete();
        
        // Supprimer le bon de commande
        $bonCommande->delete();

        return redirect()->route('bon-commandes.index')
            ->with('success', 'Bon de commande supprimé avec succès');
    }

    public function confirm(Request $request, BonCommande $bonCommande)
    {
        if (! Auth::user()?->peutApprouverBonCommande()) {
            return redirect()->route('bon-commandes.show', $bonCommande)
                ->with('error', 'Vous n\'avez pas les permissions nécessaires pour approuver ce bon de commande.');
        }

        if ($bonCommande->statut !== 'en attente') {
            return redirect()->route('bon-commandes.show', $bonCommande)
                ->with('error', 'Ce bon de commande ne peut pas être approuvé');
        }

        $bonCommande->update([
            'statut' => 'confirmée',
            'approuvee_raf_at' => now(),
            'approuvee_raf_par' => Auth::id(),
        ]);

        return redirect()->route('bon-commandes.show', $bonCommande)
            ->with('success', 'Bon de commande approuvé par le RAF. Il reste en cours jusqu\'à la validation du DG.');
    }

    public function validerDg(BonCommande $bonCommande)
    {
        if (! Auth::user()?->peutValiderBonCommandeDg()) {
            return back()->with('error', 'Vous n\'avez pas les permissions nécessaires pour valider cette confirmation.');
        }
        if ($bonCommande->statut !== 'confirmée' || $bonCommande->validee_dg_at !== null) {
            return back()->with('error', 'Seul un bon confirmé et pas encore validé peut passer à Terminé.');
        }

        $bonCommande->update([
            'validee_dg_at' => now(),
            'validee_dg_par' => Auth::id(),
        ]);

        return back()->with('success', 'Bon de commande validé. Il passe au statut Terminé.');
    }

    public function cancel(Request $request, BonCommande $bonCommande)
    {
        // Vérifier les permissions basées sur le rôle
        $rolesAutorises = ['chef_projet', 'conducteur_travaux', 'acheteur', 'admin', 'dg'];
        if (!in_array(Auth::user()->role, $rolesAutorises)) {
            return redirect()->route('bon-commandes.show', $bonCommande)
                ->with('error', 'Vous n\'avez pas les permissions nécessaires pour annuler ce bon de commande.');
        }

        if ($bonCommande->statut === 'livrée') {
            return redirect()->route('bon-commandes.show', $bonCommande)
                ->with('error', 'Impossible d\'annuler un bon de commande déjà livré');
        }

        // Mettre à jour le statut du bon de commande
        $bonCommande->update([
            'statut' => 'annulée'
        ]);

        return redirect()->route('bon-commandes.show', $bonCommande)
            ->with('success', 'Bon de commande annulé avec succès');
    }

    public function livrer(Request $request, BonCommande $bonCommande)
    {
        // Vérifier les permissions basées sur le rôle
        $rolesAutorises = ['magasinier', 'chef_chantier', 'admin', 'dg'];
        if (!in_array(Auth::user()->role, $rolesAutorises)) {
            return redirect()->route('bon-commandes.show', $bonCommande)
                ->with('error', 'Vous n\'avez pas les permissions nécessaires pour marquer ce bon de commande comme livré.');
        }

        if ($bonCommande->statut !== 'confirmée') {
            return redirect()->route('bon-commandes.show', $bonCommande)
                ->with('error', 'Ce bon de commande ne peut pas être marqué comme livré');
        }

        $request->validate([
            'quantite_livree' => 'required|array',
            'quantite_livree.*' => 'integer|min:0'
        ]);

        // Mettre à jour les quantités livrées (stock uniquement pour les lignes article)
        foreach ($bonCommande->lignes as $index => $ligne) {
            $qteLivree = (int) ($request->quantite_livree[$index] ?? 0);
            $ligne->update([
                'quantite_livree' => $qteLivree,
            ]);

            if ($ligne->article_id && $ligne->article && $qteLivree > 0) {
                $ligne->article->update([
                    'quantite_stock' => (float) $ligne->article->quantite_stock + $qteLivree,
                ]);
            }
        }

        // Mettre à jour le statut du bon de commande
        $bonCommande->update([
            'statut' => 'livrée'
        ]);

        return redirect()->route('bon-commandes.show', $bonCommande)
            ->with('success', 'Bon de commande marqué comme livré avec succès');
    }

    /**
     * Valeurs du formulaire BC quand il est ouvert depuis une cotation validée ou terminée.
     * Mode et délai viennent de la fiche du fournisseur retenu.
     * La demande d'achat est celle qui a créé la cotation, l'approvisionnement celle qui a ouvert le process.
     */
    /**
     * @return list<array{article_id:?int,designation:?string,quantite:int,prix_unitaire:float,remise:float,commentaire:?string}>
     */
    protected function normaliserLignesBonCommande(Request $request): array
    {
        $articleIds = (array) $request->input('article_id', []);
        $designations = (array) $request->input('designation', []);
        $quantites = (array) $request->input('quantite', []);
        $prix = (array) $request->input('prix_unitaire', []);
        $remises = (array) $request->input('remise', []);
        $commentaires = (array) $request->input('commentaire', []);
        $out = [];
        $max = max(count($articleIds), count($designations), count($quantites), count($prix));

        for ($i = 0; $i < $max; $i++) {
            $qte = (int) ($quantites[$i] ?? 0);
            $pu = (float) ($prix[$i] ?? 0);
            if ($qte <= 0 || $pu < 0) {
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
                'quantite' => $qte,
                'prix_unitaire' => $pu,
                'remise' => (float) ($remises[$i] ?? 0),
                'commentaire' => $commentaires[$i] ?? null,
            ];
        }

        return $out;
    }

    protected function prefillDepuisCotation(DemandeCotation $cotation, ?string $portee = null): array
    {
        $cotation->loadMissing([
            'demandeAchat.demandeApprovisionnement.projet',
            'demandeAchat.projet',
            'fournisseurs.fournisseur',
            'lignes',
        ]);

        $liens = $this->liensHeritesDeLaCotation($cotation->id);
        $ligne = $this->resolveFournisseurPourBonCommande($cotation, $portee);
        $fournisseur = $ligne?->fournisseur;
        $projet = $cotation->demandeAchat?->projet
            ?? $cotation->demandeAchat?->demandeApprovisionnement?->projet;
        $projetAutre = $cotation->demandeAchat?->projet_autre;

        return [
            'demande_achat_id' => $liens['demande_achat_id'],
            'demande_approvisionnement_id' => $liens['demande_approvisionnement_id'],
            'projet_id' => $liens['projet_id'] ?: ($projetAutre ? 'autre' : null),
            'projet_autre' => $projetAutre,
            'fournisseur_id' => $ligne?->fournisseur_id,
            'mode_reglement' => $fournisseur?->mode_paiement,
            'delai_reglement' => $this->normalizeDelaiPourSelect($fournisseur?->delai_paiement),
            'lieu_livraison' => $projet ? $this->formatLieuLivraisonDepuisProjet($projet) : null,
            'objet_demande' => \App\Support\ObjetDemande::depuisDc($cotation),
        ];
    }

    /**
     * Bon de commande ouvert depuis une demande de dépense fournisseur validée par le DG.
     * Les lignes de dépense deviennent des prestations (hors stock).
     */
    protected function prefillDepuisDepense(DemandeDepense $demande): array
    {
        $demande->loadMissing(['lignes', 'projet']);
        $fournisseur = ClientFournisseur::find($demande->beneficiaire_id);
        $projet = $demande->projet;

        $lignes = $demande->lignes->map(function ($ligne) {
            $designation = trim((string) $ligne->description);
            $quantite = (float) $ligne->quantite;

            return [
                'article_id' => null,
                'designation' => $designation,
                'quantite' => max(1, (int) round($quantite > 0 ? $quantite : 1)),
                'prix_unitaire' => (float) $ligne->prix_unitaire_ht,
                'remise' => 0,
                'commentaire' => '',
                'unite' => $ligne->unite ?: null,
            ];
        })->filter(fn (array $ligne) => $ligne['designation'] !== '')->values()->all();

        return [
            'demande_depense_id' => $demande->id,
            'fournisseur_id' => $demande->beneficiaire_id,
            'projet_id' => $demande->projet_id ?: ($demande->projet_autre ? 'autre' : null),
            'projet_autre' => $demande->projet_autre,
            'mode_reglement' => $demande->mode_paiement ?: $fournisseur?->mode_paiement,
            'delai_reglement' => $this->normalizeDelaiPourSelect($fournisseur?->delai_paiement),
            'lieu_livraison' => $projet ? $this->formatLieuLivraisonDepuisProjet($projet) : null,
            'objet_demande' => $demande->objet ?: $demande->motif,
            'lignes' => $lignes,
        ];
    }

    /**
     * Valeurs du formulaire BC ouvert depuis une DA (sans cotation obligatoire).
     */
    protected function prefillDepuisDa(DemandeAchat $da): array
    {
        $da->loadMissing(['projet', 'demandeApprovisionnement.projet']);
        $projet = $da->projet ?? $da->demandeApprovisionnement?->projet;

        return [
            'demande_achat_id' => $da->id,
            'demande_approvisionnement_id' => $da->demande_approvisionnement_id,
            'projet_id' => $da->projet_id ?: ($da->projet_autre ? 'autre' : ($projet?->id)),
            'projet_autre' => $da->projet_autre,
            'fournisseur_id' => null,
            'mode_reglement' => null,
            'delai_reglement' => null,
            'lieu_livraison' => $projet ? $this->formatLieuLivraisonDepuisProjet($projet) : null,
            'objet_demande' => \App\Support\ObjetDemande::depuisDa($da),
        ];
    }

    /**
     * @param  array{demande_achat_id:?int,demande_approvisionnement_id:?int,projet_id:?int}  $liens
     * @return array{0:?int,1:?string}
     */
    protected function resoudreProjetBonCommande(Request $request, array $liens, $demandeAchatId): array
    {
        $projetInput = $request->input('projet_id');

        if ($projetInput === 'autre' || $projetInput === 'hors_projet' || filled($request->input('projet_autre'))) {
            return ImputationProjet::resoudre($request, false);
        }

        if ($projetInput !== null && $projetInput !== '') {
            return ImputationProjet::resoudre($request, false);
        }

        if (! empty($liens['projet_id'])) {
            return [(int) $liens['projet_id'], null];
        }

        if ($demandeAchatId) {
            $da = DemandeAchat::find($demandeAchatId);
            if ($da) {
                if ($da->projet_id) {
                    return [(int) $da->projet_id, null];
                }
                if (filled($da->projet_autre)) {
                    return [null, $da->projet_autre];
                }
            }
        }

        return [null, null];
    }

    protected function assurerModeleDansListe($liste, $modele)
    {
        if (! $modele) {
            return $liste;
        }
        if ($liste->contains(fn ($item) => (int) $item->id === (int) $modele->id)) {
            return $liste;
        }

        return $liste->push($modele)->values();
    }

    /**
     * Demande d'achat, demande d'approvisionnement et projet portés par la cotation.
     */
    protected function liensHeritesDeLaCotation($demandeCotationId): array
    {
        $vide = [
            'demande_achat_id' => null,
            'demande_approvisionnement_id' => null,
            'projet_id' => null,
        ];

        if (! $demandeCotationId) {
            return $vide;
        }

        $cotation = DemandeCotation::with('demandeAchat.demandeApprovisionnement')->find($demandeCotationId);
        if (! $cotation || ! $cotation->demandeAchat) {
            return $vide;
        }

        $da = $cotation->demandeAchat;

        return [
            'demande_achat_id' => $da->id,
            'demande_approvisionnement_id' => $da->demande_approvisionnement_id,
            'projet_id' => $da->projet_id ?: $da->demandeApprovisionnement?->projet_id,
        ];
    }

    protected function composerConditionsPaiement($mode, $delai): ?string
    {
        $delaiLabel = null;
        if ($delai !== null && $delai !== '') {
            $delaiLabel = (string) $delai === '0' ? 'Comptant' : $delai.' jours';
        }

        $texte = collect([$mode, $delaiLabel])->filter(fn ($v) => filled($v))->implode(' — ');

        return $texte !== '' ? $texte : null;
    }

    /**
     * Rattache la DA et la DAP de la cotation quand le formulaire ne les a pas envoyées
     * (listes verrouillées, donc absentes du POST).
     */
    protected function completerLiensBonCommande(BonCommande $bonCommande): void
    {
        $maj = [];

        if (! $bonCommande->demande_cotation_id && $bonCommande->fournisseur_id) {
            $candidats = DemandeCotation::query()
                ->whereIn('statut', ['validée', 'terminée'])
                ->whereHas('fournisseurs', function ($q) use ($bonCommande) {
                    $q->where('fournisseur_id', $bonCommande->fournisseur_id)->where('retenu', true);
                })
                ->whereDoesntHave('bonCommandes', function ($q) use ($bonCommande) {
                    $q->where('statut', '!=', 'annulée')->where('id', '!=', $bonCommande->id);
                })
                ->limit(2)
                ->get();
            if ($candidats->count() === 1) {
                $bonCommande->demande_cotation_id = $candidats->first()->id;
                $maj['demande_cotation_id'] = $candidats->first()->id;
            }
        }

        if ($bonCommande->demande_cotation_id && (! $bonCommande->demande_achat_id || ! $bonCommande->demande_approvisionnement_id || ! $bonCommande->projet_id)) {
            $liens = $this->liensHeritesDeLaCotation($bonCommande->demande_cotation_id);
            if (! $bonCommande->demande_achat_id && $liens['demande_achat_id']) {
                $maj['demande_achat_id'] = $liens['demande_achat_id'];
            }
            if (! $bonCommande->demande_approvisionnement_id && $liens['demande_approvisionnement_id']) {
                $maj['demande_approvisionnement_id'] = $liens['demande_approvisionnement_id'];
            }
            if (! $bonCommande->projet_id && $liens['projet_id']) {
                $maj['projet_id'] = $liens['projet_id'];
            }
        }

        if (! filled($bonCommande->conditions_paiement)) {
            $conditions = $this->composerConditionsPaiement($bonCommande->mode_reglement, $bonCommande->delai_reglement);
            if ($conditions) {
                $maj['conditions_paiement'] = $conditions;
            }
        }

        if ($maj !== []) {
            $bonCommande->update($maj);
            $bonCommande->refresh();
        }
    }

    /**
     * Reprend le mode et le délai de la fiche fournisseur quand le bon ne les porte pas.
     */
    protected function completerReglementDepuisFournisseur(BonCommande $bonCommande): void
    {
        $bonCommande->loadMissing('fournisseur');
        $fournisseur = $bonCommande->fournisseur;
        if (! $fournisseur) {
            return;
        }

        $maj = [];
        if (! filled($bonCommande->mode_reglement) && filled($fournisseur->mode_paiement)) {
            $maj['mode_reglement'] = $fournisseur->mode_paiement;
        }
        if (($bonCommande->delai_reglement === null || $bonCommande->delai_reglement === '') && filled($fournisseur->delai_paiement)) {
            $delai = $this->normalizeDelaiPourSelect($fournisseur->delai_paiement);
            if ($delai !== null) {
                $maj['delai_reglement'] = $delai;
            }
        }

        if ($maj !== []) {
            $bonCommande->update($maj);
            $bonCommande->refresh();
        }
    }

    /**
     * Récupérer la demande d'achat liée à une demande de cotation
     */
    public function getDemandeAchatFromCotation(Request $request, $demandeCotationId)
    {
        $demandeCotation = DemandeCotation::with([
            'demandeAchat.demandeApprovisionnement.projet',
            'demandeAchat.projet',
            'lignes.article.uniteMesure',
            'fournisseurs.fournisseur',
        ])->eligiblePourBonCommande()->find($demandeCotationId);

        $response = ['success' => false];

        if (! $demandeCotation) {
            $response['message'] = 'Demande de cotation introuvable ou non éligible pour un bon de commande (statut validée / terminée, ou fournisseur retenu avec réponse enregistrée).';

            return response()->json($response);
        }

        $response['success'] = true;
        $response['demande_cotation_reference'] = $demandeCotation->reference;
        $response['objet_demande'] = \App\Support\ObjetDemande::depuisDc($demandeCotation);

        if ($demandeCotation->demandeAchat) {
            $da = $demandeCotation->demandeAchat;
            $response['demande_achat_id'] = $da->id;
            $response['demande_achat_reference'] = $da->reference;

            if ($da->demandeApprovisionnement) {
                $response['demande_approvisionnement_id'] = $da->demandeApprovisionnement->id;
                $response['demande_approvisionnement_reference'] = $da->demandeApprovisionnement->reference;
            }

            $projet = $da->projet ?? $da->demandeApprovisionnement?->projet;
            if ($projet) {
                $response['projet_id'] = $projet->id;
                $response['projet_nom'] = $projet->nom_projet;
                $response['lieu_livraison'] = $this->formatLieuLivraisonDepuisProjet($projet);
            } elseif (filled($da->projet_autre)) {
                $response['projet_id'] = null;
                $response['projet_autre'] = $da->projet_autre;
                $response['projet_nom'] = ImputationProjet::libelleAffiche(null, $da->projet_autre);
            }
        } else {
            $response['message'] = 'Aucune demande d\'achat liée à cette cotation';
        }

        $portee = (string) $request->query('portee', '');
        if ($demandeCotation->estMixte() && ! in_array($portee, ['articles', 'prestations'], true)) {
            $portee = '';
        }
        if (! $demandeCotation->estMixte()) {
            $portee = 'complet';
        }

        $fournisseurRetenu = $this->resolveFournisseurPourBonCommande($demandeCotation, $portee !== '' ? $portee : null);

        if ($fournisseurRetenu && $fournisseurRetenu->fournisseur) {
            $frs = $fournisseurRetenu->fournisseur;
            $response['fournisseur_id'] = $fournisseurRetenu->fournisseur_id;
            $response['fournisseur'] = [
                'id' => $frs->id,
                'nom' => $frs->nom_raison_sociale,
                'prenoms' => $frs->prenoms,
                'mode_paiement' => $frs->mode_paiement,
                'delai_paiement' => $frs->delai_paiement,
                'delai_reglement' => $this->normalizeDelaiPourSelect($frs->delai_paiement),
            ];
        }

        $response['portee_lignes'] = $portee !== '' ? $portee : 'complet';
        $response['lignes_articles'] = $demandeCotation->lignes
            ->filter(function ($ligne) use ($portee) {
                $estArticle = $ligne->article_id !== null;
                if ($portee === 'articles') {
                    return $estArticle;
                }
                if ($portee === 'prestations') {
                    return ! $estArticle && trim((string) $ligne->designation) !== '';
                }

                return true;
            })
            ->map(function ($ligne) {
                $article = $ligne->article;
                $pu = ($article && $article->prix_unitaire !== null) ? (float) $article->prix_unitaire : 0.0;

                return [
                    'article_id' => $ligne->article_id,
                    'designation' => $ligne->designation ?? ($article?->nom ?? ''),
                    'quantite' => (float) $ligne->quantite,
                    'prix_unitaire' => $pu,
                    'remise' => 0,
                    'commentaire' => trim((string) ($ligne->specifications ?: '')),
                    'unite' => $ligne->unite_mesure ?: ($article?->uniteMesure?->ref ?? null),
                ];
            })->values()->all();

        return response()->json($response);
    }

    /**
     * Localisation textuelle du projet (secteur, quartier, commune, ville, pays).
     */
    protected function formatLieuLivraisonDepuisProjet(Projet $projet): ?string
    {
        $projet->loadMissing([
            'pays',
            'ville',
            'commune',
            'quartier',
            'secteurLocalisation',
        ]);

        $parts = array_filter([
            $projet->secteurLocalisation?->nom,
            $projet->quartier?->nom,
            $projet->commune?->nom,
            $projet->ville?->nom,
            $projet->pays?->nom,
        ]);

        return $parts !== [] ? implode(', ', $parts) : null;
    }

    /**
     * Taux de TVA du régime d'imposition du fournisseur (18 pour RNI et RSI, 0 sinon).
     *
     * @param  \Illuminate\Support\Collection<int, ClientFournisseur|null>  $fournisseurs
     * @return array<string, float>
     */
    protected function tauxTvaParFournisseur($fournisseurs): array
    {
        $regimes = RegimeImposition::query()->get();
        $parNom = $regimes->keyBy(fn (RegimeImposition $r) => mb_strtolower(trim((string) $r->nom)));
        $parRef = $regimes->keyBy(fn (RegimeImposition $r) => mb_strtolower(trim((string) $r->ref)));

        $map = [];
        foreach ($fournisseurs as $fournisseur) {
            if (! $fournisseur) {
                continue;
            }
            $cle = mb_strtolower(trim((string) $fournisseur->regime_imposition));
            $regime = $cle !== '' ? ($parNom->get($cle) ?: $parRef->get($cle)) : null;
            $taux = 0.0;
            if ($regime) {
                $taux = (float) preg_replace('/[^0-9.]/', '', (string) $regime->tva);
            }
            $map[(string) $fournisseur->id] = $taux;
        }

        return $map;
    }

    /**
     * Aligne la valeur fiche fournisseur sur les options du select (0, 15, 30…).
     */
    protected function normalizeDelaiPourSelect(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $v = trim((string) $value);
        if (preg_match('/^(\d+)/', $v, $m)) {
            $days = (int) $m[1];
            if (in_array($days, [0, 15, 30, 45, 60, 90], true)) {
                return (string) $days;
            }
        }
        if (stripos($v, 'comptant') !== false) {
            return '0';
        }

        return null;
    }

    /**
     * Fournisseur marqué « retenu », sinon meilleure offre parmi les fournisseurs ayant répondu (cas « terminer » sans clic explicite).
     */
    protected function resolveFournisseurPourBonCommande(DemandeCotation $demandeCotation, ?string $portee = null): ?FournisseurDemandeCotation
    {
        if ($portee === 'articles' || $portee === 'prestations') {
            return $demandeCotation->fournisseurRetenuPour($portee);
        }

        $lignes = $demandeCotation->fournisseurs;

        $explicit = $lignes->first(fn (FournisseurDemandeCotation $f) => (bool) $f->retenu);
        if ($explicit) {
            return $explicit;
        }

        $repondu = $lignes->where('repondu', true);
        if ($repondu->isEmpty()) {
            return null;
        }

        return $repondu->sortBy(function (FournisseurDemandeCotation $f) {
            $m = $f->montant_total;

            return $m === null ? PHP_FLOAT_MAX : (float) $m;
        })->first();
    }

    protected function porteeDemandee(Request $request): string
    {
        $portee = (string) $request->input('portee_lignes', 'complet');

        return in_array($portee, ['articles', 'prestations', 'complet'], true) ? $portee : 'complet';
    }

    /**
     * @param  list<array{article_id:?int,designation:?string,quantite:int,prix_unitaire:float,remise:float,commentaire:?string}>  $lignes
     * @return list<array{article_id:?int,designation:?string,quantite:int,prix_unitaire:float,remise:float,commentaire:?string}>
     */
    protected function filtrerLignesSelonPortee(array $lignes, string $portee): array
    {
        if ($portee === 'articles') {
            return array_values(array_filter($lignes, fn (array $ligne) => $ligne['article_id'] !== null));
        }
        if ($portee === 'prestations') {
            return array_values(array_filter($lignes, fn (array $ligne) => $ligne['article_id'] === null));
        }

        return $lignes;
    }

    protected function bonExistePourPortee(int $demandeCotationId, string $portee, ?int $saufId = null): bool
    {
        return BonCommande::query()
            ->where('demande_cotation_id', $demandeCotationId)
            ->where('statut', '!=', 'annulée')
            ->when($saufId, fn ($q) => $q->where('id', '!=', $saufId))
            ->where(function ($q) use ($portee) {
                if ($portee === 'complet') {
                    $q->whereNull('portee_lignes')->orWhere('portee_lignes', '')->orWhere('portee_lignes', 'complet');
                } else {
                    $q->where('portee_lignes', $portee);
                }
            })
            ->exists();
    }

    /**
     * Exporter un bon de commande en PDF
     */
    public function exportPDF($id)
    {
        $bonCommande = BonCommande::with([
            'fournisseur',
            'user',
            'approuveParRaf',
            'valideParDg',
            'lignes.article.uniteMesure',
            'demandeApprovisionnement.projet',
            'demandeAchat.projet',
            'demandeCotation',
            'projet.chefProjet',
            'projet.contrats',
        ])->findOrFail($id);

        $buId = PdfBranding::resolveBuIdForBonCommande($bonCommande);
        $pdfBranding = PdfBranding::forBu($buId);
        $configGlobal = $pdfBranding['config'];
        $bc = $this->buildBonCommandePdfData($bonCommande, $pdfBranding);

        $pdf = PDF::loadView('bon_commandes.bon_commande_pdf', compact(
            'bonCommande',
            'configGlobal',
            'pdfBranding',
            'bc'
        ))
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans');

        return $pdf->stream('Bon_Commande_' . $bc['numero_po'] . '.pdf');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildBonCommandePdfData(BonCommande $bonCommande, array $pdfBranding): array
    {
        $lignes = [];
        $totalHtBrut = 0.0;
        $totalRemise = 0.0;
        $totalHtNet = 0.0;
        $index = 1;

        foreach ($bonCommande->lignes as $ligne) {
            $montantBrut = (float) $ligne->quantite * (float) $ligne->prix_unitaire;
            $montantRemise = $montantBrut * (float) ($ligne->remise ?? 0) / 100;
            $montantHt = $montantBrut - $montantRemise;

            $lignes[] = [
                'numero_ligne' => str_pad((string) $index++, 3, '0', STR_PAD_LEFT),
                'ref_article' => $ligne->article?->reference ?? ($ligne->isPrestation() ? 'Prest.' : '—'),
                'designation' => $ligne->libelle_ligne,
                'unite' => $ligne->article?->uniteMesure?->ref
                    ?? $ligne->article?->uniteMesure?->nom
                    ?? ($ligne->isPrestation() ? 'Forfait' : '—'),
                'quantite' => (float) $ligne->quantite,
                'prix_unitaire' => (float) $ligne->prix_unitaire,
                'remise' => (float) ($ligne->remise ?? 0),
                'montant_ht' => $montantHt,
            ];

            $totalHtBrut += $montantBrut;
            $totalRemise += $montantRemise;
            $totalHtNet += $montantHt;
        }

        if ($totalHtNet <= 0) {
            $totalHtNet = (float) ($bonCommande->montant_total ?? 0);
            $totalHtBrut = $totalHtNet;
        }

        $tauxTva = (float) ($this->tauxTvaParFournisseur(collect([$bonCommande->fournisseur])->filter())[(string) $bonCommande->fournisseur_id] ?? 0);
        $projet = $bonCommande->projet;

        $tva = $totalHtNet * $tauxTva / 100;
        $totalTtc = $totalHtNet + $tva;

        $ref = strtoupper((string) ($bonCommande->reference ?? ''));
        $numeroPo = str_starts_with($ref, 'PO')
            ? $bonCommande->reference
            : 'PO' . str_pad((string) $bonCommande->id, 7, '0', STR_PAD_LEFT);

        $fournisseur = $bonCommande->fournisseur;
        $company = $pdfBranding['company'] ?? [];
        $adresseSia = trim(collect([
            $company['localisation'] ?? null,
            $company['adresse_postale'] ?? null,
        ])->filter()->implode(' - '));

        $docExterne = $bonCommande->demandeCotation?->reference
            ?? $bonCommande->notes
            ?? '';

        $conditionsPaiement = $bonCommande->mode_reglement
            ?: ($bonCommande->conditions_paiement
            ?: ($fournisseur?->mode_paiement ?? '—'));

        if (filled($bonCommande->delai_reglement)) {
            $conditionsPaiement = trim($conditionsPaiement . ' — ' . $bonCommande->delai_reglement);
        }

        $monnaie = Monnaie::query()->whereIn('sigle', ['XOF', 'FCFA'])->first()
            ?? Monnaie::query()->first();
        $devise = $monnaie?->sigle ?? '—';
        $deviseLibelle = $monnaie?->nom ?? '';

        $contratRef = $projet?->contrats?->first()?->ref_contrat
            ?? $projet?->ref_projet
            ?? '';

        $responsableContrat = $bonCommande->user?->nom_complet
            ?: trim(($projet?->chefProjet?->prenom ?? '') . ' ' . ($projet?->chefProjet?->nom ?? ''))
            ?: '—';

        $horairesOuverture = filled($pdfBranding['config']?->horaires_ouverture)
            ? $pdfBranding['config']->horaires_ouverture
            : (filled($company['horaires_ouverture'] ?? null)
                ? $company['horaires_ouverture']
                : '8 :00 – 17 :00, tous les jours du lundi au vendredi');

        return [
            'numero_po' => $numeroPo,
            'date_document' => $bonCommande->date_commande?->format('d/m/Y') ?? now()->format('d/m/Y'),
            'nom_projet' => ImputationProjet::libelleAffiche(
                $bonCommande->projet_id,
                $bonCommande->projet_autre,
                $projet?->nom_projet
            ),
            'doc_externe' => $docExterne,
            'conditions_paiement' => $conditionsPaiement,
            'devise' => $devise,
            'devise_libelle' => $deviseLibelle,
            'contrat_ref' => $contratRef,
            'responsable_contrat' => $responsableContrat,
            'lieu_livraison' => $bonCommande->lieu_livraison ?? '—',
            'adresse_sia' => $adresseSia ?: '—',
            'horaires_ouverture' => $horairesOuverture,
            'nom_entreprise' => $pdfBranding['nom_entreprise'],
            'email_entreprise' => $company['email'] ?? '',
            'company' => $company,
            'fournisseur_nom' => $fournisseur?->nom_raison_sociale ?? '—',
            'fournisseur_adresse' => trim(($fournisseur?->adresse_localisation ?? '')
                . ($fournisseur?->boite_postale ? "\n" . $fournisseur->boite_postale : '')),
            'fournisseur_tel' => $fournisseur?->telephone ?? '',
            'fournisseur_email' => $fournisseur?->email ?? '',
            'lignes' => $lignes,
            'total_ht_brut' => $totalHtBrut,
            'total_remise' => $totalRemise,
            'total_ht_net' => $totalHtNet,
            'taux_tva' => $tauxTva,
            'tva' => $tva,
            'total_ttc' => $totalTtc,
            'montant_lettres' => trim($this->montantEnLettres($totalTtc)
                . ($deviseLibelle !== '' ? ' ' . $deviseLibelle : '')
                . ' TTC'),
            'date_visa_raf' => $bonCommande->approuvee_raf_at?->format('d/m/Y') ?? '',
            'date_visa_dg' => $bonCommande->validee_dg_at?->format('d/m/Y') ?? '',
            'visa_financier' => $this->nomPrenomUtilisateur($bonCommande->approuveParRaf),
            'visa_dg' => $this->nomPrenomUtilisateur($bonCommande->valideParDg),
        ];
    }

    private function nomPrenomUtilisateur(?\App\Models\User $user): string
    {
        if (! $user) {
            return '';
        }

        $nom = trim(($user->prenom ?? '').' '.($user->nom ?? ''));

        return $nom !== '' ? $nom : trim((string) ($user->name ?? ''));
    }

    private function montantEnLettres(float $montant): string
    {
        $n = (int) round($montant);
        if ($n === 0) {
            return 'Zéro';
        }

        $ones = ['', 'Un', 'Deux', 'Trois', 'Quatre', 'Cinq', 'Six', 'Sept', 'Huit', 'Neuf'];
        $tens = ['', 'Dix', 'Vingt', 'Trente', 'Quarante', 'Cinquante', 'Soixante', 'Soixante-dix', 'Quatre-vingt', 'Quatre-vingt-dix'];

        $convert = function (int $number) use (&$convert, $ones, $tens): string {
            if ($number === 0) {
                return '';
            }
            if ($number >= 1000000) {
                $m = intdiv($number, 1000000);
                $rest = $number % 1000000;
                $word = ($m === 1 ? 'Un Million' : $convert($m) . ' Millions');

                return trim($word . ($rest ? ' ' . $convert($rest) : ''));
            }
            if ($number >= 1000) {
                $t = intdiv($number, 1000);
                $rest = $number % 1000;
                $word = ($t === 1 ? 'Mille' : $convert($t) . ' Mille');

                return trim($word . ($rest ? ' ' . $convert($rest) : ''));
            }
            if ($number >= 100) {
                $h = intdiv($number, 100);
                $rest = $number % 100;
                $word = ($h === 1 ? 'Cent' : $ones[$h] . ' Cent');

                return trim($word . ($rest ? ' ' . $convert($rest) : ''));
            }
            if ($number >= 20) {
                $ten = intdiv($number, 10);
                $one = $number % 10;

                return $one > 0 ? $tens[$ten] . '-' . $ones[$one] : $tens[$ten];
            }
            if ($number >= 10) {
                return match ($number) {
                    10 => 'Dix', 11 => 'Onze', 12 => 'Douze', 13 => 'Treize',
                    14 => 'Quatorze', 15 => 'Quinze', 16 => 'Seize',
                    default => 'Dix-' . $ones[$number - 10],
                };
            }

            return $ones[$number];
        };

        return $convert($n);
    }
}
<?php
// CaisseController.php
namespace App\Http\Controllers;

use App\Models\Artisan;
use App\Models\BrouillardCaisse;
use App\Models\ClientFournisseur;
use App\Models\DemandeDepense;
use App\Models\ApprovisionnementCaisse;
use App\Models\BU;
use App\Models\Banque;
use App\Models\User;
use App\Http\Controllers\Concerns\ExportsListPdf;
use App\Http\Controllers\PrestationController;
use App\Support\DemandeDepenseFormData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;


class CaisseController extends Controller
{
    use ExportsListPdf;

    public function showBrouillardCaisse()
    {
   // Récupérer l'ID du bus depuis la session
   $id_bu = session('selected_bu');

   // Vérifier si l'ID du bus est présent dans la session
   if (!$id_bu) {
       return redirect()->route('select.bu')->withErrors(['error' => 'Veuillez sélectionner un bus avant d\'accéder à cette page.']);
   }
        $bus = BU::find($id_bu);
        $brouillardCaisse = BrouillardCaisse::where('bus_id', $id_bu)
            ->orderByRaw(BrouillardCaisse::sqlDateEffective().' desc')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();
        
        // Calculs pour le tableau de bord
        $now = now();
        $debutMois = $now->copy()->startOfMonth();
        
        // Solde début de mois (dernier solde_cumule avant le début du mois, selon date d'opération)
        $dateDebutMois = $debutMois->format('Y-m-d');
        $ligneAvantMois = BrouillardCaisse::where('bus_id', $id_bu)
            ->whereRaw(BrouillardCaisse::sqlDateEffective().' < ?', [$dateDebutMois])
            ->orderByRaw(BrouillardCaisse::sqlDateEffective().' asc')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->last();
        $soldeDebutMois = $ligneAvantMois ? (float) $ligneAvantMois->solde_cumule : 0;

        $ligneReferenceDebutMois = $ligneAvantMois;
            
        $finMois = $now->copy()->endOfMonth()->format('Y-m-d');

        // Montant total des sorties du mois en cours (date d'opération)
        $totalSortiesMois = BrouillardCaisse::where('bus_id', $id_bu)
            ->where('type', 'Sortie')
            ->whereRaw(BrouillardCaisse::sqlDateEffective().' >= ?', [$dateDebutMois])
            ->whereRaw(BrouillardCaisse::sqlDateEffective().' <= ?', [$finMois])
            ->sum('montant');
            
        // Montant total des approvisionnements du mois en cours
        $totalApproMois = BrouillardCaisse::where('bus_id', $id_bu)
            ->where('type', 'Entrée')
            ->whereRaw(BrouillardCaisse::sqlDateEffective().' >= ?', [$dateDebutMois])
            ->whereRaw(BrouillardCaisse::sqlDateEffective().' <= ?', [$finMois])
            ->sum('montant');
            
        // Solde actuel
        $soldeActuel = (float)$bus->soldecaisse;

        $brouillardChrono = BrouillardCaisse::where('bus_id', $id_bu)
            ->orderByRaw(BrouillardCaisse::sqlDateEffective().' asc')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $sortiesMoisListe = BrouillardCaisse::where('bus_id', $id_bu)
            ->where('type', 'Sortie')
            ->whereRaw(BrouillardCaisse::sqlDateEffective().' >= ?', [$dateDebutMois])
            ->whereRaw(BrouillardCaisse::sqlDateEffective().' <= ?', [$finMois])
            ->orderByRaw(BrouillardCaisse::sqlDateEffective().' asc')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $entreesMoisListe = BrouillardCaisse::where('bus_id', $id_bu)
            ->where('type', 'Entrée')
            ->whereRaw(BrouillardCaisse::sqlDateEffective().' >= ?', [$dateDebutMois])
            ->whereRaw(BrouillardCaisse::sqlDateEffective().' <= ?', [$finMois])
            ->orderByRaw(BrouillardCaisse::sqlDateEffective().' asc')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $mouvementsMoisChrono = BrouillardCaisse::where('bus_id', $id_bu)
            ->whereRaw(BrouillardCaisse::sqlDateEffective().' >= ?', [$dateDebutMois])
            ->whereRaw(BrouillardCaisse::sqlDateEffective().' <= ?', [$finMois])
            ->orderByRaw(BrouillardCaisse::sqlDateEffective().' asc')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
        
        $formData = DemandeDepenseFormData::forView();
        
        return view('caisse.brouillard', array_merge(compact(
            'bus',
            'brouillardCaisse',
            'soldeDebutMois',
            'totalSortiesMois',
            'totalApproMois',
            'soldeActuel',
            'debutMois',
            'ligneReferenceDebutMois',
            'brouillardChrono',
            'sortiesMoisListe',
            'entreesMoisListe',
            'mouvementsMoisChrono'
        ), $formData));
    }

    /**
     * Supprime une ligne du brouillard (saisie erronée) et recalcule soldes cumulés + solde BU.
     */
    public function destroyBrouillard(BrouillardCaisse $brouillard)
    {
        $rolesAutorises = ['admin', 'dg', 'caissier', 'chef_projet', 'conducteur_travaux', 'controleur_caisse'];
        if (! in_array(Auth::user()->role, $rolesAutorises, true)) {
            abort(403);
        }

        $id_bu = session('selected_bu');
        if (! $id_bu || (int) $brouillard->bus_id !== (int) $id_bu) {
            return redirect()->route('caisse.brouillard')
                ->with('error', 'Cette transaction ne correspond pas à la BU sélectionnée.');
        }

        DB::transaction(function () use ($brouillard) {
            $busId = (int) $brouillard->bus_id;
            $brouillard->delete();
            BrouillardCaisse::synchroniserSoldesPourBus($busId);
        });

        return redirect()->route('caisse.brouillard')
            ->with('success', 'Transaction supprimée. Les soldes du brouillard et de la caisse ont été mis à jour.');
    }

    /**
     * Met à jour une ligne du brouillard et recalcule les soldes cumulés + solde BU.
     */
    public function updateBrouillard(Request $request, BrouillardCaisse $brouillard)
    {
        $rolesAutorises = ['admin', 'dg', 'caissier', 'chef_projet', 'conducteur_travaux', 'controleur_caisse'];
        if (! in_array(Auth::user()->role, $rolesAutorises, true)) {
            abort(403);
        }

        $id_bu = session('selected_bu');
        if (! $id_bu || (int) $brouillard->bus_id !== (int) $id_bu) {
            return redirect()->route('caisse.brouillard')
                ->with('error', 'Cette transaction ne correspond pas à la BU sélectionnée.');
        }

        $request->validate([
            'type' => 'required|in:Entrée,Sortie',
            'montant' => 'required|numeric|min:0.01',
            'motif' => 'required|string',
        ]);

        DB::transaction(function () use ($request, $brouillard) {
            $brouillard->update([
                'type' => $request->type,
                'montant' => $request->montant,
                'motif' => $request->motif,
            ]);
            BrouillardCaisse::synchroniserSoldesPourBus((int) $brouillard->bus_id);
        });

        return redirect()->route('caisse.brouillard')
            ->with('success', 'Transaction modifiée. Les soldes du brouillard et de la caisse ont été recalculés.');
    }

    /**
     * Ramène le solde caisse à zéro via une écriture d'ajustement (historique conservé).
     */
    public function remiseAZeroSoldeCaisse()
    {
        $rolesAutorises = ['admin', 'dg', 'caissier', 'chef_projet', 'conducteur_travaux', 'controleur_caisse'];
        if (! in_array(Auth::user()->role, $rolesAutorises, true)) {
            abort(403);
        }

        $id_bu = session('selected_bu');
        if (! $id_bu) {
            return redirect()->route('select.bu')
                ->withErrors(['error' => 'Veuillez sélectionner un bus avant d\'accéder à cette page.']);
        }

        $bus = BU::find($id_bu);
        if (! $bus) {
            return redirect()->route('caisse.brouillard')->with('error', 'BU introuvable.');
        }

        BrouillardCaisse::synchroniserSoldesPourBus((int) $id_bu);
        $bus->refresh();
        $solde = (float) $bus->soldecaisse;

        if (abs($solde) < 0.00001) {
            return redirect()->route('caisse.brouillard')
                ->with('success', 'Le solde caisse est déjà à zéro.');
        }

        DB::transaction(function () use ($id_bu, $solde) {
            if ($solde > 0) {
                BrouillardCaisse::create([
                    'bus_id' => $id_bu,
                    'type' => 'Sortie',
                    'montant' => $solde,
                    'motif' => 'Ajustement — remise à zéro manuelle du solde caisse',
                    'solde_cumule' => 0,
                ]);
            } else {
                BrouillardCaisse::create([
                    'bus_id' => $id_bu,
                    'type' => 'Entrée',
                    'montant' => abs($solde),
                    'motif' => 'Ajustement — remise à zéro manuelle du solde caisse',
                    'solde_cumule' => 0,
                ]);
            }
            BrouillardCaisse::synchroniserSoldesPourBus((int) $id_bu);
        });

        return redirect()->route('caisse.brouillard')
            ->with('success', 'Une écriture d\'ajustement a été enregistrée. Le solde caisse est maintenant à zéro.');
    }

    public function saisirDepense(Request $request)
    {
        $id_bu = session('selected_bu');

        // Vérifier si l'ID du bus est présent dans la session
        if (!$id_bu) {
            return redirect()->route('select.bu')->withErrors(['error' => 'Veuillez sélectionner un bus avant d\'accéder à cette page.']);
        }

        $request->validate([
            'motif' => 'required|string|max:500',
            'montant' => 'required|numeric|min:0.01',
            'date_operation' => 'required|date',
            'description' => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($request, $id_bu) {
            $motif = $request->motif;
            if ($request->filled('description')) {
                $motif .= ' — '.$request->description;
            }

            BrouillardCaisse::create([
                'bus_id' => $id_bu,
                'type' => 'Sortie',
                'montant' => $request->montant,
                'motif' => $motif,
                'date_operation' => $request->date_operation,
                'solde_cumule' => 0,
            ]);
            BrouillardCaisse::synchroniserSoldesPourBus((int) $id_bu);
        });

        return redirect()->back()->with('success', 'Depense effectué avec succès.');
    }

    public function approvisionnerCaisse(Request $request)
    {
        // Valider les données du formulaire
        $request->validate([
            'bu_id' => 'required|exists:bus,id',
            'montant' => 'required|numeric|min:0',
            'motif' => 'required|string',
            'mode_paiement' => 'required|in:cheque,espece',
            'date_appro' => 'required|date',
        ]);
        
        // Validation spécifique selon le mode de paiement
        if ($request->mode_paiement == 'cheque') {
            $request->validate([
                'banque_id' => [
                    'required',
                    Rule::exists('banques', 'id')->where(fn ($query) => $query->where('bu_id', $request->bu_id)),
                ],
                'reference_cheque' => 'required|string',
            ]);
        } else { // espece
            $request->validate([
                'origine_fonds' => 'required|string',
            ]);
        }

        // Préparer les données pour l'enregistrement
        $motifComplet = $request->motif;

        // Ajouter les détails du mode de paiement au motif
        if ($request->mode_paiement == 'cheque') {
            $banque = Banque::find($request->banque_id);
            $motifComplet .= ' (Chèque n°' . $request->reference_cheque . ' - ' . $banque->nom . ')';
        } else {
            $motifComplet .= ' (Espèce - Origine: ' . $request->origine_fonds . ')';
        }

        $dateOperation = Carbon::parse($request->date_appro)->format('Y-m-d');

        DB::transaction(function () use ($request, $motifComplet, $dateOperation) {
            BrouillardCaisse::create([
                'bus_id' => $request->bu_id,
                'type' => 'Entrée',
                'montant' => $request->montant,
                'motif' => $motifComplet,
                'date_operation' => $dateOperation,
                'solde_cumule' => 0,
            ]);

            ApprovisionnementCaisse::create([
                'bus_id' => $request->bu_id,
                'montant' => $request->montant,
                'motif' => $request->motif,
                'mode_paiement' => $request->mode_paiement,
                'date_appro' => $dateOperation,
                'banque_id' => $request->mode_paiement == 'cheque' ? $request->banque_id : null,
                'reference_cheque' => $request->mode_paiement == 'cheque' ? $request->reference_cheque : null,
                'origine_fonds' => $request->mode_paiement == 'espece' ? $request->origine_fonds : null,
            ]);

            BrouillardCaisse::synchroniserSoldesPourBus((int) $request->bu_id);
        });

        return redirect()->route('caisse.approvisionnement')
            ->with('success', 'Approvisionnement effectué avec succès.');
    }

    public function demandeDepense(Request $request)
    {
        $id_bu = session('selected_bu');

        if (!$id_bu) {
            return redirect()->route('select.bu')->withErrors(['error' => 'Veuillez sélectionner un bus avant d\'accéder à cette page.']);
        }

        $moisNoms = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
        ];
        $moisCourant = $moisNoms[(int) date('n')] ?? 'Janvier';
        $canEditMois = in_array(Auth::user()->role, ['admin', 'dg', 'raf', 'comptable'], true);

        $validated = $request->validate([
            'mois' => ['required', 'string', Rule::in(array_values($moisNoms))],
            'objet' => 'required|string|max:255',
            'type_beneficiaire' => 'required|in:employe,fournisseur,artisan',
            'beneficiaire_id' => 'required|integer',
            'projet_id' => 'required|string',
            'projet_autre' => 'nullable|string|max:255',
            'mode_paiement' => 'required|string|max:100',
            'moyen_reglement' => 'nullable|string|max:100',
            'banque_id' => 'nullable|exists:banques,id',
            'compte_julaya_id' => 'nullable|exists:comptes_julaya,id',
            'date_emission' => 'required|date',
            'responsable_hierarchique_id' => 'nullable|exists:users,id',
            'montant_total' => 'nullable|numeric|min:0',
            'lignes' => 'required|array|min:1',
            'lignes.*.description' => 'required|string|max:500',
            'lignes.*.unite' => 'nullable|string|max:50',
            'lignes.*.quantite' => 'required|numeric|min:0',
            'lignes.*.prix_unitaire' => 'required|numeric|min:0',
        ]);

        if (! $canEditMois && $validated['mois'] !== $moisCourant) {
            return redirect()->back()->withInput()->with('error', 'Seul le mois en cours est autorisé pour votre profil.');
        }

        $moyen = DemandeDepenseFormData::resolveMoyenReglement($validated['mode_paiement']);
        if ($moyen === 'BANQUE' && empty($validated['banque_id'])) {
            return redirect()->back()->withInput()->withErrors(['banque_id' => 'Veuillez sélectionner une banque.']);
        }
        if ($moyen === 'JULAYA' && empty($validated['compte_julaya_id'])) {
            return redirect()->back()->withInput()->withErrors(['compte_julaya_id' => 'Veuillez sélectionner un compte Julaya.']);
        }

        [$beneficiaireLibelle, $beneficiaireDetails] = $this->resolveBeneficiaireDetails(
            $validated['type_beneficiaire'],
            (int) $validated['beneficiaire_id']
        );

        if (! $beneficiaireLibelle) {
            return redirect()->back()->withInput()->withErrors(['beneficiaire_id' => 'Bénéficiaire introuvable.']);
        }

        $lignesData = [];
        $montantTotal = 0;
        $numero = 0;
        foreach ($validated['lignes'] as $ligne) {
            $numero++;
            $qte = (float) $ligne['quantite'];
            $pu = (float) $ligne['prix_unitaire'];
            $montantHt = round($qte * $pu, 2);
            $montantTotal += $montantHt;
            $lignesData[] = [
                'numero_ligne' => $numero,
                'description' => $ligne['description'],
                'unite' => $ligne['unite'] ?? null,
                'quantite' => $qte,
                'prix_unitaire_ht' => $pu,
                'montant_ht' => $montantHt,
            ];
        }

        if ($montantTotal <= 0) {
            return redirect()->back()->withInput()->withErrors(['lignes' => 'Le montant total doit être supérieur à 0.']);
        }

        $imputationProjet = $this->resoudreImputationProjet($request);
        $responsableId = $this->responsableHierarchiqueDuDemandeur();
        if (! $responsableId) {
            return redirect()->back()->withInput()->withErrors([
                'responsable_hierarchique_id' => 'Aucun responsable hiérarchique n\'est indiqué sur votre fiche employé.',
            ]);
        }

        DB::transaction(function () use (
            $id_bu, $validated, $moyen, $beneficiaireLibelle, $beneficiaireDetails,
            $lignesData, $montantTotal, $responsableId, $imputationProjet
        ) {
            $demande = DemandeDepense::create([
                'bus_id' => $id_bu,
                'user_id' => Auth::id(),
                'montant' => $montantTotal,
                'motif' => $validated['objet'],
                'mois' => $validated['mois'],
                'objet' => $validated['objet'],
                'type_beneficiaire' => $validated['type_beneficiaire'],
                'beneficiaire_id' => $validated['beneficiaire_id'],
                'beneficiaire_libelle' => $beneficiaireLibelle,
                'beneficiaire_details' => $beneficiaireDetails,
                'projet_id' => $imputationProjet[0],
                'projet_autre' => $imputationProjet[1],
                'mode_paiement' => $validated['mode_paiement'],
                'moyen_reglement' => $moyen ?: ($validated['moyen_reglement'] ?? null),
                'banque_id' => $moyen === 'BANQUE' ? ($validated['banque_id'] ?? null) : null,
                'compte_julaya_id' => $moyen === 'JULAYA' ? ($validated['compte_julaya_id'] ?? null) : null,
                'date_emission' => $validated['date_emission'],
                'responsable_hierarchique_id' => $responsableId,
                'statut' => 'en_attente_responsable',
                'statut_responsable' => 'en_attente',
                'statut_raf' => 'en_attente',
            ]);

            foreach ($lignesData as $ligne) {
                $demande->lignes()->create($ligne);
            }
        });

        return redirect()->back()->with('success', 'Demande de dépense créée avec succès et envoyée à votre responsable hiérarchique.');
    }

    public function modifierDemandeDepense(Request $request, $demandeId)
    {
        $demande = DemandeDepense::findOrFail($demandeId);

        if ((int) $demande->user_id !== (int) Auth::id()) {
            return redirect()->back()->with('error', 'Seul l\'auteur de la demande peut la modifier.');
        }
        if ($demande->statut !== 'en_attente_responsable') {
            return redirect()->back()->with('error', 'Cette demande ne peut plus être modifiée : le responsable l\'a déjà approuvée.');
        }

        $moisNoms = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
        ];
        $moisCourant = $moisNoms[(int) date('n')] ?? 'Janvier';
        $canEditMois = in_array(Auth::user()->role, ['admin', 'dg', 'raf', 'comptable'], true);

        $validated = $request->validate([
            'mois' => ['required', 'string', Rule::in(array_values($moisNoms))],
            'objet' => 'required|string|max:255',
            'type_beneficiaire' => 'required|in:employe,fournisseur,artisan',
            'beneficiaire_id' => 'required|integer',
            'projet_id' => 'required|string',
            'projet_autre' => 'nullable|string|max:255',
            'mode_paiement' => 'required|string|max:100',
            'moyen_reglement' => 'nullable|string|max:100',
            'banque_id' => 'nullable|exists:banques,id',
            'compte_julaya_id' => 'nullable|exists:comptes_julaya,id',
            'date_emission' => 'required|date',
            'responsable_hierarchique_id' => 'nullable|exists:users,id',
            'montant_total' => 'nullable|numeric|min:0',
            'lignes' => 'required|array|min:1',
            'lignes.*.description' => 'required|string|max:500',
            'lignes.*.unite' => 'nullable|string|max:50',
            'lignes.*.quantite' => 'required|numeric|min:0',
            'lignes.*.prix_unitaire' => 'required|numeric|min:0',
        ]);

        if (! $canEditMois && $validated['mois'] !== $moisCourant && $validated['mois'] !== $demande->mois) {
            return redirect()->back()->withInput()->with('error', 'Seul le mois en cours est autorisé pour votre profil.');
        }

        $moyen = DemandeDepenseFormData::resolveMoyenReglement($validated['mode_paiement']);
        if ($moyen === 'BANQUE' && empty($validated['banque_id'])) {
            return redirect()->back()->withInput()->withErrors(['banque_id' => 'Veuillez sélectionner une banque.']);
        }
        if ($moyen === 'JULAYA' && empty($validated['compte_julaya_id'])) {
            return redirect()->back()->withInput()->withErrors(['compte_julaya_id' => 'Veuillez sélectionner un compte Julaya.']);
        }

        [$beneficiaireLibelle, $beneficiaireDetails] = $this->resolveBeneficiaireDetails(
            $validated['type_beneficiaire'],
            (int) $validated['beneficiaire_id']
        );
        if (! $beneficiaireLibelle) {
            return redirect()->back()->withInput()->withErrors(['beneficiaire_id' => 'Bénéficiaire introuvable.']);
        }

        $lignesData = [];
        $montantTotal = 0;
        $numero = 0;
        foreach ($validated['lignes'] as $ligne) {
            $numero++;
            $qte = (float) $ligne['quantite'];
            $pu = (float) $ligne['prix_unitaire'];
            $montantHt = round($qte * $pu, 2);
            $montantTotal += $montantHt;
            $lignesData[] = [
                'numero_ligne' => $numero,
                'description' => $ligne['description'],
                'unite' => $ligne['unite'] ?? null,
                'quantite' => $qte,
                'prix_unitaire_ht' => $pu,
                'montant_ht' => $montantHt,
            ];
        }
        if ($montantTotal <= 0) {
            return redirect()->back()->withInput()->withErrors(['lignes' => 'Le montant total doit être supérieur à 0.']);
        }

        $imputationProjet = $this->resoudreImputationProjet($request);
        $responsableId = $this->responsableHierarchiqueDuDemandeur();
        if (! $responsableId) {
            return redirect()->back()->withInput()->withErrors([
                'responsable_hierarchique_id' => 'Aucun responsable hiérarchique n\'est indiqué sur votre fiche employé.',
            ]);
        }

        DB::transaction(function () use (
            $demande, $validated, $moyen, $beneficiaireLibelle, $beneficiaireDetails,
            $lignesData, $montantTotal, $responsableId, $imputationProjet
        ) {
            $demande->update([
                'montant' => $montantTotal,
                'motif' => $validated['objet'],
                'mois' => $validated['mois'],
                'objet' => $validated['objet'],
                'type_beneficiaire' => $validated['type_beneficiaire'],
                'beneficiaire_id' => $validated['beneficiaire_id'],
                'beneficiaire_libelle' => $beneficiaireLibelle,
                'beneficiaire_details' => $beneficiaireDetails,
                'projet_id' => $imputationProjet[0],
                'projet_autre' => $imputationProjet[1],
                'mode_paiement' => $validated['mode_paiement'],
                'moyen_reglement' => $moyen ?: ($validated['moyen_reglement'] ?? null),
                'banque_id' => $moyen === 'BANQUE' ? ($validated['banque_id'] ?? null) : null,
                'compte_julaya_id' => $moyen === 'JULAYA' ? ($validated['compte_julaya_id'] ?? null) : null,
                'date_emission' => $validated['date_emission'],
                'responsable_hierarchique_id' => $responsableId,
            ]);
            $demande->lignes()->delete();
            foreach ($lignesData as $ligne) {
                $demande->lignes()->create($ligne);
            }
        });

        return redirect()->back()->with('success', 'Demande de dépense modifiée.');
    }

    private function responsableHierarchiqueDuDemandeur(): ?int
    {
        $id = Auth::user()?->responsable_hierarchique_id;

        return $id ? (int) $id : null;
    }

    private function resoudreImputationProjet(Request $request): array
    {
        $projetId = $request->input('projet_id');
        if ($projetId === 'autre') {
            $libelle = trim((string) $request->input('projet_autre'));
            if ($libelle === '') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'projet_autre' => 'Précisez la désignation, par exemple SIEGE SIA.',
                ]);
            }

            return [null, $libelle];
        }

        if ($projetId === null || $projetId === '') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'projet_id' => 'Le projet est obligatoire.',
            ]);
        }

        if (! \App\Models\Projet::whereKey($projetId)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'projet_id' => 'Projet introuvable.',
            ]);
        }

        return [(int) $projetId, null];
    }

    private function resolveBeneficiaireDetails(string $type, int $id): array
    {
        if ($type === 'employe') {
            $e = User::find($id);
            if (! $e) {
                return [null, null];
            }
            $libelle = trim(($e->prenom ?? '').' '.($e->nom ?? ''));
            $details = [
                'nom' => $e->nom,
                'prenom' => $e->prenom,
                'fonction' => $e->poste ?: $e->role,
                'tel' => $e->telephone,
            ];

            return [$libelle, $details];
        }

        if ($type === 'artisan') {
            $a = Artisan::with('corpMetier')->find($id);
            if (! $a) {
                return [null, null];
            }
            $libelle = trim(($a->prenoms ?? '').' '.($a->nom ?? ''));
            $details = [
                'nom' => $a->nom,
                'prenom' => $a->prenoms,
                'corps_metier' => $a->corpMetier?->nom,
                'tel' => $a->tel1 ?: $a->tel2,
            ];

            return [$libelle, $details];
        }

        $f = ClientFournisseur::find($id);
        if (! $f) {
            return [null, null];
        }
        $libelle = trim(($f->nom_raison_sociale ?? '').' '.($f->prenoms ?? ''));
        $details = [
            'nom' => $f->nom_raison_sociale,
            'prenom' => $f->prenoms,
            'tel' => $f->telephone,
        ];

        return [$libelle, $details];
    }

    // Approbation par le responsable hiérarchique
    public function approuverParResponsable(Request $request, $demandeId)
    {
        $demande = DemandeDepense::findOrFail($demandeId);

        $estResponsable = (int) $demande->responsable_hierarchique_id === (int) Auth::id();
        $estAdminOuDg = in_array(Auth::user()->role, ['admin', 'dg'], true);
        if (! $estResponsable && ! $estAdminOuDg) {
            return redirect()->back()->with('error', 'Vous n\'êtes pas autorisé à approuver cette demande (responsable hiérarchique ou administrateur).');
        }
        
        $request->validate([
            'action' => 'required|in:approuver,rejeter',
            'commentaire' => 'nullable|string'
        ]);
        
        if ($request->action === 'approuver') {
            // Trouver un RAF disponible (admin ou dg)
            $raf = User::whereIn('role', ['admin', 'dg'])->where('status', 'actif')->first();
            
            $demande->update([
                'statut_responsable' => 'approuve',
                'date_approbation_responsable' => now(),
                'commentaire_responsable' => $request->commentaire,
                'raf_id' => $raf ? $raf->id : null,
                'statut' => 'approuve_responsable'
            ]);
            
            return redirect()->back()->with('success', 'Demande approuvée et transmise au RAF.');
        } else {
            $demande->update([
                'statut_responsable' => 'rejete',
                'date_approbation_responsable' => now(),
                'commentaire_responsable' => $request->commentaire,
                'statut' => 'rejete'
            ]);
            
            return redirect()->back()->with('success', 'Demande rejetée.');
        }
    }
    
    // Approbation par le RAF
    public function approuverParRAF(Request $request, $demandeId)
    {
        $demande = DemandeDepense::findOrFail($demandeId);
        
        $role = strtolower((string) Auth::user()->role);
        $peutApprouverRaf = in_array($role, ['raf', 'admin', 'dg'], true)
            || Auth::user()->hasPermission('caisse.depense.approuver');
        if (! $peutApprouverRaf) {
            return redirect()->back()->with('error', 'Vous n\'avez pas les permissions nécessaires pour approuver cette demande.');
        }
        
        $request->validate([
            'action' => 'required|in:approuver,rejeter',
            'commentaire' => 'nullable|string'
        ]);
        
        if ($request->action === 'approuver') {
            $demande->update([
                'statut_raf' => 'approuve',
                'date_approbation_raf' => now(),
                'commentaire_raf' => $request->commentaire,
                'raf_id' => Auth::id(),
                'statut' => 'approuve_raf',
            ]);

            return redirect()->back()->with('success', 'Demande approuvée par le RAF et transmise au DG pour validation.');
        } else {
            $demande->update([
                'statut_raf' => 'rejete',
                'date_approbation_raf' => now(),
                'commentaire_raf' => $request->commentaire,
                'statut' => 'rejete'
            ]);
            
            return redirect()->back()->with('success', 'Demande rejetée par le RAF.');
        }
    }

    public function validerParDG(Request $request, $demandeId)
    {
        $demande = DemandeDepense::findOrFail($demandeId);

        $role = strtolower((string) Auth::user()->role);
        if (! in_array($role, ['admin', 'dg'], true)) {
            return redirect()->back()->with('error', 'Seul le DG ou un administrateur peut valider cette demande.');
        }

        if ($demande->statut !== 'approuve_raf') {
            return redirect()->back()->with('error', 'La demande doit d\'abord être approuvée par le RAF.');
        }

        $request->validate([
            'action' => 'required|in:approuver,rejeter',
            'commentaire' => 'nullable|string',
        ]);

        if ($request->action === 'approuver') {
            $demande->update([
                'statut_dg' => 'approuve',
                'valide_dg_par_id' => Auth::id(),
                'date_approbation_dg' => now(),
                'commentaire_dg' => $request->commentaire,
                'statut' => 'valide_dg',
            ]);

            return redirect()->back()->with('success', 'Demande validée par le DG. Elle peut maintenant être enregistrée en caisse.');
        }

        $demande->update([
            'statut_dg' => 'rejete',
            'valide_dg_par_id' => Auth::id(),
            'date_approbation_dg' => now(),
            'commentaire_dg' => $request->commentaire,
            'statut' => 'rejete',
        ]);

        return redirect()->back()->with('success', 'Demande rejetée par le DG.');
    }

    /**
     * Enregistrement caisse : sorties au brouillard + solde des BU concernées,
     * pour les demandes déjà validées par le DG. Réservé à l’admin, au caissier et au contrôleur de caisse.
     * (Les approbations responsable / RAF / DG ne touchent pas au solde.)
     */
    public function enregistrerDepensesEnCaisse(Request $request)
    {
        if (! in_array(Auth::user()->role, ['admin', 'caissier', 'controleur_caisse'], true)) {
            return redirect()->back()->with('error', 'Seuls l’administrateur, le caissier et le contrôleur de caisse peuvent enregistrer des dépenses au brouillard.');
        }

        $request->validate([
            'demande_ids' => 'required|array|min:1',
            'demande_ids.*' => 'integer|exists:demandes_de_depenses,id',
        ]);

        $ids = array_values(array_unique(array_map('intval', $request->demande_ids)));

        try {
            DB::transaction(function () use ($ids) {
                $busIds = [];

                foreach ($ids as $id) {
                    $demande = DemandeDepense::lockForUpdate()->find($id);

                    if (! $demande) {
                        throw new \RuntimeException('Demande #'.$id.' introuvable.');
                    }
                    if ($demande->statut !== 'valide_dg') {
                        throw new \RuntimeException(
                            'La demande #'.$id.' n’est pas validée par le DG ou a déjà été enregistrée en caisse.'
                        );
                    }

                    BrouillardCaisse::create([
                        'bus_id' => $demande->bus_id,
                        'type' => 'Sortie',
                        'montant' => $demande->montant,
                        'motif' => '[Demande dépense #'.$demande->id.'] '.$demande->motif,
                        'date_operation' => now()->toDateString(),
                        'solde_cumule' => 0,
                    ]);

                    $demande->update(['statut' => 'validée']);
                    $busIds[(int) $demande->bus_id] = true;
                }

                foreach (array_keys($busIds) as $busId) {
                    BrouillardCaisse::synchroniserSoldesPourBus((int) $busId);
                }
            });
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $n = count($ids);

        return redirect()->back()->with(
            'success',
            $n.' demande(s) enregistrée(s) en caisse : écritures au brouillard sur la BU de chaque demande et soldes mis à jour.'
        );
    }

    public function annulerDemandeDepense($demandeId)
    {
        // Vérifier les permissions basées sur le rôle
        $rolesAutorises = ['caissier', 'chef_projet', 'conducteur_travaux', 'admin', 'dg'];
        if (!in_array(Auth::user()->role, $rolesAutorises)) {
            return redirect()->back()->with('error', 'Vous n\'avez pas les permissions nécessaires pour annuler cette demande.');
        }

        $demande = DemandeDepense::find($demandeId);
        $demande->update(['statut' => 'annulée']);
               return redirect()->back()->with('success', 'Demande annulée avec  effectué avec succès.');
    }
    public function listerDemandesDepenses(Request $request)
    {
        $user = Auth::user();
        $demandesDepenses = collect();
        
        $with = ['bu', 'user', 'responsableHierarchique', 'raf', 'valideParDg', 'projet', 'banque', 'compteJulaya', 'lignes', 'bonCommandes'];

        // Si l'utilisateur est admin, dg, caissier ou contrôleur caisse, il voit toutes les demandes
        if (in_array(strtolower((string) $user->role), ['admin', 'dg', 'raf', 'caissier', 'controleur_caisse'], true)) {
            $demandesDepenses = DemandeDepense::with($with)->get();
        }
        // Si l'utilisateur est responsable hiérarchique, il voit ses demandes et celles à approuver
        elseif (in_array($user->role, ['chef_projet', 'conducteur_travaux'])) {
            $demandesDepenses = DemandeDepense::with($with)
                ->where(function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                          ->orWhere('responsable_hierarchique_id', $user->id);
                })->get();
        }
        // Utilisateur normal : seulement ses propres demandes
        else {
            $demandesDepenses = DemandeDepense::with($with)
                ->where('user_id', $user->id)->get();
        }

        // Corrige les DD générées depuis un décompte avec l’ancien calcul erroné (% × toutes lignes).
        app(PrestationController::class)->corrigerMontantsDemandesDepuisDecomptes($demandesDepenses);

        $onglet = $request->get('onglet', 'en_cours');
        if (! in_array($onglet, ['en_cours', 'termine', 'refuse'], true)) {
            $onglet = 'en_cours';
        }

        $filtreProjetId = $request->get('projet_id');
        $filtreModePaiement = is_string($request->get('mode_paiement')) ? trim($request->get('mode_paiement')) : '';
        $filtreMoyenReglement = is_string($request->get('moyen_reglement')) ? trim($request->get('moyen_reglement')) : '';
        $periode = is_string($request->get('periode')) ? $request->get('periode') : '';
        $dateDebut = $request->get('date_debut');
        $dateFin = $request->get('date_fin');
        // Panneau soumis : statut figé « Validé DG » — le tri ne concerne que ces documents.
        $filtreValideDg = $request->get('statut') === 'valide_dg'
            || $request->boolean('filtre_panel');

        if ($filtreValideDg && $onglet !== 'refuse') {
            $onglet = 'termine';
        }

        $statutsEnCours = ['en_attente_responsable', 'approuve_responsable', 'approuve_raf'];
        $statutsValides = ['valide_dg', 'validée'];
        $statutsRefuses = ['rejete', 'annulée'];

        $counts = [
            'en_cours' => $demandesDepenses->whereIn('statut', $statutsEnCours)->count(),
            'termine' => $demandesDepenses->whereIn('statut', $statutsValides)->count(),
            'refuse' => $demandesDepenses->whereIn('statut', $statutsRefuses)->count(),
        ];

        if ($filtreValideDg) {
            // Filtrage panneau : uniquement Validé DG (pas encore les « Validée caisse »).
            $demandesDepenses = $demandesDepenses->where('statut', 'valide_dg')->values();
        } else {
            $demandesDepenses = match ($onglet) {
                'termine' => $demandesDepenses->whereIn('statut', $statutsValides)->values(),
                'refuse' => $demandesDepenses->whereIn('statut', $statutsRefuses)->values(),
                default => $demandesDepenses->whereIn('statut', $statutsEnCours)->values(),
            };
        }

        if ($filtreProjetId === 'autre') {
            $demandesDepenses = $demandesDepenses
                ->filter(fn (DemandeDepense $d) => filled($d->projet_autre))
                ->values();
        } elseif (filled($filtreProjetId) && ctype_digit((string) $filtreProjetId)) {
            $demandesDepenses = $demandesDepenses
                ->where('projet_id', (int) $filtreProjetId)
                ->values();
        }

        if ($filtreModePaiement !== '') {
            $demandesDepenses = $demandesDepenses
                ->filter(fn (DemandeDepense $d) => (string) $d->mode_paiement === $filtreModePaiement)
                ->values();
        }

        $moyensOk = ['CAISSE PHYSIQUE', 'JULAYA', 'BANQUE'];
        if (in_array($filtreMoyenReglement, $moyensOk, true)) {
            $demandesDepenses = $demandesDepenses
                ->where('moyen_reglement', $filtreMoyenReglement)
                ->values();
        }

        [$debut, $fin] = $this->resoudrePeriodeDatesDemandeDepense($periode, $dateDebut, $dateFin);
        if ($debut || $fin) {
            $demandesDepenses = $demandesDepenses
                ->filter(function (DemandeDepense $d) use ($debut, $fin) {
                    $date = $d->created_at?->toDateString();
                    if (! $date) {
                        return false;
                    }
                    if ($debut && $date < $debut) {
                        return false;
                    }
                    if ($fin && $date > $fin) {
                        return false;
                    }

                    return true;
                })
                ->values();
        }

        // Plus récent en premier (tous les onglets, y compris Validée).
        $demandesDepenses = $demandesDepenses
            ->sort(function (DemandeDepense $a, DemandeDepense $b) {
                $cmp = ($b->created_at?->timestamp ?? 0) <=> ($a->created_at?->timestamp ?? 0);

                return $cmp !== 0 ? $cmp : ($b->id <=> $a->id);
            })
            ->values();
        
        $peutEnregistrerDepensesEnCaisse = $onglet === 'termine'
            && in_array($user->role, ['admin', 'caissier', 'controleur_caisse'], true);

        return view('caisse.demandedepenseliste', array_merge(
            compact(
                'demandesDepenses',
                'peutEnregistrerDepensesEnCaisse',
                'onglet',
                'counts',
                'filtreProjetId',
                'filtreModePaiement',
                'filtreMoyenReglement',
                'periode',
                'dateDebut',
                'dateFin',
                'filtreValideDg'
            ),
            DemandeDepenseFormData::forView()
        ));
    }

    /**
     * @return array{0: ?string, 1: ?string} dates Y-m-d
     */
    private function resoudrePeriodeDatesDemandeDepense($periode, $dateDebut, $dateFin): array
    {
        $periode = is_string($periode) ? $periode : '';

        if ($periode === 'semaine_derniere') {
            $debut = Carbon::now()->startOfWeek(Carbon::MONDAY)->subWeek();
            $fin = (clone $debut)->endOfWeek(Carbon::SUNDAY);

            return [$debut->toDateString(), $fin->toDateString()];
        }

        if ($periode === 'mois_dernier') {
            $debut = Carbon::now()->subMonthNoOverflow()->startOfMonth();
            $fin = Carbon::now()->subMonthNoOverflow()->endOfMonth();

            return [$debut->toDateString(), $fin->toDateString()];
        }

        if ($periode === 'entre') {
            $debut = $this->parseDateOrNullDemandeDepense($dateDebut);
            $fin = $this->parseDateOrNullDemandeDepense($dateFin);

            if ($debut && $fin && $debut->gt($fin)) {
                [$debut, $fin] = [$fin, $debut];
            }

            return [
                $debut?->toDateString(),
                $fin?->toDateString(),
            ];
        }

        return [null, null];
    }

    private function parseDateOrNullDemandeDepense($value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', trim($value))->startOfDay();
        } catch (\Throwable) {
            try {
                return Carbon::parse($value)->startOfDay();
            } catch (\Throwable) {
                return null;
            }
        }
    }
    
    // Nouvelle méthode pour les demandes en attente d'approbation
    public function demandesEnAttente()
    {
        $user = Auth::user();
        $demandesEnAttente = collect();
        
        // Demandes en attente pour le responsable hiérarchique
        if (in_array($user->role, ['chef_projet', 'conducteur_travaux'])) {
            $demandesEnAttente = DemandeDepense::with(['bu', 'user', 'responsableHierarchique', 'raf', 'valideParDg', 'lignes'])
                ->where('responsable_hierarchique_id', $user->id)
                ->where('statut', 'en_attente_responsable')
                ->get();
        }
        elseif (in_array(strtolower((string) $user->role), ['admin', 'dg'], true)) {
            $demandesEnAttente = DemandeDepense::with(['bu', 'user', 'responsableHierarchique', 'raf', 'valideParDg', 'lignes'])
                ->whereIn('statut', ['en_attente_responsable', 'approuve_responsable', 'approuve_raf'])
                ->get();
        } elseif (strtolower((string) $user->role) === 'raf') {
            $demandesEnAttente = DemandeDepense::with(['bu', 'user', 'responsableHierarchique', 'raf', 'valideParDg', 'lignes'])
                ->where('statut', 'approuve_responsable')
                ->get();
        }
        
        return view('caisse.demandes-en-attente', compact('demandesEnAttente'));
    }
    
    public function voirDemandeDepense($demandeId)
    {
        $demande = DemandeDepense::with([
            'bu', 'user', 'responsableHierarchique', 'raf', 'valideParDg',
            'projet', 'banque', 'compteJulaya', 'lignes', 'bonCommandes',
        ])->find($demandeId);

        if (! $demande) {
            return redirect()->route('caisse.demande-liste')->with('error', 'Demande de dépense non trouvée.');
        }

        if (! $this->utilisateurPeutVoirDemandeDepense($demande)) {
            return redirect()->route('caisse.demande-liste')->with('error', 'Vous n\'êtes pas autorisé à consulter cette demande.');
        }

        return view('caisse.demande-depense-show', compact('demande'));
    }

    protected function utilisateurPeutVoirDemandeDepense(DemandeDepense $demande): bool
    {
        $user = Auth::user();
        $role = strtolower((string) $user->role);

        if (in_array($role, ['admin', 'dg', 'raf', 'caissier', 'controleur_caisse'], true)) {
            return true;
        }

        return (int) $demande->user_id === (int) $user->id
            || (int) $demande->responsable_hierarchique_id === (int) $user->id;
    }

    public function voirDemandeDepensePDF($demandeId)
    {
        $demande = DemandeDepense::with([
            'bus', 'user', 'projet', 'banque', 'compteJulaya', 'lignes',
            'responsableHierarchique', 'raf', 'valideParDg',
        ])->find($demandeId);

        if (! $demande) {
            return redirect()->back()->with('error', 'Demande de dépense non trouvée.');
        }

        $bus = $demande->bus;
        $pdfBranding = \App\Support\PdfBranding::forBu($demande->bus_id);
        $pdf = Pdf::loadView('caisse.demandedepensepdf', compact('demande', 'bus', 'pdfBranding'))
            ->setPaper('a4', 'portrait');
        $filename = 'fiche_expression_besoin_'.$demandeId.'.pdf';

        return $pdf->stream($filename);
    }
    
    /**
     * Liste des approvisionnements caisse déjà réalisés (BU courante).
     */
    public function indexApprovisionnements()
    {
        $id_bu = session('selected_bu');
        if (! $id_bu) {
            return redirect()->route('select.bu')->withErrors(['error' => 'Veuillez sélectionner un bus avant d\'accéder à cette page.']);
        }

        $bus = BU::find($id_bu);
        $approvisionnements = ApprovisionnementCaisse::with(['banque', 'bu'])
            ->where('bus_id', $id_bu)
            ->orderByDesc('date_appro')
            ->orderByDesc('id')
            ->get();

        return view('caisse.approvisionnements-liste', compact('bus', 'approvisionnements'));
    }

    public function showApprovisionnementForm()
    {
        $id_bu = session('selected_bu');

        // Vérifier si l'ID du bus est présent dans la session
        if (!$id_bu) {
            return redirect()->route('select.bu')->withErrors(['error' => 'Veuillez sélectionner un bus avant d\'accéder à cette page.']);
        }

        $bus = BU::find($id_bu);
        $banques = Banque::where('bu_id', $id_bu)->get();

        return view('caisse.approvisionnement', compact('bus', 'banques'));
    }

    public function exportApprovisionnementsPdf()
    {
        $id_bu = session('selected_bu');
        if (! $id_bu) {
            return redirect()->route('select.bu')->withErrors(['error' => 'Veuillez sélectionner un bus avant d\'accéder à cette page.']);
        }

        $approvisionnements = ApprovisionnementCaisse::with(['banque', 'bu'])
            ->where('bus_id', $id_bu)
            ->orderByDesc('date_appro')
            ->orderByDesc('id')
            ->get();

        $rows = $approvisionnements->map(function (ApprovisionnementCaisse $a) {
            return [
                $a->date_appro?->format('d/m/Y') ?? '—',
                number_format((float) $a->montant, 2, ',', ' '),
                $a->motif ?: '—',
                $a->libelleModePaiement(),
                $a->detailsPaiement(),
            ];
        });

        return $this->streamListPdf(
            'Liste des approvisionnements caisse',
            ['Date', 'Montant', 'Objet / Motif', 'Mode', 'Détails paiement'],
            $rows,
            'liste-approvisionnements-caisse',
            'landscape'
        );
    }
}

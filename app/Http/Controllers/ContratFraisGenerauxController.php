<?php

namespace App\Http\Controllers;

use App\Models\Contrat;
use App\Models\FraisGeneraux;
use App\Models\FraisGenerauxParent;
use Illuminate\Http\Request;

class ContratFraisGenerauxController extends Controller
{
    public function index($contratId)
    {
        $contrat = Contrat::findOrFail($contratId);

        $fraisGenerauxParents = FraisGenerauxParent::with(['dqe'])
            ->where('contrat_id', $contratId)
            ->orderByRaw("CASE WHEN type = ? THEN 0 ELSE 1 END", [FraisGenerauxParent::TYPE_PREVISIONNEL])
            ->orderBy('created_at', 'desc')
            ->get();

        $previsionnels = $fraisGenerauxParents->where('type', FraisGenerauxParent::TYPE_PREVISIONNEL)->values();
        $realises = $fraisGenerauxParents->where('type', '!=', FraisGenerauxParent::TYPE_PREVISIONNEL)->values();

        return view('contrats.frais-generaux.index', compact(
            'contrat',
            'fraisGenerauxParents',
            'previsionnels',
            'realises'
        ));
    }

    public function show($contratId, $parentId)
    {
        $contrat = Contrat::findOrFail($contratId);
        $parent = FraisGenerauxParent::with(['dqe', 'lignes.rubrique'])
            ->where('contrat_id', $contratId)
            ->findOrFail($parentId);

        return view('contrats.frais-generaux.show', compact('contrat', 'parent'));
    }

    public function showParent($contratId, $parentId)
    {
        return $this->show($contratId, $parentId);
    }

    public function store(Request $request, $contratId)
    {
        $contrat = Contrat::findOrFail($contratId);

        $parent = new FraisGenerauxParent();
        $parent->contrat_id = $contratId;
        $parent->ref = 'FG-'.($contrat->ref_contrat ?: $contrat->id).'-'.date('YmdHis');
        $parent->montant_total = 0;
        $parent->type = FraisGenerauxParent::TYPE_REALISE;
        $parent->statut = FraisGenerauxParent::STATUT_BROUILLON;
        $parent->save();

        return redirect()->route('contrats.frais-generaux.show', [$contratId, $parent->id])
            ->with('success', 'Document créé avec succès');
    }

    public function storeLigne(Request $request, Contrat $contrat, FraisGenerauxParent $parent)
    {
        try {
            $validated = $request->validate([
                'designation' => 'required|string|max:255',
                'unite' => 'required|string|max:50',
                'quantite' => 'required|numeric|min:0',
                'pu_ht' => 'required|numeric|min:0',
            ]);

            $ligne = FraisGeneraux::create([
                'parent_id' => $parent->id,
                'contrat_id' => $contrat->id,
                'dqe_id' => $parent->dqe_id,
                'designation' => $validated['designation'],
                'unite' => $validated['unite'],
                'quantite' => $validated['quantite'],
                'pu_ht' => $validated['pu_ht'],
            ]);

            $parent->updateTotal();

            return response()->json([
                'success' => true,
                'message' => 'Ligne ajoutée avec succès!',
                'ligne' => $ligne,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'ajout de la ligne : '.$e->getMessage(),
            ], 422);
        }
    }

    public function soumettre(Contrat $contrat, FraisGenerauxParent $parent)
    {
        if ((int) $parent->contrat_id !== (int) $contrat->id) {
            abort(404);
        }
        if ($parent->statut !== FraisGenerauxParent::STATUT_BROUILLON) {
            return back()->with('error', 'Seuls les brouillons peuvent être soumis.');
        }

        $parent->update(['statut' => FraisGenerauxParent::STATUT_SOUMIS]);

        return back()->with('success', 'Document soumis pour approbation.');
    }

    public function approuver(Contrat $contrat, FraisGenerauxParent $parent)
    {
        if ((int) $parent->contrat_id !== (int) $contrat->id) {
            abort(404);
        }
        if ($parent->statut !== FraisGenerauxParent::STATUT_SOUMIS) {
            return back()->with('error', 'Seuls les documents soumis peuvent être approuvés.');
        }

        $parent->update(['statut' => FraisGenerauxParent::STATUT_VALIDE]);

        return back()->with('success', 'Document approuvé.');
    }

    public function rejeter(Contrat $contrat, FraisGenerauxParent $parent)
    {
        if ((int) $parent->contrat_id !== (int) $contrat->id) {
            abort(404);
        }
        if (! in_array($parent->statut, [FraisGenerauxParent::STATUT_BROUILLON, FraisGenerauxParent::STATUT_SOUMIS], true)) {
            return back()->with('error', 'Ce document ne peut plus être rejeté.');
        }

        $parent->update(['statut' => FraisGenerauxParent::STATUT_REFUSE]);

        return back()->with('success', 'Document rejeté.');
    }

    public function destroy(Contrat $contrat, FraisGenerauxParent $parent)
    {
        if ((int) $parent->contrat_id !== (int) $contrat->id) {
            abort(404);
        }
        if (! in_array($parent->statut, [FraisGenerauxParent::STATUT_BROUILLON, FraisGenerauxParent::STATUT_REFUSE], true)) {
            return back()->with('error', 'Seuls les brouillons ou documents refusés peuvent être supprimés.');
        }

        $parent->fraisGeneraux()->delete();
        $parent->delete();

        return redirect()
            ->route('contrats.frais-generaux.index', $contrat)
            ->with('success', 'Document supprimé.');
    }
}

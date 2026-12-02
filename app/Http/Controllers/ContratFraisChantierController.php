<?php

namespace App\Http\Controllers;

use App\Models\Contrat;
use App\Models\FraisChantier;
use App\Models\FraisChantierParent;
use Illuminate\Http\Request;

class ContratFraisChantierController extends Controller
{
    public function index($contratId)
    {
        $contrat = Contrat::findOrFail($contratId);

        $fraisChantierParents = FraisChantierParent::with(['dqe'])
            ->where('contrat_id', $contratId)
            ->orderByRaw("CASE WHEN type = ? THEN 0 ELSE 1 END", [FraisChantierParent::TYPE_PREVISIONNEL])
            ->orderBy('created_at', 'desc')
            ->get();

        $previsionnels = $fraisChantierParents->where('type', FraisChantierParent::TYPE_PREVISIONNEL)->values();
        $realises = $fraisChantierParents->where('type', '!=', FraisChantierParent::TYPE_PREVISIONNEL)->values();

        return view('contrats.frais-chantier.index', compact(
            'contrat',
            'fraisChantierParents',
            'previsionnels',
            'realises'
        ));
    }

    public function show($contratId, $parentId)
    {
        $contrat = Contrat::findOrFail($contratId);
        $parent = FraisChantierParent::with(['dqe', 'fraisChantiers.rubrique'])
            ->where('contrat_id', $contratId)
            ->findOrFail($parentId);

        return view('contrats.frais-chantier.show', compact('contrat', 'parent'));
    }

    public function showParent($contratId, $parentId)
    {
        return $this->show($contratId, $parentId);
    }

    public function store(Request $request, $contratId)
    {
        $contrat = Contrat::findOrFail($contratId);

        $parent = new FraisChantierParent();
        $parent->contrat_id = $contratId;
        $parent->ref = 'FC-'.($contrat->ref_contrat ?: $contrat->id).'-'.date('YmdHis');
        $parent->montant_total = 0;
        $parent->type = FraisChantierParent::TYPE_REALISE;
        $parent->statut = FraisChantierParent::STATUT_BROUILLON;
        $parent->save();

        return redirect()->route('contrats.frais-chantier.show', [$contratId, $parent->id])
            ->with('success', 'Document créé avec succès');
    }

    public function storeLigne(Request $request, Contrat $contrat, FraisChantierParent $parent)
    {
        try {
            $validated = $request->validate([
                'designation' => 'required|string|max:255',
                'unite' => 'required|string|max:50',
                'quantite' => 'required|numeric|min:0',
                'pu_ht' => 'required|numeric|min:0',
            ]);

            $ligne = FraisChantier::create([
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

    public function soumettre(Contrat $contrat, FraisChantierParent $parent)
    {
        if ((int) $parent->contrat_id !== (int) $contrat->id) {
            abort(404);
        }
        if ($parent->statut !== FraisChantierParent::STATUT_BROUILLON) {
            return back()->with('error', 'Seuls les brouillons peuvent être soumis.');
        }

        $parent->update(['statut' => FraisChantierParent::STATUT_SOUMIS]);

        return back()->with('success', 'Document soumis pour approbation.');
    }

    public function approuver(Contrat $contrat, FraisChantierParent $parent)
    {
        if ((int) $parent->contrat_id !== (int) $contrat->id) {
            abort(404);
        }
        if ($parent->statut !== FraisChantierParent::STATUT_SOUMIS) {
            return back()->with('error', 'Seuls les documents soumis peuvent être approuvés.');
        }

        $parent->update(['statut' => FraisChantierParent::STATUT_VALIDE]);

        return back()->with('success', 'Document approuvé.');
    }

    public function rejeter(Contrat $contrat, FraisChantierParent $parent)
    {
        if ((int) $parent->contrat_id !== (int) $contrat->id) {
            abort(404);
        }
        if (! in_array($parent->statut, [FraisChantierParent::STATUT_BROUILLON, FraisChantierParent::STATUT_SOUMIS], true)) {
            return back()->with('error', 'Ce document ne peut plus être rejeté.');
        }

        $parent->update(['statut' => FraisChantierParent::STATUT_REFUSE]);

        return back()->with('success', 'Document rejeté.');
    }

    public function destroy(Contrat $contrat, FraisChantierParent $parent)
    {
        if ((int) $parent->contrat_id !== (int) $contrat->id) {
            abort(404);
        }
        if (! in_array($parent->statut, [FraisChantierParent::STATUT_BROUILLON, FraisChantierParent::STATUT_REFUSE], true)) {
            return back()->with('error', 'Seuls les brouillons ou documents refusés peuvent être supprimés.');
        }

        $parent->fraisChantiers()->delete();
        $parent->delete();

        return redirect()
            ->route('contrats.frais-chantier.index', $contrat)
            ->with('success', 'Document supprimé.');
    }
}

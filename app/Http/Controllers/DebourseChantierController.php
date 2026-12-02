<?php

namespace App\Http\Controllers;

use App\Models\Contrat;
use App\Models\DebourseChantier;
use App\Models\DebourseChantierParent;
use App\Models\DQE;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DebourseChantierController extends Controller
{
    const STATUT_BROUILLON = 'brouillon';
    const STATUT_SOUMIS = 'soumis';
    const STATUT_VALIDE = 'valide';
    const STATUT_REFUSE = 'refuse';

    public function index(Contrat $contrat)
    {
        session(['contrat_id' => $contrat->id]);

        $debourseChantierParents = DebourseChantierParent::where('contrat_id', $contrat->id)
            ->with(['dqe', 'lignes'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('contrats.debourse-chantier.index', compact('contrat', 'debourseChantierParents'));
    }

    public function store(Request $request, Contrat $contrat)
    {
        session(['contrat_id' => $contrat->id]);

        $dqeId = $request->input('dqe_id') ?: DQE::where('contrat_id', $contrat->id)->latest('id')->value('id');

        if (! $dqeId) {
            return back()->with('error', 'Aucun DQE disponible pour créer un déboursé chantier.');
        }

        if (DebourseChantierParent::where('dqe_id', $dqeId)->exists()) {
            return back()->with('error', 'Un déboursé chantier existe déjà pour ce DQE.');
        }

        $parent = DebourseChantierParent::create([
            'ref' => 'DC-'.($contrat->ref_contrat ?: $contrat->id).'-'.date('YmdHis'),
            'montant_total' => 0,
            'statut' => DebourseChantierParent::STATUT_BROUILLON,
            'dqe_id' => $dqeId,
            'contrat_id' => $contrat->id,
        ]);

        return redirect()
            ->route('contrats.debourse-chantier.parent.show', [$contrat, $parent])
            ->with('success', 'Déboursé chantier créé avec succès.');
    }

    public function show(Contrat $contrat, DebourseChantierParent $debourseChantier)
    {
        session(['contrat_id' => $contrat->id]);

        $parent = $debourseChantier->load(['lignes.rubrique.sousCategorie.categorie', 'dqe', 'contrat']);

        return view('contrats.debourse-chantier.show', compact('contrat', 'parent'));
    }

    public function generate(Request $request, DQE $dqe)
    {
        $contrat = $dqe->contrat;
        $wantsJson = $request->expectsJson() || $request->ajax();

        try {
            if (DebourseChantierParent::where('dqe_id', $dqe->id)->exists()) {
                $message = 'Un déboursé chantier existe déjà pour ce DQE.';
                if ($wantsJson) {
                    return response()->json(['success' => false, 'message' => $message], 422);
                }

                return back()->with('error', $message);
            }

            DB::beginTransaction();

            $dqe->load('lignes');

            if (! $dqe->lignes || $dqe->lignes->isEmpty()) {
                throw new \Exception('Le DQE ne contient aucune ligne à générer');
            }

            $parent = DebourseChantierParent::create([
                'ref' => 'DC-'.($contrat->ref_contrat ?: $contrat->id).'-'.time(),
                'montant_total' => 0,
                'statut' => DebourseChantierParent::STATUT_BROUILLON,
                'dqe_id' => $dqe->id,
                'contrat_id' => $contrat->id,
            ]);

            DB::commit();

            $redirectUrl = route('contrats.debourse-chantier.parent.show', [$contrat, $parent]);

            if ($wantsJson) {
                return response()->json([
                    'success' => true,
                    'message' => 'Déboursé chantier créé avec succès',
                    'redirect_url' => $redirectUrl,
                ]);
            }

            return redirect($redirectUrl)->with('success', 'Déboursé chantier créé avec succès.');
        } catch (\Exception $e) {
            DB::rollBack();
            $message = 'Erreur lors de la génération du déboursé chantier : '.$e->getMessage();

            if ($wantsJson) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        }
    }

    public function showParent(Contrat $contrat, DebourseChantierParent $parent)
    {
        session(['contrat_id' => $contrat->id]);

        $parent = $parent->load(['lignes.rubrique.sousCategorie.categorie', 'dqe', 'contrat']);

        return view('contrats.debourse-chantier.show', compact('contrat', 'parent'));
    }

    public function storeLigne(Request $request, Contrat $contrat, DebourseChantierParent $parent)
    {
        try {
            if ($parent->statut !== DebourseChantierParent::STATUT_BROUILLON) {
                return response()->json([
                    'success' => false,
                    'message' => 'Seuls les brouillons peuvent être modifiés.',
                ], 422);
            }

            $validated = $request->validate([
                'rubrique_id' => 'required|exists:rubriques,id',
                'designation' => 'required|string|max:255',
                'unite' => 'required|string|max:50',
                'quantite' => 'required|numeric|min:0',
                'pu_ht' => 'required|numeric|min:0',
                'montant_ht' => 'nullable|numeric|min:0',
                'article_id' => 'nullable|integer',
            ]);

            $montant = $validated['montant_ht'] ?? ($validated['quantite'] * $validated['pu_ht']);

            $ligne = DebourseChantier::create([
                'parent_id' => $parent->id,
                'contrat_id' => $contrat->id,
                'rubrique_id' => $validated['rubrique_id'],
                'designation' => $validated['designation'],
                'unite' => $validated['unite'],
                'quantite' => $validated['quantite'],
                'pu_ht' => $validated['pu_ht'],
                'montant_ht' => $montant,
            ]);

            $this->recalculateTotal($parent);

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

    public function storeLignesBatch(Request $request, Contrat $contrat, DebourseChantierParent $parent)
    {
        try {
            if ($parent->statut !== DebourseChantierParent::STATUT_BROUILLON) {
                return response()->json([
                    'success' => false,
                    'message' => 'Seuls les brouillons peuvent être modifiés.',
                ], 422);
            }

            $validated = $request->validate([
                'lignes' => 'required|array|min:1',
                'lignes.*.rubrique_id' => 'required|exists:rubriques,id',
                'lignes.*.article_id' => 'nullable|exists:articles,id',
                'lignes.*.reference' => 'nullable|string|max:100',
                'lignes.*.designation' => 'required|string|max:255',
                'lignes.*.unite' => 'required|string|max:50',
                'lignes.*.quantite' => 'required|numeric|min:0',
                'lignes.*.pu_ht' => 'required|numeric|min:0',
                'lignes.*.montant_ht' => 'nullable|numeric|min:0',
            ]);

            $created = [];
            DB::transaction(function () use ($validated, $contrat, $parent, &$created) {
                foreach ($validated['lignes'] as $row) {
                    $montant = $row['montant_ht'] ?? ($row['quantite'] * $row['pu_ht']);
                    $created[] = DebourseChantier::create([
                        'parent_id' => $parent->id,
                        'contrat_id' => $contrat->id,
                        'rubrique_id' => $row['rubrique_id'],
                        'article_id' => $row['article_id'] ?? null,
                        'reference' => $row['reference'] ?? null,
                        'designation' => $row['designation'],
                        'unite' => $row['unite'],
                        'quantite' => $row['quantite'],
                        'pu_ht' => $row['pu_ht'],
                        'montant_ht' => $montant,
                    ]);
                }
                $this->recalculateTotal($parent);
            });

            return response()->json([
                'success' => true,
                'message' => count($created).' ligne(s) enregistrée(s).',
                'lignes' => $created,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'enregistrement en lot : '.$e->getMessage(),
            ], 422);
        }
    }

    public function soumettre(Contrat $contrat, DebourseChantierParent $parent)
    {
        if ((int) $parent->contrat_id !== (int) $contrat->id) {
            abort(404);
        }
        if ($parent->statut !== DebourseChantierParent::STATUT_BROUILLON) {
            return back()->with('error', 'Seuls les brouillons peuvent être soumis.');
        }

        $parent->update(['statut' => DebourseChantierParent::STATUT_SOUMIS]);

        return back()->with('success', 'Déboursé chantier soumis pour approbation.');
    }

    public function approuver(Contrat $contrat, DebourseChantierParent $parent)
    {
        if ((int) $parent->contrat_id !== (int) $contrat->id) {
            abort(404);
        }
        if ($parent->statut !== DebourseChantierParent::STATUT_SOUMIS) {
            return back()->with('error', 'Seuls les documents soumis peuvent être approuvés.');
        }

        $parent->update(['statut' => DebourseChantierParent::STATUT_VALIDE]);

        return back()->with('success', 'Déboursé chantier approuvé.');
    }

    public function rejeter(Contrat $contrat, DebourseChantierParent $parent)
    {
        if ((int) $parent->contrat_id !== (int) $contrat->id) {
            abort(404);
        }
        if (! in_array($parent->statut, [DebourseChantierParent::STATUT_BROUILLON, DebourseChantierParent::STATUT_SOUMIS], true)) {
            return back()->with('error', 'Ce document ne peut plus être rejeté.');
        }

        $parent->update(['statut' => DebourseChantierParent::STATUT_REFUSE]);

        return back()->with('success', 'Déboursé chantier rejeté.');
    }

    /**
     * Remet un déboursé chantier validé en brouillon pour modification puis ressoumission.
     */
    public function deverrouiller(Contrat $contrat, DebourseChantierParent $parent)
    {
        if ((int) $parent->contrat_id !== (int) $contrat->id) {
            abort(404);
        }
        if ($parent->statut !== DebourseChantierParent::STATUT_VALIDE) {
            return back()->with('error', 'Seul un déboursé chantier validé peut être déverrouillé.');
        }

        $parent->update(['statut' => DebourseChantierParent::STATUT_BROUILLON]);

        return redirect()
            ->route('contrats.debourse-chantier.parent.show', [$contrat, $parent])
            ->with('success', 'Déboursé chantier déverrouillé. Vous pouvez le modifier puis le ressoumettre.');
    }

    public function destroy(Contrat $contrat, DebourseChantierParent $parent)
    {
        if ((int) $parent->contrat_id !== (int) $contrat->id) {
            abort(404);
        }
        if (! in_array($parent->statut, [DebourseChantierParent::STATUT_BROUILLON, DebourseChantierParent::STATUT_REFUSE], true)) {
            return back()->with('error', 'Seuls les brouillons ou documents refusés peuvent être supprimés.');
        }

        $parent->lignes()->delete();
        $parent->delete();

        return redirect()
            ->route('contrats.debourse-chantier.index', $contrat)
            ->with('success', 'Déboursé chantier supprimé.');
    }

    public function updateStatut(DebourseChantierParent $debourseChantier, Request $request)
    {
        $request->validate([
            'statut' => 'required|in:'.implode(',', [
                self::STATUT_BROUILLON,
                self::STATUT_SOUMIS,
                self::STATUT_VALIDE,
                self::STATUT_REFUSE,
            ]),
        ]);

        $debourseChantier->update(['statut' => $request->statut]);

        return redirect()->back()->with('success', 'Statut mis à jour avec succès');
    }

    public function updateLigne(Request $request, Contrat $contrat, DebourseChantierParent $parent, DebourseChantier $ligne)
    {
        try {
            if ((int) $parent->contrat_id !== (int) $contrat->id || (int) $ligne->parent_id !== (int) $parent->id) {
                abort(404);
            }
            if ($parent->statut !== DebourseChantierParent::STATUT_BROUILLON) {
                return response()->json([
                    'success' => false,
                    'message' => 'Seuls les brouillons peuvent être modifiés.',
                ], 422);
            }

            $validated = $request->validate([
                'designation' => 'required|string|max:255',
                'unite' => 'required|string|max:50',
                'quantite' => 'required|numeric|min:0',
                'pu_ht' => 'required|numeric|min:0',
            ]);

            $montant = $validated['quantite'] * $validated['pu_ht'];
            $ligne->update([
                'designation' => $validated['designation'],
                'unite' => $validated['unite'],
                'quantite' => $validated['quantite'],
                'pu_ht' => $validated['pu_ht'],
                'montant_ht' => $montant,
            ]);
            $this->recalculateTotal($parent);

            return response()->json([
                'success' => true,
                'message' => 'Ligne mise à jour.',
                'ligne' => $ligne->fresh(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour : '.$e->getMessage(),
            ], 422);
        }
    }

    public function destroyLigne(Contrat $contrat, DebourseChantierParent $parent, DebourseChantier $ligne)
    {
        try {
            if ($parent->statut !== DebourseChantierParent::STATUT_BROUILLON) {
                return response()->json([
                    'success' => false,
                    'message' => 'Seuls les brouillons peuvent être modifiés.',
                ], 422);
            }

            $ligne->delete();
            $this->recalculateTotal($parent);

            return response()->json([
                'success' => true,
                'message' => 'Ligne supprimée avec succès!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression de la ligne : '.$e->getMessage(),
            ], 422);
        }
    }

    private function recalculateTotal(DebourseChantierParent $parent): void
    {
        $montantTotal = DebourseChantier::where('parent_id', $parent->id)->sum('montant_ht');
        $parent->update(['montant_total' => $montantTotal]);
    }
}

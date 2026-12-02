<?php

namespace App\Http\Controllers;

use App\Models\Contrat;
use App\Models\DebourseSecParent;
use App\Models\DQE;
use Illuminate\Http\Request;

class ContratDebourseSecController extends Controller
{
    public function index($contratId)
    {
        $contrat = Contrat::findOrFail($contratId);
        
        // Récupérer tous les parents de déboursés secs du contrat
        $debourseSecParents = DebourseSecParent::with(['dqe'])
            ->where('contrat_id', $contratId)
            ->orderBy('created_at', 'desc')
            ->get();
        
        return view('contrats.debourse-sec.index', compact(
            'contrat',
            'debourseSecParents'
        ));
    }

    /**
     * Crée un document déboursé sec vide (brouillon).
     */
    public function store(Request $request, $contratId)
    {
        $contrat = Contrat::findOrFail($contratId);

        $dqeId = DQE::where('contrat_id', $contrat->id)->latest('id')->value('id');

        $parent = DebourseSecParent::create([
            'contrat_id' => $contrat->id,
            'dqe_id' => $dqeId,
            'type' => DebourseSecParent::TYPE_PREVISIONNEL,
            'ref' => 'DS-'.($contrat->ref_contrat ?: $contrat->id).'-'.date('YmdHis'),
            'montant_total' => 0,
            'statut' => DebourseSecParent::STATUT_BROUILLON,
        ]);

        return redirect()
            ->route('contrats.debourse-sec.parent.show', [$contratId, $parent->id])
            ->with('success', 'Déboursé sec créé avec succès.');
    }

    public function show($contratId, $parentId)
    {
        $contrat = Contrat::findOrFail($contratId);
        $parent = DebourseSecParent::with(['dqe', 'lignes.rubrique'])
            ->where('contrat_id', $contratId)
            ->findOrFail($parentId);
        
        return view('contrats.debourse-sec.show', compact(
            'contrat',
            'parent'
        ));
    }

    public function showParent($contratId, $parentId)
    {
        return $this->show($contratId, $parentId);
    }
}
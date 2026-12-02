<?php

namespace App\Http\Controllers;

use App\Models\Projet;
use App\Models\RapportHebdomadaire;
use App\Models\RapportJournalier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RapportController extends Controller
{
    public function index(Request $request)
    {
        $projetId = session('projet_id');
        if (! $projetId) {
            return redirect()->route('projets.index')
                ->with('error', 'Sélectionnez un projet pour accéder aux rapports.');
        }

        $projet = Projet::findOrFail($projetId);
        $tab = $request->get('tab', 'journaliers');
        if (! in_array($tab, ['journaliers', 'hebdomadaires'], true)) {
            $tab = 'journaliers';
        }

        $rapportsJournaliers = RapportJournalier::with(['createdBy', 'approuvePar', 'validePar'])
            ->where('projet_id', $projet->id)
            ->orderByDesc('date_rapport')
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'page_j')
            ->appends(['tab' => 'journaliers']);

        $user = Auth::user();
        $canSeeAllHebdo = $user->hasPermission('rapports-hebdomadaires.index')
            || in_array($user->role, ['admin', 'rt', 'dg', 'gestion_projets'], true);

        $hebdoQuery = RapportHebdomadaire::with(['generateur', 'approbateur'])
            ->where('projet_id', $projet->id)
            ->orderByDesc('date_generation')
            ->orderByDesc('id');

        // Avant approbation : visible par générateur / RT / admin ; après : tous les autorisés
        if (! $canSeeAllHebdo && ! $user->hasPermission('rapports-hebdomadaires.approuver') && $user->role !== 'rt') {
            $hebdoQuery->where(function ($q) use ($user) {
                $q->whereIn('statut', [
                    RapportHebdomadaire::STATUT_APPROUVE,
                    RapportHebdomadaire::STATUT_DIFFUSE,
                ])->orWhere('genere_par', $user->id);
            });
        }

        $rapportsHebdomadaires = $hebdoQuery
            ->paginate(20, ['*'], 'page_h')
            ->appends(['tab' => 'hebdomadaires']);

        return view('rapports.index', compact(
            'projet',
            'tab',
            'rapportsJournaliers',
            'rapportsHebdomadaires'
        ));
    }
}

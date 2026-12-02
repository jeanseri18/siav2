<?php

namespace App\Http\Controllers;

use App\Models\Projet;
use App\Models\RapportHebdomadaire;
use App\Models\RapportJournalier;
use App\Support\RapportHebdomadaireSynthese;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RapportHebdomadaireController extends Controller
{
    private function projetCourant(): ?Projet
    {
        $projetId = session('projet_id');

        return $projetId ? Projet::find($projetId) : null;
    }

    public function index()
    {
        return redirect()->route('rapports.index', ['tab' => 'hebdomadaires']);
    }

    public function generer(Request $request)
    {
        $projet = $this->projetCourant();
        if (! $projet) {
            return back()->with('error', 'Sélectionnez un projet.');
        }

        $data = $request->validate([
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after_or_equal:date_debut',
            'conducteur_travaux' => 'nullable|string|max:255',
        ]);

        $synthese = RapportHebdomadaireSynthese::generer(
            $projet,
            $data['date_debut'],
            $data['date_fin']
        );

        $conducteur = $data['conducteur_travaux']
            ?? ($synthese['equipe']['conducteurs'][0] ?? null)
            ?? RapportJournalier::where('projet_id', $projet->id)
                ->whereBetween('date_rapport', [$data['date_debut'], $data['date_fin']])
                ->orderByDesc('date_rapport')
                ->value('conducteur_travaux');

        $rapport = RapportHebdomadaire::create([
            'projet_id' => $projet->id,
            'date_generation' => now()->toDateString(),
            'genere_par' => Auth::id(),
            'date_debut' => $data['date_debut'],
            'date_fin' => $data['date_fin'],
            'conducteur_travaux' => $conducteur,
            'statut' => RapportHebdomadaire::STATUT_EN_COURS,
            'contenu' => json_encode($synthese, JSON_UNESCAPED_UNICODE),
        ]);

        return redirect()->route('rapports-hebdomadaires.show', $rapport)
            ->with('success', 'Rapport hebdomadaire généré — synthèse des rapports journaliers de la période.');
    }

    public function show(RapportHebdomadaire $rapportHebdomadaire)
    {
        $rapport = $rapportHebdomadaire->load(['generateur', 'approbateur', 'projet']);
        $contenu = json_decode($rapport->contenu ?: '{}', true) ?: [];

        // Rapports encore modifiables : régénérer la synthèse si format travaux obsolète (< v4).
        if (
            $rapport->statut === RapportHebdomadaire::STATUT_EN_COURS
            && $rapport->projet
            && (int) ($contenu['version'] ?? 0) < 4
        ) {
            $synthese = RapportHebdomadaireSynthese::generer(
                $rapport->projet,
                $rapport->date_debut?->toDateString() ?? ($contenu['periode']['debut'] ?? now()->toDateString()),
                $rapport->date_fin?->toDateString() ?? ($contenu['periode']['fin'] ?? now()->toDateString())
            );
            $rapport->update(['contenu' => json_encode($synthese, JSON_UNESCAPED_UNICODE)]);
            $contenu = $synthese;
        }

        return view('rapports_hebdomadaires.show', compact('rapport', 'contenu'));
    }

    public function edit(RapportHebdomadaire $rapportHebdomadaire)
    {
        if (! in_array($rapportHebdomadaire->statut, [RapportHebdomadaire::STATUT_EN_COURS], true)) {
            return redirect()->route('rapports-hebdomadaires.show', $rapportHebdomadaire)
                ->with('error', 'Seuls les rapports en cours peuvent être modifiés.');
        }

        return view('rapports_hebdomadaires.edit', ['rapport' => $rapportHebdomadaire]);
    }

    public function update(Request $request, RapportHebdomadaire $rapportHebdomadaire)
    {
        if (! in_array($rapportHebdomadaire->statut, [RapportHebdomadaire::STATUT_EN_COURS], true)) {
            return back()->with('error', 'Seuls les rapports en cours peuvent être modifiés.');
        }

        $data = $request->validate([
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after_or_equal:date_debut',
            'conducteur_travaux' => 'nullable|string|max:255',
            'commentaire' => 'nullable|string|max:5000',
            'regenerer_synthese' => 'nullable|boolean',
        ]);

        $updates = collect($data)->except('regenerer_synthese')->all();

        if ($request->boolean('regenerer_synthese') && $rapportHebdomadaire->projet) {
            $synthese = RapportHebdomadaireSynthese::generer(
                $rapportHebdomadaire->projet,
                $data['date_debut'],
                $data['date_fin']
            );
            $updates['contenu'] = json_encode($synthese, JSON_UNESCAPED_UNICODE);
            if (empty($updates['conducteur_travaux'])) {
                $updates['conducteur_travaux'] = $synthese['equipe']['conducteurs'][0] ?? $rapportHebdomadaire->conducteur_travaux;
            }
        }

        $rapportHebdomadaire->update($updates);

        return redirect()->route('rapports-hebdomadaires.show', $rapportHebdomadaire)
            ->with('success', 'Rapport hebdomadaire mis à jour.');
    }

    public function commenter(Request $request, RapportHebdomadaire $rapportHebdomadaire)
    {
        $data = $request->validate([
            'commentaire' => 'required|string|max:5000',
        ]);

        $rapportHebdomadaire->update(['commentaire' => $data['commentaire']]);

        return back()->with('success', 'Commentaire enregistré.');
    }

    public function soumettre(RapportHebdomadaire $rapportHebdomadaire)
    {
        if ($rapportHebdomadaire->statut !== RapportHebdomadaire::STATUT_EN_COURS) {
            return back()->with('error', 'Seul un rapport en cours peut être soumis.');
        }

        $rapportHebdomadaire->update([
            'statut' => RapportHebdomadaire::STATUT_SOUMIS,
            'date_soumission' => now(),
        ]);

        return back()->with('success', 'Rapport soumis au Responsable technique.');
    }

    public function approuver(RapportHebdomadaire $rapportHebdomadaire)
    {
        if ($rapportHebdomadaire->statut !== RapportHebdomadaire::STATUT_SOUMIS) {
            return back()->with('error', 'Seul un rapport soumis peut être approuvé.');
        }

        $rapportHebdomadaire->update([
            'statut' => RapportHebdomadaire::STATUT_APPROUVE,
            'date_approbation' => now(),
            'approuve_par' => Auth::id(),
        ]);

        return back()->with('success', 'Rapport approuvé.');
    }

    public function diffuser(RapportHebdomadaire $rapportHebdomadaire)
    {
        if ($rapportHebdomadaire->statut !== RapportHebdomadaire::STATUT_APPROUVE) {
            return back()->with('error', 'Seul un rapport approuvé peut être diffusé.');
        }

        $rapportHebdomadaire->update([
            'statut' => RapportHebdomadaire::STATUT_DIFFUSE,
            'date_diffusion' => now(),
        ]);

        return back()->with('success', 'Rapport marqué comme diffusé.');
    }

    public function destroy(RapportHebdomadaire $rapportHebdomadaire)
    {
        if (! in_array($rapportHebdomadaire->statut, [RapportHebdomadaire::STATUT_EN_COURS], true)) {
            return back()->with('error', 'Seuls les rapports en cours peuvent être supprimés.');
        }

        $rapportHebdomadaire->delete();

        return redirect()->route('rapports.index', ['tab' => 'hebdomadaires'])
            ->with('success', 'Rapport hebdomadaire supprimé.');
    }
}

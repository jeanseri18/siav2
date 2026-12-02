<?php

namespace App\Http\Controllers;

use App\Models\JourFerie;
use Illuminate\Http\Request;

class JourFerieController extends Controller
{
    public function index(Request $request)
    {
        $annee = (int) ($request->input('annee') ?: now()->year);
        $jours = JourFerie::pourAnnee($annee);
        $annees = JourFerie::query()
            ->select('annee')
            ->distinct()
            ->orderByDesc('annee')
            ->pluck('annee')
            ->all();

        if (! in_array($annee, $annees, true)) {
            $annees[] = $annee;
            rsort($annees);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'annee' => $annee,
                'jours' => $jours->map(fn (JourFerie $j) => [
                    'id' => $j->id,
                    'date' => $j->date->format('Y-m-d'),
                    'date_fr' => $j->date->format('d/m/Y'),
                    'libelle' => $j->libelle,
                    'annee' => $j->annee,
                ]),
            ]);
        }

        return view('jours_feries.index', compact('jours', 'annee', 'annees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date|unique:jours_feries,date',
            'libelle' => 'required|string|max:255',
        ]);

        $jour = JourFerie::create($data);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Jour férié ajouté',
                'jour' => [
                    'id' => $jour->id,
                    'date' => $jour->date->format('Y-m-d'),
                    'date_fr' => $jour->date->format('d/m/Y'),
                    'libelle' => $jour->libelle,
                    'annee' => $jour->annee,
                ],
            ]);
        }

        return back()->with('success', 'Jour férié ajouté.');
    }

    public function destroy(Request $request, JourFerie $jourFerie)
    {
        $jourFerie->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Jour férié supprimé']);
        }

        return back()->with('success', 'Jour férié supprimé.');
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use App\Models\Artisan;
use App\Models\CorpMetier;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Support\PdfBranding;

class ArtisanController extends Controller
{
    public function index() {
        $artisans = Artisan::orderBy('nom')->orderBy('reference')->get();
        return view('artisans.index', compact('artisans'));
    }

    public function exportPdf()
    {
        $buId = session('selected_bu') ? (int) session('selected_bu') : null;
        $artisans = $this->artisansForListing();
        $pdfBranding = PdfBranding::forBu($buId);

        $pdf = Pdf::loadView('artisans.liste-export', [
            'artisans' => $artisans,
            'pdfBranding' => $pdfBranding,
            'documentTitle' => 'Liste des artisans',
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('defaultFont', 'DejaVu Sans');

        return $pdf->stream('liste-artisans-'.now()->format('Y-m-d').'.pdf', ['Attachment' => false]);
    }

    private function artisansForListing()
    {
        return Artisan::query()
            ->orderBy('nom')
            ->orderBy('reference')
            ->get();
    }

    public function create() {
        $corpsMetier = CorpMetier::all();
        return view('artisans.create', compact('corpsMetier'));
    }

    public function store(Request $request) {
        $request->validate([
            'nom' => 'required|string|max:255',
            // 'id_corpmetier' => 'required|exists:corp_metiers,id',
            'civilite' => 'required|in:Monsieur,Madame,Mademoiselle',
            'prenoms' => 'nullable|string|max:255',
            'type_piece' => 'required|in:CNI,Passeport,Permis',
            'numero_piece' => 'required|string|max:100',
            'date_naissance' => 'nullable|date',
            'nationalite' => 'nullable|string|max:100',
            'fonction' => 'required|string',
            'localisation' => 'required|string|max:255',
            'rcc' => 'nullable|string|max:100',
            'rccm' => 'nullable|string|max:100',
            'boite_postale' => 'nullable|string|max:100',
            'tel1' => 'required|string|max:20',
            'tel2' => 'nullable|string|max:20',
            'mail' => 'nullable|email|max:255',
            'ppsi' => 'nullable|boolean',
            'assujetti_tva' => 'nullable|boolean',
        ]);

         $lastReference = \App\Models\Reference::where('nom', 'Code Artisans')
        ->latest('created_at')
        ->first();

// Générer la nouvelle référence en prenant la dernière partie de la référence + la date actuelle
$newReference = $lastReference ? $lastReference->ref : 'Ouv_0000';  // Si aucune référence, utiliser un modèle
$newReference = 'Ouv_' . now()->format('YmdHis'); // Utiliser un underscore et ajouter la date/heure

// Ajouter la référence générée à la requête
$request->merge([
'reference' => $newReference,
'ppsi' => $request->boolean('ppsi'),
'assujetti_tva' => $request->boolean('assujetti_tva'),
]);
        $this->assurerTvaArtisan();
        Artisan::create($request->all());
        return redirect()->route('artisans.index')->with('success', 'Artisan ajouté avec succès.');
    }

    public function show(Artisan $artisan)
    {
        return view('artisans.show', compact('artisan'));
    }

    public function edit($id) {
        $artisan = Artisan::findOrFail($id);
        $corpsMetier = CorpMetier::all();
        return view('artisans.edit', compact('artisan', 'corpsMetier'));
    }

    public function update(Request $request, $id) {
        $request->validate([
            'nom' => 'required|string|max:255',
            'civilite' => 'required|in:Monsieur,Madame,Mademoiselle',
            'prenoms' => 'nullable|string|max:255',
            'type_piece' => 'required|in:CNI,Passeport,Permis',
            'numero_piece' => 'required|string|max:100',
            'date_naissance' => 'nullable|date',
            'nationalite' => 'nullable|string|max:100',
            'fonction' => 'required|string',
            'localisation' => 'required|string|max:255',
            'rcc' => 'nullable|string|max:100',
            'rccm' => 'nullable|string|max:100',
            'boite_postale' => 'nullable|string|max:100',
            'tel1' => 'required|string|max:20',
            'tel2' => 'nullable|string|max:20',
            'mail' => 'nullable|email|max:255',
            'ppsi' => 'nullable|boolean',
            'assujetti_tva' => 'nullable|boolean',
        ]);

        $this->assurerTvaArtisan();
        $artisan = Artisan::findOrFail($id);
        $request->merge([
            'ppsi' => $request->boolean('ppsi'),
            'assujetti_tva' => $request->boolean('assujetti_tva'),
        ]);
        $artisan->update($request->all());

        return redirect()->route('artisans.index')->with('success', 'Artisan mis à jour avec succès.');
    }

    private function assurerTvaArtisan(): void
    {
        try {
            if (Schema::hasTable('artisan') && ! Schema::hasColumn('artisan', 'assujetti_tva')) {
                Schema::table('artisan', function ($table) {
                    $table->boolean('assujetti_tva')->default(false);
                });
            }
        } catch (\Throwable $e) {
            // Colonne ajoutée aussi par le script SQL de déploiement.
        }
    }

    public function destroy($id) {
        $artisan = Artisan::findOrFail($id);
        $artisan->delete();
        return redirect()->route('artisans.index')->with('success', 'Artisan supprimé avec succès.');
    }
}

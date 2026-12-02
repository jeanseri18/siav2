<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\SousCategorie;
use Illuminate\Http\Request;

class SousCategorieController extends Controller
{
    // Afficher la liste des sous-catégories (optionnellement filtrée par catégorie)
    public function index(Request $request)
    {
        $categorieId = $request->integer('categorie_id') ?: null;
        $categorie = $categorieId ? Categorie::find($categorieId) : null;

        $sousCategories = SousCategorie::with('categorie')
            ->when($categorie, fn ($q) => $q->where('categorie_id', $categorie->id))
            ->orderBy('nom')
            ->get();

        return view('sous_categories.index', compact('sousCategories', 'categorie'));
    }

    // Afficher le formulaire de création d'une sous-catégorie
    public function create(Request $request)
    {
        $categories = Categorie::orderBy('nom')->get();
        $categorieId = $request->integer('categorie_id') ?: null;

        return view('sous_categories.create', compact('categories', 'categorieId'));
    }

    // Sauvegarder une nouvelle sous-catégorie
    public function store(Request $request)
    {
        $request->validate([
            'nom' => 'required|string|max:255',
            'categorie_id' => 'required|exists:categories,id'
        ]);

        SousCategorie::create([
            'nom' => $request->nom,
            'categorie_id' => $request->categorie_id,
        ]);

        return redirect()
            ->route('sous_categories.index', ['categorie_id' => $request->categorie_id])
            ->with('success', 'Sous-catégorie créée avec succès.');
    }

    // Afficher le formulaire de modification
    public function edit($id)
    {
        $sousCategorie = SousCategorie::findOrFail($id);
        $categories = Categorie::orderBy('nom')->get();

        return view('sous_categories.edit', compact('sousCategorie', 'categories'));
    }

    // Mettre à jour une sous-catégorie
    public function update(Request $request, $id)
    {
        $request->validate([
            'nom' => 'required|string|max:255',
            'categorie_id' => 'required|exists:categories,id',
        ]);

        $sousCategorie = SousCategorie::findOrFail($id);
        $sousCategorie->update([
            'nom' => $request->nom,
            'categorie_id' => $request->categorie_id,
        ]);

        return redirect()
            ->route('sous_categories.index', ['categorie_id' => $request->categorie_id])
            ->with('success', 'Sous-catégorie mise à jour avec succès.');
    }

    // Supprimer une sous-catégorie
    public function destroy(Request $request, $id)
    {
        $sousCategorie = SousCategorie::findOrFail($id);
        $categorieId = $sousCategorie->categorie_id;
        $sousCategorie->delete();

        $params = $request->input('categorie_id')
            ? ['categorie_id' => $categorieId]
            : [];

        return redirect()
            ->route('sous_categories.index', $params)
            ->with('success', 'Sous-catégorie supprimée avec succès.');
    }
}

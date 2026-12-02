<?php

namespace App\Http\Controllers;

use App\Models\CompteJulaya;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CompteJulayaController extends Controller
{
    private function assertCanManage(): void
    {
        $role = Auth::user()?->role;
        if (! in_array($role, ['admin', 'dg', 'raf', 'comptable'], true)
            && ! Auth::user()?->hasPermission('comptes_julaya.index')) {
            abort(403);
        }
    }

    public function index()
    {
        $this->assertCanManage();
        $comptes = CompteJulaya::orderBy('ordre')->orderBy('nom')->get();

        return view('comptes_julaya.index', compact('comptes'));
    }

    public function store(Request $request)
    {
        $this->assertCanManage();
        $data = $request->validate([
            'nom' => 'required|string|max:255|unique:comptes_julaya,nom',
            'ordre' => 'nullable|integer|min:0',
            'actif' => 'nullable|boolean',
        ]);

        CompteJulaya::create([
            'nom' => $data['nom'],
            'ordre' => $data['ordre'] ?? ((int) CompteJulaya::max('ordre') + 1),
            'actif' => $request->boolean('actif', true),
        ]);

        return redirect()->route('comptes_julaya.index')->with('success', 'Compte Julaya ajouté.');
    }

    public function update(Request $request, CompteJulaya $comptes_julaya)
    {
        $this->assertCanManage();
        $data = $request->validate([
            'nom' => 'required|string|max:255|unique:comptes_julaya,nom,'.$comptes_julaya->id,
            'ordre' => 'nullable|integer|min:0',
            'actif' => 'nullable|boolean',
        ]);

        $comptes_julaya->update([
            'nom' => $data['nom'],
            'ordre' => $data['ordre'] ?? $comptes_julaya->ordre,
            'actif' => $request->has('actif') ? $request->boolean('actif') : $comptes_julaya->actif,
        ]);

        return redirect()->route('comptes_julaya.index')->with('success', 'Compte Julaya mis à jour.');
    }

    public function destroy(CompteJulaya $comptes_julaya)
    {
        $this->assertCanManage();
        $comptes_julaya->delete();

        return redirect()->route('comptes_julaya.index')->with('success', 'Compte Julaya supprimé.');
    }
}

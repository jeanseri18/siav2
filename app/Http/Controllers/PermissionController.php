<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PermissionController extends Controller
{
    public function index()
    {
        $permissions = Permission::orderBy('groupe')->orderBy('label')->get()
            ->groupBy(fn (Permission $p) => Permission::makeFrenchGroupe($p->groupe))
            ->sortKeys();

        return view('permissions.index', compact('permissions'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9_.\-]+$/', 'unique:permissions,name'],
            'label' => 'nullable|string|max:255',
            'groupe' => 'nullable|string|max:255',
        ], [
            'name.regex' => 'Le nom technique ne peut contenir que minuscules, chiffres, points, tirets et underscores.',
            'name.unique' => 'Cette permission existe déjà.',
        ]);

        $groupe = $data['groupe'] ?: (Str::before($data['name'], '.') ?: 'divers');

        Permission::create([
            'name' => $data['name'],
            'label' => $data['label'] ?: Permission::makeFrenchLabel($data['name']),
            'groupe' => $groupe,
        ]);

        User::flushPermissionCache();

        return back()->with('success', 'Permission créée.');
    }

    public function destroy($id)
    {
        $permission = Permission::findOrFail($id);
        $permission->roles()->detach();
        $permission->delete();

        User::flushPermissionCache();

        return back()->with('success', 'Permission supprimée.');
    }
}

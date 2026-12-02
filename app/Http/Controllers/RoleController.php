<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionTreeBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount('permissions')->orderBy('label')->get();
        $usersByRole = User::selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role');

        return view('roles.index', compact('roles', 'usersByRole'));
    }

    public function create()
    {
        return view('roles.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'label' => 'required|string|max:255',
            'name' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9_]+$/', 'unique:roles,name'],
            'description' => 'nullable|string|max:500',
        ], [
            'name.regex' => 'La clé technique ne peut contenir que des minuscules, chiffres et underscores.',
        ]);

        $name = $data['name'] ?? Str::of($data['label'])->slug('_')->toString();
        $name = Str::of($name)->slug('_')->toString();

        if (Role::where('name', $name)->exists()) {
            return back()->withInput()->withErrors(['name' => 'Un rôle avec cette clé technique existe déjà.']);
        }

        Role::create([
            'name' => $name,
            'label' => $data['label'],
            'description' => $data['description'] ?? null,
            'is_system' => false,
        ]);

        User::flushPermissionCache();

        return redirect()->route('roles.show', $name)
            ->with('success', 'Rôle créé. Cochez maintenant ses permissions.');
    }

    public function show($id)
    {
        $role = $this->resolveRole($id);
        $permissionTree = PermissionTreeBuilder::build();
        $assigned = $role->permissions->pluck('id')->all();

        return view('roles.show', compact('role', 'permissionTree', 'assigned'));
    }

    public function edit($id)
    {
        $role = $this->resolveRole($id);

        return view('roles.edit', compact('role'));
    }

    public function update(Request $request, $id)
    {
        $role = $this->resolveRole($id);

        $data = $request->validate([
            'label' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
        ]);

        $role->update([
            'label' => $data['label'],
            'description' => $data['description'] ?? null,
        ]);

        return redirect()->route('roles.show', $role->name)
            ->with('success', 'Rôle mis à jour.');
    }

    /**
     * Enregistre les permissions cochées pour un rôle.
     */
    public function syncPermissions(Request $request, $id)
    {
        $role = $this->resolveRole($id);

        $ids = collect($request->input('permissions', []))
            ->map(fn ($v) => (int) $v)
            ->filter()
            ->unique()
            ->all();

        $role->permissions()->sync($ids);

        User::flushPermissionCache();

        return redirect()->route('roles.show', $role->name)
            ->with('success', 'Permissions du rôle mises à jour.');
    }

    public function destroy($id)
    {
        $role = $this->resolveRole($id);

        if ($role->is_system) {
            return back()->withErrors(['role' => 'Ce rôle système ne peut pas être supprimé.']);
        }

        if (User::where('role', $role->name)->exists()) {
            return back()->withErrors(['role' => 'Impossible de supprimer : des utilisateurs possèdent encore ce rôle.']);
        }

        $role->permissions()->detach();
        $role->delete();

        User::flushPermissionCache();

        return redirect()->route('roles.index')->with('success', 'Rôle supprimé.');
    }

    protected function resolveRole($id): Role
    {
        return is_numeric($id)
            ? Role::findOrFail($id)
            : Role::where('name', $id)->firstOrFail();
    }
}

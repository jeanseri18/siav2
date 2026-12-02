<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles') || ! Schema::hasTable('permission_role')) {
            return;
        }

        $now = now();
        $perms = [
            'rapports-journaliers.create' => 'Créer un rapport journalier',
            'rapports-journaliers.store' => 'Enregistrer un rapport journalier',
            'rapports-journaliers.edit' => 'Modifier un rapport journalier',
            'rapports-journaliers.update' => 'Mettre à jour un rapport journalier',
            'rapports-hebdomadaires.generer' => 'Générer un rapport hebdomadaire',
            'rapports-hebdomadaires.soumettre' => 'Soumettre un rapport hebdomadaire',
            'rapports-hebdomadaires.approuver' => 'Approuver un rapport hebdomadaire',
            'rapports-hebdomadaires.diffuser' => 'Diffuser un rapport hebdomadaire',
            'rapports-hebdomadaires.index' => 'Voir les rapports hebdomadaires',
            'rapports-hebdomadaires.show' => 'Voir un rapport hebdomadaire',
            'rapports-hebdomadaires.edit' => 'Modifier un rapport hebdomadaire',
            'rapports-hebdomadaires.update' => 'Mettre à jour un rapport hebdomadaire',
            'rapports-hebdomadaires.destroy' => 'Supprimer un rapport hebdomadaire',
            'rapports-hebdomadaires.commenter' => 'Commenter un rapport hebdomadaire',
        ];

        $permIds = [];
        foreach ($perms as $name => $label) {
            $existing = DB::table('permissions')->where('name', $name)->first();
            if ($existing) {
                $permIds[$name] = $existing->id;
                continue;
            }
            $permIds[$name] = DB::table('permissions')->insertGetId([
                'name' => $name,
                'label' => $label,
                'groupe' => str_starts_with($name, 'rapports-hebdomadaires') ? 'rapports-hebdomadaires' : 'rapports-journaliers',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $assign = [
            'admin' => array_keys($perms),
            'dg' => array_keys($perms),
            'chef_chantier' => [
                'rapports-journaliers.create', 'rapports-journaliers.store',
                'rapports-journaliers.edit', 'rapports-journaliers.update',
                'rapports-hebdomadaires.generer', 'rapports-hebdomadaires.soumettre',
                'rapports-hebdomadaires.diffuser', 'rapports-hebdomadaires.index',
                'rapports-hebdomadaires.show', 'rapports-hebdomadaires.edit',
                'rapports-hebdomadaires.update', 'rapports-hebdomadaires.destroy',
                'rapports-hebdomadaires.commenter',
            ],
            'conducteur_travaux' => [
                'rapports-journaliers.create', 'rapports-journaliers.store',
                'rapports-journaliers.edit', 'rapports-journaliers.update',
                'rapports-hebdomadaires.generer', 'rapports-hebdomadaires.soumettre',
                'rapports-hebdomadaires.diffuser', 'rapports-hebdomadaires.index',
                'rapports-hebdomadaires.show', 'rapports-hebdomadaires.edit',
                'rapports-hebdomadaires.update', 'rapports-hebdomadaires.destroy',
                'rapports-hebdomadaires.commenter',
            ],
            'rt' => [
                'rapports-journaliers.create', 'rapports-journaliers.store',
                'rapports-journaliers.edit', 'rapports-journaliers.update',
                'rapports-hebdomadaires.generer', 'rapports-hebdomadaires.approuver',
                'rapports-hebdomadaires.index', 'rapports-hebdomadaires.show',
                'rapports-hebdomadaires.commenter',
            ],
            'gestion_projets' => [
                'rapports-journaliers.create', 'rapports-journaliers.store',
                'rapports-hebdomadaires.generer', 'rapports-hebdomadaires.index',
                'rapports-hebdomadaires.show',
            ],
        ];

        foreach ($assign as $roleName => $permNames) {
            $role = DB::table('roles')->where('name', $roleName)->first();
            if (! $role) {
                continue;
            }
            foreach ($permNames as $permName) {
                $permId = $permIds[$permName] ?? null;
                if (! $permId) {
                    continue;
                }
                $exists = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->where('permission_id', $permId)
                    ->exists();
                if (! $exists) {
                    DB::table('permission_role')->insert([
                        'role_id' => $role->id,
                        'permission_id' => $permId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Conservatoire : ne pas retirer les permissions déjà utilisées en prod.
    }
};

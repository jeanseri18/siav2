<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ajoute les rôles de la matrice Excel à l'enum users.role.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM(
            'admin',
            'dg',
            'raf',
            'rt',
            'caisse',
            'charge_des_achats',
            'gestionnaire_stock',
            'qse',
            'gestion_projets',
            'comptable',
            'conducteur_travaux',
            'conducteur_des_travaux',
            'chef_chantier',
            'chef_projet',
            'magasinier',
            'acheteur',
            'controleur_gestion',
            'caissier',
            'controleur_caisse',
            'secretaire',
            'chauffeur',
            'gardien',
            'employe',
            'utilisateur'
        ) NOT NULL DEFAULT 'employe'");
    }

    public function down(): void
    {
        DB::table('users')->whereIn('role', [
            'raf', 'rt', 'caisse', 'charge_des_achats', 'gestionnaire_stock',
            'qse', 'gestion_projets', 'conducteur_des_travaux', 'utilisateur',
        ])->update(['role' => 'employe']);

        DB::statement("ALTER TABLE `users` MODIFY `role` ENUM(
            'admin',
            'dg',
            'chef_projet',
            'conducteur_travaux',
            'chef_chantier',
            'comptable',
            'magasinier',
            'acheteur',
            'controleur_gestion',
            'caissier',
            'controleur_caisse',
            'secretaire',
            'chauffeur',
            'gardien',
            'employe'
        ) NOT NULL DEFAULT 'employe'");
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Les rôles peuvent être créés dynamiquement (table roles).
     * users.role ne peut plus rester un ENUM figé.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE `users` MODIFY `role` VARCHAR(64) NOT NULL DEFAULT 'employe'");
    }

    public function down(): void
    {
        // Remet un ENUM de secours (rôles hors liste → employe).
        DB::table('users')
            ->whereNotIn('role', [
                'admin', 'dg', 'raf', 'rt', 'caisse', 'charge_des_achats',
                'gestionnaire_stock', 'qse', 'gestion_projets', 'comptable',
                'conducteur_travaux', 'conducteur_des_travaux', 'chef_chantier',
                'chef_projet', 'magasinier', 'acheteur', 'controleur_gestion',
                'caissier', 'controleur_caisse', 'secretaire', 'chauffeur',
                'gardien', 'employe', 'utilisateur',
            ])
            ->update(['role' => 'employe']);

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
};

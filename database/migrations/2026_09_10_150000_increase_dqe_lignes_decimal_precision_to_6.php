<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Aligne la précision DQE sur le BPU (6 décimales) pour éviter l'arrondi à 2
     * lors du montage des lignes BPU sur un DQE.
     */
    public function up(): void
    {
        if (! Schema::hasTable('dqe_lignes')) {
            return;
        }

        $columns = [
            'quantite' => 'DECIMAL(18,6) NOT NULL DEFAULT 0',
            'pu_ht' => 'DECIMAL(18,6) NOT NULL DEFAULT 0',
            'montant_ht' => 'DECIMAL(18,6) NOT NULL DEFAULT 0',
            'materiaux' => 'DECIMAL(18,6) NULL DEFAULT 0',
            'mo' => 'DECIMAL(18,6) NULL DEFAULT 0',
            'materiel' => 'DECIMAL(18,6) NULL DEFAULT 0',
            'frais_chantier' => 'DECIMAL(18,6) NULL DEFAULT 0',
            'frais_generaux' => 'DECIMAL(18,6) NULL DEFAULT 0',
            'benefice' => 'DECIMAL(18,6) NULL DEFAULT 0',
        ];

        foreach ($columns as $col => $definition) {
            if (Schema::hasColumn('dqe_lignes', $col)) {
                DB::statement("ALTER TABLE `dqe_lignes` MODIFY `{$col}` {$definition}");
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('dqe_lignes')) {
            return;
        }

        $columns = [
            'quantite' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
            'pu_ht' => 'DECIMAL(12,2) NOT NULL DEFAULT 0',
            'montant_ht' => 'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'materiaux' => 'DECIMAL(10,2) NULL DEFAULT 0',
            'mo' => 'DECIMAL(10,2) NULL DEFAULT 0',
            'materiel' => 'DECIMAL(10,2) NULL DEFAULT 0',
            'frais_chantier' => 'DECIMAL(10,2) NULL DEFAULT 0',
            'frais_generaux' => 'DECIMAL(10,2) NULL DEFAULT 0',
            'benefice' => 'DECIMAL(10,2) NULL DEFAULT 0',
        ];

        foreach ($columns as $col => $definition) {
            if (Schema::hasColumn('dqe_lignes', $col)) {
                DB::statement("ALTER TABLE `dqe_lignes` MODIFY `{$col}` {$definition}");
            }
        }
    }
};

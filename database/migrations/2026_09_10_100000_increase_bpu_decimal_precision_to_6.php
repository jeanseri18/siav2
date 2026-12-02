<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * BPU contrat : précision des montants et taux de 2 → 6 décimales.
     */
    public function up(): void
    {
        if (! Schema::hasTable('bpus')) {
            return;
        }

        $columns = [
            'qte' => 'DECIMAL(18,6) NOT NULL DEFAULT 0',
            'materiaux' => 'DECIMAL(18,6) NOT NULL DEFAULT 0',
            'main_oeuvre' => 'DECIMAL(18,6) NOT NULL DEFAULT 0',
            'materiel' => 'DECIMAL(18,6) NOT NULL DEFAULT 0',
            'debourse_sec' => 'DECIMAL(18,6) NULL DEFAULT NULL',
            'frais_chantier' => 'DECIMAL(18,6) NOT NULL DEFAULT 0',
            'frais_general' => 'DECIMAL(18,6) NOT NULL DEFAULT 0',
            'marge_nette' => 'DECIMAL(18,6) NOT NULL DEFAULT 0',
            'pu_ht' => 'DECIMAL(18,6) NOT NULL DEFAULT 0',
            'pu_ttc' => 'DECIMAL(18,6) NOT NULL DEFAULT 0',
            'taux_mo' => 'DECIMAL(12,6) NOT NULL DEFAULT 0',
            'taux_mat' => 'DECIMAL(12,6) NOT NULL DEFAULT 0',
            'taux_fc' => 'DECIMAL(12,6) NOT NULL DEFAULT 0',
            'taux_fg' => 'DECIMAL(12,6) NOT NULL DEFAULT 0',
            'taux_benefice' => 'DECIMAL(12,6) NOT NULL DEFAULT 0',
        ];

        foreach ($columns as $col => $definition) {
            if (Schema::hasColumn('bpus', $col)) {
                DB::statement("ALTER TABLE `bpus` MODIFY `{$col}` {$definition}");
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('bpus')) {
            return;
        }

        $columns = [
            'qte' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
            'materiaux' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
            'main_oeuvre' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
            'materiel' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
            'debourse_sec' => 'DECIMAL(10,2) NULL DEFAULT NULL',
            'frais_chantier' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
            'frais_general' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
            'marge_nette' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
            'pu_ht' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
            'pu_ttc' => 'DECIMAL(10,2) NOT NULL DEFAULT 0',
            'taux_mo' => 'DECIMAL(5,2) NOT NULL DEFAULT 0',
            'taux_mat' => 'DECIMAL(5,2) NOT NULL DEFAULT 0',
            'taux_fc' => 'DECIMAL(5,2) NOT NULL DEFAULT 0',
            'taux_fg' => 'DECIMAL(5,2) NOT NULL DEFAULT 0',
            'taux_benefice' => 'DECIMAL(5,2) NOT NULL DEFAULT 0',
        ];

        foreach ($columns as $col => $definition) {
            if (Schema::hasColumn('bpus', $col)) {
                DB::statement("ALTER TABLE `bpus` MODIFY `{$col}` {$definition}");
            }
        }
    }
};

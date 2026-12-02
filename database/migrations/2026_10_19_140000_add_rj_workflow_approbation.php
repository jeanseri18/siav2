<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rapports_journaliers')) {
            return;
        }

        Schema::table('rapports_journaliers', function (Blueprint $table) {
            if (! Schema::hasColumn('rapports_journaliers', 'approuve_par')) {
                $table->unsignedBigInteger('approuve_par')->nullable()->after('created_by');
            }
            if (! Schema::hasColumn('rapports_journaliers', 'valide_par')) {
                $table->unsignedBigInteger('valide_par')->nullable()->after('approuve_par');
            }
            if (! Schema::hasColumn('rapports_journaliers', 'date_soumission')) {
                $table->timestamp('date_soumission')->nullable()->after('valide_par');
            }
            if (! Schema::hasColumn('rapports_journaliers', 'date_approbation')) {
                $table->timestamp('date_approbation')->nullable()->after('date_soumission');
            }
            if (! Schema::hasColumn('rapports_journaliers', 'date_validation')) {
                $table->timestamp('date_validation')->nullable()->after('date_approbation');
            }
        });

        // Étendre l'enum statut (MySQL)
        try {
            DB::statement("ALTER TABLE `rapports_journaliers` MODIFY `statut` ENUM('brouillon','soumis','approuve','valide') NOT NULL DEFAULT 'brouillon'");
        } catch (\Throwable $e) {
            // SQLite / autres : ignorer
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('rapports_journaliers')) {
            return;
        }

        Schema::table('rapports_journaliers', function (Blueprint $table) {
            foreach (['approuve_par', 'valide_par', 'date_soumission', 'date_approbation', 'date_validation'] as $col) {
                if (Schema::hasColumn('rapports_journaliers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        try {
            DB::statement("ALTER TABLE `rapports_journaliers` MODIFY `statut` ENUM('brouillon','soumis','valide') NOT NULL DEFAULT 'brouillon'");
        } catch (\Throwable $e) {
        }
    }
};

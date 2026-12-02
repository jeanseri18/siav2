<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rapports_journaliers')) {
            Schema::table('rapports_journaliers', function (Blueprint $table) {
                if (! Schema::hasColumn('rapports_journaliers', 'pluie_heure_debut')) {
                    $table->time('pluie_heure_debut')->nullable()->after('conditions_climatiques');
                }
                if (! Schema::hasColumn('rapports_journaliers', 'pluie_heure_fin')) {
                    $table->time('pluie_heure_fin')->nullable()->after('pluie_heure_debut');
                }
            });
        }

        if (Schema::hasTable('plannings') && ! Schema::hasColumn('plannings', 'prestation_id')) {
            Schema::table('plannings', function (Blueprint $table) {
                $table->unsignedBigInteger('prestation_id')->nullable()->after('nom_tache_planning');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('rapports_journaliers')) {
            Schema::table('rapports_journaliers', function (Blueprint $table) {
                if (Schema::hasColumn('rapports_journaliers', 'pluie_heure_fin')) {
                    $table->dropColumn('pluie_heure_fin');
                }
                if (Schema::hasColumn('rapports_journaliers', 'pluie_heure_debut')) {
                    $table->dropColumn('pluie_heure_debut');
                }
            });
        }
        if (Schema::hasTable('plannings') && Schema::hasColumn('plannings', 'prestation_id')) {
            Schema::table('plannings', function (Blueprint $table) {
                $table->dropColumn('prestation_id');
            });
        }
    }
};

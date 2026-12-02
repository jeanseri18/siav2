<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('config_global') && ! Schema::hasColumn('config_global', 'raison_sociale')) {
            Schema::table('config_global', function (Blueprint $table) {
                $table->string('raison_sociale')->nullable()->after('nom_entreprise');
            });
        }

        // Complète les configs SIA déjà présentes (prod / local)
        if (Schema::hasTable('config_global') && Schema::hasColumn('config_global', 'raison_sociale')) {
            DB::table('config_global')
                ->where(function ($q) {
                    $q->whereNull('raison_sociale')->orWhere('raison_sociale', '');
                })
                ->where(function ($q) {
                    $q->where('nom_entreprise', 'like', '%SIA%')
                        ->orWhere('nom_entreprise', 'like', '%Ingenierie%')
                        ->orWhere('nom_entreprise', 'like', '%Ingénierie%');
                })
                ->update(['raison_sociale' => "SOCIETE D'INGENIERIE EN AFRIQUE"]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('config_global') && Schema::hasColumn('config_global', 'raison_sociale')) {
            Schema::table('config_global', function (Blueprint $table) {
                $table->dropColumn('raison_sociale');
            });
        }
    }
};

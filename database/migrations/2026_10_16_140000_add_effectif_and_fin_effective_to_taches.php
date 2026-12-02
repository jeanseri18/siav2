<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('taches')) {
            return;
        }

        Schema::table('taches', function (Blueprint $table) {
            if (! Schema::hasColumn('taches', 'nbre_ouvriers')) {
                $table->unsignedInteger('nbre_ouvriers')->default(0)->after('nbre_de_jr_realise');
            }
            if (! Schema::hasColumn('taches', 'nbre_aides')) {
                $table->unsignedInteger('nbre_aides')->default(0)->after('nbre_ouvriers');
            }
            if (! Schema::hasColumn('taches', 'date_fin_effective')) {
                $table->date('date_fin_effective')->nullable()->after('date_fin');
            }
        });

        // Recalcul inclusif des jours prévisionnels (date_fin - date_debut + 1)
        DB::table('taches')
            ->whereNotNull('date_debut')
            ->whereNotNull('date_fin')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $debut = \Carbon\Carbon::parse($row->date_debut)->startOfDay();
                    $fin = \Carbon\Carbon::parse($row->date_fin)->startOfDay();
                    $jours = $debut->diffInDays($fin) + 1;
                    DB::table('taches')->where('id', $row->id)->update([
                        'nbre_jr_previsionnelle' => max(0, $jours),
                    ]);
                }
            });
    }

    public function down(): void
    {
        if (! Schema::hasTable('taches')) {
            return;
        }

        Schema::table('taches', function (Blueprint $table) {
            if (Schema::hasColumn('taches', 'date_fin_effective')) {
                $table->dropColumn('date_fin_effective');
            }
            if (Schema::hasColumn('taches', 'nbre_aides')) {
                $table->dropColumn('nbre_aides');
            }
            if (Schema::hasColumn('taches', 'nbre_ouvriers')) {
                $table->dropColumn('nbre_ouvriers');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contrats', function (Blueprint $table) {
            if (!Schema::hasColumn('contrats', 'coef_eloignement')) {
                $table->decimal('coef_eloignement', 8, 4)->nullable()->after('taux_garantie');
            }
        });

        Schema::table('dqes', function (Blueprint $table) {
            if (!Schema::hasColumn('dqes', 'coef_eloignement')) {
                $table->decimal('coef_eloignement', 8, 4)->nullable()->after('montant_total_ttc');
            }
        });
    }

    public function down(): void
    {
        Schema::table('contrats', function (Blueprint $table) {
            if (Schema::hasColumn('contrats', 'coef_eloignement')) {
                $table->dropColumn('coef_eloignement');
            }
        });

        Schema::table('dqes', function (Blueprint $table) {
            if (Schema::hasColumn('dqes', 'coef_eloignement')) {
                $table->dropColumn('coef_eloignement');
            }
        });
    }
};

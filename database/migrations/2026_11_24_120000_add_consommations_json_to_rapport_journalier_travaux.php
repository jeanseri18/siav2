<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rapport_journalier_travaux', function (Blueprint $table) {
            if (! Schema::hasColumn('rapport_journalier_travaux', 'consommations_json')) {
                $table->json('consommations_json')->nullable()->after('materiaux_commentaire');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rapport_journalier_travaux', function (Blueprint $table) {
            if (Schema::hasColumn('rapport_journalier_travaux', 'consommations_json')) {
                $table->dropColumn('consommations_json');
            }
        });
    }
};

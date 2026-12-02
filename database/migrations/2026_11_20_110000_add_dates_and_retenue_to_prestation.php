<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prestation', function (Blueprint $table) {
            if (! Schema::hasColumn('prestation', 'date_debut')) {
                $table->date('date_debut')->nullable()->after('statut');
            }
            if (! Schema::hasColumn('prestation', 'date_fin')) {
                $table->date('date_fin')->nullable()->after('date_debut');
            }
            if (! Schema::hasColumn('prestation', 'retenue_garantie')) {
                $table->decimal('retenue_garantie', 5, 2)->nullable()->after('date_fin');
            }
        });
    }

    public function down(): void
    {
        Schema::table('prestation', function (Blueprint $table) {
            foreach (['retenue_garantie', 'date_fin', 'date_debut'] as $colonne) {
                if (Schema::hasColumn('prestation', $colonne)) {
                    $table->dropColumn($colonne);
                }
            }
        });
    }
};

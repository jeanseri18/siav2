<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE ventes MODIFY statut ENUM('En attente', 'Payée', 'Annulée', 'Refusée') NOT NULL DEFAULT 'En attente'");

        Schema::table('ventes', function (Blueprint $table) {
            if (! Schema::hasColumn('ventes', 'facture_numero')) {
                $table->string('facture_numero', 32)->nullable()->unique()->after('statut');
            }
            if (! Schema::hasColumn('ventes', 'facture_emise_at')) {
                $table->timestamp('facture_emise_at')->nullable()->after('facture_numero');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ventes', function (Blueprint $table) {
            if (Schema::hasColumn('ventes', 'facture_emise_at')) {
                $table->dropColumn('facture_emise_at');
            }
            if (Schema::hasColumn('ventes', 'facture_numero')) {
                $table->dropColumn('facture_numero');
            }
        });

        DB::statement("ALTER TABLE ventes MODIFY statut ENUM('En attente', 'Payée', 'Annulée') NOT NULL DEFAULT 'En attente'");
    }
};

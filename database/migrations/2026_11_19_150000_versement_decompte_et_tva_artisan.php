<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('decomptes', function (Blueprint $table) {
            if (! Schema::hasColumn('decomptes', 'mode_paiement')) {
                $table->string('mode_paiement')->nullable();
            }
            if (! Schema::hasColumn('decomptes', 'moyen_reglement')) {
                $table->string('moyen_reglement')->nullable();
            }
            if (! Schema::hasColumn('decomptes', 'banque_id')) {
                $table->unsignedBigInteger('banque_id')->nullable();
            }
            if (! Schema::hasColumn('decomptes', 'compte_julaya_id')) {
                $table->unsignedBigInteger('compte_julaya_id')->nullable();
            }
            if (! Schema::hasColumn('decomptes', 'demande_depense_id')) {
                $table->unsignedBigInteger('demande_depense_id')->nullable();
            }
        });

        Schema::table('artisan', function (Blueprint $table) {
            if (! Schema::hasColumn('artisan', 'assujetti_tva')) {
                $table->boolean('assujetti_tva')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('decomptes', function (Blueprint $table) {
            foreach (['demande_depense_id', 'compte_julaya_id', 'banque_id', 'moyen_reglement', 'mode_paiement'] as $colonne) {
                if (Schema::hasColumn('decomptes', $colonne)) {
                    $table->dropColumn($colonne);
                }
            }
        });

        Schema::table('artisan', function (Blueprint $table) {
            if (Schema::hasColumn('artisan', 'assujetti_tva')) {
                $table->dropColumn('assujetti_tva');
            }
        });
    }
};

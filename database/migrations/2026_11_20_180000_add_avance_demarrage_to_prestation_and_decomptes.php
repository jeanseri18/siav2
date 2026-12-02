<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prestation', function (Blueprint $table) {
            if (! Schema::hasColumn('prestation', 'montant_avance_demarrage')) {
                $table->decimal('montant_avance_demarrage', 15, 2)->nullable()->after('montant_retenue_reversee');
            }
            if (! Schema::hasColumn('prestation', 'date_avance_demarrage')) {
                $table->timestamp('date_avance_demarrage')->nullable()->after('montant_avance_demarrage');
            }
        });

        Schema::table('decomptes', function (Blueprint $table) {
            if (! Schema::hasColumn('decomptes', 'remboursement_avance')) {
                $table->decimal('remboursement_avance', 15, 2)->default(0)->after('montant');
            }
        });
    }

    public function down(): void
    {
        Schema::table('decomptes', function (Blueprint $table) {
            if (Schema::hasColumn('decomptes', 'remboursement_avance')) {
                $table->dropColumn('remboursement_avance');
            }
        });

        Schema::table('prestation', function (Blueprint $table) {
            if (Schema::hasColumn('prestation', 'date_avance_demarrage')) {
                $table->dropColumn('date_avance_demarrage');
            }
            if (Schema::hasColumn('prestation', 'montant_avance_demarrage')) {
                $table->dropColumn('montant_avance_demarrage');
            }
        });
    }
};

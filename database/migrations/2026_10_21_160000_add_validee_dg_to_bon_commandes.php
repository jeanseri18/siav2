<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bon_commandes', function (Blueprint $table) {
            $table->timestamp('validee_dg_at')->nullable()->after('statut');
            $table->unsignedBigInteger('validee_dg_par')->nullable()->after('validee_dg_at');
        });
    }

    public function down(): void
    {
        Schema::table('bon_commandes', function (Blueprint $table) {
            if (Schema::hasColumn('bon_commandes', 'validee_dg_par')) {
                $table->dropColumn('validee_dg_par');
            }
            if (Schema::hasColumn('bon_commandes', 'validee_dg_at')) {
                $table->dropColumn('validee_dg_at');
            }
        });
    }
};

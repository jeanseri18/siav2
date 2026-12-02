<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bon_commandes', function (Blueprint $table) {
            if (! Schema::hasColumn('bon_commandes', 'approuvee_raf_at')) {
                $table->timestamp('approuvee_raf_at')->nullable()->after('statut');
            }
            if (! Schema::hasColumn('bon_commandes', 'approuvee_raf_par')) {
                $table->unsignedBigInteger('approuvee_raf_par')->nullable()->after('approuvee_raf_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bon_commandes', function (Blueprint $table) {
            if (Schema::hasColumn('bon_commandes', 'approuvee_raf_par')) {
                $table->dropColumn('approuvee_raf_par');
            }
            if (Schema::hasColumn('bon_commandes', 'approuvee_raf_at')) {
                $table->dropColumn('approuvee_raf_at');
            }
        });
    }
};

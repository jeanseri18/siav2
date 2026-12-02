<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demande_achats', function (Blueprint $table) {
            if (! Schema::hasColumn('demande_achats', 'projet_autre')) {
                $table->string('projet_autre', 255)->nullable()->after('projet_id');
            }
        });

        Schema::table('bon_commandes', function (Blueprint $table) {
            if (! Schema::hasColumn('bon_commandes', 'projet_autre')) {
                $table->string('projet_autre', 255)->nullable()->after('projet_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('demande_achats', function (Blueprint $table) {
            if (Schema::hasColumn('demande_achats', 'projet_autre')) {
                $table->dropColumn('projet_autre');
            }
        });

        Schema::table('bon_commandes', function (Blueprint $table) {
            if (Schema::hasColumn('bon_commandes', 'projet_autre')) {
                $table->dropColumn('projet_autre');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demande_achats', function (Blueprint $table) {
            if (! Schema::hasColumn('demande_achats', 'objet_demande')) {
                $table->string('objet_demande', 500)->nullable()->after('description');
            }
        });

        Schema::table('demande_cotations', function (Blueprint $table) {
            if (! Schema::hasColumn('demande_cotations', 'objet_demande')) {
                $table->string('objet_demande', 500)->nullable()->after('description');
            }
        });

        Schema::table('bon_commandes', function (Blueprint $table) {
            if (! Schema::hasColumn('bon_commandes', 'objet_demande')) {
                $table->string('objet_demande', 500)->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('demande_achats', function (Blueprint $table) {
            if (Schema::hasColumn('demande_achats', 'objet_demande')) {
                $table->dropColumn('objet_demande');
            }
        });

        Schema::table('demande_cotations', function (Blueprint $table) {
            if (Schema::hasColumn('demande_cotations', 'objet_demande')) {
                $table->dropColumn('objet_demande');
            }
        });

        Schema::table('bon_commandes', function (Blueprint $table) {
            if (Schema::hasColumn('bon_commandes', 'objet_demande')) {
                $table->dropColumn('objet_demande');
            }
        });
    }
};

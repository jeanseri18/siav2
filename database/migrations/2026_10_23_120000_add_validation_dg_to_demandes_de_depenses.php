<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('demandes_de_depenses')) {
            return;
        }

        Schema::table('demandes_de_depenses', function (Blueprint $table) {
            if (! Schema::hasColumn('demandes_de_depenses', 'statut_dg')) {
                $table->string('statut_dg', 20)->default('en_attente')->after('statut_raf');
            }
            if (! Schema::hasColumn('demandes_de_depenses', 'valide_dg_par_id')) {
                $table->foreignId('valide_dg_par_id')->nullable()->after('raf_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('demandes_de_depenses', 'date_approbation_dg')) {
                $table->timestamp('date_approbation_dg')->nullable()->after('date_approbation_raf');
            }
            if (! Schema::hasColumn('demandes_de_depenses', 'commentaire_dg')) {
                $table->text('commentaire_dg')->nullable()->after('commentaire_raf');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('demandes_de_depenses')) {
            return;
        }

        Schema::table('demandes_de_depenses', function (Blueprint $table) {
            if (Schema::hasColumn('demandes_de_depenses', 'valide_dg_par_id')) {
                $table->dropConstrainedForeignId('valide_dg_par_id');
            }
            foreach (['statut_dg', 'date_approbation_dg', 'commentaire_dg'] as $col) {
                if (Schema::hasColumn('demandes_de_depenses', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

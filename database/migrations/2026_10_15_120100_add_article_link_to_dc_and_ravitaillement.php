<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('debourse_chantiers')) {
            Schema::table('debourse_chantiers', function (Blueprint $table) {
                if (! Schema::hasColumn('debourse_chantiers', 'article_id')) {
                    $table->unsignedBigInteger('article_id')->nullable()->after('rubrique_id');
                }
                if (! Schema::hasColumn('debourse_chantiers', 'reference')) {
                    $table->string('reference', 100)->nullable()->after('article_id');
                }
            });
        }

        if (Schema::hasTable('lignes_demande_ravitaillement') && ! Schema::hasColumn('lignes_demande_ravitaillement', 'debourse_chantier_id')) {
            Schema::table('lignes_demande_ravitaillement', function (Blueprint $table) {
                $table->unsignedBigInteger('debourse_chantier_id')->nullable()->after('article_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lignes_demande_ravitaillement') && Schema::hasColumn('lignes_demande_ravitaillement', 'debourse_chantier_id')) {
            Schema::table('lignes_demande_ravitaillement', function (Blueprint $table) {
                $table->dropColumn('debourse_chantier_id');
            });
        }

        if (Schema::hasTable('debourse_chantiers')) {
            Schema::table('debourse_chantiers', function (Blueprint $table) {
                if (Schema::hasColumn('debourse_chantiers', 'reference')) {
                    $table->dropColumn('reference');
                }
                if (Schema::hasColumn('debourse_chantiers', 'article_id')) {
                    $table->dropColumn('article_id');
                }
            });
        }
    }
};

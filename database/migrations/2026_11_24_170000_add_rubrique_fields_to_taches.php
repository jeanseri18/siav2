<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('taches', function (Blueprint $table) {
            if (! Schema::hasColumn('taches', 'categorie_id')) {
                $table->unsignedBigInteger('categorie_id')->nullable()->after('description');
            }
            if (! Schema::hasColumn('taches', 'categorie_libelle')) {
                $table->string('categorie_libelle')->nullable()->after('categorie_id');
            }
            if (! Schema::hasColumn('taches', 'sous_categorie_id')) {
                $table->unsignedBigInteger('sous_categorie_id')->nullable()->after('categorie_libelle');
            }
            if (! Schema::hasColumn('taches', 'sous_categorie_libelle')) {
                $table->string('sous_categorie_libelle')->nullable()->after('sous_categorie_id');
            }
            if (! Schema::hasColumn('taches', 'rubrique_id')) {
                $table->unsignedBigInteger('rubrique_id')->nullable()->after('sous_categorie_libelle');
            }
            if (! Schema::hasColumn('taches', 'rubrique_libelle')) {
                $table->string('rubrique_libelle')->nullable()->after('rubrique_id');
            }
            if (! Schema::hasColumn('taches', 'nature_travaux')) {
                $table->text('nature_travaux')->nullable()->after('rubrique_libelle');
            }
        });
    }

    public function down(): void
    {
        Schema::table('taches', function (Blueprint $table) {
            foreach ([
                'categorie_id', 'categorie_libelle',
                'sous_categorie_id', 'sous_categorie_libelle',
                'rubrique_id', 'rubrique_libelle',
                'nature_travaux',
            ] as $col) {
                if (Schema::hasColumn('taches', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

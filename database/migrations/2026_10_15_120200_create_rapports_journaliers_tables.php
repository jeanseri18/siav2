<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rapports_journaliers')) {
            Schema::create('rapports_journaliers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('projet_id');
                $table->date('date_rapport');
                $table->string('conducteur_travaux')->nullable();
                $table->string('chef_chantier')->nullable();
                $table->json('conditions_climatiques')->nullable();
                $table->enum('statut', ['brouillon', 'soumis', 'valide'])->default('brouillon');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('projet_id')->references('id')->on('projets')->cascadeOnDelete();
                $table->index(['projet_id', 'date_rapport']);
            });
        }

        if (! Schema::hasTable('rapport_journalier_reunions')) {
            Schema::create('rapport_journalier_reunions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rapport_journalier_id')->constrained('rapports_journaliers')->cascadeOnDelete();
                $table->string('type_reunion')->nullable();
                $table->string('lieu')->nullable();
                $table->time('heure_debut')->nullable();
                $table->time('heure_fin')->nullable();
                $table->text('participants')->nullable();
                $table->text('commentaire')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rapport_journalier_receptions')) {
            Schema::create('rapport_journalier_receptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rapport_journalier_id')->constrained('rapports_journaliers')->cascadeOnDelete();
                $table->unsignedBigInteger('contrat_id')->nullable();
                $table->string('representant_mo')->nullable();
                $table->string('representant_bc')->nullable();
                $table->string('representant_sia')->nullable();
                $table->string('ouvrage')->nullable();
                $table->string('receptionne')->nullable();
                $table->text('details_reserves')->nullable();
                $table->time('heure_debut')->nullable();
                $table->time('heure_fin')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rapport_journalier_arrets')) {
            Schema::create('rapport_journalier_arrets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rapport_journalier_id')->constrained('rapports_journaliers')->cascadeOnDelete();
                $table->unsignedBigInteger('contrat_id')->nullable();
                $table->string('demande_par')->nullable();
                $table->string('demande_par_autre')->nullable();
                $table->text('motif')->nullable();
                $table->string('caractere')->nullable();
                $table->time('heure_debut')->nullable();
                $table->text('condition_reprise')->nullable();
                $table->time('heure_reprise')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rapport_journalier_incidents')) {
            Schema::create('rapport_journalier_incidents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rapport_journalier_id')->constrained('rapports_journaliers')->cascadeOnDelete();
                $table->time('heure_exacte')->nullable();
                $table->string('lieu')->nullable();
                $table->string('type')->nullable();
                $table->text('personnes')->nullable();
                $table->text('description')->nullable();
                $table->string('nature_blessures')->nullable();
                $table->text('degats_materiels')->nullable();
                $table->boolean('premiers_soins')->nullable();
                $table->boolean('prise_en_charge_medicale')->nullable();
                $table->string('lieu_prise_en_charge')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rapport_journalier_incidents');
        Schema::dropIfExists('rapport_journalier_arrets');
        Schema::dropIfExists('rapport_journalier_receptions');
        Schema::dropIfExists('rapport_journalier_reunions');
        Schema::dropIfExists('rapports_journaliers');
    }
};

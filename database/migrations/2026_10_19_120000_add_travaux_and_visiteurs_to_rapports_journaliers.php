<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rapport_journalier_travaux')) {
            Schema::create('rapport_journalier_travaux', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rapport_journalier_id')->constrained('rapports_journaliers')->cascadeOnDelete();
                $table->unsignedBigInteger('contrat_id')->nullable();
                $table->string('chef_chantier_nom')->nullable();
                $table->string('chef_chantier_prenom')->nullable();
                $table->string('chef_chantier_email')->nullable();
                $table->string('chef_chantier_contact')->nullable();
                $table->unsignedBigInteger('corps_metier_id')->nullable();
                $table->string('corps_metier_libelle')->nullable();
                $table->enum('materiaux_disponible', ['OUI', 'Partiel', 'NON'])->nullable();
                $table->text('materiaux_commentaire')->nullable();
                $table->unsignedInteger('nbre_ouvriers')->default(0);
                $table->unsignedInteger('nbre_aides')->default(0);
                $table->text('travaux_executes')->nullable();
                $table->decimal('taux_realisation', 5, 2)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rapport_journalier_visiteurs')) {
            Schema::create('rapport_journalier_visiteurs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rapport_journalier_id')->constrained('rapports_journaliers')->cascadeOnDelete();
                $table->unsignedBigInteger('contrat_id')->nullable();
                $table->string('nom')->nullable();
                $table->string('prenom')->nullable();
                $table->string('fonction')->nullable();
                $table->string('entreprise')->nullable();
                $table->string('entreprise_autre')->nullable();
                $table->time('heure_debut')->nullable();
                $table->time('heure_fin')->nullable();
                $table->text('motif')->nullable();
                $table->text('observation')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rapport_journalier_visiteurs');
        Schema::dropIfExists('rapport_journalier_travaux');
    }
};

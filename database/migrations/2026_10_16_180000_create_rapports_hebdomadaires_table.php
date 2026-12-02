<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rapports_hebdomadaires')) {
            Schema::create('rapports_hebdomadaires', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('projet_id');
                $table->date('date_generation');
                $table->unsignedBigInteger('genere_par')->nullable();
                $table->date('date_debut');
                $table->date('date_fin');
                $table->string('conducteur_travaux')->nullable();
                $table->timestamp('date_soumission')->nullable();
                $table->timestamp('date_approbation')->nullable();
                $table->unsignedBigInteger('approuve_par')->nullable();
                $table->timestamp('date_diffusion')->nullable();
                $table->enum('statut', ['en_cours', 'soumis', 'approuve', 'diffuse'])->default('en_cours');
                $table->text('commentaire')->nullable();
                $table->longText('contenu')->nullable();
                $table->timestamps();

                $table->foreign('projet_id')->references('id')->on('projets')->cascadeOnDelete();
                $table->index(['projet_id', 'statut']);
                $table->index(['date_debut', 'date_fin']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rapports_hebdomadaires');
    }
};

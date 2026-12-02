<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bpu_contrat_workflows')) {
            Schema::create('bpu_contrat_workflows', function (Blueprint $table) {
                $table->id();
                $table->foreignId('contrat_id')->unique()->constrained('contrats')->cascadeOnDelete();
                $table->string('statut', 30)->default('en_saisie');
                // en_saisie | enregistre_rt | approuve_raf | valide_dg

                $table->foreignId('enregistre_par')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('enregistre_at')->nullable();

                $table->foreignId('approuve_par')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approuve_at')->nullable();

                $table->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('valide_at')->nullable();

                $table->foreignId('deverrouille_par')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('deverrouille_at')->nullable();

                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bpu_contrat_workflows');
    }
};

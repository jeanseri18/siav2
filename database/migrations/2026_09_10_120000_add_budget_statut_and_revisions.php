<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bu_budget_excels') && ! Schema::hasColumn('bu_budget_excels', 'statut')) {
            Schema::table('bu_budget_excels', function (Blueprint $table) {
                $table->string('statut', 20)->default('en_cours')->after('annee');
                $table->timestamp('valide_at')->nullable()->after('statut');
                $table->foreignId('valide_par')->nullable()->after('valide_at')->constrained('users')->nullOnDelete();
            });

            DB::table('bu_budget_excels')->whereNull('statut')->orWhere('statut', '')->update(['statut' => 'en_cours']);
        }

        if (! Schema::hasTable('bu_budget_revisions')) {
            Schema::create('bu_budget_revisions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('bu_budget_excel_id')->constrained('bu_budget_excels')->cascadeOnDelete();
                $table->unsignedSmallInteger('annee');
                $table->string('statut', 20)->default('demande'); // demande|acceptee|refusee|appliquee
                $table->text('motif')->nullable();
                $table->text('commentaire_decision')->nullable();
                $table->foreignId('demande_par')->constrained('users')->cascadeOnDelete();
                $table->foreignId('decide_par')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('demande_at')->nullable();
                $table->timestamp('decide_at')->nullable();
                $table->timestamp('applique_at')->nullable();
                $table->timestamps();

                $table->index(['bu_budget_excel_id', 'statut']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bu_budget_revisions');

        if (Schema::hasTable('bu_budget_excels') && Schema::hasColumn('bu_budget_excels', 'statut')) {
            Schema::table('bu_budget_excels', function (Blueprint $table) {
                $table->dropConstrainedForeignId('valide_par');
                $table->dropColumn(['statut', 'valide_at']);
            });
        }
    }
};

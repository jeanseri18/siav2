<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('planning_versions')) {
            Schema::create('planning_versions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('contrat_id');
                $table->unsignedInteger('version')->default(1);
                $table->enum('statut', ['brouillon', 'soumis', 'valide', 'refuse'])->default('brouillon');
                $table->unsignedBigInteger('source_version_id')->nullable();
                $table->unsignedBigInteger('soumis_par')->nullable();
                $table->timestamp('soumis_at')->nullable();
                $table->unsignedBigInteger('valide_par')->nullable();
                $table->timestamp('valide_at')->nullable();
                $table->text('motif_refus')->nullable();
                $table->timestamps();

                $table->foreign('contrat_id')->references('id')->on('contrats')->cascadeOnDelete();
                $table->foreign('source_version_id')->references('id')->on('planning_versions')->nullOnDelete();
                $table->unique(['contrat_id', 'version']);
            });
        }

        if (Schema::hasTable('plannings') && ! Schema::hasColumn('plannings', 'planning_version_id')) {
            Schema::table('plannings', function (Blueprint $table) {
                $table->unsignedBigInteger('planning_version_id')->nullable()->after('id_contrat');
            });

            // Backfill: une version brouillon par contrat ayant déjà des tâches
            $contratIds = DB::table('plannings')->distinct()->pluck('id_contrat');
            foreach ($contratIds as $contratId) {
                $versionId = DB::table('planning_versions')->insertGetId([
                    'contrat_id' => $contratId,
                    'version' => 1,
                    'statut' => 'brouillon',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('plannings')
                    ->where('id_contrat', $contratId)
                    ->update(['planning_version_id' => $versionId]);
            }

            Schema::table('plannings', function (Blueprint $table) {
                $table->foreign('planning_version_id')
                    ->references('id')
                    ->on('planning_versions')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('plannings') && Schema::hasColumn('plannings', 'planning_version_id')) {
            Schema::table('plannings', function (Blueprint $table) {
                $table->dropForeign(['planning_version_id']);
                $table->dropColumn('planning_version_id');
            });
        }
        Schema::dropIfExists('planning_versions');
    }
};

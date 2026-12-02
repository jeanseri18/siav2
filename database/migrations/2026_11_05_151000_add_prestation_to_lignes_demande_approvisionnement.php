<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DAP mixte : lignes prestation (sans article) + designation libre.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->dropForeignIfExists('lignes_demande_approvisionnement', 'article_id');

        Schema::table('lignes_demande_approvisionnement', function (Blueprint $table) {
            $table->unsignedBigInteger('article_id')->nullable()->change();
            if (! Schema::hasColumn('lignes_demande_approvisionnement', 'designation')) {
                $table->string('designation', 500)->nullable()->after('article_id');
            }
        });

        Schema::table('lignes_demande_approvisionnement', function (Blueprint $table) {
            $table->foreign('article_id')
                ->references('id')
                ->on('articles')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        $this->dropForeignIfExists('lignes_demande_approvisionnement', 'article_id');
        if (Schema::hasColumn('lignes_demande_approvisionnement', 'designation')) {
            Schema::table('lignes_demande_approvisionnement', function (Blueprint $table) {
                $table->dropColumn('designation');
            });
        }
        Schema::table('lignes_demande_approvisionnement', function (Blueprint $table) {
            $table->unsignedBigInteger('article_id')->nullable(false)->change();
        });
        Schema::table('lignes_demande_approvisionnement', function (Blueprint $table) {
            $table->foreign('article_id')->references('id')->on('articles')->cascadeOnDelete();
        });
    }

    private function dropForeignIfExists(string $table, string $column): void
    {
        $db = Schema::getConnection()->getDatabaseName();
        $constraints = DB::select(
            'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$db, $table, $column]
        );

        foreach ($constraints as $row) {
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$row->CONSTRAINT_NAME}`");
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demande_cotations', function (Blueprint $table) {
            if (! Schema::hasColumn('demande_cotations', 'approuve_par_id')) {
                $table->unsignedBigInteger('approuve_par_id')->nullable()->after('statut');
            }
            if (! Schema::hasColumn('demande_cotations', 'approuve_le')) {
                $table->timestamp('approuve_le')->nullable()->after('approuve_par_id');
            }
            if (! Schema::hasColumn('demande_cotations', 'valide_par_id')) {
                $table->unsignedBigInteger('valide_par_id')->nullable()->after('approuve_le');
            }
            if (! Schema::hasColumn('demande_cotations', 'valide_le')) {
                $table->timestamp('valide_le')->nullable()->after('valide_par_id');
            }
        });

        Schema::table('demande_cotations', function (Blueprint $table) {
            if (Schema::hasColumn('demande_cotations', 'approuve_par_id') && ! $this->foreignExists('demande_cotations_approuve_par_id_foreign')) {
                $table->foreign('approuve_par_id', 'demande_cotations_approuve_par_id_foreign')
                    ->references('id')->on('users')->nullOnDelete();
            }
            if (Schema::hasColumn('demande_cotations', 'valide_par_id') && ! $this->foreignExists('demande_cotations_valide_par_id_foreign')) {
                $table->foreign('valide_par_id', 'demande_cotations_valide_par_id_foreign')
                    ->references('id')->on('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('demande_cotations', function (Blueprint $table) {
            if ($this->foreignExists('demande_cotations_approuve_par_id_foreign')) {
                $table->dropForeign('demande_cotations_approuve_par_id_foreign');
            }
            if ($this->foreignExists('demande_cotations_valide_par_id_foreign')) {
                $table->dropForeign('demande_cotations_valide_par_id_foreign');
            }
            foreach (['approuve_par_id', 'approuve_le', 'valide_par_id', 'valide_le'] as $column) {
                if (Schema::hasColumn('demande_cotations', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    private function foreignExists(string $name): bool
    {
        $row = \Illuminate\Support\Facades\DB::selectOne(
            'SELECT COUNT(*) AS c FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
            ['demande_cotations', $name, 'FOREIGN KEY']
        );

        return (int) ($row->c ?? 0) > 0;
    }
};

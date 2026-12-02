<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bon_commandes', function (Blueprint $table) {
            if (! Schema::hasColumn('bon_commandes', 'demande_depense_id')) {
                $table->unsignedBigInteger('demande_depense_id')->nullable()->after('demande_cotation_id');
            }
        });

        Schema::table('bon_commandes', function (Blueprint $table) {
            if (Schema::hasColumn('bon_commandes', 'demande_depense_id')
                && ! $this->foreignExists('bon_commandes_demande_depense_id_foreign')) {
                $table->foreign('demande_depense_id', 'bon_commandes_demande_depense_id_foreign')
                    ->references('id')->on('demandes_de_depenses')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('bon_commandes', function (Blueprint $table) {
            if ($this->foreignExists('bon_commandes_demande_depense_id_foreign')) {
                $table->dropForeign('bon_commandes_demande_depense_id_foreign');
            }
            if (Schema::hasColumn('bon_commandes', 'demande_depense_id')) {
                $table->dropColumn('demande_depense_id');
            }
        });
    }

    private function foreignExists(string $name): bool
    {
        $row = \Illuminate\Support\Facades\DB::selectOne(
            'SELECT COUNT(*) AS c FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
            ['bon_commandes', $name, 'FOREIGN KEY']
        );

        return (int) ($row->c ?? 0) > 0;
    }
};

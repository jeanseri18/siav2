<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lignes_demande_approvisionnement')) {
            return;
        }

        DB::statement('ALTER TABLE lignes_demande_approvisionnement MODIFY quantite_demandee DECIMAL(15,3) NOT NULL');
        DB::statement('ALTER TABLE lignes_demande_approvisionnement MODIFY quantite_approuvee DECIMAL(15,3) NULL');
    }

    public function down(): void
    {
        if (! Schema::hasTable('lignes_demande_approvisionnement')) {
            return;
        }

        DB::statement('ALTER TABLE lignes_demande_approvisionnement MODIFY quantite_demandee INT NOT NULL');
        DB::statement('ALTER TABLE lignes_demande_approvisionnement MODIFY quantite_approuvee INT NULL');
    }
};

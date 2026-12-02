<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE client_fournisseurs MODIFY mode_paiement VARCHAR(100) NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE client_fournisseurs MODIFY mode_paiement ENUM('Virement', 'Chèque', 'Espèces') NULL");
    }
};

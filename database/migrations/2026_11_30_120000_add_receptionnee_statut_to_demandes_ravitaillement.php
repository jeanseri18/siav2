<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE demandes_ravitaillement MODIFY statut ENUM('en_attente','approuvee','rejetee','en_cours','livree','receptionnee') NOT NULL DEFAULT 'en_attente'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE demandes_ravitaillement MODIFY statut ENUM('en_attente','approuvee','rejetee','en_cours','livree') NOT NULL DEFAULT 'en_attente'");
    }
};

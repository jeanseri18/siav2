<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('decomptes', function (Blueprint $table) {
            if (! Schema::hasColumn('decomptes', 'appliquer_tva')) {
                // null = décomptes historiques (comportement legacy) ; true/false = choix explicite à la création
                $table->boolean('appliquer_tva')->nullable()->after('pourcentage');
            }
        });
    }

    public function down(): void
    {
        Schema::table('decomptes', function (Blueprint $table) {
            if (Schema::hasColumn('decomptes', 'appliquer_tva')) {
                $table->dropColumn('appliquer_tva');
            }
        });
    }
};

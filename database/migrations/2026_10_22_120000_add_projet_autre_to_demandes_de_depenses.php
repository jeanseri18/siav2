<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('demandes_de_depenses')) {
            return;
        }
        if (Schema::hasColumn('demandes_de_depenses', 'projet_autre')) {
            return;
        }

        Schema::table('demandes_de_depenses', function (Blueprint $table) {
            $table->string('projet_autre')->nullable()->after('projet_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('demandes_de_depenses') || ! Schema::hasColumn('demandes_de_depenses', 'projet_autre')) {
            return;
        }

        Schema::table('demandes_de_depenses', function (Blueprint $table) {
            $table->dropColumn('projet_autre');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devis', function (Blueprint $table) {
            if (! Schema::hasColumn('devis', 'description')) {
                $table->text('description')->nullable()->after('nom_client');
            }
        });

        Schema::table('ventes', function (Blueprint $table) {
            if (! Schema::hasColumn('ventes', 'description')) {
                $table->text('description')->nullable()->after('nom_client');
            }
        });
    }

    public function down(): void
    {
        Schema::table('devis', function (Blueprint $table) {
            if (Schema::hasColumn('devis', 'description')) {
                $table->dropColumn('description');
            }
        });

        Schema::table('ventes', function (Blueprint $table) {
            if (Schema::hasColumn('ventes', 'description')) {
                $table->dropColumn('description');
            }
        });
    }
};

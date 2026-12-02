<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('taches', function (Blueprint $table) {
            if (! Schema::hasColumn('taches', 'image_2')) {
                $table->string('image_2')->nullable()->after('image');
            }
            if (! Schema::hasColumn('taches', 'image_3')) {
                $table->string('image_3')->nullable()->after('image_2');
            }
        });
    }

    public function down(): void
    {
        Schema::table('taches', function (Blueprint $table) {
            if (Schema::hasColumn('taches', 'image_3')) {
                $table->dropColumn('image_3');
            }
            if (Schema::hasColumn('taches', 'image_2')) {
                $table->dropColumn('image_2');
            }
        });
    }
};

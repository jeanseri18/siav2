<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plannings', function (Blueprint $table) {
            if (! Schema::hasColumn('plannings', 'id_rubrique')) {
                $table->unsignedBigInteger('id_rubrique')->nullable();
                $table->index('id_rubrique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('plannings', function (Blueprint $table) {
            if (Schema::hasColumn('plannings', 'id_rubrique')) {
                $table->dropIndex(['id_rubrique']);
                $table->dropColumn('id_rubrique');
            }
        });
    }
};

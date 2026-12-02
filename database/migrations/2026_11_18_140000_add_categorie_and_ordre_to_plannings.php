<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plannings', function (Blueprint $table) {
            if (! Schema::hasColumn('plannings', 'id_categorie')) {
                $table->unsignedBigInteger('id_categorie')->nullable()->after('id_souscategorie');
                $table->index('id_categorie');
            }
            if (! Schema::hasColumn('plannings', 'ordre')) {
                $table->unsignedInteger('ordre')->default(0)->after('id_categorie');
            }
        });
    }

    public function down(): void
    {
        Schema::table('plannings', function (Blueprint $table) {
            if (Schema::hasColumn('plannings', 'ordre')) {
                $table->dropColumn('ordre');
            }
            if (Schema::hasColumn('plannings', 'id_categorie')) {
                $table->dropIndex(['id_categorie']);
                $table->dropColumn('id_categorie');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demande_approvisionnements', function (Blueprint $table) {
            if (! Schema::hasColumn('demande_approvisionnements', 'objet_demande')) {
                $table->string('objet_demande', 500)->nullable()->after('date_reception');
            }
        });
    }

    public function down(): void
    {
        Schema::table('demande_approvisionnements', function (Blueprint $table) {
            if (Schema::hasColumn('demande_approvisionnements', 'objet_demande')) {
                $table->dropColumn('objet_demande');
            }
        });
    }
};

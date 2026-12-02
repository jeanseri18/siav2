<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prestation', function (Blueprint $table) {
            if (! Schema::hasColumn('prestation', 'retenue_reversee_at')) {
                $table->timestamp('retenue_reversee_at')->nullable()->after('retenue_garantie');
            }
            if (! Schema::hasColumn('prestation', 'montant_retenue_reversee')) {
                $table->decimal('montant_retenue_reversee', 15, 2)->nullable()->after('retenue_reversee_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('prestation', function (Blueprint $table) {
            if (Schema::hasColumn('prestation', 'montant_retenue_reversee')) {
                $table->dropColumn('montant_retenue_reversee');
            }
            if (Schema::hasColumn('prestation', 'retenue_reversee_at')) {
                $table->dropColumn('retenue_reversee_at');
            }
        });
    }
};

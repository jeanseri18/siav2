<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tache_suspensions')) {
            Schema::create('tache_suspensions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tache_id')->constrained('taches')->cascadeOnDelete();
                $table->date('suspendu_le');
                $table->date('date_fin_avant')->nullable();
                $table->date('reprise_le')->nullable();
                $table->date('date_fin_nouvelle')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tache_suspensions');
    }
};

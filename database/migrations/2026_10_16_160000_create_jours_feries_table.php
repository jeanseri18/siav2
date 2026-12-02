<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('jours_feries')) {
            Schema::create('jours_feries', function (Blueprint $table) {
                $table->id();
                $table->date('date')->unique();
                $table->string('libelle');
                $table->unsignedSmallInteger('annee');
                $table->timestamps();

                $table->index('annee');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jours_feries');
    }
};

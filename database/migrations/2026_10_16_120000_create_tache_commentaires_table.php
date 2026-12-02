<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tache_commentaires')) {
            Schema::create('tache_commentaires', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tache_id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->text('commentaire');
                $table->timestamps();

                $table->foreign('tache_id')->references('id')->on('taches')->cascadeOnDelete();
                $table->index(['tache_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tache_commentaires');
    }
};

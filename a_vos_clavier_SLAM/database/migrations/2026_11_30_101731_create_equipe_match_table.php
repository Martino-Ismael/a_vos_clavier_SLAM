<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipe_match', function (Blueprint $table) {
            // PARTICIPER : MATCH (0,N) - EQUIPE (0,N), porte l'attribut score
            $table->foreignUuid('match_id')->constrained('matchs')->cascadeOnDelete();
            $table->foreignUuid('equipe_id')->constrained('equipes')->cascadeOnDelete();
            $table->integer('score')->default(0);
            $table->timestamps();

            $table->primary(['match_id', 'equipe_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipe_match');
    }
};

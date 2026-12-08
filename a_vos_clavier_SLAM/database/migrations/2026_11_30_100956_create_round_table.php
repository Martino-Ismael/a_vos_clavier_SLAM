<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rounds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tournoi_id')->constrained('tournois')->cascadeOnDelete();
            $table->unsignedInteger('numero_round');
            $table->timestamps();

            // Identification relative : un numéro de round est unique dans un tournoi
            $table->unique(['tournoi_id', 'numero_round']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rounds');
    }
};
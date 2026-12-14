<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Relie un joueur au compte de la personne qui joue : c'est ce qui permet
     * de savoir quelle est l'équipe de la personne connectée.
     * Unique : un compte n'a qu'un joueur, donc qu'une équipe.
     * Vide pour les joueurs ajoutés par un administrateur.
     */
    public function up(): void
    {
        Schema::table('joueurs', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->unique()->after('equipe_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('joueurs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};

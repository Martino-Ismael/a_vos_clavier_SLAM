<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * État de l'inscription d'une équipe au tournoi :
     * non_inscrite, en_attente (demandée par un membre), validee ou refusee
     * (décision d'un administrateur).
     */
    public function up(): void
    {
        Schema::table('equipes', function (Blueprint $table) {
            $table->string('inscription')->default('non_inscrite')->after('points_tournoi');
        });

        // Les équipes déjà en base sont celles du tournoi (EquipeSeeder) : elles sont inscrites
        DB::table('equipes')->update(['inscription' => 'validee']);
    }

    public function down(): void
    {
        Schema::table('equipes', function (Blueprint $table) {
            $table->dropColumn('inscription');
        });
    }
};

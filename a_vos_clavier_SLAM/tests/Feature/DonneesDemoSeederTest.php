<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DonneesDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Données de démonstration (php artisan db:seed --class=DonneesDemoSeeder).
 */
class DonneesDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_donnees_de_demonstration_remplissent_le_tournoi(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DonneesDemoSeeder::class);

        $this->assertSame(60, DB::table('joueurs')->count());
        $this->assertSame(4, DB::table('rounds')->count());
        $this->assertSame(11, DB::table('matchs')->count());
        $this->assertSame(16, DB::table('equipe_match')->count());

        // 5 joueurs dans chaque équipe
        $this->assertSame([5], DB::table('joueurs')->groupBy('equipe_id')->selectRaw('count(*) as n')->pluck('n')->map(fn ($n) => (int) $n)->unique()->values()->all());

        $alienor = DB::table('equipes')->where('nom', "Lycée Aliénor d'Aquitaine")->first();
        $this->assertSame(6, (int) $alienor->points_tournoi);
        $this->assertSame(
            [13, 13],
            DB::table('equipe_match')->where('equipe_id', $alienor->id)->orderBy('score')->pluck('score')->map(fn ($s) => (int) $s)->all(),
        );
    }

    public function test_le_relancer_n_ajoute_rien_en_double(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DonneesDemoSeeder::class);
        $this->seed(DonneesDemoSeeder::class);

        $this->assertSame(4, DB::table('rounds')->count());
        $this->assertSame(60, DB::table('joueurs')->count());
    }

    public function test_le_seeder_principal_ne_lance_pas_la_demonstration(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, DB::table('rounds')->count());
        $this->assertSame(0, DB::table('joueurs')->count());
    }
}

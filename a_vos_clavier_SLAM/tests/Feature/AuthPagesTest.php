<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pages web de l'authentification : layout commun, connexion, inscription.
 *
 * Les formulaires sont envoyés à l'API par resources/js/auth.js : ces tests
 * vérifient le HTML servi par Laravel ; le contrat de l'API est vérifié par
 * ApiAuthenticationTest.
 */
class AuthPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    // ---------- Pages de connexion et d'inscription ----------

    public function test_un_visiteur_voit_la_page_de_connexion(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-api="/api/login"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_un_visiteur_voit_la_page_d_inscription(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('data-api="/api/register"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_une_personne_connectee_est_renvoyee_a_l_accueil(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/login')->assertRedirect('/');
        $this->get('/register')->assertRedirect('/');
    }

    // ---------- Bandeau commun (layout) ----------

    public function test_le_bandeau_propose_connexion_et_inscription_aux_visiteurs(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('ACC Tournament')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertDontSee('Se déconnecter');
    }

    public function test_le_bandeau_affiche_le_nom_et_la_deconnexion(): void
    {
        $alice = User::factory()->create(['name' => 'Alice Martin']);

        $this->actingAs($alice)
            ->get('/')
            ->assertOk()
            ->assertSee('Alice Martin')
            ->assertSee('data-logout', false)
            ->assertDontSee('href="'.route('login').'"', false)
            ->assertDontSee('Admin</span>', false);
    }

    // ---------- Accueil : boutons réservés aux administrateurs ----------

    public function test_seul_un_administrateur_voit_les_boutons_de_gestion(): void
    {
        $this->get('/')->assertDontSee('Paramètres du tournoi');

        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertDontSee('Paramètres du tournoi');

        $admin = User::factory()->create();
        $admin->assignRole('administrateur');

        $this->actingAs($admin)
            ->get('/')
            ->assertSee('Paramètres du tournoi')
            ->assertSee('Nouveau match')
            ->assertSee('Nouveau résultat')
            ->assertSee('Admin</span>', false);
    }
}

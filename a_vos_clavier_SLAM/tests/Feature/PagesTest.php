<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Méthodes qui affichent les pages : AuthController (connexion, inscription),
 * TeamController::create, PlayerController::dashboard, UserController::dashboard.
 */
class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    private function administrateur(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('administrateur');

        return $admin;
    }

    public function test_les_pages_de_connexion_et_d_inscription_s_affichent(): void
    {
        if (! Route::has('accueil')) {
            $this->markTestSkipped("Le bandeau commun a besoin de la route accueil (PR route-accueil).");
        }

        $this->get('/login')->assertOk()->assertSee('data-api="/api/login"', false);
        $this->get('/register')->assertOk()->assertSee('data-api="/api/register"', false);
    }

    public function test_un_visiteur_est_renvoye_vers_la_connexion(): void
    {
        foreach (['/dashboard', '/admin', '/equipes/creer'] as $page) {
            $this->get($page)->assertRedirect(route('login'));
        }
    }

    public function test_l_administration_est_refusee_a_un_compte_sans_role_administrateur(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_les_dashboards_s_affichent_quand_leurs_vues_existent(): void
    {
        if (! view()->exists('joueur.dashboard') || ! view()->exists('admin.dashboard')) {
            $this->markTestSkipped('Les vues joueur.dashboard et admin.dashboard arrivent avec la PR des vues.');
        }

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();
        $this->actingAs($this->administrateur())->get('/admin')->assertOk();
    }
}

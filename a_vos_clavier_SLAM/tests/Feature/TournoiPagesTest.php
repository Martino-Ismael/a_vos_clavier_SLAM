<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pages du tournoi : qui peut ouvrir quoi.
 *
 * Le contenu de ces pages est construit en JavaScript (resources/js/tournoi,
 * resources/js/gestion) : ces tests vérifient l'accès et le conteneur servi
 * par Laravel. Les actions elles-mêmes seront protégées par l'API.
 */
class TournoiPagesTest extends TestCase
{
    use RefreshDatabase;

    /** URL de chaque page de gestion => vue JavaScript qu'elle contient */
    private const PAGES_DE_GESTION = [
        '/gestion/tournoi' => 'gestion-tournoi',
        '/gestion/equipes' => 'gestion-equipes',
        '/gestion/equipes/nouvelle' => 'creer-equipe',
    ];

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

    public function test_les_scores_et_le_bracket_sont_publics(): void
    {
        $this->get('/scores')->assertOk()->assertSee('data-vue="scores"', false);
        $this->get('/bracket')->assertOk()->assertSee('data-vue="bracket"', false);
    }

    public function test_un_visiteur_est_renvoye_vers_la_connexion(): void
    {
        foreach (array_keys(self::PAGES_DE_GESTION) as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_un_compte_sans_role_administrateur_est_refuse(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (array_keys(self::PAGES_DE_GESTION) as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_un_administrateur_ouvre_les_pages_de_gestion(): void
    {
        $this->actingAs($this->administrateur());

        foreach (self::PAGES_DE_GESTION as $url => $vue) {
            $this->get($url)
                ->assertOk()
                ->assertSee('data-vue="'.$vue.'"', false)
                ->assertSee('Équipes et joueurs'); // le sous-menu de gestion
        }
    }

    public function test_le_lien_gestion_n_apparait_que_pour_les_administrateurs(): void
    {
        $lien = 'href="'.route('gestion.tournoi').'"';

        $this->get('/')->assertDontSee($lien, false);
        $this->actingAs(User::factory()->create())->get('/')->assertDontSee($lien, false);
        $this->actingAs($this->administrateur())->get('/')->assertSee($lien, false);
    }

    public function test_l_accueil_mene_aux_scores_et_au_bracket(): void
    {
        $this->get('/')
            ->assertSee('href="'.route('scores').'"', false)
            ->assertSee('href="'.route('bracket').'"', false);
    }
}

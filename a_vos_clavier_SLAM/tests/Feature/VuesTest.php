<?php

namespace Tests\Feature;

use App\Http\Controllers\PlayerController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TournamentController;
use App\Http\Controllers\UserController;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Vues du tournoi, de l'administration et du joueur.
 *
 * Le contenu de ces pages est construit en JavaScript (resources/js) à partir
 * de l'API. Ces tests vérifient le HTML servi par Laravel :
 *  - les tests « vue » affichent directement les vues Blade : ils marchent
 *    déjà, même sans contrôleurs ;
 *  - les tests « page » passent par les routes de routes/web.php : ils sont
 *    ignorés (skipped) tant que la méthode du contrôleur qui affiche la page
 *    n'existe pas, et s'activent tout seuls dès qu'elle est écrite.
 */
class VuesTest extends TestCase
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

    private function exigerPage(string $classe, string $methode): void
    {
        if (! method_exists($classe, $methode)) {
            $this->markTestSkipped(class_basename($classe)."::{$methode}() n'existe pas encore : ce test s'activera quand elle sera écrite.");
        }
    }

    // ---------- Vues (rendu direct, sans contrôleur) ----------

    public function test_la_vue_des_scores_sert_au_tournoi_a_un_round_et_a_un_match(): void
    {
        $this->view('tournoi.scores')
            ->assertSee('data-vue="scores"', false)
            ->assertDontSee('data-round=', false)
            ->assertDontSee('data-match=', false);

        $this->view('tournoi.scores', ['round' => (object) ['id' => 'id-du-round']])
            ->assertSee('data-round="id-du-round"', false);

        $this->view('tournoi.scores', ['match' => (object) ['id' => 'id-du-match']])
            ->assertSee('data-match="id-du-match"', false);
    }

    public function test_la_vue_du_bracket(): void
    {
        $this->view('tournoi.bracket')->assertSee('data-vue="bracket"', false);
    }

    public function test_la_vue_admin_contient_toutes_les_sections(): void
    {
        $this->actingAs($this->administrateur());

        $vue = $this->view('admin.dashboard')->assertSee('data-vue="admin"', false);

        foreach (['parametres', 'matchs', 'classement', 'equipes', 'utilisateurs'] as $ancre) {
            $vue->assertSee('href="#'.$ancre.'"', false);
        }
    }

    public function test_les_vues_joueur_connaissent_la_personne_connectee(): void
    {
        $alice = User::factory()->create(['name' => 'Alice Martin', 'email' => 'alice@exemple.test']);
        $this->actingAs($alice);

        foreach (['joueur.dashboard' => 'dashboard-joueur', 'equipes.creer' => 'equipe-creer'] as $vue => $conteneur) {
            $this->view($vue)
                ->assertSee('data-vue="'.$conteneur.'"', false)
                ->assertSee('data-utilisateur-id="'.$alice->id.'"', false)
                ->assertSee('data-utilisateur-nom="Alice Martin"', false)
                ->assertSee('data-utilisateur-email="alice@exemple.test"', false);
        }
    }

    public function test_le_bandeau_et_l_accueil_menent_aux_bonnes_pages(): void
    {
        $scores = 'href="'.route('scores.tournoi').'"';
        $bracket = 'href="'.route('bracket').'"';
        $monEquipe = 'href="'.route('dashboard').'"';
        $admin = 'href="'.route('admin.dashboard').'"';

        // Visiteur : scores et bracket seulement
        $this->view('accueil')
            ->assertSee($scores, false)
            ->assertSee($bracket, false)
            ->assertDontSee($monEquipe, false)
            ->assertDontSee($admin, false);

        // Joueur : en plus, son équipe
        $this->actingAs(User::factory()->create());
        $this->view('accueil')
            ->assertSee($monEquipe, false)
            ->assertDontSee($admin, false);

        // Administrateur : en plus, l'administration et les boutons de l'accueil
        $this->actingAs($this->administrateur());
        $this->view('accueil')
            ->assertSee($admin, false)
            ->assertSee(route('admin.dashboard').'#parametres', false)
            ->assertSee(route('admin.dashboard').'#matchs', false);
    }

    // ---------- Pages (routes de routes/web.php, actives quand la méthode du contrôleur existe) ----------

    public function test_les_pages_des_scores_et_du_bracket_sont_publiques(): void
    {
        $this->exigerPage(TournamentController::class, 'scoresTournoi');
        $this->exigerPage(TournamentController::class, 'bracket');

        $this->get(route('scores.tournoi'))->assertOk()->assertSee('data-vue="scores"', false);
        $this->get(route('bracket'))->assertOk()->assertSee('data-vue="bracket"', false);
    }

    public function test_la_page_admin_est_reservee_aux_administrateurs(): void
    {
        $this->exigerPage(UserController::class, 'dashboard');

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->administrateur())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-vue="admin"', false);
    }

    public function test_le_dashboard_joueur_demande_une_connexion(): void
    {
        $this->exigerPage(PlayerController::class, 'dashboard');

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-vue="dashboard-joueur"', false);
    }

    public function test_la_creation_d_equipe_demande_une_connexion(): void
    {
        $this->exigerPage(TeamController::class, 'create');

        $this->get(route('equipes.create'))->assertRedirect(route('login'));
    }
}

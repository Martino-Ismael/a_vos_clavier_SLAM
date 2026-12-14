<?php

namespace Tests\Feature;

use App\Models\Equipe;
use App\Models\Jeu;
use App\Models\Rencontre;
use App\Models\Round;
use App\Models\Tournoi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Données JSON des scores et du bracket en direct (TournamentController,
 * routes 4 et 5), en consultation libre :
 *
 *   GET /api/scores                   le tournoi, le classement, les rounds et leurs matchs
 *   GET /api/bracket                  les mêmes données, pour le bracket
 *   GET /api/rounds/{round}/scores    un round et ses matchs
 *   GET /api/matchs/{match}/scores    un match
 */
class ScoresApiTest extends TestCase
{
    use RefreshDatabase;

    private Tournoi $tournoi;

    private Equipe $alienor;

    private Equipe $veniseVerte;

    private Round $quarts;

    private Rencontre $match;

    protected function setUp(): void
    {
        parent::setUp();

        $jeu = Jeu::factory()->create(['titre' => 'Counter-Strike 2']);
        $this->tournoi = Tournoi::factory()->for($jeu)->create(['nom' => 'Tournoi CS2', 'actif' => true]);

        $this->alienor = Equipe::factory()->for($this->tournoi)->create(['nom' => "Lycée Aliénor d'Aquitaine", 'points_tournoi' => 6]);
        $this->veniseVerte = Equipe::factory()->for($this->tournoi)->create(['nom' => 'Lycée de la Venise Verte', 'points_tournoi' => 3]);

        // Le round 2 est créé avant le round 1 : l'API doit quand même les trier
        $this->quarts = Round::factory()->for($this->tournoi)->create(['numero_round' => 2]);
        Round::factory()->for($this->tournoi)->create(['numero_round' => 1]);

        $this->match = Rencontre::factory()->for($this->quarts)->create(['numero_match' => 1]);
        $this->match->equipes()->attach([
            $this->alienor->id => ['score' => 13],
            $this->veniseVerte->id => ['score' => 9],
        ]);
    }

    public function test_les_scores_donnent_le_tournoi_le_classement_et_les_rounds_dans_l_ordre(): void
    {
        $this->getJson('/api/scores')
            ->assertOk()
            ->assertJsonPath('tournoi.id', $this->tournoi->id)
            ->assertJsonPath('tournoi.nom', 'Tournoi CS2')
            ->assertJsonPath('tournoi.actif', true)
            ->assertJsonPath('tournoi.jeu.titre', 'Counter-Strike 2')
            ->assertJsonCount(2, 'equipes')
            ->assertJsonFragment(['nom' => "Lycée Aliénor d'Aquitaine", 'points_tournoi' => 6])
            ->assertJsonPath('rounds.0.numero_round', 1)
            ->assertJsonPath('rounds.0.matchs', [])
            ->assertJsonPath('rounds.1.numero_round', 2)
            ->assertJsonPath('rounds.1.matchs.0.id', $this->match->id)
            ->assertJsonPath('rounds.1.matchs.0.equipes.0.nom', "Lycée Aliénor d'Aquitaine")
            ->assertJsonPath('rounds.1.matchs.0.equipes.0.score', 13)
            ->assertJsonPath('rounds.1.matchs.0.equipes.1.score', 9);
    }

    public function test_le_bracket_donne_les_memes_donnees_que_les_scores(): void
    {
        $this->assertSame(
            $this->getJson('/api/scores')->assertOk()->json(),
            $this->getJson('/api/bracket')->assertOk()->json(),
        );
    }

    public function test_le_tournoi_actif_est_celui_qui_est_affiche(): void
    {
        $this->tournoi->update(['actif' => false]);
        $actif = Tournoi::factory()->create(['nom' => 'Tournoi actif', 'actif' => true]);

        $this->getJson('/api/scores')->assertOk()->assertJsonPath('tournoi.id', $actif->id);
    }

    public function test_sans_tournoi_les_scores_repondent_404(): void
    {
        Tournoi::query()->delete();

        $this->getJson('/api/scores')->assertNotFound();
        $this->getJson('/api/bracket')->assertNotFound();
    }

    public function test_les_scores_d_un_round(): void
    {
        $this->getJson("/api/rounds/{$this->quarts->id}/scores")
            ->assertOk()
            ->assertJsonPath('tournoi.nom', 'Tournoi CS2')
            ->assertJsonPath('nombre_rounds', 2)
            ->assertJsonPath('round.id', $this->quarts->id)
            ->assertJsonPath('round.numero_round', 2)
            ->assertJsonPath('round.matchs.0.equipes.1.nom', 'Lycée de la Venise Verte');
    }

    public function test_les_scores_d_un_match(): void
    {
        $this->getJson("/api/matchs/{$this->match->id}/scores")
            ->assertOk()
            ->assertJsonPath('tournoi.jeu.titre', 'Counter-Strike 2')
            ->assertJsonPath('nombre_rounds', 2)
            ->assertJsonPath('round', ['id' => $this->quarts->id, 'numero_round' => 2])
            ->assertJsonPath('match.numero_match', 1)
            ->assertJsonPath('match.equipes.0.score', 13)
            ->assertJsonPath('match.equipes.1.score', 9);
    }

    public function test_un_round_ou_un_match_inconnu_repond_404(): void
    {
        $inconnu = (string) Str::uuid();

        $this->getJson("/api/rounds/{$inconnu}/scores")->assertNotFound();
        $this->getJson("/api/matchs/{$inconnu}/scores")->assertNotFound();
    }

    public function test_un_score_modifie_est_visible_au_rafraichissement_suivant(): void
    {
        $this->match->equipes()->updateExistingPivot($this->veniseVerte->id, ['score' => 14]);

        $this->getJson("/api/matchs/{$this->match->id}/scores")
            ->assertOk()
            ->assertJsonPath('match.equipes.1.score', 14);
    }
}

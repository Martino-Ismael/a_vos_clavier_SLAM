<?php

namespace Tests\Feature;

use App\Models\Equipe;
use App\Models\Rencontre;
use App\Models\Round;
use App\Models\Tournoi;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Contrat d'API du cahier des charges : C.7, partie matchs.
 *
 *   GET    /api/tournois/{tournoi}/matchs                 List matches for a tournament
 *   GET    /api/tournois/{tournoi}/matchs/{match}         Get a match in a tournament
 *   POST   /api/rounds/{round}/matchs                     Create a match in a round
 *   POST   /api/rounds/{round}/matchs/lot                 Create matches in a round
 *   DELETE /api/rounds/{round}/matchs/{match}             Delete a match in a round
 *   PUT    /api/tournois/{tournoi}/matchs/{match}/score   Update match points
 */
class MatchApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Tournoi $tournoi;

    private Round $round;

    private Equipe $equipeA;

    private Equipe $equipeB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('administrateur');

        $this->tournoi = Tournoi::factory()->create();
        $this->round = Round::factory()->for($this->tournoi)->create(['numero_round' => 1]);
        $this->equipeA = Equipe::factory()->for($this->tournoi)->create();
        $this->equipeB = Equipe::factory()->for($this->tournoi)->create();
    }

    private function matchEntreAetB(): Rencontre
    {
        $match = Rencontre::factory()->for($this->round)->create(['numero_match' => 1]);
        $match->equipes()->attach([$this->equipeA->id => ['score' => 2], $this->equipeB->id => ['score' => 1]]);

        return $match;
    }

    public function test_la_liste_donne_les_equipes_et_leurs_scores(): void
    {
        $match = $this->matchEntreAetB();

        $reponse = $this->getJson("/api/tournois/{$this->tournoi->id}/matchs")
            ->assertOk()
            ->assertJsonPath('data.0.id', $match->id)
            ->assertJsonCount(2, 'data.0.equipes');

        $scores = collect($reponse->json('data.0.equipes'))->pluck('score', 'id');
        $this->assertSame(2, $scores[$this->equipeA->id]);
        $this->assertSame(1, $scores[$this->equipeB->id]);
    }

    public function test_un_match_d_un_autre_tournoi_repond_404(): void
    {
        $matchAilleurs = Rencontre::factory()->create();

        $this->getJson("/api/tournois/{$this->tournoi->id}/matchs/{$matchAilleurs->id}")
            ->assertNotFound();
    }

    public function test_un_administrateur_cree_un_match_et_recoit_le_round(): void
    {
        $id = (string) Str::uuid();

        $this->actingAs($this->admin)
            ->postJson("/api/rounds/{$this->round->id}/matchs", [
                'id' => $id,
                'numero_match' => 1,
                'equipes' => [$this->equipeA->id, $this->equipeB->id],
            ])
            ->assertCreated()
            ->assertJsonPath('data.id', $this->round->id)
            ->assertJsonPath('data.matchs', [$id]);

        $this->assertDatabaseHas('equipe_match', ['match_id' => $id, 'equipe_id' => $this->equipeA->id, 'score' => 0]);
    }

    public function test_une_equipe_d_un_autre_tournoi_ou_en_double_est_refusee(): void
    {
        $equipeAilleurs = Equipe::factory()->create();

        $this->actingAs($this->admin)
            ->postJson("/api/rounds/{$this->round->id}/matchs", [
                'id' => (string) Str::uuid(),
                'numero_match' => 1,
                'equipes' => [$this->equipeA->id, $equipeAilleurs->id],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('equipes.1');

        $this->actingAs($this->admin)
            ->postJson("/api/rounds/{$this->round->id}/matchs", [
                'id' => (string) Str::uuid(),
                'numero_match' => 1,
                'equipes' => [$this->equipeA->id, $this->equipeA->id],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('equipes');
    }

    public function test_un_administrateur_cree_un_lot_de_matchs(): void
    {
        $equipeC = Equipe::factory()->for($this->tournoi)->create();
        $equipeD = Equipe::factory()->for($this->tournoi)->create();

        $this->actingAs($this->admin)
            ->postJson("/api/rounds/{$this->round->id}/matchs/lot", ['matchs' => [
                ['id' => (string) Str::uuid(), 'numero_match' => 1, 'equipes' => [$this->equipeA->id, $this->equipeB->id]],
                ['id' => (string) Str::uuid(), 'numero_match' => 2, 'equipes' => [$equipeC->id, $equipeD->id]],
            ]])
            ->assertCreated()
            ->assertJsonCount(2, 'data.matchs');
    }

    public function test_un_lot_avec_deux_fois_le_meme_numero_ne_cree_rien(): void
    {
        $this->actingAs($this->admin)
            ->postJson("/api/rounds/{$this->round->id}/matchs/lot", ['matchs' => [
                ['id' => (string) Str::uuid(), 'numero_match' => 1, 'equipes' => [$this->equipeA->id, $this->equipeB->id]],
                ['id' => (string) Str::uuid(), 'numero_match' => 1, 'equipes' => [$this->equipeA->id, $this->equipeB->id]],
            ]])
            ->assertUnprocessable();

        $this->assertSame(0, $this->round->matchs()->count());
    }

    public function test_un_administrateur_supprime_un_match_et_recoit_le_round(): void
    {
        $match = $this->matchEntreAetB();

        $this->actingAs($this->admin)
            ->deleteJson("/api/rounds/{$this->round->id}/matchs/{$match->id}")
            ->assertOk()
            ->assertJsonPath('data.matchs', []);

        $this->assertModelMissing($match);
    }

    public function test_un_administrateur_met_a_jour_le_score_d_une_equipe(): void
    {
        $match = $this->matchEntreAetB();

        $this->actingAs($this->admin)
            ->putJson("/api/tournois/{$this->tournoi->id}/matchs/{$match->id}/score", [
                'equipe_id' => $this->equipeB->id,
                'score' => 5,
            ])
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseHas('equipe_match', ['match_id' => $match->id, 'equipe_id' => $this->equipeB->id, 'score' => 5]);
    }

    public function test_le_score_d_une_equipe_absente_du_match_est_refuse(): void
    {
        $match = $this->matchEntreAetB();
        $equipeC = Equipe::factory()->for($this->tournoi)->create();

        $this->actingAs($this->admin)
            ->putJson("/api/tournois/{$this->tournoi->id}/matchs/{$match->id}/score", [
                'equipe_id' => $equipeC->id,
                'score' => 5,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('equipe_id');
    }

    public function test_un_visiteur_ne_peut_pas_modifier_un_score(): void
    {
        $match = $this->matchEntreAetB();

        $this->putJson("/api/tournois/{$this->tournoi->id}/matchs/{$match->id}/score", [
            'equipe_id' => $this->equipeA->id,
            'score' => 9,
        ])->assertUnauthorized();
    }
}

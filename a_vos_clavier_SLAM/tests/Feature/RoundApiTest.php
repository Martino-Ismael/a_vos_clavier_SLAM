<?php

namespace Tests\Feature;

use App\Models\Rencontre;
use App\Models\Round;
use App\Models\Tournoi;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Contrat d'API du cahier des charges : C.7, partie rounds.
 *
 *   GET    /api/tournois/{tournoi}/rounds           List rounds for a tournament
 *   GET    /api/tournois/{tournoi}/rounds/{round}   Get a round in a tournament
 *   POST   /api/tournois/{tournoi}/rounds           Create rounds in a tournament (lot)
 *   DELETE /api/tournois/{tournoi}/rounds/{round}   Delete a round in a tournament
 */
class RoundApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Tournoi $tournoi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('administrateur');

        $this->tournoi = Tournoi::factory()->create();
    }

    public function test_la_liste_donne_id_nom_et_ids_des_matchs_de_chaque_round(): void
    {
        $round = Round::factory()->for($this->tournoi)->create(['numero_round' => 1]);
        $match = Rencontre::factory()->for($round)->create();

        $this->getJson("/api/tournois/{$this->tournoi->id}/rounds")
            ->assertOk()
            ->assertJsonPath('data.0.id', $round->id)
            ->assertJsonPath('data.0.nom', 'Round 1')
            ->assertJsonPath('data.0.matchs', [$match->id]);
    }

    public function test_un_round_d_un_autre_tournoi_repond_404(): void
    {
        $roundAilleurs = Round::factory()->create();

        $this->getJson("/api/tournois/{$this->tournoi->id}/rounds/{$roundAilleurs->id}")
            ->assertNotFound();
    }

    public function test_un_administrateur_cree_un_lot_de_rounds_et_recoit_le_tournoi(): void
    {
        $rounds = [
            ['id' => (string) Str::uuid(), 'numero_round' => 1],
            ['id' => (string) Str::uuid(), 'numero_round' => 2],
        ];

        $this->actingAs($this->admin)
            ->postJson("/api/tournois/{$this->tournoi->id}/rounds", ['rounds' => $rounds])
            ->assertCreated()
            ->assertJsonPath('data.id', $this->tournoi->id)
            ->assertJsonCount(2, 'data.rounds')
            ->assertJsonPath('data.rounds.0.id', $rounds[0]['id']);
    }

    public function test_un_numero_de_round_deja_pris_annule_tout_le_lot(): void
    {
        Round::factory()->for($this->tournoi)->create(['numero_round' => 1]);

        $this->actingAs($this->admin)
            ->postJson("/api/tournois/{$this->tournoi->id}/rounds", ['rounds' => [
                ['id' => (string) Str::uuid(), 'numero_round' => 2],
                ['id' => (string) Str::uuid(), 'numero_round' => 1],
            ]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('rounds.1.numero_round');

        $this->assertSame(1, $this->tournoi->rounds()->count());
    }

    public function test_un_administrateur_supprime_un_round_et_recoit_le_tournoi(): void
    {
        $round = Round::factory()->for($this->tournoi)->create();

        $this->actingAs($this->admin)
            ->deleteJson("/api/tournois/{$this->tournoi->id}/rounds/{$round->id}")
            ->assertOk()
            ->assertJsonPath('data.rounds', []);

        $this->assertModelMissing($round);
    }

    public function test_la_creation_est_refusee_a_un_compte_non_administrateur(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson("/api/tournois/{$this->tournoi->id}/rounds", ['rounds' => [
                ['id' => (string) Str::uuid(), 'numero_round' => 1],
            ]])
            ->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Contrat d'API du cahier des charges : C.5 « Gestion des joueurs ».
 *
 *   GET    /api/joueurs            List players (consultation libre)
 *   GET    /api/joueurs/{player}   Get a player
 *   POST   /api/joueurs            Create a player (administrateurs)
 *   PUT    /api/joueurs/{player}   Update a player (administrateurs)
 *   DELETE /api/joueurs/{player}   Delete a player (administrateurs)
 */
class PlayerApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Joueur $joueur;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('administrateur');

        $this->joueur = Equipe::factory()->create()->joueurs()->create(['tagname' => 'Kestrel']);
    }

    public function test_un_visiteur_liste_et_consulte_les_joueurs(): void
    {
        $this->getJson('/api/joueurs')
            ->assertOk()
            ->assertJsonPath('data.0.tagname', 'Kestrel');

        $this->getJson("/api/joueurs/{$this->joueur->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $this->joueur->id);
    }

    public function test_un_administrateur_modifie_et_supprime_un_joueur(): void
    {
        $this->actingAs($this->admin)
            ->putJson("/api/joueurs/{$this->joueur->id}", ['tagname' => 'Faucon'])
            ->assertOk()
            ->assertJsonPath('data.tagname', 'Faucon');

        $this->actingAs($this->admin)
            ->deleteJson("/api/joueurs/{$this->joueur->id}")
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertModelMissing($this->joueur);
    }

    public function test_l_ecriture_est_refusee_aux_visiteurs_et_aux_non_administrateurs(): void
    {
        $this->putJson("/api/joueurs/{$this->joueur->id}", ['tagname' => 'Pirate'])
            ->assertUnauthorized();

        $this->actingAs(User::factory()->create())
            ->deleteJson("/api/joueurs/{$this->joueur->id}")
            ->assertForbidden();

        $this->assertModelExists($this->joueur);
    }
}

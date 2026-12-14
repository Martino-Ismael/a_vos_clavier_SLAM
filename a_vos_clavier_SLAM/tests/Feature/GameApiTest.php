<?php

namespace Tests\Feature;

use App\Models\Jeu;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Contrat d'API du cahier des charges : C.6 « Gestion des jeux ».
 *
 *   GET    /api/jeux         List games (consultation libre)
 *   POST   /api/jeux         Create a game : 201 avec le jeu ajouté
 *   GET    /api/jeux/{jeu}   Get a game
 *   PUT    /api/jeux/{jeu}   Update a game
 *   DELETE /api/jeux/{jeu}   Delete a game : message de succès
 */
class GameApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('administrateur');
    }

    public function test_un_visiteur_liste_et_consulte_les_jeux(): void
    {
        $jeu = Jeu::factory()->create(['titre' => 'Rocket League']);

        $this->getJson('/api/jeux')
            ->assertOk()
            ->assertJsonPath('data.0.titre', 'Rocket League');

        $this->getJson("/api/jeux/{$jeu->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $jeu->id)
            ->assertJsonStructure(['data' => ['id', 'titre', 'url_image']]);
    }

    public function test_un_administrateur_cree_un_jeu_et_recoit_201(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/jeux', ['titre' => 'League of Legends', 'url_image' => 'images/jeux/lol.png'])
            ->assertCreated()
            ->assertJsonPath('data.titre', 'League of Legends');

        $this->assertDatabaseHas('jeux', ['titre' => 'League of Legends']);
    }

    public function test_un_jeu_sans_titre_est_refuse(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/jeux', ['url_image' => 'images/jeux/lol.png'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('titre');
    }

    public function test_un_administrateur_modifie_un_seul_champ_d_un_jeu(): void
    {
        $jeu = Jeu::factory()->create(['titre' => 'Ancien titre']);

        $this->actingAs($this->admin)
            ->putJson("/api/jeux/{$jeu->id}", ['titre' => 'Nouveau titre'])
            ->assertOk()
            ->assertJsonPath('data.titre', 'Nouveau titre')
            ->assertJsonPath('data.url_image', $jeu->url_image);
    }

    public function test_un_administrateur_supprime_un_jeu(): void
    {
        $jeu = Jeu::factory()->create();

        $this->actingAs($this->admin)
            ->deleteJson("/api/jeux/{$jeu->id}")
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertModelMissing($jeu);
    }

    public function test_l_ecriture_est_refusee_aux_visiteurs_et_aux_non_administrateurs(): void
    {
        $donnees = ['titre' => 'Valorant', 'url_image' => 'images/jeux/valorant.png'];

        $this->postJson('/api/jeux', $donnees)->assertUnauthorized();

        $this->actingAs(User::factory()->create())
            ->postJson('/api/jeux', $donnees)
            ->assertForbidden();

        $this->assertDatabaseMissing('jeux', ['titre' => 'Valorant']);
    }
}

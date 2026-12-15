<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Contrat d'API du cahier des charges : C.2 « Gestion des utilisateurs ».
 *
 *   GET /api/users/{user}            Get a user by id (personne connectée)
 *   PUT /api/users/{user}            Update user details (son compte, ou administrateur)
 *   PUT /api/users/{user}/password   Update user password (8 à 48 caractères)
 */
class UserApiTest extends TestCase
{
    use RefreshDatabase;

    private User $alice;

    private User $bob;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->alice = User::factory()->create(['email' => 'alice@exemple.test']);
        $this->bob = User::factory()->create();
    }

    public function test_get_a_user_by_id_renvoie_seulement_les_informations_publiques(): void
    {
        $this->actingAs($this->bob)
            ->getJson("/api/users/{$this->alice->id}")
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $this->alice->id,
                'email' => 'alice@exemple.test',
                'name' => $this->alice->name,
            ]]);
    }

    public function test_un_visiteur_recoit_401(): void
    {
        $this->getJson("/api/users/{$this->alice->id}")->assertUnauthorized();
    }

    public function test_chacun_modifie_son_compte_mais_pas_celui_des_autres(): void
    {
        $this->actingAs($this->alice)
            ->putJson("/api/users/{$this->alice->id}", ['name' => 'Alice Martin'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Alice Martin');

        $this->actingAs($this->bob)
            ->putJson("/api/users/{$this->alice->id}", ['name' => 'Pirate'])
            ->assertForbidden();

        $this->assertSame('Alice Martin', $this->alice->fresh()->name);
    }

    public function test_un_administrateur_modifie_le_compte_d_un_autre(): void
    {
        $this->bob->assignRole('administrateur');

        $this->actingAs($this->bob)
            ->putJson("/api/users/{$this->alice->id}", ['email' => 'alice.martin@exemple.test'])
            ->assertOk()
            ->assertJsonPath('data.email', 'alice.martin@exemple.test');
    }

    public function test_le_mot_de_passe_change_et_doit_faire_entre_8_et_48_caracteres(): void
    {
        $this->actingAs($this->alice)
            ->putJson("/api/users/{$this->alice->id}/password", ['password' => 'court'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->actingAs($this->alice)
            ->putJson("/api/users/{$this->alice->id}/password", ['password' => 'NouveauSecret1'])
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertTrue(Hash::check('NouveauSecret1', $this->alice->fresh()->password));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Colonnes joueurs.user_id et equipes.inscription, et EquipePolicy
 * (routes 6 et 8 : créer, rejoindre et gérer son équipe).
 */
class EquipePolicyTest extends TestCase
{
    use RefreshDatabase;

    private function joueurDans(Equipe $equipe, User $user): Joueur
    {
        return $equipe->joueurs()->create(['tagname' => 'Kestrel', 'user_id' => $user->id]);
    }

    public function test_une_personne_sans_equipe_peut_en_creer_ou_en_rejoindre_une(): void
    {
        $personne = User::factory()->create();
        $equipe = Equipe::factory()->create();

        $this->assertTrue($personne->can('create', Equipe::class));
        $this->assertTrue($personne->can('rejoindre', $equipe));
        $this->assertFalse($personne->can('update', $equipe));
    }

    public function test_un_membre_gere_son_equipe_seulement_et_ne_peut_pas_en_avoir_une_deuxieme(): void
    {
        $membre = User::factory()->create();
        $sienne = Equipe::factory()->create();
        $autre = Equipe::factory()->create();
        $this->joueurDans($sienne, $membre);

        $this->assertTrue($membre->can('update', $sienne));
        $this->assertFalse($membre->can('update', $autre));
        $this->assertFalse($membre->can('create', Equipe::class));
        $this->assertFalse($membre->can('rejoindre', $autre));
        $this->assertTrue($membre->joueur->equipe->is($sienne));
    }

    public function test_une_nouvelle_equipe_n_est_pas_encore_inscrite(): void
    {
        $this->assertSame('non_inscrite', Equipe::factory()->create()->fresh()->inscription);
    }

    public function test_les_12_equipes_du_seeder_sont_inscrites(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(12, DB::table('equipes')->where('inscription', 'validee')->count());
    }

    public function test_supprimer_un_compte_garde_son_joueur_dans_l_equipe(): void
    {
        $personne = User::factory()->create();
        $joueur = $this->joueurDans(Equipe::factory()->create(), $personne);

        $personne->delete();

        $this->assertNull($joueur->fresh()->user_id);
    }
}

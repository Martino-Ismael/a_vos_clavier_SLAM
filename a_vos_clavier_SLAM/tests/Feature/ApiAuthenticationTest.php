<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Contrat d'API du cahier des charges : authentification.
 *
 *   POST /api/login     200 si réussi, 401 sinon
 *   POST /api/register  201 si réussi, 401 sinon (nom, e-mail et mot de passe obligatoires)
 *   GET  /api/user      informations publiques (id, e-mail, nom), 401 pour un visiteur
 *   POST /api/logout    204
 *
 * La session contient l'authentification : le cookie de session sert de jeton.
 * Créer, modifier et supprimer des données est réservé aux administrateurs.
 *
 * Chaque test PRÉPARE, AGIT, puis VÉRIFIE.
 */
class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private User $alice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        // Le mot de passe créé par la factory est « password ».
        $this->alice = User::factory()->create(['email' => 'alice@exemple.test']);
    }

    // ---------- User login ----------

    public function test_une_connexion_valide_repond_200_et_ouvre_une_session(): void
    {
        $this->postJson('/api/login', ['email' => 'alice@exemple.test', 'password' => 'password'])
            ->assertOk();

        $this->assertAuthenticatedAs($this->alice);
    }

    public function test_l_api_repond_en_json_meme_sans_en_tete_accept(): void
    {
        // post() et non postJson() : aucun en-tête Accept, comme Postman ou curl
        $this->post('/api/login', ['email' => 'alice@exemple.test', 'password' => 'password'])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_un_mauvais_mot_de_passe_repond_401(): void
    {
        $this->postJson('/api/login', ['email' => 'alice@exemple.test', 'password' => 'mot-de-passe-faux'])
            ->assertUnauthorized()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_un_compte_inconnu_repond_401(): void
    {
        $this->postJson('/api/login', ['email' => 'inconnu@exemple.test', 'password' => 'password'])
            ->assertUnauthorized();

        $this->assertGuest();
    }

    public function test_la_connexion_est_bloquee_apres_cinq_echecs(): void
    {
        $identifiants = ['email' => 'alice@exemple.test', 'password' => 'mauvais-mot-de-passe'];

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/login', $identifiants)->assertUnauthorized();
        }

        $this->postJson('/api/login', $identifiants)->assertStatus(429);
        $this->assertGuest();
    }

    // ---------- Register a new user ----------

    public function test_l_inscription_repond_201_et_ouvre_une_session(): void
    {
        $this->postJson('/api/register', $this->inscription('nouveau@exemple.test'))
            ->assertCreated();

        // Effet de bord : la session contient l'authentification
        $this->assertAuthenticated();

        $compte = User::where('email', 'nouveau@exemple.test')->firstOrFail();
        $this->assertSame('Nouvel Inscrit', $compte->name);
        $this->assertNotSame('Secret123!', $compte->password, 'Le mot de passe ne doit jamais être stocké en clair.');
        $this->assertTrue(Hash::check('Secret123!', $compte->password));
    }

    public function test_le_nom_est_obligatoire(): void
    {
        $this->postJson('/api/register', ['email' => 'sans.nom@exemple.test', 'password' => 'Secret123!'])
            ->assertUnauthorized()
            ->assertJsonValidationErrors('name');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'sans.nom@exemple.test']);
    }

    public function test_une_inscription_refusee_repond_401(): void
    {
        // E-mail déjà utilisé
        $this->postJson('/api/register', $this->inscription('alice@exemple.test'))
            ->assertUnauthorized()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_le_mot_de_passe_fait_entre_8_et_48_caracteres(): void
    {
        $this->postJson('/api/register', $this->inscription('court@exemple.test', 'Court1!'))
            ->assertUnauthorized()
            ->assertJsonValidationErrors('password');

        $this->postJson('/api/register', $this->inscription('long@exemple.test', str_repeat('a', 49)))
            ->assertUnauthorized()
            ->assertJsonValidationErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'court@exemple.test']);
        $this->assertDatabaseMissing('users', ['email' => 'long@exemple.test']);

        // 48 caractères : la limite haute est acceptée
        $this->postJson('/api/register', $this->inscription('limite@exemple.test', str_repeat('a', 48)))
            ->assertCreated();
    }

    public function test_un_compte_inscrit_n_est_pas_administrateur_meme_s_il_le_demande(): void
    {
        $this->postJson('/api/register', $this->inscription('attaquant@exemple.test') + ['role' => 'administrateur'])
            ->assertCreated();

        $attaquant = User::where('email', 'attaquant@exemple.test')->firstOrFail();
        $this->assertFalse($attaquant->hasRole('administrateur'), 'Le rôle envoyé par le client a été accepté.');
        $this->assertFalse($attaquant->can('gerer-donnees'));
    }

    // ---------- Get the current authenticated user ----------

    public function test_l_utilisateur_connecte_obtient_ses_informations_publiques(): void
    {
        // Exactement id, e-mail et nom : ni mot de passe, ni jeton, ni rôles
        $this->actingAs($this->alice)
            ->getJson('/api/user')
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $this->alice->id,
                'email' => 'alice@exemple.test',
                'name' => $this->alice->name,
            ]]);
    }

    public function test_un_visiteur_recoit_401_sur_l_utilisateur_courant(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_le_cookie_de_session_sert_de_jeton(): void
    {
        // Après la connexion, la requête suivante est reconnue sans renvoyer le mot de passe
        $this->postJson('/api/login', ['email' => 'alice@exemple.test', 'password' => 'password'])
            ->assertOk();

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.email', 'alice@exemple.test');

        // Après la déconnexion, la session est détruite : elle n'identifie plus personne
        $this->postJson('/api/logout')->assertStatus(204);

        $this->getJson('/api/user')->assertUnauthorized();
    }

    // ---------- Écriture réservée aux administrateurs ----------

    public function test_l_ecriture_est_reservee_aux_administrateurs(): void
    {
        // PRÉPARER : les routes des données n'existent pas encore. Cette route
        // d'essai a exactement la protection du groupe d'écriture de routes/web.php.
        Route::middleware(['web', 'auth', 'permission:gerer-donnees'])
            ->post('/api/essai-ecriture', fn () => response()->json(['cree' => true], 201));

        $admin = User::factory()->create();
        $admin->assignRole('administrateur');

        // Visiteur : 401 ; compte connecté sans le rôle : 403 ; administrateur : la route s'exécute
        $this->postJson('/api/essai-ecriture')->assertUnauthorized();
        $this->actingAs($this->alice)->postJson('/api/essai-ecriture')->assertForbidden();
        $this->actingAs($admin)->postJson('/api/essai-ecriture')->assertCreated();
    }

    // ---------- Commande app:make-admin ----------

    public function test_la_commande_rend_un_compte_existant_administrateur(): void
    {
        $this->artisan('app:make-admin', ['email' => 'alice@exemple.test'])
            ->assertSuccessful();

        $this->assertTrue($this->alice->fresh()->hasRole('administrateur'));
        $this->assertTrue($this->alice->fresh()->can('gerer-donnees'));
    }

    public function test_la_commande_cree_un_administrateur(): void
    {
        $this->artisan('app:make-admin', ['email' => 'admin@exemple.test'])
            ->expectsQuestion('Nom du nouveau compte', 'Admin ACC')
            ->expectsQuestion('Mot de passe du nouveau compte (8 à 48 caractères)', 'Secret123!')
            ->assertSuccessful();

        $admin = User::where('email', 'admin@exemple.test')->firstOrFail();
        $this->assertSame('Admin ACC', $admin->name);
        $this->assertTrue($admin->hasRole('administrateur'));
        $this->assertTrue(Hash::check('Secret123!', $admin->password));
    }

    /**
     * Les champs d'une inscription valide.
     */
    private function inscription(string $email, string $password = 'Secret123!'): array
    {
        return [
            'name' => 'Nouvel Inscrit',
            'email' => $email,
            'password' => $password,
        ];
    }
}

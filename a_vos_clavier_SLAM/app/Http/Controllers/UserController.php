<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Gestion des utilisateurs (cahier des charges, section 2).
 *
 * Les informations renvoyées sont publiques : id, e-mail et nom (UserResource),
 * jamais le mot de passe. Chacun ne modifie que son propre compte ; un
 * administrateur (permission gerer-donnees) peut modifier tous les comptes.
 */
class UserController extends Controller
{
    /**
     * Route 12 : page d'administration du tournoi (permission gerer-donnees).
     */
    public function dashboard(): View
    {
        return view('admin.dashboard');
    }

    /**
     * Get a user by id : les informations publiques d'un utilisateur
     * (404 s'il n'existe pas).
     */
    public function getUserById(User $user): UserResource
    {
        return new UserResource($user);
    }

    /**
     * Update user details : modifie l'e-mail et/ou le nom, renvoie les
     * informations publiques mises à jour.
     */
    public function updateUserDetails(Request $request, User $user): UserResource
    {
        $this->authorizeCompte($request, $user);

        $data = $request->validate([
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        $user->update($data);

        return new UserResource($user);
    }

    /**
     * Update user password : nouveau mot de passe de 8 à 48 caractères.
     * Le modèle User le hache automatiquement (cast « hashed »).
     */
    public function updateUserPassword(Request $request, User $user): JsonResponse
    {
        $this->authorizeCompte($request, $user);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:48'],
        ]);

        $user->update(['password' => $data['password']]);

        return response()->json(['message' => 'Le mot de passe a été mis à jour.']);
    }

    /**
     * Seul le propriétaire du compte ou un administrateur peut le modifier.
     */
    private function authorizeCompte(Request $request, User $user): void
    {
        $connecte = $request->user();

        abort_unless(
            $connecte->is($user) || $connecte->can('gerer-donnees'),
            403,
            'Vous ne pouvez modifier que votre propre compte.',
        );
    }
}

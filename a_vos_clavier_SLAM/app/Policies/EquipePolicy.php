<?php

namespace App\Policies;

use App\Models\Equipe;
use App\Models\User;

/**
 * Qui peut faire quoi avec une équipe, côté joueur (routes 6 et 8 de
 * routes/web.php). L'administration de toutes les équipes passe, elle, par
 * la permission Spatie gerer-donnees.
 *
 * Un compte n'a qu'un joueur (joueurs.user_id unique), donc qu'une équipe.
 */
class EquipePolicy
{
    /**
     * Créer une équipe : seulement une personne qui n'est encore dans aucune équipe.
     */
    public function create(User $user): bool
    {
        return ! $user->joueur()->exists();
    }

    /**
     * Rejoindre une équipe : même règle.
     */
    public function rejoindre(User $user, Equipe $equipe): bool
    {
        return ! $user->joueur()->exists();
    }

    /**
     * Gérer une équipe (la renommer, retirer un membre, demander son
     * inscription) : seulement ses membres.
     */
    public function update(User $user, Equipe $equipe): bool
    {
        return $equipe->joueurs()->where('user_id', $user->id)->exists();
    }
}

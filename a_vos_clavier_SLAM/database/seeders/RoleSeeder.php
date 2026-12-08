<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Crée le rôle administrateur et sa permission. Rejouable : findOrCreate
     * crée ce qui manque, syncPermissions impose la liste exacte.
     */
    public function run(): void
    {
        // Spatie garde rôles et permissions en cache : on repart d'un cache vide
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Cahier des charges : créer, modifier et supprimer les données
        $gererDonnees = Permission::findOrCreate('gerer-donnees', 'web');

        Role::findOrCreate('administrateur', 'web')->syncPermissions([$gererDonnees]);
    }
}

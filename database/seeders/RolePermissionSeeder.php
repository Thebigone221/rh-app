<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Réinitialisation du cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Création des permissions
        $permissions = [
            'employes.liste', 'employes.creer', 'employes.modifier', 'employes.supprimer',
            'conges.liste', 'conges.creer', 'conges.valider',
            'offres.liste', 'offres.creer', 'offres.modifier', 'offres.supprimer',
            'candidats.liste', 'candidats.creer', 'candidats.modifier',
            'ia.predictions', 'ia.analytics',
            'rapports.liste',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Création des rôles et assignation des permissions
        $admin = Role::create(['name' => 'Admin']);
        $admin->givePermissionTo(Permission::all());

        $rh = Role::create(['name' => 'RH']);
        $rh->givePermissionTo([
            'employes.liste', 'employes.creer', 'employes.modifier',
            'conges.liste', 'conges.valider',
            'offres.liste', 'offres.creer', 'offres.modifier',
            'candidats.liste', 'candidats.creer', 'candidats.modifier',
            'ia.predictions', 'ia.analytics',
            'rapports.liste',
        ]);

        $employe = Role::create(['name' => 'Employe']);
        $employe->givePermissionTo([
            'employes.liste',
            'conges.creer',
            'candidats.liste',
        ]);
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'employes.liste', 'employes.creer', 'employes.modifier', 'employes.supprimer',
            'conges.liste', 'conges.creer', 'conges.valider',
            'offres.liste', 'offres.creer', 'offres.modifier', 'offres.supprimer',
            'candidats.liste', 'candidats.creer', 'candidats.modifier',
            'ia.predictions', 'ia.analytics',
            'rapports.liste',
            'bulletins.liste', 'bulletins.voir',
            'notifications.liste',
            'audit.liste',
            'onboarding.gérer',
            'evaluations.cycles',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $admin = Role::firstOrCreate(['name' => 'Admin']);
        $admin->syncPermissions(Permission::all());

        $rh = Role::firstOrCreate(['name' => 'RH']);
        $rh->syncPermissions([
            'employes.liste', 'employes.creer', 'employes.modifier',
            'conges.liste', 'conges.valider',
            'offres.liste', 'offres.creer', 'offres.modifier',
            'candidats.liste', 'candidats.creer', 'candidats.modifier',
            'ia.predictions', 'ia.analytics',
            'rapports.liste',
            'bulletins.liste', 'bulletins.voir',
            'notifications.liste',
            'audit.liste',
            'onboarding.gérer',
            'evaluations.cycles',
        ]);

        $manager = Role::firstOrCreate(['name' => 'Manager']);
        $manager->syncPermissions([
            'employes.liste', 'employes.creer', 'employes.modifier',
            'conges.liste', 'conges.creer', 'conges.valider',
            'bulletins.liste', 'bulletins.voir',
            'candidats.liste', 'candidats.creer',
            'rapports.liste',
            'notifications.liste',
            'evaluations.cycles',
        ]);

        $employe = Role::firstOrCreate(['name' => 'Employe']);
        $employe->syncPermissions([
            'conges.creer',
            'bulletins.liste', 'bulletins.voir',
            'candidats.liste', 'candidats.creer',
            'notifications.liste',
        ]);
    }
}

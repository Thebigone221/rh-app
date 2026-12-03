<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@sonatel.sn'],
            ['name' => 'Admin Sonatel', 'password' => Hash::make('password')]
        );
        $admin->syncRoles(['Admin']);

        $rh = User::firstOrCreate(
            ['email' => 'rh@sonatel.sn'],
            ['name' => 'RH Sonatel', 'password' => Hash::make('password')]
        );
        $rh->syncRoles(['RH']);

        $manager = User::firstOrCreate(
            ['email' => 'manager@sonatel.sn'],
            ['name' => 'Manager Sonatel', 'password' => Hash::make('password')]
        );
        $manager->syncRoles(['Manager']);

        $employe = User::firstOrCreate(
            ['email' => 'employe@sonatel.sn'],
            ['name' => 'Employe Sonatel', 'password' => Hash::make('password')]
        );
        $employe->syncRoles(['Employe']);
    }
}

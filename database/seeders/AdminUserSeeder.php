<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin Sonatel',
            'email' => 'admin@sonatel.sn',
            'password' => Hash::make('password'),
        ]);
        $admin->assignRole('Admin');

        $rh = User::create([
            'name' => 'RH Sonatel',
            'email' => 'rh@sonatel.sn',
            'password' => Hash::make('password'),
        ]);
        $rh->assignRole('RH');

        $employe = User::create([
            'name' => 'Employe Sonatel',
            'email' => 'employe@sonatel.sn',
            'password' => Hash::make('password'),
        ]);
        $employe->assignRole('Employe');
    }
}

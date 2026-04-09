<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // ROLE 1 - ZONA
        User::create([
            'role_id' => 1,
            'name' => 'Kazor',
            'email' => 'kazor_zona@nodoxteam.cl',
            'phone' => '999999999',
            'password' => Hash::make('nodox$2026'),
            'softdeleted' => false,
        ]);

        User::create([
            'role_id' => 1,
            'name' => 'Juan',
            'email' => 'juan_zona@nodoxteam.cl',
            'phone' => '911111111',
            'password' => Hash::make('nodox$2026'),
            'softdeleted' => false,
        ]);

        User::create([
            'role_id' => 1,
            'name' => 'Luis',
            'email' => 'luis_zona@nodoxteam.cl',
            'phone' => '922222222',
            'password' => Hash::make('nodox$2026'),
            'softdeleted' => false,
        ]);

        User::create([
            'role_id' => 1,
            'name' => 'Jorge',
            'email' => 'jorge_zona@nodoxteam.cl',
            'phone' => '933333333',
            'password' => Hash::make('nodox$2026'),
            'softdeleted' => false,
        ]);

        // ROLE 2 - NEGOCIO
        User::create([
            'role_id' => 2,
            'name' => 'Kazor',
            'email' => 'kazor_negocio@nodoxteam.cl',
            'phone' => '944444444',
            'password' => Hash::make('nodox$2026'),
            'softdeleted' => false,
        ]);

        User::create([
            'role_id' => 2,
            'name' => 'Juan',
            'email' => 'juan_negocio@nodoxteam.cl',
            'phone' => '955555555',
            'password' => Hash::make('nodox$2026'),
            'softdeleted' => false,
        ]);

        User::create([
            'role_id' => 2,
            'name' => 'Luis',
            'email' => 'luis_negocio@nodoxteam.cl',
            'phone' => '966666666',
            'password' => Hash::make('nodox$2026'),
            'softdeleted' => false,
        ]);

        User::create([
            'role_id' => 2,
            'name' => 'Jorge',
            'email' => 'jorge_negocio@nodoxteam.cl',
            'phone' => '977777777',
            'password' => Hash::make('nodox$2026'),
            'softdeleted' => false,
        ]);
    }
}
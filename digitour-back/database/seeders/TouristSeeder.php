<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tourist;
use Illuminate\Support\Facades\Hash;

class TouristSeeder extends Seeder
{
    public function run(): void
    {
        Tourist::create([
            'nickname' => 'Kazor',
            'email' => 'kazor@nodoxteam.cl',
            'phone' => '931920159',
            'password' => Hash::make('nodox$2026'),
            'code' => 'KZ99',
            'commune' => 'Talca',
            'birth_year' => 1999,
            'gender' => 'M',
            'points' => 999,
            'softdeleted' => false,
        ]);

        Tourist::create([
            'nickname' => 'Juan',
            'email' => 'juan@nodoxteam.cl',
            'phone' => '912345678',
            'password' => Hash::make('nodox$2026'),
            'code' => 'JU12',
            'commune' => 'Santiago',
            'birth_year' => 1995,
            'gender' => 'M',
            'points' => 150,
            'softdeleted' => false,
        ]);

        Tourist::create([
            'nickname' => 'Luis',
            'email' => 'luis@nodoxteam.cl',
            'phone' => '923456789',
            'password' => Hash::make('nodox$2026'),
            'code' => 'LU34',
            'commune' => 'Curicó',
            'birth_year' => 1990,
            'gender' => 'M',
            'points' => 200,
            'softdeleted' => false,
        ]);

        Tourist::create([
            'nickname' => 'Jorge',
            'email' => 'jorge@nodoxteam.cl',
            'phone' => '934567890',
            'password' => Hash::make('nodox$2026'),
            'code' => 'JO56',
            'commune' => 'Linares',
            'birth_year' => 1988,
            'gender' => 'M',
            'points' => 300,
            'softdeleted' => false,
        ]);
    }
}
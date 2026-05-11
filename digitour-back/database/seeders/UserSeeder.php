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
            'name' => 'Luis',
            'email' => 'lvaldebenito24@cftsa.cl',
            'phone' => '000000000',
            'password' => Hash::make('nodox$2026'),
            'softdeleted' => false,
        ]);
    }
}
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'role_id' => 1,
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'phone' => '999999999',
            'password' => Hash::make('123456'),
            'softdeleted' => false,
        ]);
    }
}
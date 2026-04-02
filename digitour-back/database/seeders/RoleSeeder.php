<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::insert([
            [
                'name' => 'zone_admin',
                'softdeleted' => false,
            ],
            [
                'name' => 'business_admin',
                'softdeleted' => false,
            ],
        ]);
    }
}
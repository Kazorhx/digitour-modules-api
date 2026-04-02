<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tourist;

class TouristSeeder extends Seeder
{
    public function run(): void
    {
        Tourist::create([
            'nickname' => 'Kazor',
            'phone' => '931920159',
            'code' => 'K-Z-9-9',
            'commune' => 'Talca',
            'birth_year' => 1999,
            'gender' => 'M',
            'points' => 999,
            'softdeleted' => false,
        ]);
    }
}
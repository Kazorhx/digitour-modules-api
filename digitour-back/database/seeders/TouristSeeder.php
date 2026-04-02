<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tourist;

class TouristSeeder extends Seeder
{
    public function run(): void
    {
        Tourist::create([
            'nickname' => 'Kyel',
            'phone' => '931920159',
            'code' => 'K-Y-E-L',
            'commune' => 'Talca',
            'birth_year' => 1999,
            'gender' => 'M',
            'points' => 0,
            'softdeleted' => false,
        ]);
    }
}
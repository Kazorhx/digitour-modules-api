<?php

namespace Database\Seeders;

use App\Models\BusinessCategory;
use Illuminate\Database\Seeder;

class BusinessCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        BusinessCategory::insert([
            ['name' => 'Hostales', 'softdeleted' => false],
            ['name' => 'Refugios', 'softdeleted' => false],
            ['name' => 'Cabañas', 'softdeleted' => false],
            ['name' => 'Centros de turismo', 'softdeleted' => false],
            ['name' => 'Operadores turísticos', 'softdeleted' => false],
            ['name' => 'Guías', 'softdeleted' => false],
            ['name' => 'Servicios de alimentación', 'softdeleted' => false],
            ['name' => 'Viñedos', 'softdeleted' => false],
        ]);
    }
}
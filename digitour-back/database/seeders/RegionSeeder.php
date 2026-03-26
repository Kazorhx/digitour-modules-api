<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class RegionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $regions = [
            ['name' => 'Región de Arica y Parinacota'],
            ['name' => 'Región de Tarapacá'],
            ['name' => 'Región de Antofagasta'],
            ['name' => 'Región de Atacama'],
            ['name' => 'Región de Coquimbo'],
            ['name' => 'Región de Valparaíso'],
            ['name' => 'Región Metropolitana'],
            ['name' => "Región del Libertador General Bernardo O'Higgins"],
            ['name' => 'Región del Maule'],
            ['name' => 'Región del Biobío'],
            ['name' => 'Región de La Araucanía'],
            ['name' => 'Región de Los Ríos'],
            ['name' => 'Región de Los Lagos'],
            ['name' => 'Región de Aysén del General Carlos Ibáñez del Campo'],
            ['name' => 'Región de Magallanes y Antártica Chilena'],
            ['name' => 'Región de Ñuble'],
        ];

        foreach ($regions as $region) {
            Region::create([
                'name' => $region['name'],
                'softdeleted' => false,
            ]);
        }
    }
}
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AssignmentType;

class AssignmentTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            'Referido enviado',
            'Consumo en negocio',
            'Perfil completado',
            'Participación en evento',
        ];

        foreach ($types as $type) {
            AssignmentType::firstOrCreate([
                'name' => $type,
            ]);
        }
    }
}
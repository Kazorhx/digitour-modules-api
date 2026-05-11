<?php

namespace Database\Seeders;

use App\Models\WebContent;
use Illuminate\Database\Seeder;

class WebContentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        WebContent::insert([
            [
                'title' => null,
                'header' => null,
                'text_1' => null,
                'text_2' => null,
                'text_3' => null,
                'services' => null,
                'contact_details' => null,
                'social_media' => null,
                'promotions' => null,
                'display_config' => json_encode([
                    'name_color' => '#22c55e',
                    'slogan' => 'Donde la naturaleza te Enamora!',
                    'main_activities' => 'Bosques · Cascadas · Aventura · Cultura',
                ]),
                'organizers' => null,
                'slug' => 'organization-1-display',
                'organization_id' => 1,
                'business_id' => null,
                'pack_id' => null,
                'event_id' => null,
                'template_id' => null,
                'softdeleted' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title' => 'Descubre Vilches!',
                'header' => null,
                'text_1' => 'Somos una comunidad enfocada en resaltar el valor turístico y fomentar el comercio local mediante una economía de puntos colaborativa. Explora nuestros hermosos rincones y sé parte de la experiencia.',
                'text_2' => null,
                'text_3' => null,
                'services' => null,
                'contact_details' => null,
                'social_media' => null,
                'promotions' => null,
                'display_config' => null,
                'organizers' => null,
                'slug' => 'organization-1-presentation',
                'organization_id' => 1,
                'business_id' => null,
                'pack_id' => null,
                'event_id' => null,
                'template_id' => null,
                'softdeleted' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
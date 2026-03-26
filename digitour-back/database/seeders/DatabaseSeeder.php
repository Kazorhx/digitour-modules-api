<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RegionSeeder::class,
            // ProvinceSeeder::class,
            // CommuneSeeder::class,
            // RoleSeeder::class,
            // UserSeeder::class,
            // BusinessCategorySeeder::class,
            // StatusSeeder::class,
            // OrganizationSeeder::class,
            // BusinessSeeder::class,
            // TemplateTypeSeeder::class,
            // TemplateSeeder::class,
            // PackSeeder::class,
            // EventSeeder::class,
            // WebContentSeeder::class,
            // TouristSeeder::class,
            // AssignmentTypeSeeder::class,
            // AssignmentSeeder::class,
            // RegistrationSeeder::class,
            // DiscountRedemptionHistorySeeder::class,
            // ItemRedemptionHistorySeeder::class,
        ]);
    }
}
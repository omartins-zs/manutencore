<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $company = SeedCatalog::companyModel();
        $categories = SeedCatalog::categoryModels();
        $users = SeedCatalog::userModels();
        $codes = SeedCatalog::equipmentCodes();

        foreach (SeedCatalog::equipmentAttributes($company, $categories, $users, SeedCatalog::anchor()) as $key => $attributes) {
            Equipment::updateOrCreate(
                ['company_id' => $company->id, 'code' => $codes[$key]],
                $attributes,
            );
        }
    }
}

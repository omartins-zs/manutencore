<?php

namespace Database\Seeders;

use App\Models\EquipmentCategory;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class EquipmentCategorySeeder extends Seeder
{
    public function run(): void
    {
        $company = SeedCatalog::companyModel();
        $names = SeedCatalog::categoryNames();

        foreach (SeedCatalog::categoryAttributes($company) as $key => $attributes) {
            EquipmentCategory::updateOrCreate(
                ['company_id' => $company->id, 'name' => $names[$key]],
                $attributes,
            );
        }
    }
}

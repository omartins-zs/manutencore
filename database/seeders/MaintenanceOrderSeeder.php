<?php

namespace Database\Seeders;

use App\Models\MaintenanceOrder;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class MaintenanceOrderSeeder extends Seeder
{
    public function run(): void
    {
        $company = SeedCatalog::companyModel();
        $plans = SeedCatalog::planModels();
        $users = SeedCatalog::userModels();

        foreach (SeedCatalog::orderDefinitions($company, $plans, $users, SeedCatalog::anchor()) as $definition) {
            MaintenanceOrder::updateOrCreate(
                $definition['match'],
                $definition['values'],
            );
        }
    }
}

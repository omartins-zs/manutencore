<?php

namespace Database\Seeders;

use App\Models\MaintenanceHistory;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class HistorySeeder extends Seeder
{
    public function run(): void
    {
        $company = SeedCatalog::companyModel();
        $orders = SeedCatalog::orderModels();
        $users = SeedCatalog::userModels();

        foreach (SeedCatalog::historyDefinitions($company, $orders, $users) as $definition) {
            MaintenanceHistory::updateOrCreate(
                $definition['match'],
                $definition['values'],
            );
        }
    }
}

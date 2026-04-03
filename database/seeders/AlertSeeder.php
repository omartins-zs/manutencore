<?php

namespace Database\Seeders;

use App\Models\Alert;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class AlertSeeder extends Seeder
{
    public function run(): void
    {
        $company = SeedCatalog::companyModel();
        $orders = SeedCatalog::orderModels();
        $parts = SeedCatalog::partModels();

        foreach (SeedCatalog::alertDefinitions($company, $orders, $parts, SeedCatalog::anchor()) as $definition) {
            Alert::updateOrCreate(
                $definition['match'],
                $definition['values'],
            );
        }
    }
}

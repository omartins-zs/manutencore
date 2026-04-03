<?php

namespace Database\Seeders;

use App\Models\Part;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class PartSeeder extends Seeder
{
    public function run(): void
    {
        $company = SeedCatalog::companyModel();

        $parts = [
            'FLT-AR-01' => [
                'name' => 'Filtro de ar VRF',
                'unit' => 'un',
                'current_stock' => 8,
                'minimum_stock' => 3,
                'average_cost' => 85.90,
                'location' => 'Almoxarifado técnico',
            ],
            'OLEO-5W30' => [
                'name' => 'Óleo 5W30 sintético',
                'unit' => 'lt',
                'current_stock' => 18,
                'minimum_stock' => 6,
                'average_cost' => 42.50,
                'location' => 'Estoque central',
            ],
            'SSD-1TB' => [
                'name' => 'SSD empresarial 1TB',
                'unit' => 'un',
                'current_stock' => 2,
                'minimum_stock' => 2,
                'average_cost' => 690.00,
                'location' => 'CPD',
            ],
        ];

        foreach ($parts as $sku => $data) {
            Part::updateOrCreate(
                ['company_id' => $company->id, 'sku' => $sku],
                [
                    'name' => $data['name'],
                    'unit' => $data['unit'],
                    'current_stock' => $data['current_stock'],
                    'minimum_stock' => $data['minimum_stock'],
                    'average_cost' => $data['average_cost'],
                    'location' => $data['location'],
                    'is_active' => true,
                ],
            );
        }
    }
}

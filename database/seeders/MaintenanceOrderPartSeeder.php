<?php

namespace Database\Seeders;

use App\Models\MaintenanceOrderPart;
use App\Models\Part;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class MaintenanceOrderPartSeeder extends Seeder
{
    public function run(): void
    {
        $orders = SeedCatalog::orderModels();

        $lines = [
            [
                'order' => $orders['completed'],
                'sku' => 'OLEO-5W30',
                'quantity' => 4,
                'unit_cost' => 42.50,
            ],
            [
                'order' => $orders['in_progress'],
                'sku' => 'SSD-1TB',
                'quantity' => 1,
                'unit_cost' => 690.00,
            ],
        ];

        foreach ($lines as $line) {
            $part = Part::query()
                ->where('company_id', $line['order']->company_id)
                ->where('sku', $line['sku'])
                ->first();

            if (! $part) {
                continue;
            }

            MaintenanceOrderPart::updateOrCreate(
                [
                    'maintenance_order_id' => $line['order']->id,
                    'part_id' => $part->id,
                ],
                [
                    'quantity' => $line['quantity'],
                    'unit_cost' => $line['unit_cost'],
                    'total_cost' => $line['quantity'] * $line['unit_cost'],
                ],
            );

            $line['order']->refresh()->recalculateTotalCost();
        }
    }
}

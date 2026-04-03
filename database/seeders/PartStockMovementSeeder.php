<?php

namespace Database\Seeders;

use App\Enums\PartMovementType;
use App\Models\Part;
use App\Models\PartStockMovement;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class PartStockMovementSeeder extends Seeder
{
    public function run(): void
    {
        $company = SeedCatalog::companyModel();
        $users = SeedCatalog::userModels();

        $movements = [
            [
                'sku' => 'FLT-AR-01',
                'movement_type' => PartMovementType::ENTRY,
                'quantity' => 4,
                'unit_cost' => 85.90,
                'reason' => 'Reposição preventiva para climatização.',
                'performed_by_user_id' => $users['admin']->id,
            ],
            [
                'sku' => 'OLEO-5W30',
                'movement_type' => PartMovementType::ENTRY,
                'quantity' => 12,
                'unit_cost' => 42.50,
                'reason' => 'Compra mensal para manutenção da frota.',
                'performed_by_user_id' => $users['admin']->id,
            ],
            [
                'sku' => 'SSD-1TB',
                'movement_type' => PartMovementType::RESERVATION,
                'quantity' => 1,
                'unit_cost' => 690.00,
                'reason' => 'Reserva para troca no servidor ERP.',
                'performed_by_user_id' => $users['owner']->id,
            ],
        ];

        foreach ($movements as $movement) {
            $part = Part::query()->where('company_id', $company->id)->where('sku', $movement['sku'])->first();

            if (! $part) {
                continue;
            }

            PartStockMovement::updateOrCreate(
                [
                    'company_id' => $company->id,
                    'part_id' => $part->id,
                    'movement_type' => $movement['movement_type'],
                    'reason' => $movement['reason'],
                ],
                [
                    'quantity' => $movement['quantity'],
                    'unit_cost' => $movement['unit_cost'],
                    'related_order_id' => null,
                    'performed_by_user_id' => $movement['performed_by_user_id'],
                    'created_at' => now()->subDays(2),
                ],
            );
        }
    }
}

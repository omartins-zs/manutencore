<?php

namespace Database\Factories;

use App\Models\MaintenanceOrder;
use App\Models\MaintenanceOrderPart;
use App\Models\Part;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceOrderPart>
 */
class MaintenanceOrderPartFactory extends Factory
{
    public function definition(): array
    {
        $quantity = fake()->randomFloat(2, 1, 3);
        $unitCost = fake()->randomFloat(2, 20, 300);

        return [
            'maintenance_order_id' => MaintenanceOrder::factory(),
            'part_id' => Part::factory(),
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'total_cost' => $quantity * $unitCost,
        ];
    }
}

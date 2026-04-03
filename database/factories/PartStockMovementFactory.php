<?php

namespace Database\Factories;

use App\Enums\PartMovementType;
use App\Models\Company;
use App\Models\Part;
use App\Models\PartStockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PartStockMovement>
 */
class PartStockMovementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'part_id' => Part::factory(),
            'movement_type' => fake()->randomElement(PartMovementType::cases()),
            'quantity' => fake()->randomFloat(2, 1, 5),
            'unit_cost' => fake()->randomFloat(2, 20, 400),
            'reason' => fake()->sentence(),
            'related_order_id' => null,
            'performed_by_user_id' => User::factory(),
            'created_at' => now(),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\CorrectiveRequestStatus;
use App\Enums\ImpactLevel;
use App\Models\Company;
use App\Models\CorrectiveRequest;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CorrectiveRequest>
 */
class CorrectiveRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'equipment_id' => Equipment::factory(),
            'maintenance_order_id' => null,
            'created_by_user_id' => User::factory(),
            'requester_name' => fake()->name(),
            'requester_phone' => fake()->phoneNumber(),
            'issue_description' => fake()->sentence(12),
            'impact_level' => fake()->randomElement(ImpactLevel::cases()),
            'status' => CorrectiveRequestStatus::NEW,
            'occurrence_at' => now()->subHours(fake()->numberBetween(1, 12)),
        ];
    }
}

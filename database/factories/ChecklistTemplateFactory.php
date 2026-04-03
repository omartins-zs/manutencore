<?php

namespace Database\Factories;

use App\Enums\MaintenanceType;
use App\Models\ChecklistTemplate;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChecklistTemplate>
 */
class ChecklistTemplateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->randomElement([
                'Checklist de climatização',
                'Inspeção de frota',
                'Rotina de servidor',
            ]),
            'description' => fake()->sentence(),
            'maintenance_type' => fake()->randomElement(MaintenanceType::cases()),
            'is_active' => true,
        ];
    }
}

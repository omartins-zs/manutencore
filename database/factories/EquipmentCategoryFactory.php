<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\EquipmentCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquipmentCategory>
 */
class EquipmentCategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->randomElement([
            'Climatizacao',
            'Frota',
            'TI',
            'Energia',
            'Industrial',
        ]);

        return [
            'company_id' => Company::factory(),
            'name' => $name.' '.fake()->unique()->numberBetween(10, 99),
            'description' => fake()->sentence(),
        ];
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn () => [
            'company_id' => $company->id,
        ]);
    }
}

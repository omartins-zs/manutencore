<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Part;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Part>
 */
class PartFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name' => fake()->randomElement([
                'Filtro de ar',
                'Óleo 5W30',
                'SSD 1TB',
                'Correia dentada',
            ]),
            'sku' => strtoupper(fake()->bothify('PT-###?')),
            'unit' => fake()->randomElement(['un', 'lt', 'cx']),
            'current_stock' => fake()->randomFloat(2, 2, 80),
            'minimum_stock' => fake()->randomFloat(2, 1, 10),
            'average_cost' => fake()->randomFloat(2, 20, 800),
            'location' => fake()->randomElement(['Almoxarifado', 'Estoque central', 'Van 014']),
            'is_active' => true,
        ];
    }
}

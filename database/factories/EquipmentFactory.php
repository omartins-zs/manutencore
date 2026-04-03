<?php

namespace Database\Factories;

use App\Enums\EquipmentStatus;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'equipment_category_id' => null,
            'responsible_user_id' => null,
            'name' => fake()->randomElement([
                'Ar-condicionado Split',
                'Servidor de Aplicação',
                'Compressor Principal',
                'Veículo de Campo',
                'Gerador Auxiliar',
            ]),
            'code' => strtoupper(fake()->bothify('EQ-###?')),
            'serial_number' => strtoupper(fake()->bothify('SN-####?')),
            'brand' => fake()->company(),
            'model' => strtoupper(fake()->bothify('M-##?')),
            'location' => fake()->city(),
            'sector' => fake()->randomElement(['Operação', 'Recepção', 'CPD', 'Campo']),
            'status' => EquipmentStatus::ACTIVE,
            'acquisition_date' => fake()->dateTimeBetween('-4 years', '-3 months')->format('Y-m-d'),
            'warranty_end_date' => fake()->dateTimeBetween('+2 months', '+18 months')->format('Y-m-d'),
            'criticality_level' => fake()->randomElement(['medium', 'high', 'critical']),
            'cost_center' => fake()->randomElement(['Infra', 'Operação', 'Frota']),
            'notes' => fake()->sentence(),
            'total_usage_hours' => fake()->numberBetween(120, 9500),
            'last_maintenance_at' => fake()->dateTimeBetween('-120 days', '-1 day'),
        ];
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn () => [
            'company_id' => $company->id,
        ]);
    }

    public function forCategory(EquipmentCategory $category): static
    {
        return $this->state(fn () => [
            'company_id' => $category->company_id,
            'equipment_category_id' => $category->id,
        ]);
    }

    public function responsible(User $user): static
    {
        return $this->state(fn () => [
            'company_id' => $user->company_id,
            'responsible_user_id' => $user->id,
        ]);
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'status' => EquipmentStatus::ACTIVE,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'status' => EquipmentStatus::INACTIVE,
        ]);
    }

    public function stopped(): static
    {
        return $this->state(fn () => [
            'status' => EquipmentStatus::STOPPED,
        ]);
    }
}

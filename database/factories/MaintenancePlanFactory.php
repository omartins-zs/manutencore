<?php

namespace Database\Factories;

use App\Enums\MaintenancePeriodicity;
use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceType;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\MaintenancePlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenancePlan>
 */
class MaintenancePlanFactory extends Factory
{
    public function definition(): array
    {
        $startsAt = CarbonImmutable::instance(fake()->dateTimeBetween('-12 months', '-1 month'));

        return [
            'company_id' => Company::factory(),
            'equipment_id' => Equipment::factory(),
            'responsible_user_id' => null,
            'name' => fake()->randomElement([
                'Plano mensal preventivo',
                'Rotina trimestral',
                'Inspecao semestral',
                'Checklist anual',
            ]),
            'maintenance_type' => MaintenanceType::PREVENTIVE,
            'description' => fake()->sentence(),
            'periodicity' => MaintenancePeriodicity::MONTHLY,
            'frequency_interval' => 1,
            'checklist_template' => [
                ['item' => 'Inspecionar equipamento', 'is_required' => true, 'position' => 1],
                ['item' => 'Registrar observacoes', 'is_required' => true, 'position' => 2],
                ['item' => 'Validar funcionamento', 'is_required' => true, 'position' => 3],
            ],
            'starts_at' => $startsAt,
            'next_due_at' => $startsAt->addMonth(),
            'last_run_at' => $startsAt->subMonth(),
            'estimated_duration_minutes' => fake()->randomElement([45, 60, 90, 120]),
            'priority' => MaintenancePriority::MEDIUM,
            'auto_generate_orders' => true,
            'is_active' => true,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (MaintenancePlan $plan): void {
            $equipment = $plan->equipment;

            if ($equipment instanceof Equipment && $plan->company_id !== $equipment->company_id) {
                $plan->company_id = $equipment->company_id;
            }
        })->afterCreating(function (MaintenancePlan $plan): void {
            $equipment = $plan->equipment;

            if ($equipment instanceof Equipment && $plan->company_id !== $equipment->company_id) {
                $plan->forceFill([
                    'company_id' => $equipment->company_id,
                ])->save();
            }
        });
    }

    public function forEquipment(Equipment $equipment): static
    {
        return $this->state(fn () => [
            'company_id' => $equipment->company_id,
            'equipment_id' => $equipment->id,
        ]);
    }

    public function responsible(User $user): static
    {
        return $this->state(fn () => [
            'company_id' => $user->company_id,
            'responsible_user_id' => $user->id,
        ]);
    }

    public function monthly(): static
    {
        return $this->state(fn (array $attributes) => [
            'periodicity' => MaintenancePeriodicity::MONTHLY,
            'next_due_at' => isset($attributes['starts_at'])
                ? CarbonImmutable::parse($attributes['starts_at'])->addMonth()
                : now()->addMonth(),
        ]);
    }

    public function quarterly(): static
    {
        return $this->state(fn (array $attributes) => [
            'periodicity' => MaintenancePeriodicity::QUARTERLY,
            'next_due_at' => isset($attributes['starts_at'])
                ? CarbonImmutable::parse($attributes['starts_at'])->addMonths(3)
                : now()->addMonths(3),
        ]);
    }

    public function semiannual(): static
    {
        return $this->state(fn (array $attributes) => [
            'periodicity' => MaintenancePeriodicity::SEMIANNUAL,
            'next_due_at' => isset($attributes['starts_at'])
                ? CarbonImmutable::parse($attributes['starts_at'])->addMonths(6)
                : now()->addMonths(6),
        ]);
    }

    public function annual(): static
    {
        return $this->state(fn (array $attributes) => [
            'periodicity' => MaintenancePeriodicity::ANNUAL,
            'next_due_at' => isset($attributes['starts_at'])
                ? CarbonImmutable::parse($attributes['starts_at'])->addYear()
                : now()->addYear(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
        ]);
    }
}

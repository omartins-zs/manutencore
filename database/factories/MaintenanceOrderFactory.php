<?php

namespace Database\Factories;

use App\Enums\MaintenanceOrderStatus;
use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceType;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\MaintenanceChecklistItem;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<MaintenanceOrder>
 */
class MaintenanceOrderFactory extends Factory
{
    public function definition(): array
    {
        $scheduledAt = fake()->dateTimeBetween('-7 days', '+10 days');

        return [
            'company_id' => Company::factory(),
            'equipment_id' => Equipment::factory(),
            'maintenance_plan_id' => null,
            'assigned_user_id' => null,
            'opened_by_user_id' => null,
            'closed_by_user_id' => null,
            'order_number' => strtoupper(fake()->bothify('OS-####?')),
            'title' => fake()->randomElement([
                'Preventiva do ativo',
                'Inspecao programada',
                'Atendimento corretivo',
            ]),
            'description' => fake()->sentence(),
            'maintenance_type' => MaintenanceType::PREVENTIVE,
            'priority' => MaintenancePriority::MEDIUM,
            'status' => MaintenanceOrderStatus::PENDING,
            'scheduled_at' => $scheduledAt,
            'due_at' => Carbon::parse($scheduledAt)->addDay(),
            'started_at' => null,
            'completed_at' => null,
            'estimated_duration_minutes' => fake()->randomElement([45, 60, 90]),
            'actual_duration_minutes' => null,
            'downtime_minutes' => fake()->randomElement([0, 15, 30]),
            'labor_cost' => fake()->randomFloat(2, 80, 400),
            'parts_cost' => 0,
            'external_service_cost' => 0,
            'total_cost' => 0,
            'cost_center' => fake()->randomElement(['Infra', 'Operacao', 'Frota']),
            'reopened_at' => null,
            'observations' => fake()->sentence(),
            'resolution_summary' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (MaintenanceOrder $order): void {
            $plan = $order->plan;
            $equipment = $order->equipment;

            if ($plan instanceof MaintenancePlan) {
                $order->company_id = $plan->company_id;
                $order->equipment_id = $plan->equipment_id;
                $order->maintenance_type = $plan->maintenance_type;
                $order->priority = $plan->priority;

                return;
            }

            if ($equipment instanceof Equipment && $order->company_id !== $equipment->company_id) {
                $order->company_id = $equipment->company_id;
            }
        })->afterCreating(function (MaintenanceOrder $order): void {
            $changes = [];
            $plan = $order->plan;
            $equipment = $order->equipment;

            if ($plan instanceof MaintenancePlan) {
                $changes = [
                    'company_id' => $plan->company_id,
                    'equipment_id' => $plan->equipment_id,
                    'maintenance_type' => $plan->maintenance_type,
                    'priority' => $plan->priority,
                ];
            } elseif ($equipment instanceof Equipment && $order->company_id !== $equipment->company_id) {
                $changes['company_id'] = $equipment->company_id;
            }

            if ($changes !== []) {
                $order->forceFill($changes)->save();
            }
        });
    }

    public function forPlan(MaintenancePlan $plan): static
    {
        return $this->state(fn () => [
            'company_id' => $plan->company_id,
            'equipment_id' => $plan->equipment_id,
            'maintenance_plan_id' => $plan->id,
            'maintenance_type' => $plan->maintenance_type,
            'priority' => $plan->priority,
        ]);
    }

    public function assignedTo(User $user): static
    {
        return $this->state(fn () => [
            'company_id' => $user->company_id,
            'assigned_user_id' => $user->id,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => MaintenanceOrderStatus::PENDING,
            'started_at' => null,
            'completed_at' => null,
            'reopened_at' => null,
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn () => [
            'status' => MaintenanceOrderStatus::IN_PROGRESS,
            'started_at' => now()->subHour(),
            'completed_at' => null,
            'reopened_at' => null,
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => [
            'status' => MaintenanceOrderStatus::OVERDUE,
            'scheduled_at' => now()->subDays(2),
            'due_at' => now()->subDay(),
            'started_at' => null,
            'completed_at' => null,
            'reopened_at' => null,
        ]);
    }

    public function completed(?User $closedBy = null): static
    {
        return $this->state(fn () => [
            'status' => MaintenanceOrderStatus::COMPLETED,
            'started_at' => now()->subHours(4),
            'completed_at' => now()->subHours(2),
            'closed_by_user_id' => $closedBy?->id,
            'reopened_at' => null,
            'resolution_summary' => 'Ordem finalizada com sucesso.',
        ]);
    }

    public function reopened(): static
    {
        return $this->state(fn () => [
            'status' => MaintenanceOrderStatus::REOPENED,
            'started_at' => now()->subDays(1),
            'completed_at' => null,
            'reopened_at' => now()->subHours(3),
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $items
     */
    public function withChecklist(?array $items = null): static
    {
        return $this->afterCreating(function (MaintenanceOrder $order) use ($items): void {
            $checklist = $items ?? [
                ['item' => 'Inspecionar ativo', 'is_required' => true, 'is_checked' => false],
                ['item' => 'Registrar observacoes', 'is_required' => true, 'is_checked' => false],
                ['item' => 'Validar liberacao', 'is_required' => true, 'is_checked' => false],
            ];

            foreach ($checklist as $index => $item) {
                MaintenanceChecklistItem::factory()
                    ->forOrder($order)
                    ->state([
                        'item' => $item['item'],
                        'is_required' => $item['is_required'] ?? true,
                        'is_checked' => $item['is_checked'] ?? false,
                        'position' => $index + 1,
                    ])
                    ->create();
            }
        });
    }
}

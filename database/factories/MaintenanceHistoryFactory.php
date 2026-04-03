<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\MaintenanceHistory;
use App\Models\MaintenanceOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceHistory>
 */
class MaintenanceHistoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'maintenance_order_id' => null,
            'equipment_id' => null,
            'user_id' => null,
            'action' => fake()->randomElement([
                'maintenance_order.created',
                'maintenance_order.updated',
                'maintenance_order.completed',
            ]),
            'description' => fake()->sentence(),
            'metadata' => ['seeded' => false],
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (MaintenanceHistory $history): void {
            $order = $history->order;

            if ($order instanceof MaintenanceOrder) {
                $history->company_id = $order->company_id;
                $history->equipment_id = $order->equipment_id;
            }
        })->afterCreating(function (MaintenanceHistory $history): void {
            $order = $history->order;

            if ($order instanceof MaintenanceOrder) {
                $history->forceFill([
                    'company_id' => $order->company_id,
                    'equipment_id' => $order->equipment_id,
                ])->save();
            }
        });
    }

    public function forOrder(MaintenanceOrder $order, ?User $user = null): static
    {
        return $this->state(fn () => [
            'company_id' => $order->company_id,
            'maintenance_order_id' => $order->id,
            'equipment_id' => $order->equipment_id,
            'user_id' => $user?->id,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'action' => 'maintenance_order.completed',
            'description' => 'Ordem concluida com sucesso.',
        ]);
    }
}

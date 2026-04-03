<?php

namespace Database\Factories;

use App\Enums\AlertLevel;
use App\Enums\AlertType;
use App\Models\Alert;
use App\Models\Company;
use App\Models\MaintenanceOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alert>
 */
class AlertFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'maintenance_order_id' => null,
            'equipment_id' => null,
            'type' => AlertType::SYSTEM,
            'level' => AlertLevel::INFO,
            'title' => fake()->sentence(4),
            'message' => fake()->sentence(),
            'metadata' => ['seeded' => false],
            'sent_at' => now(),
            'read_at' => null,
            'is_read' => false,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Alert $alert): void {
            $order = $alert->order;

            if ($order instanceof MaintenanceOrder) {
                $alert->company_id = $order->company_id;
                $alert->equipment_id = $order->equipment_id;
            }
        })->afterCreating(function (Alert $alert): void {
            $order = $alert->order;

            if ($order instanceof MaintenanceOrder) {
                $alert->forceFill([
                    'company_id' => $order->company_id,
                    'equipment_id' => $order->equipment_id,
                ])->save();
            }
        });
    }

    public function forOrder(MaintenanceOrder $order): static
    {
        return $this->state(fn () => [
            'company_id' => $order->company_id,
            'maintenance_order_id' => $order->id,
            'equipment_id' => $order->equipment_id,
        ]);
    }

    public function upcoming(): static
    {
        return $this->state(fn () => [
            'type' => AlertType::UPCOMING_MAINTENANCE,
            'level' => AlertLevel::WARNING,
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => [
            'type' => AlertType::OVERDUE_MAINTENANCE,
            'level' => AlertLevel::DANGER,
        ]);
    }

    public function equipmentStopped(): static
    {
        return $this->state(fn () => [
            'type' => AlertType::EQUIPMENT_STOPPED,
            'level' => AlertLevel::INFO,
        ]);
    }

    public function read(): static
    {
        return $this->state(fn () => [
            'is_read' => true,
            'read_at' => now()->subHour(),
        ]);
    }
}

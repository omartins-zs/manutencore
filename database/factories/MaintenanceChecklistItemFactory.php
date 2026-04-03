<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\MaintenanceChecklistItem;
use App\Models\MaintenanceOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceChecklistItem>
 */
class MaintenanceChecklistItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'maintenance_order_id' => MaintenanceOrder::factory(),
            'checked_by_user_id' => null,
            'item' => fake()->randomElement([
                'Inspecionar equipamento',
                'Registrar leitura tecnica',
                'Validar funcionamento',
                'Confirmar limpeza',
            ]),
            'is_required' => true,
            'is_checked' => false,
            'notes' => null,
            'position' => fake()->numberBetween(1, 5),
            'checked_at' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (MaintenanceChecklistItem $item): void {
            $order = $item->order;

            if ($order instanceof MaintenanceOrder && $item->company_id !== $order->company_id) {
                $item->company_id = $order->company_id;
            }
        })->afterCreating(function (MaintenanceChecklistItem $item): void {
            $order = $item->order;

            if ($order instanceof MaintenanceOrder && $item->company_id !== $order->company_id) {
                $item->forceFill([
                    'company_id' => $order->company_id,
                ])->save();
            }
        });
    }

    public function forOrder(MaintenanceOrder $order): static
    {
        return $this->state(fn () => [
            'company_id' => $order->company_id,
            'maintenance_order_id' => $order->id,
        ]);
    }

    public function checked(?User $user = null): static
    {
        return $this->state(fn () => [
            'checked_by_user_id' => $user?->id,
            'is_checked' => true,
            'checked_at' => now()->subMinutes(10),
        ]);
    }

    public function optional(): static
    {
        return $this->state(fn () => [
            'is_required' => false,
        ]);
    }
}

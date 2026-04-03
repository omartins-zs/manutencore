<?php

namespace Database\Factories;

use App\Enums\AttachmentType;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceAttachment>
 */
class MaintenanceAttachmentFactory extends Factory
{
    public function definition(): array
    {
        $fileName = fake()->slug().'.jpg';

        return [
            'company_id' => Company::factory(),
            'maintenance_order_id' => MaintenanceOrder::factory(),
            'maintenance_plan_id' => null,
            'equipment_id' => null,
            'uploaded_by_user_id' => null,
            'file_name' => $fileName,
            'original_name' => $fileName,
            'file_path' => 'demo/'.$fileName,
            'mime_type' => 'image/jpeg',
            'size_bytes' => fake()->numberBetween(150_000, 2_500_000),
            'type' => AttachmentType::IMAGE,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (MaintenanceAttachment $attachment): void {
            $order = $attachment->order;

            if ($order instanceof MaintenanceOrder) {
                $attachment->company_id = $order->company_id;
                $attachment->equipment_id = $order->equipment_id;
            }
        })->afterCreating(function (MaintenanceAttachment $attachment): void {
            $order = $attachment->order;

            if ($order instanceof MaintenanceOrder) {
                $attachment->forceFill([
                    'company_id' => $order->company_id,
                    'equipment_id' => $order->equipment_id,
                ])->save();
            }
        });
    }

    public function forOrder(MaintenanceOrder $order, ?User $uploadedBy = null): static
    {
        return $this->state(fn () => [
            'company_id' => $order->company_id,
            'maintenance_order_id' => $order->id,
            'maintenance_plan_id' => $order->maintenance_plan_id,
            'equipment_id' => $order->equipment_id,
            'uploaded_by_user_id' => $uploadedBy?->id,
        ]);
    }

    public function forEquipment(Equipment $equipment, ?User $uploadedBy = null): static
    {
        return $this->state(fn () => [
            'company_id' => $equipment->company_id,
            'maintenance_order_id' => null,
            'maintenance_plan_id' => null,
            'equipment_id' => $equipment->id,
            'uploaded_by_user_id' => $uploadedBy?->id,
        ]);
    }

    public function forPlan(MaintenancePlan $plan, ?User $uploadedBy = null): static
    {
        return $this->state(fn () => [
            'company_id' => $plan->company_id,
            'maintenance_order_id' => null,
            'maintenance_plan_id' => $plan->id,
            'equipment_id' => $plan->equipment_id,
            'uploaded_by_user_id' => $uploadedBy?->id,
        ]);
    }

    public function image(): static
    {
        return $this->state(fn () => [
            'mime_type' => 'image/jpeg',
            'type' => AttachmentType::IMAGE,
        ]);
    }

    public function document(): static
    {
        return $this->state(function () {
            $fileName = fake()->slug().'.pdf';

            return [
                'file_name' => $fileName,
                'original_name' => $fileName,
                'file_path' => 'demo/'.$fileName,
                'mime_type' => 'application/pdf',
                'type' => AttachmentType::DOCUMENT,
            ];
        });
    }
}

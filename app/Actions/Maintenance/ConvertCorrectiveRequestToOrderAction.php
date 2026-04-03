<?php

namespace App\Actions\Maintenance;

use App\Enums\CorrectiveRequestStatus;
use App\Enums\MaintenanceOrderStatus;
use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceType;
use App\Models\CorrectiveRequest;
use App\Models\Equipment;
use App\Models\MaintenanceOrder;
use App\Models\User;
use App\Services\MaintenanceSlaService;
use Illuminate\Support\Str;

class ConvertCorrectiveRequestToOrderAction
{
    public function __construct(
        private readonly MaintenanceSlaService $maintenanceSlaService,
    ) {}

    public function handle(CorrectiveRequest $request, User $actor): MaintenanceOrder
    {
        $equipment = $request->equipment;
        $priority = match ($request->impact_level->value) {
            'critical' => MaintenancePriority::CRITICAL,
            'high' => MaintenancePriority::HIGH,
            'medium' => MaintenancePriority::MEDIUM,
            default => MaintenancePriority::LOW,
        };

        $order = MaintenanceOrder::create([
            'company_id' => $request->company_id,
            'equipment_id' => $request->equipment_id,
            'corrective_request_id' => $request->id,
            'opened_by_user_id' => $actor->id,
            'order_number' => 'CM-'.Str::upper(Str::random(8)),
            'title' => $equipment instanceof Equipment ? "Corretiva - {$equipment->name}" : 'Chamado corretivo',
            'description' => $request->issue_description,
            'maintenance_type' => MaintenanceType::CORRECTIVE,
            'priority' => $priority,
            'status' => MaintenanceOrderStatus::OPEN,
            'scheduled_at' => now(),
        ]);

        $this->maintenanceSlaService->applyToOrder($order, $order->scheduled_at)->save();

        $request->forceFill([
            'maintenance_order_id' => $order->id,
            'status' => CorrectiveRequestStatus::CONVERTED,
        ])->save();

        return $order;
    }
}

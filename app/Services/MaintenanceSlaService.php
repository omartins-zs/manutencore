<?php

namespace App\Services;

use App\Enums\MaintenanceOrderStatus;
use App\Enums\MaintenancePriority;
use App\Models\Company;
use App\Models\MaintenanceOrder;
use App\Support\CompanySettings;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class MaintenanceSlaService
{
    public function applyToOrder(
        MaintenanceOrder $order,
        CarbonInterface|string|null $baseAt = null,
        ?Company $company = null,
    ): MaintenanceOrder {
        /** @var Company|null $companyFromOrder */
        $companyFromOrder = $order->company()->first();
        $company ??= $companyFromOrder;
        $equipment = $order->equipment;
        $priority = $order->priority ?? MaintenancePriority::MEDIUM;
        $criticality = $equipment?->criticality_level;
        $reference = $baseAt ? Carbon::parse($baseAt) : ($order->scheduled_at ?? now());

        $order->forceFill([
            'sla_response_deadline_at' => $reference->copy()->addHours(
                CompanySettings::responseHours($company, $priority, $criticality),
            ),
            'sla_resolution_deadline_at' => $reference->copy()->addHours(
                CompanySettings::resolutionHours($company, $priority, $criticality),
            ),
        ]);

        if ($order->due_at === null || $order->status === MaintenanceOrderStatus::OPEN || $order->status === MaintenanceOrderStatus::SCHEDULED || $order->status === MaintenanceOrderStatus::PENDING) {
            $order->due_at = $order->sla_resolution_deadline_at;
        }

        return $order;
    }

    public function isResponseBreached(MaintenanceOrder $order): bool
    {
        if ($order->sla_response_deadline_at === null) {
            return false;
        }

        if ($order->first_response_at !== null) {
            return Carbon::parse($order->first_response_at)->greaterThan(
                Carbon::parse($order->sla_response_deadline_at),
            );
        }

        return now()->greaterThan(Carbon::parse($order->sla_response_deadline_at))
            && in_array($order->status->value, [
                MaintenanceOrderStatus::OPEN->value,
                MaintenanceOrderStatus::SCHEDULED->value,
                MaintenanceOrderStatus::PENDING->value,
                MaintenanceOrderStatus::OVERDUE->value,
                MaintenanceOrderStatus::REOPENED->value,
            ], true);
    }

    public function isResolutionBreached(MaintenanceOrder $order): bool
    {
        if ($order->sla_resolution_deadline_at === null) {
            return false;
        }

        if ($order->completed_at !== null) {
            return Carbon::parse($order->completed_at)->greaterThan(
                Carbon::parse($order->sla_resolution_deadline_at),
            );
        }

        return now()->greaterThan(Carbon::parse($order->sla_resolution_deadline_at))
            && ! in_array($order->status->value, [
                MaintenanceOrderStatus::COMPLETED->value,
                MaintenanceOrderStatus::CANCELED->value,
            ], true);
    }

    public function isCompliant(MaintenanceOrder $order): bool
    {
        if ($order->completed_at === null) {
            return false;
        }

        return ! $this->isResponseBreached($order) && ! $this->isResolutionBreached($order);
    }
}

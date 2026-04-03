<?php

namespace App\Services;

use App\Enums\AlertLevel;
use App\Enums\AlertType;
use App\Enums\MaintenanceOrderStatus;
use App\Jobs\SendMaintenanceAlertJob;
use App\Models\Alert;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\MaintenanceOrder;
use App\Models\Part;
use App\Support\CompanySettings;
use Illuminate\Support\Carbon;

class MaintenanceAlertService
{
    public function generateUpcomingAndOverdueAlerts(int $hoursAhead = 24): int
    {
        $created = 0;
        $companies = Company::withoutGlobalScopes()->get();

        foreach ($companies as $company) {
            $windowHours = max($hoursAhead, CompanySettings::alertDaysAhead($company) * 24);

            $orders = MaintenanceOrder::withoutGlobalScopes()
                ->with(['equipment', 'assignedUser'])
                ->where('company_id', $company->id)
                ->whereIn('status', [
                    MaintenanceOrderStatus::OPEN->value,
                    MaintenanceOrderStatus::SCHEDULED->value,
                    MaintenanceOrderStatus::PENDING->value,
                    MaintenanceOrderStatus::IN_PROGRESS->value,
                    MaintenanceOrderStatus::OVERDUE->value,
                    MaintenanceOrderStatus::REOPENED->value,
                ])
                ->where(function ($query) use ($windowHours): void {
                    $query->where('scheduled_at', '<', now())
                        ->orWhereBetween('scheduled_at', [now(), now()->addHours($windowHours)]);
                })
                ->get();

            foreach ($orders as $order) {
                $equipment = $order->equipment;

                if (! $equipment instanceof Equipment) {
                    continue;
                }

                $isOverdue = $order->scheduled_at->isPast();
                $type = $isOverdue ? AlertType::OVERDUE_MAINTENANCE : AlertType::UPCOMING_MAINTENANCE;
                $level = $isOverdue ? AlertLevel::DANGER : AlertLevel::WARNING;
                $title = $isOverdue ? 'Manutenção atrasada' : 'Manutenção próxima do vencimento';
                $message = $isOverdue
                    ? "A ordem #{$order->id} do equipamento {$equipment->name} está atrasada."
                    : "A ordem #{$order->id} do equipamento {$equipment->name} vence em breve.";

                $exists = Alert::withoutGlobalScopes()
                    ->where('company_id', $order->company_id)
                    ->where('maintenance_order_id', $order->id)
                    ->where('type', $type->value)
                    ->whereDate('created_at', now()->toDateString())
                    ->exists();

                if ($exists) {
                    continue;
                }

                $alert = Alert::withoutGlobalScopes()->create([
                    'company_id' => $order->company_id,
                    'maintenance_order_id' => $order->id,
                    'equipment_id' => $order->equipment_id,
                    'type' => $type,
                    'level' => $level,
                    'title' => $title,
                    'message' => $message,
                    'sent_at' => now(),
                ]);

                SendMaintenanceAlertJob::dispatch($alert->id);
                $created++;
            }
        }

        return $created;
    }

    public function generateLowStockAlerts(): int
    {
        $parts = Part::withoutGlobalScopes()
            ->where('is_active', true)
            ->get();

        $created = 0;

        foreach ($parts as $part) {
            if (! $part->isLowStock()) {
                continue;
            }

            $title = "Estoque mínimo: {$part->name}";
            $message = "A peça {$part->name} está com estoque {$part->current_stock} e mínimo configurado em {$part->minimum_stock}.";

            $exists = Alert::withoutGlobalScopes()
                ->where('company_id', $part->company_id)
                ->where('type', AlertType::LOW_STOCK->value)
                ->where('title', $title)
                ->whereDate('created_at', now()->toDateString())
                ->exists();

            if ($exists) {
                continue;
            }

            $alert = Alert::withoutGlobalScopes()->create([
                'company_id' => $part->company_id,
                'type' => AlertType::LOW_STOCK,
                'level' => (float) $part->current_stock === 0.0 ? AlertLevel::DANGER : AlertLevel::WARNING,
                'title' => $title,
                'message' => $message,
                'metadata' => [
                    'part_id' => $part->id,
                    'sku' => $part->sku,
                    'current_stock' => (float) $part->current_stock,
                    'minimum_stock' => (float) $part->minimum_stock,
                ],
                'sent_at' => now(),
            ]);

            SendMaintenanceAlertJob::dispatch($alert->id);
            $created++;
        }

        return $created;
    }

    public function generateWarrantyExpirationAlerts(): int
    {
        $created = 0;
        $companies = Company::withoutGlobalScopes()->get();

        foreach ($companies as $company) {
            $daysAhead = max(CompanySettings::warrantyAlertDays($company), 1);
            $windowEnd = now()->addDays($daysAhead)->endOfDay();

            $equipments = Equipment::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->whereNotNull('warranty_end_date')
                ->whereDate('warranty_end_date', '>=', now()->toDateString())
                ->whereDate('warranty_end_date', '<=', $windowEnd->toDateString())
                ->get();

            foreach ($equipments as $equipment) {
                $warrantyEndDate = $equipment->warranty_end_date !== null
                    ? Carbon::parse($equipment->warranty_end_date)
                    : null;

                if ($warrantyEndDate === null) {
                    continue;
                }

                $title = "Garantia próxima do vencimento: {$equipment->name}";
                $message = "A garantia do equipamento {$equipment->name} vence em {$warrantyEndDate->format('d/m/Y')}.";

                $exists = Alert::withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->where('equipment_id', $equipment->id)
                    ->where('type', AlertType::WARRANTY_EXPIRING->value)
                    ->whereDate('created_at', now()->toDateString())
                    ->exists();

                if ($exists) {
                    continue;
                }

                $daysRemaining = max((int) now()->startOfDay()->diffInDays($warrantyEndDate->copy()->startOfDay(), false), 0);

                $alert = Alert::withoutGlobalScopes()->create([
                    'company_id' => $company->id,
                    'equipment_id' => $equipment->id,
                    'type' => AlertType::WARRANTY_EXPIRING,
                    'level' => $daysRemaining <= 7 ? AlertLevel::DANGER : AlertLevel::WARNING,
                    'title' => $title,
                    'message' => $message,
                    'metadata' => [
                        'warranty_end_date' => $warrantyEndDate->toDateString(),
                        'days_remaining' => $daysRemaining,
                    ],
                    'sent_at' => now(),
                ]);

                SendMaintenanceAlertJob::dispatch($alert->id);
                $created++;
            }
        }

        return $created;
    }

    public function generateCriticalEquipmentNoRecentMaintenanceAlerts(): int
    {
        $created = 0;
        $companies = Company::withoutGlobalScopes()->get();

        foreach ($companies as $company) {
            $gapDays = max(CompanySettings::criticalMaintenanceGapDays($company), 1);
            $threshold = now()->subDays($gapDays);

            $equipments = Equipment::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('criticality_level', 'critical')
                ->where(function ($query) use ($threshold): void {
                    $query->whereNull('last_maintenance_at')
                        ->orWhere('last_maintenance_at', '<=', $threshold);
                })
                ->get();

            foreach ($equipments as $equipment) {
                $lastMaintenanceAt = $equipment->last_maintenance_at !== null
                    ? Carbon::parse($equipment->last_maintenance_at)
                    : null;
                $title = "Equipamento crítico sem manutenção recente: {$equipment->name}";
                $message = $lastMaintenanceAt !== null
                    ? "O equipamento {$equipment->name} não recebe manutenção desde {$lastMaintenanceAt->format('d/m/Y H:i')}."
                    : "O equipamento {$equipment->name} ainda não possui manutenção registrada.";

                $exists = Alert::withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->where('equipment_id', $equipment->id)
                    ->where('type', AlertType::CRITICAL_NO_RECENT_MAINTENANCE->value)
                    ->whereDate('created_at', now()->toDateString())
                    ->exists();

                if ($exists) {
                    continue;
                }

                $alert = Alert::withoutGlobalScopes()->create([
                    'company_id' => $company->id,
                    'equipment_id' => $equipment->id,
                    'type' => AlertType::CRITICAL_NO_RECENT_MAINTENANCE,
                    'level' => AlertLevel::DANGER,
                    'title' => $title,
                    'message' => $message,
                    'metadata' => [
                        'last_maintenance_at' => $lastMaintenanceAt !== null
                            ? $lastMaintenanceAt->toISOString()
                            : null,
                        'critical_maintenance_gap_days' => $gapDays,
                    ],
                    'sent_at' => now(),
                ]);

                SendMaintenanceAlertJob::dispatch($alert->id);
                $created++;
            }
        }

        return $created;
    }

    public function generateOperationalAlerts(int $hoursAhead = 24): int
    {
        return $this->generateUpcomingAndOverdueAlerts($hoursAhead)
            + $this->generateLowStockAlerts()
            + $this->generateWarrantyExpirationAlerts()
            + $this->generateCriticalEquipmentNoRecentMaintenanceAlerts();
    }
}

<?php

namespace App\Services;

use App\Enums\MaintenanceOrderStatus;
use App\Enums\MaintenancePeriodicity;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class MaintenanceOrderGenerationService
{
    public function __construct(
        private readonly MaintenancePlanScheduleService $scheduleService,
        private readonly MaintenanceHistoryService $historyService,
        private readonly MaintenanceSlaService $maintenanceSlaService,
    ) {}

    public function generateDueOrders(?int $companyId = null): int
    {
        $companies = Company::query()
            ->when($companyId, fn ($query) => $query->whereKey($companyId))
            ->get();

        $createdOrders = 0;

        /** @var Company $company */
        foreach ($companies as $company) {
            $createdOrders += $this->generateForCompany($company->id);
        }

        return $createdOrders;
    }

    public function generateForCompany(int $companyId): int
    {
        /** @var Collection<int, MaintenancePlan> $plans */
        $plans = MaintenancePlan::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->whereNotNull('next_due_at')
            ->where('next_due_at', '<=', now()->endOfDay())
            ->with(['equipment', 'responsible'])
            ->get();

        $created = 0;

        foreach ($plans as $plan) {
            $created += $this->createOrderFromPlanIfNeeded($plan) ? 1 : 0;
        }

        return $created;
    }

    private function createOrderFromPlanIfNeeded(MaintenancePlan $plan): bool
    {
        if (! $plan->next_due_at || $plan->periodicity === MaintenancePeriodicity::USAGE_HOURS) {
            return false;
        }

        $dueAt = $plan->next_due_at->toImmutable();
        $alreadyExists = MaintenanceOrder::withoutGlobalScopes()
            ->where('company_id', $plan->company_id)
            ->where('maintenance_plan_id', $plan->id)
            ->whereDate('scheduled_at', $dueAt->toDateString())
            ->whereIn('status', [
                MaintenanceOrderStatus::PENDING->value,
                MaintenanceOrderStatus::IN_PROGRESS->value,
                MaintenanceOrderStatus::OVERDUE->value,
                MaintenanceOrderStatus::REOPENED->value,
            ])
            ->exists();

        if ($alreadyExists) {
            return false;
        }

        return DB::transaction(function () use ($plan, $dueAt): bool {
            $status = $dueAt->isPast()
                ? MaintenanceOrderStatus::OVERDUE
                : MaintenanceOrderStatus::PENDING;

            /** @var Equipment|null $equipment */
            $equipment = $plan->equipment;

            $order = MaintenanceOrder::withoutGlobalScopes()->create([
                'company_id' => $plan->company_id,
                'equipment_id' => $plan->equipment_id,
                'maintenance_plan_id' => $plan->id,
                'assigned_user_id' => $plan->responsible_user_id,
                'status' => $status,
                'maintenance_type' => $plan->maintenance_type,
                'priority' => $plan->priority,
                'title' => $plan->name,
                'description' => $plan->description,
                'scheduled_at' => $dueAt,
                'due_at' => $dueAt,
                'estimated_duration_minutes' => $plan->estimated_duration_minutes,
            ]);

            $this->maintenanceSlaService->applyToOrder($order, $dueAt)->save();

            $this->createChecklistItemsFromTemplate($order, $plan->checklist_template ?? []);

            $this->historyService->record(
                companyId: $plan->company_id,
                action: 'maintenance_order.generated',
                description: "Ordem #{$order->id} gerada automaticamente para o plano #{$plan->id}.",
                actor: null,
                order: $order,
                equipment: $equipment,
            );

            $nextDueAt = $this->scheduleService->nextDueAtForPlan(
                $plan,
                baseDate: CarbonImmutable::instance($dueAt),
            );

            $plan->forceFill([
                'last_run_at' => $dueAt,
                'next_due_at' => $nextDueAt,
            ])->save();

            return true;
        });
    }

    /**
     * @param  array<int, string|array<string, mixed>>  $template
     */
    private function createChecklistItemsFromTemplate(MaintenanceOrder $order, array $template): void
    {
        if ($template === []) {
            return;
        }

        foreach (array_values($template) as $index => $item) {
            $label = is_array($item) ? (string) ($item['item'] ?? '') : (string) $item;

            if (trim($label) === '') {
                continue;
            }

            $order->checklistItems()->create([
                'company_id' => $order->company_id,
                'item' => $label,
                'input_type' => is_array($item) ? ($item['input_type'] ?? 'checkbox') : 'checkbox',
                'is_required' => (bool) (is_array($item) ? ($item['is_required'] ?? true) : true),
                'response_value' => is_array($item) ? ($item['response_value'] ?? null) : null,
                'position' => $index + 1,
            ]);
        }
    }
}

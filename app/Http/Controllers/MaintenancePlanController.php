<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditAction;
use App\Enums\MaintenancePeriodicity;
use App\Http\Requests\StoreMaintenancePlanRequest;
use App\Http\Requests\UpdateMaintenancePlanRequest;
use App\Models\Equipment;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Services\MaintenanceHistoryService;
use App\Services\MaintenancePlanScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MaintenancePlanController extends Controller
{
    public function __construct(
        private readonly MaintenancePlanScheduleService $scheduleService,
        private readonly MaintenanceHistoryService $historyService,
        private readonly RecordAuditAction $recordAuditAction,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', MaintenancePlan::class);

        $filters = $request->only(['search', 'periodicity', 'active']);

        $plans = MaintenancePlan::query()
            ->with(['equipment:id,name,code', 'responsible:id,name'])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($nestedQuery) use ($search): void {
                    $nestedQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhereHas('equipment', function ($equipmentQuery) use ($search): void {
                            $equipmentQuery
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('code', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                $filters['periodicity'] ?? null,
                fn ($query, string $periodicity) => $query->where('periodicity', $periodicity),
            )
            ->when(
                $filters['active'] ?? null,
                fn ($query, string $active) => $query->where('is_active', $active === 'true'),
            )
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('MaintenancePlan/Index', [
            'plans' => $plans,
            'filters' => $filters,
            'periodicities' => collect(MaintenancePeriodicity::cases())
                ->map(fn (MaintenancePeriodicity $periodicity) => [
                    'value' => $periodicity->value,
                    'label' => $periodicity->label(),
                ])
                ->values(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', MaintenancePlan::class);
        $companyId = request()->user()?->company_id;

        return Inertia::render('MaintenancePlan/Form', [
            'plan' => null,
            'equipments' => Equipment::query()->orderBy('name')->get(['id', 'name', 'code']),
            'users' => User::query()->forCompany($companyId)->active()->orderBy('name')->get(['id', 'name']),
            'periodicities' => collect(MaintenancePeriodicity::cases())
                ->map(fn (MaintenancePeriodicity $periodicity) => [
                    'value' => $periodicity->value,
                    'label' => $periodicity->label(),
                ])
                ->values(),
        ]);
    }

    public function store(StoreMaintenancePlanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['company_id'] = $request->user()->company_id;
        $data['is_active'] = $data['is_active'] ?? true;
        $data['starts_at'] = $data['starts_at'] ?? now();

        $periodicity = MaintenancePeriodicity::from($data['periodicity']);
        if (! isset($data['next_due_at']) && $periodicity !== MaintenancePeriodicity::USAGE_HOURS) {
            $data['next_due_at'] = CarbonImmutable::parse($data['starts_at']);
        }

        $plan = MaintenancePlan::create($data);

        if ($periodicity !== MaintenancePeriodicity::USAGE_HOURS) {
            $plan->forceFill([
                'next_due_at' => $data['next_due_at']
                    ? CarbonImmutable::parse($data['next_due_at'])
                    : $this->scheduleService->nextDueAtForPlan(
                        $plan,
                        CarbonImmutable::parse($data['starts_at']),
                    ),
            ])->save();
        }

        /** @var Equipment|null $equipment */
        $equipment = $plan->equipment;
        $equipmentName = $equipment instanceof Equipment ? $equipment->name : 'equipamento';

        $this->historyService->record(
            companyId: $plan->company_id,
            action: 'maintenance_plan.created',
            description: "Plano {$plan->name} criado para {$equipmentName}.",
            actor: $request->user(),
            equipment: $equipment,
        );

        $this->recordAuditAction->handle(
            companyId: $plan->company_id,
            action: 'maintenance_plan.created',
            user: $request->user(),
            auditable: $plan,
            newValues: $plan->only($plan->getFillable()),
            request: $request,
        );

        return to_route('maintenance-plans.index')
            ->with('success', 'Plano de manutenção criado com sucesso.');
    }

    public function show(MaintenancePlan $maintenancePlan): Response
    {
        return $this->edit($maintenancePlan);
    }

    public function edit(MaintenancePlan $maintenancePlan): Response
    {
        $this->authorize('update', $maintenancePlan);
        $companyId = request()->user()?->company_id;

        return Inertia::render('MaintenancePlan/Form', [
            'plan' => $maintenancePlan->load(
                'equipment:id,name,code',
                'responsible:id,name',
                'attachments:id,maintenance_order_id,maintenance_plan_id,equipment_id,file_name,original_name,file_path,mime_type,size_bytes,type,created_at'
            ),
            'equipments' => Equipment::query()->orderBy('name')->get(['id', 'name', 'code']),
            'users' => User::query()->forCompany($companyId)->active()->orderBy('name')->get(['id', 'name']),
            'periodicities' => collect(MaintenancePeriodicity::cases())
                ->map(fn (MaintenancePeriodicity $periodicity) => [
                    'value' => $periodicity->value,
                    'label' => $periodicity->label(),
                ])
                ->values(),
        ]);
    }

    public function update(
        UpdateMaintenancePlanRequest $request,
        MaintenancePlan $maintenancePlan,
    ): RedirectResponse {
        $oldValues = $maintenancePlan->getOriginal();
        $data = $request->validated();

        $periodicity = MaintenancePeriodicity::from($data['periodicity']);

        if (! isset($data['starts_at'])) {
            $data['starts_at'] = $maintenancePlan->starts_at ?? now();
        }

        if (! isset($data['next_due_at']) && $periodicity !== MaintenancePeriodicity::USAGE_HOURS) {
            $data['next_due_at'] = $this->scheduleService->nextDueAtForPlan(
                $maintenancePlan,
                CarbonImmutable::parse((string) $data['starts_at']),
            );
        }

        $maintenancePlan->update($data);

        /** @var Equipment|null $equipment */
        $equipment = $maintenancePlan->equipment;

        $this->historyService->record(
            companyId: $maintenancePlan->company_id,
            action: 'maintenance_plan.updated',
            description: "Plano {$maintenancePlan->name} atualizado.",
            actor: $request->user(),
            equipment: $equipment,
            metadata: ['changes' => $maintenancePlan->getChanges()],
        );

        $this->recordAuditAction->handle(
            companyId: $maintenancePlan->company_id,
            action: 'maintenance_plan.updated',
            user: $request->user(),
            auditable: $maintenancePlan,
            oldValues: $oldValues,
            newValues: $maintenancePlan->fresh()?->only($maintenancePlan->getFillable()),
            request: $request,
        );

        return to_route('maintenance-plans.index')
            ->with('success', 'Plano de manutenção atualizado com sucesso.');
    }

    public function destroy(
        Request $request,
        MaintenancePlan $maintenancePlan,
    ): RedirectResponse {
        $this->authorize('delete', $maintenancePlan);

        $maintenancePlan->delete();

        /** @var Equipment|null $equipment */
        $equipment = $maintenancePlan->equipment;

        $this->historyService->record(
            companyId: $maintenancePlan->company_id,
            action: 'maintenance_plan.deleted',
            description: "Plano {$maintenancePlan->name} inativado.",
            actor: $request->user(),
            equipment: $equipment,
        );

        $this->recordAuditAction->handle(
            companyId: $maintenancePlan->company_id,
            action: 'maintenance_plan.deleted',
            user: $request->user(),
            auditable: $maintenancePlan,
            oldValues: $maintenancePlan->only($maintenancePlan->getFillable()),
            request: $request,
        );

        return to_route('maintenance-plans.index')->with('success', 'Plano removido com sucesso.');
    }
}

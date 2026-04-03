<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditAction;
use App\Actions\Maintenance\CompleteMaintenanceOrderAction;
use App\Actions\Maintenance\ReopenMaintenanceOrderAction;
use App\Actions\Maintenance\SyncChecklistItemsAction;
use App\Enums\MaintenanceOrderStatus;
use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceType;
use App\Http\Requests\RescheduleMaintenanceOrderRequest;
use App\Http\Requests\StoreMaintenanceOrderRequest;
use App\Http\Requests\UpdateMaintenanceOrderRequest;
use App\Http\Requests\UpdateMaintenanceOrderStatusRequest;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use App\Models\Part;
use App\Models\User;
use App\Services\MaintenanceHistoryService;
use App\Services\MaintenanceScheduleConflictService;
use App\Services\MaintenanceSlaService;
use App\Support\CompanySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceOrderController extends Controller
{
    public function __construct(
        private readonly SyncChecklistItemsAction $syncChecklistItemsAction,
        private readonly CompleteMaintenanceOrderAction $completeMaintenanceOrderAction,
        private readonly ReopenMaintenanceOrderAction $reopenMaintenanceOrderAction,
        private readonly MaintenanceHistoryService $historyService,
        private readonly RecordAuditAction $recordAuditAction,
        private readonly MaintenanceScheduleConflictService $scheduleConflictService,
        private readonly MaintenanceSlaService $maintenanceSlaService,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', MaintenanceOrder::class);

        $filters = $request->only(['search', 'status', 'from', 'to']);

        $orders = MaintenanceOrder::query()
            ->with([
                'equipment:id,name,code',
                'plan:id,name',
                'assignedUser:id,name',
                'checklistItems:id,maintenance_order_id,is_required,is_checked',
            ])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($nestedQuery) use ($search): void {
                    $nestedQuery
                        ->where('order_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('equipment', function ($equipmentQuery) use ($search): void {
                            $equipmentQuery
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('code', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn ($query, string $fromDate) => $query->whereDate('scheduled_at', '>=', $fromDate))
            ->when($filters['to'] ?? null, fn ($query, string $toDate) => $query->whereDate('scheduled_at', '<=', $toDate))
            ->latest('scheduled_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('MaintenanceOrder/Index', [
            'orders' => $orders,
            'filters' => $filters,
            'statuses' => $this->statusOptions(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', MaintenanceOrder::class);
        $companyId = request()->user()?->company_id;

        return Inertia::render('MaintenanceOrder/Form', [
            'order' => null,
            'equipments' => Equipment::query()->orderBy('name')->get(['id', 'name', 'code']),
            'plans' => MaintenancePlan::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'equipment_id', 'checklist_template']),
            'users' => User::query()->forCompany($companyId)->active()->orderBy('name')->get(['id', 'name']),
            'statuses' => $this->statusOptions(),
            'priorities' => $this->priorityOptions(),
            'maintenanceTypes' => $this->maintenanceTypeOptions(),
        ]);
    }

    public function store(StoreMaintenanceOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        /** @var Company|null $company */
        $company = $request->user()->company()->first();
        $data['company_id'] = $request->user()->company_id;
        $data['status'] = $data['status'] ?? MaintenanceOrderStatus::OPEN->value;
        $data['opened_by_user_id'] = $request->user()->id;
        $data['order_number'] = $data['order_number'] ?? 'OS-'.Str::upper(Str::random(8));
        $data['maintenance_type'] = $data['maintenance_type'] ?? MaintenanceType::PREVENTIVE->value;
        $data['priority'] = $data['priority'] ?? CompanySettings::defaultPriority($company);
        $data['title'] = $data['title'] ?? 'Ordem operacional';

        $this->ensureNoScheduleConflict(
            companyUser: $request->user(),
            assignedUserId: $data['assigned_user_id'] ?? null,
            scheduledAt: $data['scheduled_at'],
            estimatedDurationMinutes: $data['estimated_duration_minutes'] ?? null,
        );

        $order = MaintenanceOrder::create($data);
        $this->maintenanceSlaService->applyToOrder($order, $data['scheduled_at'])->save();

        if (isset($data['checklist_items']) && is_array($data['checklist_items'])) {
            $this->syncChecklistItemsAction->handle($order, $data['checklist_items'], $request->user());
        } else {
            /** @var MaintenancePlan|null $plan */
            $plan = $order->plan;

            if ($plan && is_array($plan->checklist_template)) {
                $this->syncChecklistItemsAction->handle($order, $plan->checklist_template, $request->user());
            }
        }

        $responseDeadline = $order->sla_response_deadline_at;
        $resolutionDeadline = $order->sla_resolution_deadline_at;

        $this->historyService->record(
            companyId: $order->company_id,
            action: 'maintenance_order.created',
            description: "Ordem #{$order->id} criada manualmente.",
            actor: $request->user(),
            order: $order,
            metadata: [
                'sla_response_deadline_at' => $responseDeadline !== null
                    ? Carbon::parse($responseDeadline)->toISOString()
                    : null,
                'sla_resolution_deadline_at' => $resolutionDeadline !== null
                    ? Carbon::parse($resolutionDeadline)->toISOString()
                    : null,
            ],
        );

        $this->recordAuditAction->handle(
            companyId: $order->company_id,
            action: 'maintenance_order.created',
            user: $request->user(),
            auditable: $order,
            newValues: $order->fresh()?->only($order->getFillable()),
            request: $request,
        );

        return to_route('maintenance-orders.index')->with('success', 'Ordem criada com sucesso.');
    }

    public function show(MaintenanceOrder $maintenanceOrder): Response
    {
        $this->authorize('view', $maintenanceOrder);

        $canManageOrder = request()->user()?->can('update', $maintenanceOrder) ?? false;
        $companyId = request()->user()?->company_id;

        $maintenanceOrder->load([
            'equipment:id,name,code,location,criticality_level',
            'plan:id,name,periodicity',
            'assignedUser:id,name',
            'checklistItems:id,maintenance_order_id,item,input_type,is_required,is_checked,notes,response_value,position,checked_at',
            'attachments:id,maintenance_order_id,maintenance_plan_id,equipment_id,file_name,original_name,file_path,mime_type,size_bytes,type,created_at',
            'parts.part:id,name,sku,unit,current_stock',
            'histories' => fn ($query) => $query->with('user:id,name')->latest('created_at')->limit(20),
        ]);
        /** @var Company|null $company */
        $company = $maintenanceOrder->company()->first();

        $conflicts = $maintenanceOrder->assigned_user_id !== null && $company instanceof Company
            ? $this->scheduleConflictService->conflictsFor(
                $company,
                $maintenanceOrder->assigned_user_id,
                $maintenanceOrder->scheduled_at ?? now(),
                $maintenanceOrder->estimated_duration_minutes,
                $maintenanceOrder->id,
            )
            : collect();

        return Inertia::render('MaintenanceOrder/Show', [
            'order' => $maintenanceOrder,
            'parts' => Part::query()->orderBy('name')->get(['id', 'name', 'sku', 'current_stock', 'unit']),
            'users' => User::query()->forCompany($companyId)->active()->orderBy('name')->get(['id', 'name']),
            'conflicts' => $conflicts,
            'canManageOrder' => $canManageOrder,
            'canUploadAttachment' => $canManageOrder,
            'sla' => [
                'response_breached' => $this->maintenanceSlaService->isResponseBreached($maintenanceOrder),
                'resolution_breached' => $this->maintenanceSlaService->isResolutionBreached($maintenanceOrder),
            ],
        ]);
    }

    public function edit(MaintenanceOrder $maintenanceOrder): Response
    {
        $this->authorize('update', $maintenanceOrder);
        $companyId = request()->user()?->company_id;

        return Inertia::render('MaintenanceOrder/Form', [
            'order' => $maintenanceOrder->load('checklistItems'),
            'equipments' => Equipment::query()->orderBy('name')->get(['id', 'name', 'code']),
            'plans' => MaintenancePlan::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'equipment_id', 'checklist_template']),
            'users' => User::query()->forCompany($companyId)->active()->orderBy('name')->get(['id', 'name']),
            'statuses' => $this->statusOptions(),
            'priorities' => $this->priorityOptions(),
            'maintenanceTypes' => $this->maintenanceTypeOptions(),
        ]);
    }

    public function update(UpdateMaintenanceOrderRequest $request, MaintenanceOrder $maintenanceOrder): RedirectResponse
    {
        $oldValues = $maintenanceOrder->getOriginal();
        $data = $request->validated();

        $this->ensureNoScheduleConflict(
            companyUser: $request->user(),
            assignedUserId: $data['assigned_user_id'] ?? $maintenanceOrder->assigned_user_id,
            scheduledAt: $data['scheduled_at'],
            estimatedDurationMinutes: $data['estimated_duration_minutes'] ?? $maintenanceOrder->estimated_duration_minutes,
            ignoreOrder: $maintenanceOrder,
        );

        $maintenanceOrder->update($data);
        $this->maintenanceSlaService->applyToOrder($maintenanceOrder, $data['scheduled_at'])->save();

        if (isset($data['checklist_items']) && is_array($data['checklist_items'])) {
            $this->syncChecklistItemsAction->handle($maintenanceOrder, $data['checklist_items'], $request->user());
        }

        $this->historyService->record(
            companyId: $maintenanceOrder->company_id,
            action: 'maintenance_order.updated',
            description: "Ordem #{$maintenanceOrder->id} atualizada.",
            actor: $request->user(),
            order: $maintenanceOrder,
            metadata: ['changes' => $maintenanceOrder->getChanges()],
        );

        $this->recordAuditAction->handle(
            companyId: $maintenanceOrder->company_id,
            action: 'maintenance_order.updated',
            user: $request->user(),
            auditable: $maintenanceOrder,
            oldValues: $oldValues,
            newValues: $maintenanceOrder->fresh()?->only($maintenanceOrder->getFillable()),
            request: $request,
        );

        return to_route('maintenance-orders.index')->with('success', 'Ordem atualizada com sucesso.');
    }

    public function reschedule(
        RescheduleMaintenanceOrderRequest $request,
        MaintenanceOrder $maintenanceOrder,
    ): RedirectResponse {
        $this->authorize('update', $maintenanceOrder);

        $data = $request->validated();
        $oldValues = $maintenanceOrder->only([
            'assigned_user_id',
            'scheduled_at',
            'estimated_duration_minutes',
            'due_at',
            'sla_response_deadline_at',
            'sla_resolution_deadline_at',
        ]);

        $assignedUserId = $data['assigned_user_id'] ?? $maintenanceOrder->assigned_user_id;
        $estimatedDuration = $data['estimated_duration_minutes'] ?? $maintenanceOrder->estimated_duration_minutes;

        $this->ensureNoScheduleConflict(
            companyUser: $request->user(),
            assignedUserId: $assignedUserId,
            scheduledAt: $data['scheduled_at'],
            estimatedDurationMinutes: $estimatedDuration,
            ignoreOrder: $maintenanceOrder,
        );

        $maintenanceOrder->fill([
            'assigned_user_id' => $assignedUserId,
            'scheduled_at' => $data['scheduled_at'],
            'estimated_duration_minutes' => $estimatedDuration,
            'status' => in_array($maintenanceOrder->status->value, [
                MaintenanceOrderStatus::OPEN->value,
                MaintenanceOrderStatus::SCHEDULED->value,
                MaintenanceOrderStatus::PENDING->value,
                MaintenanceOrderStatus::OVERDUE->value,
                MaintenanceOrderStatus::REOPENED->value,
            ], true) ? MaintenanceOrderStatus::SCHEDULED : $maintenanceOrder->status,
        ]);

        $this->maintenanceSlaService->applyToOrder($maintenanceOrder, $data['scheduled_at'])->save();

        $reason = $data['reason'] ?? 'Sem motivo informado.';
        $scheduledAtLabel = optional($maintenanceOrder->scheduled_at)->format('d/m/Y H:i');

        $this->historyService->record(
            companyId: $maintenanceOrder->company_id,
            action: 'maintenance_order.rescheduled',
            description: "Ordem #{$maintenanceOrder->id} reagendada para {$scheduledAtLabel}.",
            actor: $request->user(),
            order: $maintenanceOrder,
            metadata: [
                'reason' => $reason,
                'old_values' => $oldValues,
                'new_values' => $maintenanceOrder->only([
                    'assigned_user_id',
                    'scheduled_at',
                    'estimated_duration_minutes',
                    'due_at',
                    'sla_response_deadline_at',
                    'sla_resolution_deadline_at',
                ]),
            ],
        );

        $this->recordAuditAction->handle(
            companyId: $maintenanceOrder->company_id,
            action: 'maintenance_order.rescheduled',
            user: $request->user(),
            auditable: $maintenanceOrder,
            oldValues: $oldValues,
            newValues: $maintenanceOrder->fresh()?->only($maintenanceOrder->getFillable()),
            request: $request,
        );

        if ($request->string('return_to')->toString() === 'calendar') {
            return to_route('calendar.index', [
                'offset' => $request->integer('offset', 0),
                'mode' => $request->string('mode')->toString() === 'month' ? 'month' : 'week',
            ])->with('success', 'Ordem reagendada com sucesso.');
        }

        return to_route('maintenance-orders.show', $maintenanceOrder)->with('success', 'Ordem reagendada com sucesso.');
    }

    public function destroy(Request $request, MaintenanceOrder $maintenanceOrder): RedirectResponse
    {
        $this->authorize('delete', $maintenanceOrder);

        $maintenanceOrder->delete();

        $this->historyService->record(
            companyId: $maintenanceOrder->company_id,
            action: 'maintenance_order.deleted',
            description: "Ordem #{$maintenanceOrder->id} removida (soft delete).",
            actor: $request->user(),
            order: $maintenanceOrder,
        );

        $this->recordAuditAction->handle(
            companyId: $maintenanceOrder->company_id,
            action: 'maintenance_order.deleted',
            user: $request->user(),
            auditable: $maintenanceOrder,
            oldValues: $maintenanceOrder->only($maintenanceOrder->getFillable()),
            request: $request,
        );

        return to_route('maintenance-orders.index')->with('success', 'Ordem removida com sucesso.');
    }

    public function updateStatus(
        UpdateMaintenanceOrderStatusRequest $request,
        MaintenanceOrder $maintenanceOrder,
    ): RedirectResponse {
        $this->authorize('update', $maintenanceOrder);
        $data = $request->validated();

        if (isset($data['checklist_items']) && is_array($data['checklist_items'])) {
            $this->syncChecklistItemsAction->handle($maintenanceOrder, $data['checklist_items'], $request->user());
            $maintenanceOrder->refresh();
        }

        $status = MaintenanceOrderStatus::from($data['status']);

        if ($status === MaintenanceOrderStatus::COMPLETED) {
            $this->authorize('complete', $maintenanceOrder);
            $this->completeMaintenanceOrderAction->handle(
                $maintenanceOrder->fresh(['checklistItems']),
                $request->user(),
                $data['observations'] ?? null,
            );
        } elseif ($status === MaintenanceOrderStatus::REOPENED) {
            $this->authorize('reopen', $maintenanceOrder);
            $this->reopenMaintenanceOrderAction->handle(
                $maintenanceOrder,
                $request->user(),
                $data['reopen_reason'] ?? null,
            );
        } else {
            $oldStatus = $maintenanceOrder->status;

            $maintenanceOrder->fill([
                'status' => $status,
                'observations' => $data['observations'] ?? $maintenanceOrder->observations,
                'resolution_summary' => $data['resolution_summary'] ?? $maintenanceOrder->resolution_summary,
                'first_response_at' => $status === MaintenanceOrderStatus::IN_PROGRESS
                    ? ($maintenanceOrder->first_response_at ?? now())
                    : $maintenanceOrder->first_response_at,
                'started_at' => $status === MaintenanceOrderStatus::IN_PROGRESS
                    ? ($maintenanceOrder->started_at ?? now())
                    : $maintenanceOrder->started_at,
            ]);
            $maintenanceOrder->save();

            $this->historyService->record(
                companyId: $maintenanceOrder->company_id,
                action: 'maintenance_order.status_changed',
                description: "Ordem #{$maintenanceOrder->id} alterada para {$status->label()}.",
                actor: $request->user(),
                order: $maintenanceOrder,
                metadata: [
                    'old_status' => $oldStatus->value,
                    'new_status' => $status->value,
                ],
            );
        }

        return to_route('maintenance-orders.show', $maintenanceOrder)->with('success', 'Status da ordem atualizado.');
    }

    /**
     * @return Collection<int, array{value: string, label: string}>
     */
    private function statusOptions(): Collection
    {
        return collect(MaintenanceOrderStatus::cases())
            ->map(fn (MaintenanceOrderStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ])
            ->values();
    }

    /**
     * @return Collection<int, array{value: string, label: string}>
     */
    private function priorityOptions(): Collection
    {
        return collect(MaintenancePriority::cases())
            ->map(fn (MaintenancePriority $priority) => [
                'value' => $priority->value,
                'label' => $priority->label(),
            ])
            ->values();
    }

    /**
     * @return Collection<int, array{value: string, label: string}>
     */
    private function maintenanceTypeOptions(): Collection
    {
        return collect(MaintenanceType::cases())
            ->map(fn (MaintenanceType $type) => [
                'value' => $type->value,
                'label' => $type->label(),
            ])
            ->values();
    }

    /**
     * @throws ValidationException
     */
    private function ensureNoScheduleConflict(
        User $companyUser,
        ?int $assignedUserId,
        string $scheduledAt,
        ?int $estimatedDurationMinutes = null,
        ?MaintenanceOrder $ignoreOrder = null,
    ): void {
        /** @var Company|null $company */
        $company = $companyUser->company()->first();

        if (! $company instanceof Company) {
            return;
        }

        $conflicts = $this->scheduleConflictService->conflictsFor(
            $company,
            $assignedUserId,
            $scheduledAt,
            $estimatedDurationMinutes,
            $ignoreOrder?->id,
        );

        if ($conflicts->isEmpty()) {
            return;
        }

        $summary = $conflicts
            ->map(fn (MaintenanceOrder $order) => $order->order_number ?: '#'.$order->id)
            ->implode(', ');

        throw ValidationException::withMessages([
            'scheduled_at' => "Ja existe conflito de agenda para o tecnico selecionado com as ordens {$summary}.",
        ]);
    }
}

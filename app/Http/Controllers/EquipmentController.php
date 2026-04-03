<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditAction;
use App\Enums\CriticalityLevel;
use App\Enums\EquipmentStatus;
use App\Http\Requests\StoreEquipmentRequest;
use App\Http\Requests\UpdateEquipmentRequest;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\User;
use App\Services\MaintenanceHistoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EquipmentController extends Controller
{
    public function __construct(
        private readonly MaintenanceHistoryService $historyService,
        private readonly RecordAuditAction $recordAuditAction,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Equipment::class);

        $filters = $request->only(['search', 'status', 'category', 'criticality']);

        $equipments = Equipment::query()
            ->with(['category:id,name', 'responsible:id,name'])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($nestedQuery) use ($search): void {
                    $nestedQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['category'] ?? null, fn ($query, string $categoryId) => $query->where('equipment_category_id', $categoryId))
            ->when($filters['criticality'] ?? null, fn ($query, string $criticality) => $query->where('criticality_level', $criticality))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Equipment/Index', [
            'filters' => $filters,
            'equipments' => $equipments,
            'categories' => EquipmentCategory::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => collect(EquipmentStatus::cases())->map(fn (EquipmentStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ])->values(),
            'criticalities' => collect(CriticalityLevel::cases())->map(fn (CriticalityLevel $level) => [
                'value' => $level->value,
                'label' => $level->label(),
            ])->values(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Equipment::class);
        $companyId = request()->user()?->company_id;

        return Inertia::render('Equipment/Form', [
            'categories' => EquipmentCategory::query()->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->forCompany($companyId)->active()->orderBy('name')->get(['id', 'name']),
            'statuses' => collect(EquipmentStatus::cases())->map(fn (EquipmentStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ])->values(),
            'criticalities' => collect(CriticalityLevel::cases())->map(fn (CriticalityLevel $level) => [
                'value' => $level->value,
                'label' => $level->label(),
            ])->values(),
            'equipment' => null,
        ]);
    }

    public function store(StoreEquipmentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['company_id'] = $request->user()->company_id;
        $data['criticality_level'] ??= CriticalityLevel::MEDIUM->value;

        $equipment = Equipment::create($data);

        $this->historyService->record(
            companyId: $equipment->company_id,
            action: 'equipment.created',
            description: "Equipamento {$equipment->name} cadastrado.",
            actor: $request->user(),
            equipment: $equipment,
        );

        $this->recordAuditAction->handle(
            companyId: $equipment->company_id,
            action: 'equipment.created',
            user: $request->user(),
            auditable: $equipment,
            newValues: $equipment->only($equipment->getFillable()),
            request: $request,
        );

        return to_route('equipments.index')->with('success', 'Equipamento criado com sucesso.');
    }

    public function show(Equipment $equipment): Response
    {
        $this->authorize('view', $equipment);

        $equipment->load([
            'category:id,name,color,icon',
            'responsible:id,name',
            'maintenancePlans:id,equipment_id,name,periodicity,next_due_at,is_active',
            'maintenanceOrders:id,equipment_id,status,scheduled_at,completed_at,order_number,title,total_cost',
            'maintenanceAttachments:id,maintenance_order_id,maintenance_plan_id,equipment_id,file_name,original_name,file_path,mime_type,size_bytes,type,created_at',
        ]);

        return Inertia::render('Equipment/Show', [
            'equipment' => $equipment,
            'canManageEquipment' => request()->user()?->can('update', $equipment) ?? false,
            'canUploadAttachment' => request()->user()?->can('update', $equipment) ?? false,
        ]);
    }

    public function edit(Equipment $equipment): Response
    {
        $this->authorize('update', $equipment);
        $companyId = request()->user()?->company_id;

        return Inertia::render('Equipment/Form', [
            'categories' => EquipmentCategory::query()->orderBy('name')->get(['id', 'name']),
            'users' => User::query()->forCompany($companyId)->active()->orderBy('name')->get(['id', 'name']),
            'statuses' => collect(EquipmentStatus::cases())->map(fn (EquipmentStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ])->values(),
            'criticalities' => collect(CriticalityLevel::cases())->map(fn (CriticalityLevel $level) => [
                'value' => $level->value,
                'label' => $level->label(),
            ])->values(),
            'equipment' => $equipment->load(['category:id,name', 'responsible:id,name']),
        ]);
    }

    public function update(UpdateEquipmentRequest $request, Equipment $equipment): RedirectResponse
    {
        $oldValues = $equipment->getOriginal();
        $data = $request->validated();
        $currentCriticality = $equipment->criticality_level ?? CriticalityLevel::MEDIUM;
        $data['criticality_level'] ??= $currentCriticality->value;

        $equipment->update($data);

        $this->historyService->record(
            companyId: $equipment->company_id,
            action: 'equipment.updated',
            description: "Equipamento {$equipment->name} atualizado.",
            actor: $request->user(),
            equipment: $equipment,
            metadata: ['changes' => $equipment->getChanges()],
        );

        $this->recordAuditAction->handle(
            companyId: $equipment->company_id,
            action: 'equipment.updated',
            user: $request->user(),
            auditable: $equipment,
            oldValues: $oldValues,
            newValues: $equipment->fresh()?->only($equipment->getFillable()),
            request: $request,
        );

        return to_route('equipments.index')->with('success', 'Equipamento atualizado com sucesso.');
    }

    public function destroy(Request $request, Equipment $equipment): RedirectResponse
    {
        $this->authorize('delete', $equipment);

        $equipment->delete();

        $this->historyService->record(
            companyId: $equipment->company_id,
            action: 'equipment.deleted',
            description: "Equipamento {$equipment->name} inativado (soft delete).",
            actor: $request->user(),
            equipment: $equipment,
        );

        $this->recordAuditAction->handle(
            companyId: $equipment->company_id,
            action: 'equipment.deleted',
            user: $request->user(),
            auditable: $equipment,
            oldValues: $equipment->only($equipment->getFillable()),
            request: $request,
        );

        return to_route('equipments.index')->with('success', 'Equipamento removido com sucesso.');
    }
}

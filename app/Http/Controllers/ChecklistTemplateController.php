<?php

namespace App\Http\Controllers;

use App\Actions\Maintenance\SyncChecklistTemplateItemsAction;
use App\Enums\ChecklistInputType;
use App\Enums\MaintenanceType;
use App\Http\Requests\StoreChecklistTemplateRequest;
use App\Http\Requests\UpdateChecklistTemplateRequest;
use App\Models\ChecklistTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChecklistTemplateController extends Controller
{
    public function __construct(
        private readonly SyncChecklistTemplateItemsAction $syncChecklistTemplateItemsAction,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', ChecklistTemplate::class);

        $filters = $request->only(['search', 'maintenance_type']);

        $templates = ChecklistTemplate::query()
            ->withCount('items')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('name', 'like', "%{$search}%"))
            ->when($filters['maintenance_type'] ?? null, fn ($query, string $type) => $query->where('maintenance_type', $type))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('ChecklistTemplate/Index', [
            'filters' => $filters,
            'templates' => $templates,
            'maintenanceTypes' => collect(MaintenanceType::cases())->map(fn (MaintenanceType $type) => [
                'value' => $type->value,
                'label' => $type->label(),
            ])->values(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', ChecklistTemplate::class);

        return Inertia::render('ChecklistTemplate/Form', [
            'template' => null,
            'maintenanceTypes' => collect(MaintenanceType::cases())->map(fn (MaintenanceType $type) => [
                'value' => $type->value,
                'label' => $type->label(),
            ])->values(),
            'inputTypes' => collect(ChecklistInputType::cases())->map(fn (ChecklistInputType $type) => [
                'value' => $type->value,
                'label' => $type->label(),
            ])->values(),
        ]);
    }

    public function store(StoreChecklistTemplateRequest $request): RedirectResponse
    {
        $template = ChecklistTemplate::create([
            'company_id' => $request->user()->company_id,
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'maintenance_type' => $request->validated('maintenance_type'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->syncChecklistTemplateItemsAction->handle($template, $request->validated('items'));

        return to_route('checklist-templates.index')->with('success', 'Template criado com sucesso.');
    }

    public function edit(ChecklistTemplate $checklistTemplate): Response
    {
        $this->authorize('update', $checklistTemplate);

        return Inertia::render('ChecklistTemplate/Form', [
            'template' => $checklistTemplate->load('items'),
            'maintenanceTypes' => collect(MaintenanceType::cases())->map(fn (MaintenanceType $type) => [
                'value' => $type->value,
                'label' => $type->label(),
            ])->values(),
            'inputTypes' => collect(ChecklistInputType::cases())->map(fn (ChecklistInputType $type) => [
                'value' => $type->value,
                'label' => $type->label(),
            ])->values(),
        ]);
    }

    public function update(UpdateChecklistTemplateRequest $request, ChecklistTemplate $checklistTemplate): RedirectResponse
    {
        $checklistTemplate->update([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'maintenance_type' => $request->validated('maintenance_type'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->syncChecklistTemplateItemsAction->handle($checklistTemplate, $request->validated('items'));

        return to_route('checklist-templates.index')->with('success', 'Template atualizado com sucesso.');
    }

    public function destroy(ChecklistTemplate $checklistTemplate): RedirectResponse
    {
        $this->authorize('delete', $checklistTemplate);

        $checklistTemplate->delete();

        return to_route('checklist-templates.index')->with('success', 'Template removido com sucesso.');
    }
}

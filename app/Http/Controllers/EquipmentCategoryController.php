<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditAction;
use App\Http\Requests\StoreEquipmentCategoryRequest;
use App\Http\Requests\UpdateEquipmentCategoryRequest;
use App\Models\EquipmentCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EquipmentCategoryController extends Controller
{
    public function __construct(
        private readonly RecordAuditAction $recordAuditAction,
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', EquipmentCategory::class);

        $filters = $request->only('search');
        $categories = EquipmentCategory::query()
            ->withCount('equipments')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('EquipmentCategory/Index', [
            'categories' => $categories,
            'filters' => $filters,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        $this->authorize('create', EquipmentCategory::class);

        return Inertia::render('EquipmentCategory/Form', [
            'category' => null,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreEquipmentCategoryRequest $request): RedirectResponse
    {
        $category = EquipmentCategory::create([
            ...$request->validated(),
            'company_id' => $request->user()->company_id,
        ]);

        $this->recordAuditAction->handle(
            companyId: $category->company_id,
            action: 'equipment_category.created',
            user: $request->user(),
            auditable: $category,
            newValues: $category->only($category->getFillable()),
            request: $request,
        );

        return to_route('equipment-categories.index')->with('success', 'Categoria criada com sucesso.');
    }

    /**
     * Display the specified resource.
     */
    public function show(EquipmentCategory $equipmentCategory): Response
    {
        return $this->edit($equipmentCategory);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(EquipmentCategory $equipmentCategory): Response
    {
        $this->authorize('update', $equipmentCategory);

        return Inertia::render('EquipmentCategory/Form', [
            'category' => $equipmentCategory,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateEquipmentCategoryRequest $request, EquipmentCategory $equipmentCategory): RedirectResponse
    {
        $oldValues = $equipmentCategory->getOriginal();
        $equipmentCategory->update($request->validated());

        $this->recordAuditAction->handle(
            companyId: $equipmentCategory->company_id,
            action: 'equipment_category.updated',
            user: $request->user(),
            auditable: $equipmentCategory,
            oldValues: $oldValues,
            newValues: $equipmentCategory->fresh()?->only($equipmentCategory->getFillable()),
            request: $request,
        );

        return to_route('equipment-categories.index')->with('success', 'Categoria atualizada com sucesso.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, EquipmentCategory $equipmentCategory): RedirectResponse
    {
        $this->authorize('delete', $equipmentCategory);
        $equipmentCategory->delete();

        $this->recordAuditAction->handle(
            companyId: $equipmentCategory->company_id,
            action: 'equipment_category.deleted',
            user: $request->user(),
            auditable: $equipmentCategory,
            oldValues: $equipmentCategory->only($equipmentCategory->getFillable()),
            request: $request,
        );

        return to_route('equipment-categories.index')->with('success', 'Categoria removida com sucesso.');
    }
}

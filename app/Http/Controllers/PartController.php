<?php

namespace App\Http\Controllers;

use App\Actions\Inventory\AdjustPartStockAction;
use App\Enums\PartMovementType;
use App\Http\Requests\StorePartMovementRequest;
use App\Http\Requests\StorePartRequest;
use App\Http\Requests\UpdatePartRequest;
use App\Models\Part;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PartController extends Controller
{
    public function __construct(
        private readonly AdjustPartStockAction $adjustPartStockAction,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Part::class);

        $filters = $request->only(['search', 'low_stock']);

        $parts = Part::query()
            ->withCount('movements')
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when(($filters['low_stock'] ?? null) === '1', fn ($query) => $query->whereColumn('current_stock', '<=', 'minimum_stock'))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Part/Index', [
            'filters' => $filters,
            'parts' => $parts,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Part::class);

        return Inertia::render('Part/Form', [
            'part' => null,
        ]);
    }

    public function store(StorePartRequest $request): RedirectResponse
    {
        Part::create([
            ...$request->validated(),
            'company_id' => $request->user()->company_id,
        ]);

        return to_route('parts.index')->with('success', 'Peça cadastrada com sucesso.');
    }

    public function show(Part $part): Response
    {
        $this->authorize('view', $part);

        return Inertia::render('Part/Show', [
            'part' => $part->load([
                'movements' => fn ($query) => $query->with('performedBy:id,name', 'order:id,order_number,title')->latest('created_at')->limit(20),
                'orderParts.order:id,order_number,title,status',
            ]),
            'movementTypes' => collect(PartMovementType::cases())->map(fn (PartMovementType $type) => [
                'value' => $type->value,
                'label' => $type->label(),
            ])->values(),
        ]);
    }

    public function edit(Part $part): Response
    {
        $this->authorize('update', $part);

        return Inertia::render('Part/Form', [
            'part' => $part,
        ]);
    }

    public function update(UpdatePartRequest $request, Part $part): RedirectResponse
    {
        $part->update($request->validated());

        return to_route('parts.index')->with('success', 'Peça atualizada com sucesso.');
    }

    public function destroy(Part $part): RedirectResponse
    {
        $this->authorize('delete', $part);

        $part->delete();

        return to_route('parts.index')->with('success', 'Peça removida com sucesso.');
    }

    public function recordMovement(StorePartMovementRequest $request, Part $part): RedirectResponse
    {
        $this->adjustPartStockAction->handle(
            part: $part,
            movementType: PartMovementType::from($request->validated('movement_type')),
            quantity: (float) $request->validated('quantity'),
            unitCost: $request->filled('unit_cost') ? (float) $request->validated('unit_cost') : null,
            reason: $request->validated('reason'),
            actor: $request->user(),
        );

        return to_route('parts.show', $part)->with('success', 'Movimentação registrada com sucesso.');
    }
}

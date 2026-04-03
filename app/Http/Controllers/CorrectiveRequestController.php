<?php

namespace App\Http\Controllers;

use App\Actions\Maintenance\ConvertCorrectiveRequestToOrderAction;
use App\Enums\CorrectiveRequestStatus;
use App\Enums\ImpactLevel;
use App\Http\Requests\StoreCorrectiveRequestRequest;
use App\Http\Requests\UpdateCorrectiveRequestRequest;
use App\Models\CorrectiveRequest;
use App\Models\Equipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CorrectiveRequestController extends Controller
{
    public function __construct(
        private readonly ConvertCorrectiveRequestToOrderAction $convertCorrectiveRequestToOrderAction,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', CorrectiveRequest::class);

        $filters = $request->only(['search', 'status', 'impact_level']);

        $requests = CorrectiveRequest::query()
            ->with(['equipment:id,name,code', 'maintenanceOrder:id,order_number,status'])
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where('issue_description', 'like', "%{$search}%"))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['impact_level'] ?? null, fn ($query, string $level) => $query->where('impact_level', $level))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('CorrectiveRequest/Index', [
            'filters' => $filters,
            'requests' => $requests,
            'statuses' => collect(CorrectiveRequestStatus::cases())->map(fn (CorrectiveRequestStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ])->values(),
            'impactLevels' => collect(ImpactLevel::cases())->map(fn (ImpactLevel $level) => [
                'value' => $level->value,
                'label' => $level->label(),
            ])->values(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', CorrectiveRequest::class);

        return Inertia::render('CorrectiveRequest/Form', [
            'correctiveRequest' => null,
            'equipments' => Equipment::query()->orderBy('name')->get(['id', 'name', 'code']),
            'impactLevels' => collect(ImpactLevel::cases())->map(fn (ImpactLevel $level) => [
                'value' => $level->value,
                'label' => $level->label(),
            ])->values(),
            'statuses' => collect(CorrectiveRequestStatus::cases())->map(fn (CorrectiveRequestStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ])->values(),
        ]);
    }

    public function store(StoreCorrectiveRequestRequest $request): RedirectResponse
    {
        CorrectiveRequest::create([
            ...$request->validated(),
            'company_id' => $request->user()->company_id,
            'created_by_user_id' => $request->user()?->id,
            'status' => CorrectiveRequestStatus::NEW,
        ]);

        return to_route('corrective-requests.index')->with('success', 'Chamado corretivo criado com sucesso.');
    }

    public function show(CorrectiveRequest $correctiveRequest): Response
    {
        $this->authorize('view', $correctiveRequest);

        return Inertia::render('CorrectiveRequest/Show', [
            'correctiveRequest' => $correctiveRequest->load(['equipment:id,name,code,status', 'maintenanceOrder:id,order_number,status,title']),
        ]);
    }

    public function edit(CorrectiveRequest $correctiveRequest): Response
    {
        $this->authorize('update', $correctiveRequest);

        return Inertia::render('CorrectiveRequest/Form', [
            'correctiveRequest' => $correctiveRequest,
            'equipments' => Equipment::query()->orderBy('name')->get(['id', 'name', 'code']),
            'impactLevels' => collect(ImpactLevel::cases())->map(fn (ImpactLevel $level) => [
                'value' => $level->value,
                'label' => $level->label(),
            ])->values(),
            'statuses' => collect(CorrectiveRequestStatus::cases())->map(fn (CorrectiveRequestStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ])->values(),
        ]);
    }

    public function update(UpdateCorrectiveRequestRequest $request, CorrectiveRequest $correctiveRequest): RedirectResponse
    {
        $correctiveRequest->update($request->validated());

        return to_route('corrective-requests.show', $correctiveRequest)->with('success', 'Chamado atualizado com sucesso.');
    }

    public function convert(Request $request, CorrectiveRequest $correctiveRequest): RedirectResponse
    {
        $this->authorize('convert', $correctiveRequest);

        $order = $this->convertCorrectiveRequestToOrderAction->handle($correctiveRequest, $request->user());

        return to_route('maintenance-orders.show', $order)->with('success', 'Chamado convertido em ordem corretiva.');
    }
}

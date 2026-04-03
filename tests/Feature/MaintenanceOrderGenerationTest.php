<?php

use App\Enums\EquipmentStatus;
use App\Enums\MaintenanceOrderStatus;
use App\Enums\MaintenancePeriodicity;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\MaintenancePlan;
use App\Services\MaintenanceOrderGenerationService;

it('generates due maintenance orders and advances plan schedule', function () {
    $company = Company::factory()->create();

    $equipment = Equipment::create([
        'company_id' => $company->id,
        'name' => 'Ar Condicionado',
        'code' => 'AC-100',
        'status' => EquipmentStatus::ACTIVE,
    ]);

    $plan = MaintenancePlan::create([
        'company_id' => $company->id,
        'equipment_id' => $equipment->id,
        'name' => 'Plano mensal',
        'periodicity' => MaintenancePeriodicity::MONTHLY,
        'checklist_template' => [
            ['item' => 'Limpar filtros', 'is_required' => true],
            ['item' => 'Testar vazão', 'is_required' => true],
        ],
        'next_due_at' => now()->subDay(),
        'is_active' => true,
    ]);

    $generated = app(MaintenanceOrderGenerationService::class)
        ->generateDueOrders($company->id);

    expect($generated)->toBe(1);

    $order = $plan->orders()->first();

    expect($order)->not->toBeNull()
        ->and($order->status)->toBe(MaintenanceOrderStatus::OVERDUE)
        ->and($order->checklistItems()->count())->toBe(2)
        ->and($order->sla_response_deadline_at)->not->toBeNull()
        ->and($order->sla_resolution_deadline_at)->not->toBeNull();

    expect($plan->fresh()->next_due_at)->not->toBeNull();
});

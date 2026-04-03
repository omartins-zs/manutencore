<?php

use App\Enums\AlertLevel;
use App\Enums\AlertType;
use App\Enums\MaintenanceOrderStatus;
use App\Models\Alert;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use App\Models\User;

it('shows tenant-scoped dashboard kpis, alerts and upcoming orders', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();

    $owner = User::factory()->forCompany($company)->owner()->create();
    $category = EquipmentCategory::factory()->forCompany($company)->create();
    $equipment = Equipment::factory()->forCompany($company)->forCategory($category)->create([
        'name' => 'Compressor Central',
        'code' => 'COMP-001',
    ]);

    $plan = MaintenancePlan::factory()->forEquipment($equipment)->create();

    $pendingOrder = MaintenanceOrder::factory()->forPlan($plan)->pending()->create([
        'scheduled_at' => now()->addDay(),
    ]);
    $overdueOrder = MaintenanceOrder::factory()->forPlan($plan)->overdue()->create([
        'scheduled_at' => now()->subDay(),
        'sla_response_deadline_at' => now()->subHours(6),
        'sla_resolution_deadline_at' => now()->subHours(2),
    ]);
    MaintenanceOrder::factory()->forPlan($plan)->create([
        'status' => MaintenanceOrderStatus::WAITING_PART,
        'scheduled_at' => now()->addHours(4),
    ]);
    MaintenanceOrder::factory()->forPlan($plan)->completed($owner)->create([
        'scheduled_at' => now()->subHours(6),
        'sla_response_deadline_at' => now()->subHours(5),
        'sla_resolution_deadline_at' => now()->subHour(),
        'first_response_at' => now()->subHours(4),
        'completed_at' => now()->subHours(2),
    ]);

    Alert::factory()->forOrder($pendingOrder)->create([
        'type' => AlertType::UPCOMING_MAINTENANCE,
        'level' => AlertLevel::WARNING,
        'title' => 'Proxima revisao',
    ]);
    Alert::factory()->forOrder($overdueOrder)->create([
        'type' => AlertType::OVERDUE_MAINTENANCE,
        'level' => AlertLevel::DANGER,
        'title' => 'Revisao atrasada',
    ]);

    $otherCategory = EquipmentCategory::factory()->forCompany($otherCompany)->create();
    $otherEquipment = Equipment::factory()->forCompany($otherCompany)->forCategory($otherCategory)->create();
    $otherPlan = MaintenancePlan::factory()->forEquipment($otherEquipment)->create();
    $otherOrder = MaintenanceOrder::factory()->forPlan($otherPlan)->pending()->create();
    Alert::factory()->forOrder($otherOrder)->create(['title' => 'Outro tenant']);

    $response = $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertOk();

    $page = $response->viewData('page');

    expect(data_get($page, 'component'))->toBe('Dashboard')
        ->and(data_get($page, 'props.kpis.equipments_total'))->toBe(1)
        ->and(data_get($page, 'props.kpis.maintenance_pending'))->toBe(1)
        ->and(data_get($page, 'props.kpis.maintenance_overdue'))->toBe(1)
        ->and(data_get($page, 'props.kpis.maintenance_completed_month'))->toBe(1)
        ->and(data_get($page, 'props.kpis.waiting_part_total'))->toBe(1)
        ->and(data_get($page, 'props.kpis.sla_breached_total'))->toBe(1)
        ->and((float) data_get($page, 'props.kpis.sla_compliance_rate'))->toBe(0.0)
        ->and(collect(data_get($page, 'props.recent_alerts'))->pluck('title')->sort()->values()->all())
        ->toBe(['Proxima revisao', 'Revisao atrasada'])
        ->and(collect(data_get($page, 'props.upcoming_orders'))->pluck('equipment.name')->unique()->all())
        ->toBe(['Compressor Central'])
        ->and(collect(data_get($page, 'props.sla_watchlist'))->pluck('id')->all())
        ->toContain($overdueOrder->id);
});

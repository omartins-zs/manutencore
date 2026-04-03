<?php

use App\Enums\AlertLevel;
use App\Enums\AlertType;
use App\Models\Alert;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use App\Models\User;

it('filters alerts and exposes only the authenticated tenant data', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();

    $owner = User::factory()->forCompany($company)->owner()->create();
    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->create();
    $plan = MaintenancePlan::factory()->forEquipment($equipment)->create();
    $order = MaintenanceOrder::factory()->forPlan($plan)->pending()->create();

    $matchingAlert = Alert::factory()->forOrder($order)->create([
        'type' => AlertType::UPCOMING_MAINTENANCE,
        'level' => AlertLevel::WARNING,
        'title' => 'Filtro esperado',
        'is_read' => false,
    ]);
    Alert::factory()->forOrder($order)->read()->create([
        'type' => AlertType::OVERDUE_MAINTENANCE,
        'level' => AlertLevel::DANGER,
        'title' => 'Nao deve aparecer',
    ]);

    $otherEquipment = Equipment::factory()
        ->forCompany($otherCompany)
        ->forCategory(EquipmentCategory::factory()->forCompany($otherCompany)->create())
        ->create();
    $otherPlan = MaintenancePlan::factory()->forEquipment($otherEquipment)->create();
    $otherOrder = MaintenanceOrder::factory()->forPlan($otherPlan)->pending()->create();
    Alert::factory()->forOrder($otherOrder)->create(['title' => 'Outro tenant']);

    $response = $this->actingAs($owner)
        ->get(route('alerts.index', [
            'type' => AlertType::UPCOMING_MAINTENANCE->value,
            'level' => AlertLevel::WARNING->value,
            'read' => 'false',
        ]))
        ->assertOk();

    $page = $response->viewData('page');

    expect(data_get($page, 'component'))->toBe('Alert/Index')
        ->and(data_get($page, 'props.filters.type'))->toBe(AlertType::UPCOMING_MAINTENANCE->value)
        ->and(data_get($page, 'props.filters.level'))->toBe(AlertLevel::WARNING->value)
        ->and(data_get($page, 'props.filters.read'))->toBe('false')
        ->and(data_get($page, 'props.alerts.data'))->toHaveCount(1)
        ->and(data_get($page, 'props.alerts.data.0.id'))->toBe($matchingAlert->id);
});

it('marks alerts as read on show, can toggle read state, and can mark all tenant alerts as read', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();

    $owner = User::factory()->forCompany($company)->owner()->create();
    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->create();
    $plan = MaintenancePlan::factory()->forEquipment($equipment)->create();
    $order = MaintenanceOrder::factory()->forPlan($plan)->pending()->create();

    $alert = Alert::factory()->forOrder($order)->create([
        'title' => 'Ler alerta',
        'is_read' => false,
        'read_at' => null,
    ]);
    $secondAlert = Alert::factory()->forOrder($order)->create([
        'title' => 'Marcar tudo',
        'is_read' => false,
        'read_at' => null,
    ]);

    $otherEquipment = Equipment::factory()
        ->forCompany($otherCompany)
        ->forCategory(EquipmentCategory::factory()->forCompany($otherCompany)->create())
        ->create();
    $otherPlan = MaintenancePlan::factory()->forEquipment($otherEquipment)->create();
    $otherOrder = MaintenanceOrder::factory()->forPlan($otherPlan)->pending()->create();
    $otherAlert = Alert::factory()->forOrder($otherOrder)->create([
        'is_read' => false,
        'read_at' => null,
    ]);

    $showResponse = $this->actingAs($owner)
        ->get(route('alerts.show', $alert))
        ->assertOk();

    expect($alert->fresh()->is_read)->toBeTrue()
        ->and(data_get($showResponse->viewData('page'), 'component'))->toBe('Alert/Show');

    $this->actingAs($owner)
        ->patch(route('alerts.update', $alert), ['is_read' => false])
        ->assertRedirect();

    expect($alert->fresh()->is_read)->toBeFalse()
        ->and($alert->fresh()->read_at)->toBeNull();

    $this->actingAs($owner)
        ->post(route('alerts.mark-all-read'))
        ->assertRedirect();

    expect($alert->fresh()->is_read)->toBeTrue()
        ->and($secondAlert->fresh()->is_read)->toBeTrue()
        ->and($otherAlert->fresh()->is_read)->toBeFalse();
});

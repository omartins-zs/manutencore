<?php

use App\Models\ChecklistTemplate;
use App\Models\Company;
use App\Models\CorrectiveRequest;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use App\Models\Part;
use App\Models\User;

it('shows seeded demo access on the login page', function () {
    $response = $this->get(route('login'))->assertOk();

    expect(data_get($response->viewData('page'), 'component'))->toBe('Auth/Login')
        ->and(data_get($response->viewData('page'), 'props.demoAccess.email'))->toBe('owner@manutencore.test')
        ->and(data_get($response->viewData('page'), 'props.demoAccess.password'))->toBe('password');
});

it('loads the main edit and action screens linked from the authenticated UI', function () {
    $company = Company::factory()->create();
    $owner = User::factory()->forCompany($company)->owner()->create();
    $viewer = User::factory()->forCompany($company)->viewer()->create();
    $category = EquipmentCategory::factory()->forCompany($company)->create();
    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory($category)
        ->responsible($owner)
        ->create();
    $plan = MaintenancePlan::factory()
        ->forEquipment($equipment)
        ->responsible($owner)
        ->create();
    $order = MaintenanceOrder::factory()
        ->forPlan($plan)
        ->assignedTo($owner)
        ->create();
    $part = Part::factory()->create([
        'company_id' => $company->id,
    ]);
    $template = ChecklistTemplate::factory()->create([
        'company_id' => $company->id,
    ]);
    $correctiveRequest = CorrectiveRequest::factory()->create([
        'company_id' => $company->id,
        'equipment_id' => $equipment->id,
        'created_by_user_id' => $owner->id,
    ]);

    $responses = [
        route('dashboard') => 'Dashboard',
        route('equipments.edit', $equipment) => 'Equipment/Form',
        route('equipment-categories.edit', $category) => 'EquipmentCategory/Form',
        route('maintenance-plans.edit', $plan) => 'MaintenancePlan/Form',
        route('maintenance-orders.edit', $order) => 'MaintenanceOrder/Form',
        route('maintenance-orders.show', $order) => 'MaintenanceOrder/Show',
        route('parts.edit', $part) => 'Part/Form',
        route('parts.show', $part) => 'Part/Show',
        route('checklist-templates.edit', $template) => 'ChecklistTemplate/Form',
        route('corrective-requests.edit', $correctiveRequest) => 'CorrectiveRequest/Form',
        route('corrective-requests.show', $correctiveRequest) => 'CorrectiveRequest/Show',
        route('users.edit', $viewer) => 'Users/Form',
        route('settings.edit', $company) => 'Settings/Edit',
        route('calendar.index') => 'Calendar/Index',
        route('reports.index') => 'Report/Index',
        route('technician-center.index') => 'TechnicianPortal/Index',
    ];

    foreach ($responses as $uri => $component) {
        $response = $this->actingAs($owner)->get($uri)->assertOk();

        expect(data_get($response->viewData('page'), 'component'))->toBe($component);
    }
});

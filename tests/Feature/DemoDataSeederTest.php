<?php

use App\Models\Alert;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('seeds a usable demo tenant with login accounts and operational data', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Company::count())->toBe(1)
        ->and(User::query()->where('email', 'owner@manutencore.test')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'admin@manutencore.test')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'tecnico@manutencore.test')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'viewer@manutencore.test')->exists())->toBeTrue()
        ->and(Equipment::count())->toBeGreaterThanOrEqual(3)
        ->and(MaintenancePlan::count())->toBeGreaterThanOrEqual(3)
        ->and(MaintenanceOrder::count())->toBeGreaterThanOrEqual(4)
        ->and(Alert::count())->toBeGreaterThanOrEqual(3)
        ->and(MaintenanceAttachment::count())->toBeGreaterThanOrEqual(2);
});

it('creates aligned multi-entity data with the domain factories', function () {
    $company = Company::factory()->professional()->create();
    $technician = User::factory()->forCompany($company)->technician()->create();
    $category = EquipmentCategory::factory()->forCompany($company)->create();

    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory($category)
        ->responsible($technician)
        ->create();

    $plan = MaintenancePlan::factory()
        ->forEquipment($equipment)
        ->responsible($technician)
        ->monthly()
        ->create();

    $order = MaintenanceOrder::factory()
        ->forPlan($plan)
        ->assignedTo($technician)
        ->overdue()
        ->withChecklist()
        ->create();

    $attachment = MaintenanceAttachment::factory()
        ->forOrder($order, $technician)
        ->image()
        ->create();

    $alert = Alert::factory()
        ->forOrder($order)
        ->overdue()
        ->create();

    expect($equipment->company_id)->toBe($company->id)
        ->and($plan->company_id)->toBe($company->id)
        ->and($order->company_id)->toBe($company->id)
        ->and($order->equipment_id)->toBe($equipment->id)
        ->and($order->checklistItems()->count())->toBe(3)
        ->and($attachment->company_id)->toBe($company->id)
        ->and($alert->company_id)->toBe($company->id);
});

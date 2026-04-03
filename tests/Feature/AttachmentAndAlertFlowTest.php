<?php

use App\Console\Commands\GenerateOperationalAlertsCommand;
use App\Enums\AlertType;
use App\Enums\ChecklistInputType;
use App\Enums\MaintenanceOrderStatus;
use App\Jobs\SendMaintenanceAlertJob;
use App\Models\Alert;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use App\Models\Part;
use App\Models\User;
use App\Services\MaintenanceAlertService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

it('uploads attachments for orders, equipments and plans', function () {
    Storage::fake('public');

    $company = Company::factory()->create();
    $owner = User::factory()->forCompany($company)->owner()->create();
    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->create([
            'criticality_level' => 'medium',
            'last_maintenance_at' => now()->subDays(5),
            'warranty_end_date' => now()->addMonths(6)->toDateString(),
        ]);
    $plan = MaintenancePlan::factory()->forEquipment($equipment)->create();
    $order = MaintenanceOrder::factory()->forPlan($plan)->create();

    $this->actingAs($owner)
        ->from(route('maintenance-orders.show', $order))
        ->post(route('maintenance-orders.attachments.store', $order), [
            'file' => UploadedFile::fake()->create('evidencia-ordem.jpg', 128, 'image/jpeg'),
        ])
        ->assertRedirect(route('maintenance-orders.show', $order));

    $orderAttachment = MaintenanceAttachment::query()->where('maintenance_order_id', $order->id)->firstOrFail();
    Storage::disk('public')->assertExists($orderAttachment->file_path);

    expect($orderAttachment->equipment_id)->toBe($equipment->id)
        ->and($orderAttachment->maintenance_plan_id)->toBe($plan->id);

    $this->actingAs($owner)
        ->from(route('equipments.show', $equipment))
        ->post(route('equipments.attachments.store', $equipment), [
            'file' => UploadedFile::fake()->create('manual-equipment.pdf', 80, 'application/pdf'),
        ])
        ->assertRedirect(route('equipments.show', $equipment));

    $equipmentAttachment = MaintenanceAttachment::query()
        ->where('equipment_id', $equipment->id)
        ->whereNull('maintenance_order_id')
        ->latest('id')
        ->firstOrFail();

    expect($equipmentAttachment->maintenance_plan_id)->toBeNull();

    $this->actingAs($owner)
        ->from(route('maintenance-plans.edit', $plan))
        ->post(route('maintenance-plans.attachments.store', $plan), [
            'file' => UploadedFile::fake()->create('plano.txt', 12, 'text/plain'),
        ])
        ->assertRedirect(route('maintenance-plans.edit', $plan));

    $planAttachment = MaintenanceAttachment::query()
        ->where('maintenance_plan_id', $plan->id)
        ->whereNull('maintenance_order_id')
        ->latest('id')
        ->firstOrFail();

    expect($planAttachment->equipment_id)->toBe($equipment->id);

    $this->actingAs($owner)
        ->get(route('attachments.download', $orderAttachment))
        ->assertOk();
});

it('requires an image attachment when a required checklist item demands photo evidence', function () {
    $company = Company::factory()->create();
    $owner = User::factory()->forCompany($company)->owner()->create();
    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->create();
    $order = MaintenanceOrder::factory()->create([
        'company_id' => $company->id,
        'equipment_id' => $equipment->id,
        'assigned_user_id' => $owner->id,
        'status' => MaintenanceOrderStatus::IN_PROGRESS,
    ]);

    $item = $order->checklistItems()->create([
        'company_id' => $company->id,
        'item' => 'Registrar foto do equipamento',
        'input_type' => ChecklistInputType::PHOTO_REQUIRED,
        'is_required' => true,
        'is_checked' => true,
        'position' => 1,
        'checked_by_user_id' => $owner->id,
        'checked_at' => now(),
    ]);

    $payload = [
        'status' => MaintenanceOrderStatus::COMPLETED->value,
        'checklist_items' => [[
            'id' => $item->id,
            'item' => $item->item,
            'input_type' => ChecklistInputType::PHOTO_REQUIRED->value,
            'is_required' => true,
            'is_checked' => true,
        ]],
    ];

    $this->actingAs($owner)
        ->patch(route('maintenance-orders.update-status', $order), $payload)
        ->assertSessionHasErrors(['attachments']);

    MaintenanceAttachment::factory()->forOrder($order, $owner)->image()->create();

    $this->actingAs($owner)
        ->patch(route('maintenance-orders.update-status', $order), $payload)
        ->assertRedirect(route('maintenance-orders.show', $order));

    expect($order->fresh()->status)->toBe(MaintenanceOrderStatus::COMPLETED);
});

it('generates low stock alerts only once per part and dispatches notification jobs', function () {
    Queue::fake();

    $company = Company::factory()->create();
    Part::factory()->create([
        'company_id' => $company->id,
        'current_stock' => 1,
        'minimum_stock' => 2,
        'name' => 'Filtro secador',
    ]);

    $service = app(MaintenanceAlertService::class);

    expect($service->generateLowStockAlerts())->toBe(1)
        ->and($service->generateLowStockAlerts())->toBe(0)
        ->and(Alert::query()->where('company_id', $company->id)->where('type', AlertType::LOW_STOCK)->count())->toBe(1);

    Queue::assertPushed(SendMaintenanceAlertJob::class, 1);
});

it('generates warranty and critical maintenance alerts only once per equipment', function () {
    Queue::fake();

    $company = Company::factory()->create([
        'settings' => [
            'warranty_alert_days' => 45,
            'critical_maintenance_gap_days' => 30,
        ],
    ]);

    Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->create([
            'name' => 'Chiller premium',
            'warranty_end_date' => now()->addDays(10)->toDateString(),
            'criticality_level' => 'medium',
            'last_maintenance_at' => now()->subDays(5),
        ]);

    Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->create([
            'name' => 'Servidor ERP',
            'criticality_level' => 'critical',
            'last_maintenance_at' => now()->subDays(90),
            'warranty_end_date' => now()->addMonths(6)->toDateString(),
        ]);

    $service = app(MaintenanceAlertService::class);

    expect($service->generateWarrantyExpirationAlerts())->toBe(1)
        ->and($service->generateCriticalEquipmentNoRecentMaintenanceAlerts())->toBe(1)
        ->and($service->generateWarrantyExpirationAlerts())->toBe(0)
        ->and($service->generateCriticalEquipmentNoRecentMaintenanceAlerts())->toBe(0)
        ->and(Alert::query()->where('company_id', $company->id)->where('type', AlertType::WARRANTY_EXPIRING)->count())->toBe(1)
        ->and(Alert::query()->where('company_id', $company->id)->where('type', AlertType::CRITICAL_NO_RECENT_MAINTENANCE)->count())->toBe(1);

    Queue::assertPushed(SendMaintenanceAlertJob::class, 2);
});

it('runs the operational alert command for overdue maintenance and low stock', function () {
    Queue::fake();

    $company = Company::factory()->create();
    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->create();
    $plan = MaintenancePlan::factory()->forEquipment($equipment)->create();

    MaintenanceOrder::factory()->forPlan($plan)->overdue()->create();
    Part::factory()->create([
        'company_id' => $company->id,
        'current_stock' => 0,
        'minimum_stock' => 2,
    ]);

    $this->artisan(GenerateOperationalAlertsCommand::class)
        ->expectsOutputToContain('Alertas operacionais processados:')
        ->assertSuccessful();

    expect(Alert::query()->where('company_id', $company->id)->count())->toBeGreaterThanOrEqual(2);
});

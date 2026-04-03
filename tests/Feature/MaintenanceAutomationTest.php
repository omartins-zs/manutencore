<?php

use App\Console\Commands\GenerateMaintenanceOrdersCommand;
use App\Enums\UserStatus;
use App\Jobs\SendMaintenanceAlertJob;
use App\Models\Alert;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Notifications\MaintenanceAlertNotification;
use App\Services\MaintenanceAlertService;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('generates alerts only once per order and dispatches notification jobs', function () {
    Queue::fake();

    $company = Company::factory()->create();
    $technician = User::factory()->forCompany($company)->technician()->create();
    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->responsible($technician)
        ->create();
    $plan = MaintenancePlan::factory()->forEquipment($equipment)->responsible($technician)->create();

    $overdueOrder = MaintenanceOrder::factory()->forPlan($plan)->assignedTo($technician)->overdue()->create();
    $upcomingOrder = MaintenanceOrder::factory()->forPlan($plan)->assignedTo($technician)->pending()->create([
        'scheduled_at' => now()->addHours(6),
    ]);
    MaintenanceOrder::factory()->forPlan($plan)->completed($technician)->create();

    $service = app(MaintenanceAlertService::class);

    expect($service->generateUpcomingAndOverdueAlerts())->toBe(2)
        ->and($service->generateUpcomingAndOverdueAlerts())->toBe(0)
        ->and(Alert::query()->where('company_id', $company->id)->count())->toBe(2);

    Queue::assertPushed(SendMaintenanceAlertJob::class, 2);

    expect(Alert::query()->where('maintenance_order_id', $overdueOrder->id)->count())->toBe(1)
        ->and(Alert::query()->where('maintenance_order_id', $upcomingOrder->id)->count())->toBe(1);
});

it('sends maintenance alert notifications to active managers and assigned technicians', function () {
    Notification::fake();

    $company = Company::factory()->create();
    $owner = User::factory()->forCompany($company)->owner()->create();
    $admin = User::factory()->forCompany($company)->admin()->create();
    $technician = User::factory()->forCompany($company)->technician()->create();
    $inactiveAdmin = User::factory()->forCompany($company)->admin()->inactive()->create([
        'status' => UserStatus::INACTIVE,
    ]);

    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->create([
            'criticality_level' => 'medium',
            'last_maintenance_at' => now()->subDays(5),
            'warranty_end_date' => now()->addMonths(6)->toDateString(),
        ]);
    $plan = MaintenancePlan::factory()->forEquipment($equipment)->create();
    $order = MaintenanceOrder::factory()->forPlan($plan)->assignedTo($technician)->overdue()->create();
    $alert = Alert::factory()->forOrder($order)->create();

    (new SendMaintenanceAlertJob($alert->id))->handle();

    Notification::assertSentTo($owner, MaintenanceAlertNotification::class);
    Notification::assertSentTo($admin, MaintenanceAlertNotification::class);
    Notification::assertSentTo($technician, MaintenanceAlertNotification::class);
    Notification::assertNotSentTo($inactiveAdmin, MaintenanceAlertNotification::class);
});

it('runs the maintenance generation command and can also block inactive tenant users', function () {
    Queue::fake();

    $company = Company::factory()->create();
    $owner = User::factory()->forCompany($company)->owner()->create();
    $inactiveOwner = User::factory()->forCompany($company)->owner()->inactive()->create([
        'status' => UserStatus::INACTIVE,
    ]);
    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->create();

    MaintenancePlan::factory()->forEquipment($equipment)->create([
        'next_due_at' => now()->subHour(),
        'is_active' => true,
    ]);

    $this->artisan(GenerateMaintenanceOrdersCommand::class, [
        '--company' => $company->id,
        '--with-alerts' => true,
    ])
        ->expectsOutputToContain('Ordens geradas: 1')
        ->expectsOutputToContain('Alertas processados:')
        ->assertSuccessful();

    expect(MaintenanceOrder::query()->where('company_id', $company->id)->count())->toBe(1)
        ->and(Alert::query()->where('company_id', $company->id)->count())->toBeGreaterThanOrEqual(1);

    $this->actingAs($inactiveOwner)
        ->get(route('dashboard'))
        ->assertForbidden();

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertOk();
});

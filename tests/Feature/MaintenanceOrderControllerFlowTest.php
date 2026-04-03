<?php

use App\Enums\MaintenanceOrderStatus;
use App\Enums\MaintenancePeriodicity;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use App\Models\User;

it('covers the manual maintenance order flow from creation to reopen', function () {
    $company = Company::factory()->create();
    $owner = User::factory()->forCompany($company)->owner()->create();
    $admin = User::factory()->forCompany($company)->admin()->create();
    $technician = User::factory()->forCompany($company)->technician()->create();
    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->responsible($technician)
        ->create();
    $plan = MaintenancePlan::factory()
        ->forEquipment($equipment)
        ->responsible($technician)
        ->create([
            'periodicity' => MaintenancePeriodicity::MONTHLY,
            'checklist_template' => [
                ['item' => 'Limpar filtros', 'is_required' => true],
                ['item' => 'Medir vibracao', 'is_required' => true],
            ],
        ]);

    $indexResponse = $this->actingAs($owner)
        ->get(route('maintenance-orders.index'))
        ->assertOk();

    expect(data_get($indexResponse->viewData('page'), 'component'))->toBe('MaintenanceOrder/Index');

    $this->actingAs($owner)
        ->get(route('maintenance-orders.create'))
        ->assertOk();

    $this->actingAs($owner)
        ->post(route('maintenance-orders.store'), [
            'equipment_id' => $equipment->id,
            'maintenance_plan_id' => $plan->id,
            'assigned_user_id' => $technician->id,
            'status' => MaintenanceOrderStatus::PENDING->value,
            'scheduled_at' => now()->addDay()->toDateTimeString(),
            'observations' => 'Criada manualmente para janela especial',
        ])
        ->assertRedirect(route('maintenance-orders.index'));

    $order = MaintenanceOrder::query()->latest('id')->firstOrFail();

    expect($order->checklistItems)->toHaveCount(2)
        ->and($order->sla_response_deadline_at)->not->toBeNull()
        ->and($order->sla_resolution_deadline_at)->not->toBeNull();

    $showResponse = $this->actingAs($owner)
        ->get(route('maintenance-orders.show', $order))
        ->assertOk();

    expect(data_get($showResponse->viewData('page'), 'component'))->toBe('MaintenanceOrder/Show')
        ->and(data_get($showResponse->viewData('page'), 'props.order.checklist_items'))->toHaveCount(2);

    $this->actingAs($owner)
        ->get(route('maintenance-orders.edit', $order))
        ->assertOk();

    $this->actingAs($owner)
        ->put(route('maintenance-orders.update', $order), [
            'equipment_id' => $equipment->id,
            'maintenance_plan_id' => $plan->id,
            'assigned_user_id' => $technician->id,
            'status' => MaintenanceOrderStatus::PENDING->value,
            'scheduled_at' => now()->addDays(2)->toDateTimeString(),
            'observations' => 'Ajustada para nova data',
        ])
        ->assertRedirect(route('maintenance-orders.index'));

    expect($order->fresh()->observations)->toBe('Ajustada para nova data');

    $this->actingAs($technician)
        ->patch(route('maintenance-orders.update-status', $order), [
            'status' => MaintenanceOrderStatus::IN_PROGRESS->value,
            'observations' => 'Execucao iniciada',
        ])
        ->assertRedirect(route('maintenance-orders.show', $order));

    expect($order->fresh()->status)->toBe(MaintenanceOrderStatus::IN_PROGRESS)
        ->and($order->fresh()->started_at)->not->toBeNull();

    $checklistPayload = $order->fresh()->checklistItems->map(fn ($item) => [
        'id' => $item->id,
        'item' => $item->item,
        'is_required' => $item->is_required,
        'is_checked' => true,
        'notes' => 'Conferido em campo',
    ])->all();

    $this->actingAs($technician)
        ->patch(route('maintenance-orders.update-status', $order), [
            'status' => MaintenanceOrderStatus::COMPLETED->value,
            'observations' => 'Servico concluido',
            'checklist_items' => $checklistPayload,
        ])
        ->assertRedirect(route('maintenance-orders.show', $order));

    expect($order->fresh()->status)->toBe(MaintenanceOrderStatus::COMPLETED)
        ->and($order->fresh()->closed_by_user_id)->toBe($technician->id)
        ->and($order->fresh()->completed_at)->not->toBeNull();

    $this->actingAs($admin)
        ->patch(route('maintenance-orders.update-status', $order), [
            'status' => MaintenanceOrderStatus::REOPENED->value,
            'reopen_reason' => 'Necessario revisar leitura final',
        ])
        ->assertRedirect(route('maintenance-orders.show', $order));

    expect($order->fresh()->status)->toBe(MaintenanceOrderStatus::REOPENED)
        ->and($order->fresh()->reopened_at)->not->toBeNull();

    $this->actingAs($admin)
        ->delete(route('maintenance-orders.destroy', $order))
        ->assertRedirect(route('maintenance-orders.index'));

    $this->assertSoftDeleted($order);

    expect(AuditLog::query()->where('action', 'maintenance_order.created')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'maintenance_order.updated')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'maintenance_order.deleted')->count())->toBe(1);
});

it('reagendas ordens e bloqueia conflitos de agenda do tecnico', function () {
    $company = Company::factory()->create([
        'settings' => [
            'schedule' => ['conflict_buffer_minutes' => 15],
        ],
    ]);
    $owner = User::factory()->forCompany($company)->owner()->create();
    $technician = User::factory()->forCompany($company)->technician()->create();
    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->create();

    $order = MaintenanceOrder::factory()->create([
        'company_id' => $company->id,
        'equipment_id' => $equipment->id,
        'assigned_user_id' => $technician->id,
        'status' => MaintenanceOrderStatus::SCHEDULED,
        'scheduled_at' => now()->addDay()->setTime(8, 0),
        'estimated_duration_minutes' => 60,
    ]);

    $conflictingOrder = MaintenanceOrder::factory()->create([
        'company_id' => $company->id,
        'equipment_id' => $equipment->id,
        'assigned_user_id' => $technician->id,
        'status' => MaintenanceOrderStatus::PENDING,
        'scheduled_at' => now()->addDay()->setTime(9, 0),
        'estimated_duration_minutes' => 90,
    ]);

    $this->actingAs($owner)
        ->patch(route('maintenance-orders.reschedule', $order), [
            'assigned_user_id' => $technician->id,
            'scheduled_at' => now()->addDay()->setTime(12, 0)->toDateTimeString(),
            'estimated_duration_minutes' => 45,
            'reason' => 'Janela do tecnico alterada',
        ])
        ->assertRedirect(route('maintenance-orders.show', $order));

    expect($order->fresh()->scheduled_at?->format('H:i'))->toBe('12:00')
        ->and($order->fresh()->sla_response_deadline_at)->not->toBeNull()
        ->and($order->fresh()->status)->toBe(MaintenanceOrderStatus::SCHEDULED);

    $this->actingAs($owner)
        ->patch(route('maintenance-orders.reschedule', $order), [
            'assigned_user_id' => $technician->id,
            'scheduled_at' => $conflictingOrder->scheduled_at?->copy()->addMinutes(10)->toDateTimeString(),
            'estimated_duration_minutes' => 60,
            'reason' => 'Tentativa com conflito',
        ])
        ->assertSessionHasErrors(['scheduled_at']);
});

it('mantem o usuario no calendario ao reagendar por drag and drop', function () {
    $company = Company::factory()->create();
    $owner = User::factory()->forCompany($company)->owner()->create();
    $technician = User::factory()->forCompany($company)->technician()->create();
    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->create();

    $order = MaintenanceOrder::factory()->create([
        'company_id' => $company->id,
        'equipment_id' => $equipment->id,
        'assigned_user_id' => $technician->id,
        'status' => MaintenanceOrderStatus::SCHEDULED,
        'scheduled_at' => now()->startOfWeek()->addDay()->setTime(8, 0),
        'estimated_duration_minutes' => 60,
    ]);

    $this->actingAs($owner)
        ->patch(route('maintenance-orders.reschedule', [
            'maintenance_order' => $order,
            'return_to' => 'calendar',
            'offset' => 1,
            'mode' => 'week',
        ]), [
            'assigned_user_id' => $technician->id,
            'scheduled_at' => now()->startOfWeek()->addDay()->setTime(10, 30)->toDateTimeString(),
            'estimated_duration_minutes' => 60,
            'reason' => 'Reagendamento pela agenda semanal',
        ])
        ->assertRedirect(route('calendar.index', ['offset' => 1, 'mode' => 'week']));

    expect($order->fresh()->scheduled_at?->format('H:i'))->toBe('10:30');
});

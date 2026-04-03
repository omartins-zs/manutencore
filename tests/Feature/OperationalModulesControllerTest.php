<?php

use App\Enums\MaintenanceOrderStatus;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceOrder;
use App\Models\User;

it('shows calendar, reports and technician center with tenant scoped operational data', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();

    $owner = User::factory()->forCompany($company)->owner()->create();
    $technician = User::factory()->forCompany($company)->technician()->create();
    $otherOwner = User::factory()->forCompany($otherCompany)->owner()->create();

    $category = EquipmentCategory::factory()->forCompany($company)->create();
    $otherCategory = EquipmentCategory::factory()->forCompany($otherCompany)->create();

    $equipment = Equipment::factory()->forCompany($company)->forCategory($category)->create(['name' => 'Gerador 01']);
    $otherEquipment = Equipment::factory()->forCompany($otherCompany)->forCategory($otherCategory)->create(['name' => 'Equipamento externo']);

    $weekOrder = MaintenanceOrder::factory()
        ->state([
            'company_id' => $company->id,
            'equipment_id' => $equipment->id,
            'assigned_user_id' => $technician->id,
            'status' => MaintenanceOrderStatus::IN_PROGRESS,
            'scheduled_at' => now()->startOfWeek()->addDay()->setTime(9, 0),
            'due_at' => now()->startOfWeek()->addDay()->setTime(17, 0),
            'total_cost' => 250,
            'downtime_minutes' => 40,
        ])
        ->create(['order_number' => 'OS-WEEK-01', 'title' => 'Atendimento da semana']);

    $overdueOrder = MaintenanceOrder::factory()
        ->state([
            'company_id' => $company->id,
            'equipment_id' => $equipment->id,
            'assigned_user_id' => $technician->id,
            'status' => MaintenanceOrderStatus::OVERDUE,
            'scheduled_at' => now()->subDays(2),
            'due_at' => now()->subDay(),
            'total_cost' => 180,
            'downtime_minutes' => 20,
        ])
        ->create(['order_number' => 'OS-LATE-01', 'title' => 'Backlog critico']);

    $conflictOrder = MaintenanceOrder::factory()
        ->state([
            'company_id' => $company->id,
            'equipment_id' => $equipment->id,
            'assigned_user_id' => $technician->id,
            'status' => MaintenanceOrderStatus::SCHEDULED,
            'scheduled_at' => now()->startOfWeek()->addDay()->setTime(9, 30),
            'estimated_duration_minutes' => 60,
            'due_at' => now()->startOfWeek()->addDay()->setTime(12, 0),
            'total_cost' => 90,
        ])
        ->create(['order_number' => 'OS-CONFLICT-01', 'title' => 'Sobreposicao']);

    MaintenanceOrder::factory()
        ->state([
            'company_id' => $company->id,
            'equipment_id' => $equipment->id,
            'assigned_user_id' => $technician->id,
            'status' => MaintenanceOrderStatus::COMPLETED,
            'scheduled_at' => now()->subDays(6)->setTime(8, 0),
            'started_at' => now()->subDays(6)->setTime(8, 15),
            'completed_at' => now()->subDays(6)->setTime(10, 0),
            'actual_duration_minutes' => 105,
            'total_cost' => 320,
            'downtime_minutes' => 45,
        ])
        ->create(['order_number' => 'OS-DONE-01', 'title' => 'Preventiva concluida']);

    MaintenanceOrder::factory()
        ->state([
            'company_id' => $company->id,
            'equipment_id' => $equipment->id,
            'assigned_user_id' => $technician->id,
            'status' => MaintenanceOrderStatus::SCHEDULED,
            'scheduled_at' => now()->startOfWeek()->addDays(8),
            'due_at' => now()->startOfWeek()->addDays(8)->addHours(8),
        ])
        ->create(['order_number' => 'OS-NEXT-01', 'title' => 'Semana seguinte']);

    $nextMonthOrder = MaintenanceOrder::factory()
        ->state([
            'company_id' => $company->id,
            'equipment_id' => $equipment->id,
            'assigned_user_id' => $technician->id,
            'status' => MaintenanceOrderStatus::SCHEDULED,
            'scheduled_at' => now()->startOfMonth()->addMonth()->addDay()->setTime(11, 0),
            'due_at' => now()->startOfMonth()->addMonth()->addDay()->setTime(18, 0),
        ])
        ->create(['order_number' => 'OS-MONTH-01', 'title' => 'Proximo mes']);

    MaintenanceOrder::factory()
        ->state([
            'company_id' => $otherCompany->id,
            'equipment_id' => $otherEquipment->id,
            'assigned_user_id' => $otherOwner->id,
            'status' => MaintenanceOrderStatus::IN_PROGRESS,
            'scheduled_at' => now()->startOfWeek()->addDay()->setTime(10, 0),
        ])
        ->create(['order_number' => 'OS-OTHER-01']);

    $calendarResponse = $this->actingAs($owner)
        ->get(route('calendar.index'))
        ->assertOk();

    expect(data_get($calendarResponse->viewData('page'), 'component'))->toBe('Calendar/Index')
        ->and(collect(data_get($calendarResponse->viewData('page'), 'props.orders'))->pluck('order_number')->sort()->values()->all())
        ->toBe(['OS-CONFLICT-01', 'OS-LATE-01', 'OS-WEEK-01'])
        ->and(collect(data_get($calendarResponse->viewData('page'), 'props.conflicts'))->pluck('order_id')->all())
        ->toContain($weekOrder->id, $conflictOrder->id)
        ->and(collect(data_get($calendarResponse->viewData('page'), 'props.technicians'))->pluck('id')->all())
        ->toContain($owner->id, $technician->id)
        ->and(collect(data_get($calendarResponse->viewData('page'), 'props.technicians'))->pluck('id')->all())
        ->not->toContain($otherOwner->id);

    $monthCalendarResponse = $this->actingAs($owner)
        ->get(route('calendar.index', ['mode' => 'month', 'offset' => 1]))
        ->assertOk();

    expect(data_get($monthCalendarResponse->viewData('page'), 'props.range.mode'))->toBe('month')
        ->and(collect(data_get($monthCalendarResponse->viewData('page'), 'props.orders'))->pluck('order_number')->all())
        ->toContain($nextMonthOrder->order_number)
        ->and(collect(data_get($monthCalendarResponse->viewData('page'), 'props.orders'))->pluck('order_number')->all())
        ->not->toContain('OS-OTHER-01');

    $reportResponse = $this->actingAs($owner)
        ->get(route('reports.index', [
            'start_date' => now()->subDays(7)->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
        ]))
        ->assertOk();

    expect(data_get($reportResponse->viewData('page'), 'component'))->toBe('Report/Index')
        ->and(data_get($reportResponse->viewData('page'), 'props.summary.total_orders'))->toBe(4)
        ->and(data_get($reportResponse->viewData('page'), 'props.summary.completed_orders'))->toBe(1)
        ->and(data_get($reportResponse->viewData('page'), 'props.summary.overdue_orders'))->toBe(1)
        ->and((float) data_get($reportResponse->viewData('page'), 'props.summary.total_cost'))->toBe(840.0)
        ->and((float) data_get($reportResponse->viewData('page'), 'props.executive.overview.mttr_minutes'))->toBe(105.0)
        ->and(data_get($reportResponse->viewData('page'), 'props.executive.backlog.total'))->toBe(3)
        ->and(data_get($reportResponse->viewData('page'), 'props.executive.cost_by_equipment.0.label'))->toContain('Gerador 01');

    $exportResponse = $this->actingAs($owner)
        ->get(route('reports.export', [
            'start_date' => now()->subDays(7)->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
        ]))
        ->assertOk();

    expect($exportResponse->streamedContent())->toContain('OS-WEEK-01')
        ->and($exportResponse->streamedContent())->toContain('OS-CONFLICT-01')
        ->and($exportResponse->streamedContent())->toContain('OS-LATE-01')
        ->and($exportResponse->streamedContent())->toContain('OS-DONE-01')
        ->and($exportResponse->streamedContent())->not->toContain('OS-OTHER-01');

    $technicianResponse = $this->actingAs($technician)
        ->get(route('technician-center.index'))
        ->assertOk();

    expect(data_get($technicianResponse->viewData('page'), 'component'))->toBe('TechnicianPortal/Index')
        ->and(collect(data_get($technicianResponse->viewData('page'), 'props.orders'))->pluck('order_number')->sort()->values()->all())
        ->toBe(['OS-CONFLICT-01', 'OS-LATE-01', 'OS-MONTH-01', 'OS-NEXT-01', 'OS-WEEK-01'])
        ->and(data_get($technicianResponse->viewData('page'), 'props.stats.assigned'))->toBe(5)
        ->and(data_get($technicianResponse->viewData('page'), 'props.stats.in_progress'))->toBe(1)
        ->and(data_get($technicianResponse->viewData('page'), 'props.stats.overdue'))->toBe(1);
});

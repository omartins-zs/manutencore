<?php

use App\Enums\MaintenancePeriodicity;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenancePlan;
use App\Models\User;

it('lets managers manage maintenance plans and keeps next due dates populated', function () {
    $company = Company::factory()->create();
    $owner = User::factory()->forCompany($company)->owner()->create();
    $technician = User::factory()->forCompany($company)->technician()->create();
    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->create();

    $indexResponse = $this->actingAs($owner)
        ->get(route('maintenance-plans.index'))
        ->assertOk();

    expect(data_get($indexResponse->viewData('page'), 'component'))->toBe('MaintenancePlan/Index');

    $this->actingAs($owner)
        ->get(route('maintenance-plans.create'))
        ->assertOk();

    $startsAt = now()->startOfDay()->toDateString();

    $this->actingAs($owner)
        ->post(route('maintenance-plans.store'), [
            'equipment_id' => $equipment->id,
            'name' => 'Plano mensal gerador',
            'periodicity' => MaintenancePeriodicity::MONTHLY->value,
            'responsible_user_id' => $technician->id,
            'starts_at' => $startsAt,
            'is_active' => true,
            'checklist_template' => [
                ['item' => 'Validar pressao', 'is_required' => true],
                ['item' => 'Registrar leitura', 'is_required' => true],
            ],
        ])
        ->assertRedirect(route('maintenance-plans.index'));

    $plan = MaintenancePlan::query()->where('name', 'Plano mensal gerador')->firstOrFail();

    expect($plan->company_id)->toBe($company->id)
        ->and($plan->next_due_at)->not->toBeNull();

    $this->actingAs($owner)
        ->get(route('maintenance-plans.show', $plan))
        ->assertOk();

    $this->actingAs($owner)
        ->get(route('maintenance-plans.edit', $plan))
        ->assertOk();

    $this->actingAs($owner)
        ->put(route('maintenance-plans.update', $plan), [
            'equipment_id' => $equipment->id,
            'name' => 'Plano anual gerador',
            'periodicity' => MaintenancePeriodicity::ANNUAL->value,
            'responsible_user_id' => $technician->id,
            'starts_at' => now()->addDay()->toDateString(),
            'is_active' => true,
            'checklist_template' => [
                ['item' => 'Limpar compartimento', 'is_required' => true],
            ],
        ])
        ->assertRedirect(route('maintenance-plans.index'));

    expect($plan->fresh()->name)->toBe('Plano anual gerador')
        ->and($plan->fresh()->periodicity)->toBe(MaintenancePeriodicity::ANNUAL)
        ->and($plan->fresh()->next_due_at)->not->toBeNull();

    $this->actingAs($owner)
        ->delete(route('maintenance-plans.destroy', $plan))
        ->assertRedirect(route('maintenance-plans.index'));

    $this->assertSoftDeleted($plan);

    expect(AuditLog::query()->where('action', 'maintenance_plan.created')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'maintenance_plan.updated')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'maintenance_plan.deleted')->count())->toBe(1);
});

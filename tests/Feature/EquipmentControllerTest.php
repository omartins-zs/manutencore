<?php

use App\Enums\EquipmentStatus;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use App\Models\User;

it('lets managers browse and manage equipments with history and audit trail', function () {
    $company = Company::factory()->create();
    $owner = User::factory()->forCompany($company)->owner()->create();
    $technician = User::factory()->forCompany($company)->technician()->create();
    $category = EquipmentCategory::factory()->forCompany($company)->create([
        'name' => 'Climatizacao',
    ]);

    $existingEquipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory($category)
        ->responsible($technician)
        ->create([
            'name' => 'VRF Lobby',
            'code' => 'VRF-001',
        ]);
    $plan = MaintenancePlan::factory()->forEquipment($existingEquipment)->responsible($technician)->create();
    MaintenanceOrder::factory()->forPlan($plan)->pending()->create();

    $indexResponse = $this->actingAs($owner)
        ->get(route('equipments.index', ['search' => 'VRF-001']))
        ->assertOk();

    expect(data_get($indexResponse->viewData('page'), 'component'))->toBe('Equipment/Index')
        ->and(data_get($indexResponse->viewData('page'), 'props.equipments.data.0.name'))->toBe('VRF Lobby');

    $this->actingAs($owner)
        ->get(route('equipments.create'))
        ->assertOk();

    $showResponse = $this->actingAs($owner)
        ->get(route('equipments.show', $existingEquipment))
        ->assertOk();

    expect(data_get($showResponse->viewData('page'), 'component'))->toBe('Equipment/Show')
        ->and(data_get($showResponse->viewData('page'), 'props.equipment.maintenance_plans.0.id'))->toBe($plan->id);

    $this->actingAs($owner)
        ->get(route('equipments.edit', $existingEquipment))
        ->assertOk();

    $this->actingAs($owner)
        ->post(route('equipments.store'), [
            'name' => 'Gerador Diesel',
            'code' => 'GEN-900',
            'equipment_category_id' => $category->id,
            'location' => 'Patio tecnico',
            'status' => EquipmentStatus::ACTIVE->value,
            'acquisition_date' => now()->subYear()->toDateString(),
            'responsible_user_id' => $technician->id,
            'notes' => 'Ativo critico de contingencia',
            'total_usage_hours' => 420,
        ])
        ->assertRedirect(route('equipments.index'));

    $createdEquipment = Equipment::query()->where('code', 'GEN-900')->firstOrFail();

    expect($createdEquipment->company_id)->toBe($company->id);

    $this->actingAs($owner)
        ->put(route('equipments.update', $createdEquipment), [
            'name' => 'Gerador Diesel Principal',
            'code' => 'GEN-900',
            'equipment_category_id' => $category->id,
            'location' => 'Casa de maquinas',
            'status' => EquipmentStatus::STOPPED->value,
            'acquisition_date' => now()->subYear()->toDateString(),
            'responsible_user_id' => $technician->id,
            'notes' => 'Aguardando teste de carga',
            'total_usage_hours' => 540,
        ])
        ->assertRedirect(route('equipments.index'));

    expect($createdEquipment->fresh()->name)->toBe('Gerador Diesel Principal')
        ->and($createdEquipment->fresh()->status)->toBe(EquipmentStatus::STOPPED);

    $this->actingAs($owner)
        ->delete(route('equipments.destroy', $createdEquipment))
        ->assertRedirect(route('equipments.index'));

    $this->assertSoftDeleted($createdEquipment);

    expect(AuditLog::query()->where('action', 'equipment.created')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'equipment.updated')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'equipment.deleted')->count())->toBe(1);
});

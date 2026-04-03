<?php

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\EquipmentCategory;
use App\Models\User;

it('lets managers browse and manage equipment categories with audit logs', function () {
    $company = Company::factory()->create();
    $owner = User::factory()->forCompany($company)->owner()->create();

    $existingCategory = EquipmentCategory::factory()->forCompany($company)->create([
        'name' => 'Climatizacao',
    ]);

    $indexResponse = $this->actingAs($owner)
        ->get(route('equipment-categories.index', ['search' => 'Clima']))
        ->assertOk();

    expect(data_get($indexResponse->viewData('page'), 'component'))->toBe('EquipmentCategory/Index')
        ->and(data_get($indexResponse->viewData('page'), 'props.categories.data.0.name'))->toBe('Climatizacao');

    $this->actingAs($owner)
        ->get(route('equipment-categories.create'))
        ->assertOk();

    $this->actingAs($owner)
        ->get(route('equipment-categories.show', $existingCategory))
        ->assertOk();

    $this->actingAs($owner)
        ->get(route('equipment-categories.edit', $existingCategory))
        ->assertOk();

    $this->actingAs($owner)
        ->post(route('equipment-categories.store'), [
            'name' => 'Energia',
            'description' => 'Grupo gerador e no-breaks',
        ])
        ->assertRedirect(route('equipment-categories.index'));

    $createdCategory = EquipmentCategory::query()->where('name', 'Energia')->firstOrFail();

    expect($createdCategory->company_id)->toBe($company->id);

    $this->actingAs($owner)
        ->put(route('equipment-categories.update', $createdCategory), [
            'name' => 'Energia Critica',
            'description' => 'Grupo gerador principal',
        ])
        ->assertRedirect(route('equipment-categories.index'));

    expect($createdCategory->fresh()->name)->toBe('Energia Critica');

    $this->actingAs($owner)
        ->delete(route('equipment-categories.destroy', $createdCategory))
        ->assertRedirect(route('equipment-categories.index'));

    $this->assertSoftDeleted($createdCategory);

    expect(AuditLog::query()->where('action', 'equipment_category.created')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'equipment_category.updated')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'equipment_category.deleted')->count())->toBe(1);
});

it('forbids viewers from creating equipment categories', function () {
    $company = Company::factory()->create();
    $viewer = User::factory()->forCompany($company)->viewer()->create();

    $this->actingAs($viewer)
        ->post(route('equipment-categories.store'), [
            'name' => 'Nao permitido',
            'description' => 'Sem acesso',
        ])
        ->assertForbidden();
});

<?php

use App\Enums\ChecklistInputType;
use App\Enums\MaintenanceType;
use App\Models\ChecklistTemplate;
use App\Models\Company;
use App\Models\User;

it('lets managers manage checklist templates and sync template items', function () {
    $company = Company::factory()->create();
    $owner = User::factory()->forCompany($company)->owner()->create();

    $indexResponse = $this->actingAs($owner)
        ->get(route('checklist-templates.index'))
        ->assertOk();

    expect(data_get($indexResponse->viewData('page'), 'component'))->toBe('ChecklistTemplate/Index');

    $this->actingAs($owner)
        ->get(route('checklist-templates.create'))
        ->assertOk();

    $this->actingAs($owner)
        ->post(route('checklist-templates.store'), [
            'name' => 'Checklist climatizacao',
            'description' => 'Fluxo padrao para manutencao preventiva.',
            'maintenance_type' => MaintenanceType::PREVENTIVE->value,
            'is_active' => true,
            'items' => [
                [
                    'title' => 'Inspecionar filtros',
                    'description' => 'Conferir saturacao.',
                    'is_required' => true,
                    'input_type' => ChecklistInputType::CHECKBOX->value,
                ],
                [
                    'title' => 'Registrar leitura',
                    'description' => 'Anotar pressao e amperagem.',
                    'is_required' => true,
                    'input_type' => ChecklistInputType::TEXT->value,
                ],
            ],
        ])
        ->assertRedirect(route('checklist-templates.index'));

    $template = ChecklistTemplate::query()
        ->where('company_id', $company->id)
        ->where('name', 'Checklist climatizacao')
        ->firstOrFail();

    expect($template->items)->toHaveCount(2)
        ->and($template->items->pluck('title')->all())->toBe([
            'Inspecionar filtros',
            'Registrar leitura',
        ]);

    $this->actingAs($owner)
        ->get(route('checklist-templates.edit', $template))
        ->assertOk();

    $firstItem = $template->items()->orderBy('sort_order')->firstOrFail();

    $this->actingAs($owner)
        ->put(route('checklist-templates.update', $template), [
            'name' => 'Checklist climatizacao premium',
            'description' => 'Versao atualizada.',
            'maintenance_type' => MaintenanceType::INSPECTION->value,
            'is_active' => false,
            'items' => [
                [
                    'id' => $firstItem->id,
                    'title' => 'Inspecionar serpentina',
                    'description' => 'Verificar sujeira e corrosao.',
                    'is_required' => true,
                    'input_type' => ChecklistInputType::PHOTO_REQUIRED->value,
                ],
                [
                    'title' => 'Confirmar liberacao operacional',
                    'description' => null,
                    'is_required' => true,
                    'input_type' => ChecklistInputType::YES_NO->value,
                ],
            ],
        ])
        ->assertRedirect(route('checklist-templates.index'));

    $template->refresh();

    expect($template->name)->toBe('Checklist climatizacao premium')
        ->and($template->maintenance_type)->toBe(MaintenanceType::INSPECTION)
        ->and($template->is_active)->toBeFalse()
        ->and($template->items()->count())->toBe(2)
        ->and($template->items()->pluck('title')->all())->toBe([
            'Inspecionar serpentina',
            'Confirmar liberacao operacional',
        ]);

    $this->actingAs($owner)
        ->delete(route('checklist-templates.destroy', $template))
        ->assertRedirect(route('checklist-templates.index'));

    $this->assertSoftDeleted($template);
});

it('forbids viewers from creating checklist templates', function () {
    $company = Company::factory()->create();
    $viewer = User::factory()->forCompany($company)->viewer()->create();

    $this->actingAs($viewer)
        ->get(route('checklist-templates.create'))
        ->assertForbidden();
});

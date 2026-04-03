<?php

use App\Enums\MaintenanceOrderStatus;
use App\Enums\PartMovementType;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceOrder;
use App\Models\Part;
use App\Models\PartStockMovement;
use App\Models\User;

it('lets managers manage parts, record stock movements and register parts on maintenance orders', function () {
    $company = Company::factory()->create();
    $owner = User::factory()->forCompany($company)->owner()->create();
    $technician = User::factory()->forCompany($company)->technician()->create();
    $category = EquipmentCategory::factory()->forCompany($company)->create();
    $equipment = Equipment::factory()->forCompany($company)->forCategory($category)->create();
    $order = MaintenanceOrder::factory()
        ->state([
            'company_id' => $company->id,
            'equipment_id' => $equipment->id,
            'assigned_user_id' => $technician->id,
            'status' => MaintenanceOrderStatus::OPEN,
            'labor_cost' => 0,
            'external_service_cost' => 0,
            'parts_cost' => 0,
            'total_cost' => 0,
        ])
        ->create();

    $indexResponse = $this->actingAs($owner)
        ->get(route('parts.index', ['low_stock' => 1]))
        ->assertOk();

    expect(data_get($indexResponse->viewData('page'), 'component'))->toBe('Part/Index');

    $this->actingAs($owner)
        ->get(route('parts.create'))
        ->assertOk();

    $this->actingAs($owner)
        ->post(route('parts.store'), [
            'name' => 'Filtro secador',
            'sku' => 'FLT-SEC-01',
            'unit' => 'un',
            'current_stock' => 5,
            'minimum_stock' => 2,
            'average_cost' => 40,
            'location' => 'Almoxarifado A',
            'is_active' => true,
        ])
        ->assertRedirect(route('parts.index'));

    $part = Part::query()->where('sku', 'FLT-SEC-01')->firstOrFail();

    $this->actingAs($owner)
        ->get(route('parts.show', $part))
        ->assertOk();

    $this->actingAs($owner)
        ->get(route('parts.edit', $part))
        ->assertOk();

    $this->actingAs($owner)
        ->put(route('parts.update', $part), [
            'name' => 'Filtro secador premium',
            'sku' => 'FLT-SEC-01',
            'unit' => 'un',
            'current_stock' => 5,
            'minimum_stock' => 2,
            'average_cost' => 45,
            'location' => 'Almoxarifado tecnico',
            'is_active' => true,
        ])
        ->assertRedirect(route('parts.index'));

    expect($part->fresh()->name)->toBe('Filtro secador premium');

    $this->actingAs($owner)
        ->post(route('parts.movements.store', $part), [
            'movement_type' => PartMovementType::ENTRY->value,
            'quantity' => 3,
            'unit_cost' => 50,
            'reason' => 'Reposicao semanal',
        ])
        ->assertRedirect(route('parts.show', $part));

    expect((float) $part->fresh()->current_stock)->toBe(8.0)
        ->and(PartStockMovement::query()->where('part_id', $part->id)->count())->toBe(1);

    $this->actingAs($owner)
        ->post(route('maintenance-orders.parts.store', $order), [
            'part_id' => $part->id,
            'quantity' => 2,
            'unit_cost' => 55,
            'reason' => 'Troca em campo',
        ])
        ->assertRedirect(route('maintenance-orders.show', $order));

    $order->refresh();
    $part->refresh();

    expect((float) $part->current_stock)->toBe(6.0)
        ->and((float) $order->parts_cost)->toBe(110.0)
        ->and((float) $order->total_cost)->toBe(110.0)
        ->and($order->parts()->count())->toBe(1)
        ->and(PartStockMovement::query()->where('related_order_id', $order->id)->count())->toBe(1);

    $this->actingAs($owner)
        ->delete(route('parts.destroy', $part))
        ->assertRedirect(route('parts.index'));

    $this->assertSoftDeleted($part);
});

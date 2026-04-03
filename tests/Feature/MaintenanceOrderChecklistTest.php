<?php

use App\Enums\EquipmentStatus;
use App\Enums\MaintenanceOrderStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\MaintenanceOrder;
use App\Models\User;

it('requires all required checklist items before completing an order', function () {
    $company = Company::factory()->create();

    $owner = User::factory()->create([
        'company_id' => $company->id,
        'role' => UserRole::OWNER,
        'status' => UserStatus::ACTIVE,
    ]);

    $equipment = Equipment::create([
        'company_id' => $company->id,
        'name' => 'Compressor',
        'code' => 'COMP-01',
        'status' => EquipmentStatus::ACTIVE,
    ]);

    $order = MaintenanceOrder::create([
        'company_id' => $company->id,
        'equipment_id' => $equipment->id,
        'assigned_user_id' => $owner->id,
        'status' => MaintenanceOrderStatus::IN_PROGRESS,
        'scheduled_at' => now()->subHour(),
    ]);

    $item = $order->checklistItems()->create([
        'company_id' => $company->id,
        'item' => 'Verificar pressão',
        'is_required' => true,
        'is_checked' => false,
        'position' => 1,
    ]);

    $this->actingAs($owner)
        ->patch(route('maintenance-orders.update-status', $order), [
            'status' => MaintenanceOrderStatus::COMPLETED->value,
            'checklist_items' => [[
                'id' => $item->id,
                'item' => $item->item,
                'is_required' => true,
                'is_checked' => false,
            ]],
        ])
        ->assertSessionHasErrors(['checklist']);

    expect($order->refresh()->status)->toBe(MaintenanceOrderStatus::IN_PROGRESS);
});

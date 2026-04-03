<?php

use App\Enums\EquipmentStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\User;

it('shows only equipments from the authenticated company', function () {
    $companyA = Company::factory()->create();
    $companyB = Company::factory()->create();

    $userA = User::factory()->create([
        'company_id' => $companyA->id,
        'role' => UserRole::OWNER,
        'status' => UserStatus::ACTIVE,
    ]);

    Equipment::create([
        'company_id' => $companyA->id,
        'name' => 'Equipamento A',
        'code' => 'A-001',
        'status' => EquipmentStatus::ACTIVE,
    ]);

    Equipment::create([
        'company_id' => $companyB->id,
        'name' => 'Equipamento B',
        'code' => 'B-001',
        'status' => EquipmentStatus::ACTIVE,
    ]);

    $response = $this->actingAs($userA)
        ->get(route('equipments.index'))
        ->assertOk();

    $page = $response->viewData('page');

    expect(data_get($page, 'component'))->toBe('Equipment/Index')
        ->and(data_get($page, 'props.equipments.data'))->toHaveCount(1)
        ->and(data_get($page, 'props.equipments.data.0.name'))->toBe('Equipamento A')
        ->and(data_get($page, 'props.equipments.data.0.code'))->toBe('A-001');
});

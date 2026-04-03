<?php

use App\Enums\CorrectiveRequestStatus;
use App\Enums\ImpactLevel;
use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceType;
use App\Models\Company;
use App\Models\CorrectiveRequest;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceOrder;
use App\Models\User;

it('lets managers create, update and convert corrective requests into maintenance orders', function () {
    $company = Company::factory()->create();
    $owner = User::factory()->forCompany($company)->owner()->create();
    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->create([
            'name' => 'Chiller principal',
            'code' => 'CH-01',
        ]);

    $indexResponse = $this->actingAs($owner)
        ->get(route('corrective-requests.index'))
        ->assertOk();

    expect(data_get($indexResponse->viewData('page'), 'component'))->toBe('CorrectiveRequest/Index');

    $this->actingAs($owner)
        ->get(route('corrective-requests.create'))
        ->assertOk();

    $this->actingAs($owner)
        ->post(route('corrective-requests.store'), [
            'equipment_id' => $equipment->id,
            'requester_name' => 'Carlos Souza',
            'requester_phone' => '11999990000',
            'issue_description' => 'Equipamento sem gelar e com alarme de alta pressao.',
            'impact_level' => ImpactLevel::CRITICAL->value,
            'occurrence_at' => now()->subHour()->toDateTimeString(),
        ])
        ->assertRedirect(route('corrective-requests.index'));

    $correctiveRequest = CorrectiveRequest::query()->firstOrFail();

    expect($correctiveRequest->company_id)->toBe($company->id)
        ->and($correctiveRequest->status)->toBe(CorrectiveRequestStatus::NEW);

    $showResponse = $this->actingAs($owner)
        ->get(route('corrective-requests.show', $correctiveRequest))
        ->assertOk();

    expect(data_get($showResponse->viewData('page'), 'component'))->toBe('CorrectiveRequest/Show');

    $this->actingAs($owner)
        ->get(route('corrective-requests.edit', $correctiveRequest))
        ->assertOk();

    $this->actingAs($owner)
        ->put(route('corrective-requests.update', $correctiveRequest), [
            'equipment_id' => $equipment->id,
            'requester_name' => 'Carlos Souza',
            'requester_phone' => '11999990000',
            'issue_description' => 'Equipamento parado em horario comercial.',
            'impact_level' => ImpactLevel::HIGH->value,
            'status' => CorrectiveRequestStatus::TRIAGED->value,
            'occurrence_at' => now()->subHour()->toDateTimeString(),
        ])
        ->assertRedirect(route('corrective-requests.show', $correctiveRequest));

    expect($correctiveRequest->fresh()->status)->toBe(CorrectiveRequestStatus::TRIAGED);

    $this->actingAs($owner)
        ->post(route('corrective-requests.convert', $correctiveRequest))
        ->assertRedirect();

    $correctiveRequest->refresh();
    $order = MaintenanceOrder::query()->where('corrective_request_id', $correctiveRequest->id)->firstOrFail();

    expect($correctiveRequest->status)->toBe(CorrectiveRequestStatus::CONVERTED)
        ->and($correctiveRequest->maintenance_order_id)->toBe($order->id)
        ->and($order->maintenance_type)->toBe(MaintenanceType::CORRECTIVE)
        ->and($order->priority)->toBe(MaintenancePriority::HIGH)
        ->and($order->equipment_id)->toBe($equipment->id)
        ->and($order->sla_response_deadline_at)->not->toBeNull()
        ->and($order->sla_resolution_deadline_at)->not->toBeNull();
});

it('prevents viewers from opening corrective requests', function () {
    $company = Company::factory()->create();
    $viewer = User::factory()->forCompany($company)->viewer()->create();

    $this->actingAs($viewer)
        ->get(route('corrective-requests.create'))
        ->assertForbidden();
});

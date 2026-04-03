<?php

use App\Enums\MaintenanceOrderStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceOrder;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

it('lets managers manage users and company settings', function () {
    $company = Company::factory()->create();
    $owner = User::factory()->forCompany($company)->owner()->create([
        'name' => 'Owner principal',
        'status' => UserStatus::ACTIVE,
    ]);

    $indexResponse = $this->actingAs($owner)
        ->get(route('users.index'))
        ->assertOk();

    expect(data_get($indexResponse->viewData('page'), 'component'))->toBe('Users/Index');

    $this->actingAs($owner)
        ->get(route('users.create'))
        ->assertOk();

    $storeResponse = $this->actingAs($owner)
        ->post(route('users.store'), [
            'name' => 'Paula Operacoes',
            'email' => 'paula@example.com',
            'phone' => '11999998888',
            'role' => UserRole::ADMIN->value,
            'status' => UserStatus::ACTIVE->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

    $managedUser = User::query()->where('email', 'paula@example.com')->firstOrFail();

    $storeResponse->assertRedirect(route('users.show', $managedUser));

    expect($managedUser->company_id)->toBe($company->id)
        ->and($managedUser->role)->toBe(UserRole::ADMIN);

    $userCategory = EquipmentCategory::factory()->forCompany($company)->create();
    $userEquipment = Equipment::factory()->forCompany($company)->forCategory($userCategory)->create();

    MaintenanceOrder::factory()->create([
        'company_id' => $company->id,
        'equipment_id' => $userEquipment->id,
        'assigned_user_id' => $managedUser->id,
        'opened_by_user_id' => $owner->id,
        'status' => MaintenanceOrderStatus::COMPLETED,
    ]);

    $this->actingAs($owner)
        ->get(route('users.show', $managedUser))
        ->assertOk();

    $this->actingAs($owner)
        ->get(route('users.edit', $managedUser))
        ->assertOk();

    $this->actingAs($owner)
        ->put(route('users.update', $managedUser), [
            'name' => 'Paula Operacoes Senior',
            'email' => 'paula@example.com',
            'phone' => '11999998888',
            'role' => UserRole::TECHNICIAN->value,
            'status' => UserStatus::INACTIVE->value,
            'password' => '',
            'password_confirmation' => '',
        ])
        ->assertRedirect(route('users.show', $managedUser));

    expect($managedUser->fresh()->role)->toBe(UserRole::TECHNICIAN)
        ->and($managedUser->fresh()->status)->toBe(UserStatus::INACTIVE);

    $this->actingAs($owner)
        ->patch(route('users.activate', $managedUser))
        ->assertSessionHas('success');

    expect($managedUser->fresh()->status)->toBe(UserStatus::ACTIVE);

    Notification::fake();

    $this->actingAs($owner)
        ->post(route('users.send-reset-link', $managedUser))
        ->assertSessionHas('success');

    Notification::assertSentTo($managedUser, ResetPassword::class);

    $this->actingAs($owner)
        ->patch(route('users.deactivate', $managedUser))
        ->assertSessionHas('success');

    expect($managedUser->fresh()->status)->toBe(UserStatus::INACTIVE);

    $this->actingAs($owner)
        ->delete(route('users.destroy', $owner))
        ->assertSessionHas('error');

    expect($owner->fresh()->status)->toBe(UserStatus::ACTIVE);

    $this->actingAs($owner)
        ->get(route('settings.edit', $company))
        ->assertOk();

    $this->actingAs($owner)
        ->patch(route('settings.update', $company), [
            'name' => 'Atlas Operacoes',
            'slug' => 'atlas-operacoes',
            'phone' => '1133334444',
            'email' => 'contato@atlas.test',
            'segment' => 'Facilities',
            'address' => 'Rua das Maquinas, 100',
            'timezone' => 'America/Sao_Paulo',
            'is_active' => true,
            'settings' => [
                'alert_days_ahead' => 10,
                'warranty_alert_days' => 25,
                'critical_maintenance_gap_days' => 60,
                'require_checklist_completion' => false,
                'default_cost_hour' => 180,
                'brand_primary' => '#22C55E',
                'initial_technicians' => 6,
                'equipment_types' => ['air_conditioning', 'it'],
                'maintenance_policy' => [
                    'auto_generate_orders' => true,
                    'require_checklist_completion' => true,
                    'default_priority' => 'critical',
                ],
                'schedule' => [
                    'conflict_buffer_minutes' => 20,
                ],
                'sla' => [
                    'critical' => [
                        'response_hours' => 1,
                        'resolution_hours' => 4,
                    ],
                ],
            ],
        ])
        ->assertRedirect(route('settings.edit', $company));

    $company->refresh();

    expect($company->name)->toBe('Atlas Operacoes')
        ->and(data_get($company->settings, 'alert_days_ahead'))->toBe(10)
        ->and(data_get($company->settings, 'warranty_alert_days'))->toBe(25)
        ->and(data_get($company->settings, 'schedule.conflict_buffer_minutes'))->toBe(20)
        ->and(data_get($company->settings, 'maintenance_policy.default_priority'))->toBe('critical')
        ->and(data_get($company->settings, 'sla.critical.response_hours'))->toBe(1)
        ->and(data_get($company->settings, 'brand_primary'))->toBe('#22C55E')
        ->and(EquipmentCategory::query()->where('company_id', $company->id)->pluck('name')->sort()->values()->all())
        ->toContain('Ar-condicionado', 'TI');
});

it('forbids viewers from user management and company settings', function () {
    $company = Company::factory()->create();
    $viewer = User::factory()->forCompany($company)->viewer()->create();

    $this->actingAs($viewer)
        ->get(route('users.index'))
        ->assertForbidden();

    $this->actingAs($viewer)
        ->get(route('settings.edit', $company))
        ->assertForbidden();
});

<?php

use App\Models\User;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);

    expect(data_get($response->viewData('page'), 'props.segments'))->not->toBeEmpty()
        ->and(data_get($response->viewData('page'), 'props.timezones'))->not->toBeEmpty()
        ->and(data_get($response->viewData('page'), 'props.equipmentTypes'))->not->toBeEmpty();
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'company_name' => 'Empresa Teste',
        'company_email' => 'contato@empresa.test',
        'company_phone' => '(11) 99999-0000',
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('new users can complete rich onboarding during registration', function () {
    $response = $this->post('/register', [
        'company_name' => 'Atlas Facilities',
        'company_email' => 'operacao@atlas.test',
        'company_phone' => '(11) 98888-0000',
        'company_segment' => 'Facilities e manutenção predial',
        'company_timezone' => 'America/Sao_Paulo',
        'company_address' => 'Rua das Máquinas, 200',
        'initial_technicians' => 4,
        'equipment_types' => ['air_conditioning', 'fleet'],
        'maintenance_policy' => [
            'auto_generate_orders' => true,
            'require_checklist_completion' => true,
            'default_priority' => 'high',
        ],
        'name' => 'Marina Rocha',
        'email' => 'marina@atlas.test',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->where('email', 'marina@atlas.test')->firstOrFail();
    $company = $user->company()->firstOrFail();

    expect($company->segment)->toBe('Facilities e manutenção predial')
        ->and($company->timezone)->toBe('America/Sao_Paulo')
        ->and(data_get($company->settings, 'initial_technicians'))->toBe(4)
        ->and(data_get($company->settings, 'equipment_types'))->toBe(['air_conditioning', 'fleet'])
        ->and(data_get($company->settings, 'maintenance_policy.default_priority'))->toBe('high')
        ->and($company->equipmentCategories()->pluck('name')->sort()->values()->all())
        ->toBe(['Ar-condicionado', 'Frota']);
});

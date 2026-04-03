<?php

use App\Enums\AlertLevel;
use App\Enums\AlertType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Alert;
use App\Models\Company;
use App\Models\User;
use App\Notifications\MaintenanceAlertNotification;
use Illuminate\Support\Facades\DB;

it('sends test maintenance notification and persists database notification', function () {
    $company = Company::factory()->create();
    $user = User::factory()->create([
        'company_id' => $company->id,
        'email' => 'qa-notify@example.com',
        'role' => UserRole::OWNER,
        'status' => UserStatus::ACTIVE,
    ]);

    $this->artisan('maintenance:test-notification', [
        '--email' => $user->email,
    ])->assertSuccessful()
        ->expectsOutputToContain('Notification sent synchronously');

    $this->assertDatabaseHas('alerts', [
        'company_id' => $company->id,
        'title' => 'Teste de notificacao Manutencore',
        'type' => AlertType::SYSTEM->value,
        'level' => AlertLevel::INFO->value,
    ]);

    $notification = DB::table('notifications')
        ->where('notifiable_type', User::class)
        ->where('notifiable_id', $user->id)
        ->latest('created_at')
        ->first();

    expect($notification)->not->toBeNull()
        ->and($notification->type)->toBe(MaintenanceAlertNotification::class)
        ->and($notification->data)->toContain('Teste de notificacao Manutencore');
});

it('rejects invalid email in test notification command', function () {
    $this->artisan('maintenance:test-notification', [
        '--email' => 'invalid-email',
    ])->assertFailed()
        ->expectsOutputToContain('Invalid e-mail informed');
});

it('builds maintenance alert notification payload', function () {
    $company = Company::factory()->create();
    $user = User::factory()->create([
        'company_id' => $company->id,
        'role' => UserRole::OWNER,
        'status' => UserStatus::ACTIVE,
    ]);

    $alert = Alert::query()->create([
        'company_id' => $company->id,
        'type' => AlertType::SYSTEM,
        'level' => AlertLevel::INFO,
        'title' => 'Alerta de teste',
        'message' => 'Mensagem de teste',
    ]);

    $notification = new MaintenanceAlertNotification($alert);
    $mail = $notification->toMail($user);
    $arrayPayload = $notification->toArray($user);

    expect($notification->via($user))->toBe(['mail', 'database'])
        ->and($mail->subject)->toContain('[Manutencore] Alerta de teste')
        ->and($arrayPayload['alert_id'])->toBe($alert->id)
        ->and($arrayPayload['company_id'])->toBe($company->id)
        ->and($arrayPayload['title'])->toBe('Alerta de teste');
});

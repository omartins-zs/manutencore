<?php

namespace App\Console\Commands;

use App\Enums\AlertLevel;
use App\Enums\AlertType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Alert;
use App\Models\Company;
use App\Models\User;
use App\Notifications\MaintenanceAlertNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

#[Signature('maintenance:test-notification {--email=test@example.com : Recipient e-mail} {--queue : Dispatch notification to queue}')]
#[Description('Send a test maintenance notification (mail + database).')]
class TestMaintenanceNotificationCommand extends Command
{
    public function handle(): int
    {
        $email = (string) $this->option('email');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Invalid e-mail informed in --email option.');

            return self::FAILURE;
        }

        $company = Company::query()->first()
            ?? Company::query()->create([
                'name' => 'Manutencore Notification Test',
                'slug' => 'manutencore-notification-test',
                'email' => $email,
                'phone' => null,
                'segment' => 'Manutencao',
                'address' => null,
                'timezone' => 'America/Sao_Paulo',
                'is_active' => true,
            ]);

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'company_id' => $company->id,
                'name' => 'Notification Test User',
                'password' => Hash::make(Str::random(32)),
                'role' => UserRole::OWNER,
                'status' => UserStatus::ACTIVE,
                'email_verified_at' => now(),
            ],
        );

        if (! $user->company_id) {
            $user->company_id = $company->id;
            $user->save();
        }

        if ($user->status !== UserStatus::ACTIVE) {
            $user->status = UserStatus::ACTIVE;
            $user->save();
        }

        $alert = Alert::query()->create([
            'company_id' => $user->company_id,
            'type' => AlertType::SYSTEM,
            'level' => AlertLevel::INFO,
            'title' => 'Teste de notificacao Manutencore',
            'message' => 'Este e um disparo de teste para validar envio de e-mail e notificacao em banco.',
            'metadata' => [
                'origin' => 'manual_test_command',
                'generated_at' => now()->toISOString(),
            ],
            'sent_at' => now(),
        ]);

        $notification = new MaintenanceAlertNotification($alert);

        if ((bool) $this->option('queue')) {
            $user->notify($notification);
            $this->info('Notification queued. Start worker with: php artisan queue:work');
        } else {
            $user->notifyNow($notification);
            $this->info('Notification sent synchronously (notifyNow).');
        }

        $latestNotification = $user->notifications()->latest()->first();

        $this->line("User: {$user->email} (id: {$user->id})");
        $this->line("Alert id: {$alert->id}");
        $this->line('Mail log file: storage/logs/laravel.log');
        $this->line('Database notifications table: notifications');
        $this->line('Notifications total for user: '.$user->notifications()->count());
        $this->line('Latest notification id: '.($latestNotification ? $latestNotification->id : 'not available yet'));

        return self::SUCCESS;
    }
}

<?php

namespace App\Jobs;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Alert;
use App\Models\MaintenanceOrder;
use App\Models\User;
use App\Notifications\MaintenanceAlertNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendMaintenanceAlertJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $alertId,
    ) {}

    public function handle(): void
    {
        $alert = Alert::withoutGlobalScopes()->with('order.assignedUser')->find($this->alertId);

        if (! $alert) {
            return;
        }

        $companyRecipients = User::query()
            ->forCompany($alert->company_id)
            ->active()
            ->whereIn('role', [UserRole::OWNER->value, UserRole::ADMIN->value])
            ->get();

        $order = $alert->order;
        $assignedRecipient = $order instanceof MaintenanceOrder ? $order->assignedUser : null;

        if ($assignedRecipient instanceof User && $assignedRecipient->status === UserStatus::ACTIVE) {
            $companyRecipients->push($assignedRecipient);
        }

        $companyRecipients
            ->unique('id')
            ->each(fn (User $user) => $user->notify(new MaintenanceAlertNotification($alert)));
    }
}

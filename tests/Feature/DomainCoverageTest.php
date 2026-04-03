<?php

use App\Enums\AlertLevel;
use App\Enums\AlertType;
use App\Enums\AttachmentType;
use App\Enums\EquipmentStatus;
use App\Enums\MaintenancePeriodicity;
use App\Enums\PlanTier;
use App\Enums\UserRole;
use App\Models\Alert;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenanceChecklistItem;
use App\Models\MaintenanceHistory;
use App\Models\MaintenanceOrder;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Policies\AlertPolicy;
use App\Policies\Concerns\ChecksCompanyAccess;
use App\Policies\EquipmentCategoryPolicy;
use App\Policies\EquipmentPolicy;
use App\Policies\MaintenanceOrderPolicy;
use App\Policies\MaintenancePlanPolicy;
use App\Services\MaintenancePlanScheduleService;
use Carbon\CarbonImmutable;

it('covers enum helpers and schedule calculations', function () {
    $reference = CarbonImmutable::parse('2026-03-31 09:00:00');

    expect(EquipmentStatus::ACTIVE->label())->toBe('Ativo')
        ->and(EquipmentStatus::INACTIVE->label())->toBe('Inativo')
        ->and(EquipmentStatus::STOPPED->label())->toBe('Parado')
        ->and(UserRole::OWNER->label())->toBe('Proprietário')
        ->and(UserRole::ADMIN->label())->toBe('Administrador')
        ->and(UserRole::TECHNICIAN->label())->toBe("T\u{00E9}cnico")
        ->and(UserRole::VIEWER->label())->toBe('Visualizador')
        ->and(UserRole::OWNER->isManager())->toBeTrue()
        ->and(UserRole::ADMIN->isManager())->toBeTrue()
        ->and(UserRole::VIEWER->isManager())->toBeFalse()
        ->and(PlanTier::BASIC->equipmentLimit())->toBe(20)
        ->and(PlanTier::PROFESSIONAL->equipmentLimit())->toBe(200)
        ->and(PlanTier::ENTERPRISE->equipmentLimit())->toBeNull()
        ->and(PlanTier::BASIC->userLimit())->toBe(2)
        ->and(PlanTier::PROFESSIONAL->userLimit())->toBe(10)
        ->and(PlanTier::ENTERPRISE->userLimit())->toBeNull()
        ->and(MaintenancePeriodicity::WEEKLY->label())->toBe('Semanal')
        ->and(MaintenancePeriodicity::MONTHLY->label())->toBe('Mensal')
        ->and(MaintenancePeriodicity::QUARTERLY->label())->toBe('Trimestral')
        ->and(MaintenancePeriodicity::SEMIANNUAL->label())->toBe('Semestral')
        ->and(MaintenancePeriodicity::ANNUAL->label())->toBe('Anual')
        ->and(MaintenancePeriodicity::USAGE_HOURS->label())->toBe('Por horas de uso')
        ->and(MaintenancePeriodicity::WEEKLY->nextDate($reference)?->toDateString())->toBe('2026-04-07')
        ->and(MaintenancePeriodicity::MONTHLY->nextDate($reference)?->toDateString())->toBe('2026-05-01')
        ->and(MaintenancePeriodicity::QUARTERLY->nextDate($reference)?->toDateString())->toBe('2026-07-01')
        ->and(MaintenancePeriodicity::SEMIANNUAL->nextDate($reference)?->toDateString())->toBe('2026-10-01')
        ->and(MaintenancePeriodicity::ANNUAL->nextDate($reference)?->toDateString())->toBe('2027-03-31')
        ->and(MaintenancePeriodicity::USAGE_HOURS->nextDate($reference))->toBeNull();

    $scheduleService = app(MaintenancePlanScheduleService::class);
    $company = Company::factory()->create();
    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->create();

    $monthlyPlan = MaintenancePlan::factory()->forEquipment($equipment)->create([
        'periodicity' => MaintenancePeriodicity::MONTHLY,
        'next_due_at' => $reference,
    ]);
    $usageHoursPlan = MaintenancePlan::factory()->forEquipment($equipment)->create([
        'periodicity' => MaintenancePeriodicity::USAGE_HOURS,
        'next_due_at' => null,
    ]);

    expect($scheduleService->nextDueAtForPlan($monthlyPlan, $reference)?->toDateString())->toBe('2026-05-01')
        ->and($scheduleService->nextDueAtForPlan($usageHoursPlan, $reference))->toBeNull();
});

it('covers model relations, helpers and policy decisions', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();

    $owner = User::factory()->forCompany($company)->owner()->create();
    $admin = User::factory()->forCompany($company)->admin()->create();
    $technician = User::factory()->forCompany($company)->technician()->create();
    $viewer = User::factory()->forCompany($company)->viewer()->create();
    $outsider = User::factory()->forCompany($otherCompany)->owner()->create();

    $category = EquipmentCategory::factory()->forCompany($company)->create();
    $equipment = Equipment::factory()->forCompany($company)->forCategory($category)->responsible($technician)->create();
    $plan = MaintenancePlan::factory()->forEquipment($equipment)->responsible($technician)->create();
    $order = MaintenanceOrder::factory()->forPlan($plan)->assignedTo($technician)->pending()->create();
    $checklistItem = MaintenanceChecklistItem::factory()->forOrder($order)->create(['is_checked' => false]);
    $attachment = MaintenanceAttachment::factory()->forOrder($order, $admin)->create([
        'type' => AttachmentType::DOCUMENT,
    ]);
    $history = MaintenanceHistory::factory()->forOrder($order, $admin)->create();
    $alert = Alert::factory()->forOrder($order)->create([
        'type' => AlertType::UPCOMING_MAINTENANCE,
        'level' => AlertLevel::WARNING,
    ]);
    $auditLog = AuditLog::factory()->forAuditable($equipment, $admin)->create();

    expect($company->users()->count())->toBe(4)
        ->and($company->equipmentCategories()->count())->toBe(1)
        ->and($company->equipments()->count())->toBe(1)
        ->and($company->maintenancePlans()->count())->toBe(1)
        ->and($company->maintenanceOrders()->count())->toBe(1)
        ->and($equipment->company()->first()?->is($company))->toBeTrue()
        ->and($equipment->category()->first()?->is($category))->toBeTrue()
        ->and($equipment->responsible()->first()?->is($technician))->toBeTrue()
        ->and($equipment->maintenancePlans()->count())->toBe(1)
        ->and($equipment->maintenanceOrders()->count())->toBe(1)
        ->and($equipment->maintenanceAttachments()->count())->toBe(1)
        ->and($equipment->histories()->count())->toBe(1)
        ->and($equipment->alerts()->count())->toBe(1)
        ->and($plan->company()->first()?->is($company))->toBeTrue()
        ->and($plan->equipment()->first()?->is($equipment))->toBeTrue()
        ->and($plan->responsible()->first()?->is($technician))->toBeTrue()
        ->and($plan->orders()->count())->toBe(1)
        ->and($order->company()->first()?->is($company))->toBeTrue()
        ->and($order->equipment()->first()?->is($equipment))->toBeTrue()
        ->and($order->plan()->first()?->is($plan))->toBeTrue()
        ->and($order->assignedUser()->first()?->is($technician))->toBeTrue()
        ->and($order->checklistItems()->count())->toBe(1)
        ->and($order->attachments()->count())->toBe(1)
        ->and($order->histories()->count())->toBe(1)
        ->and($order->alerts()->count())->toBe(1)
        ->and($order->hasPendingRequiredChecklistItems())->toBeTrue()
        ->and($attachment->order()->first()?->is($order))->toBeTrue()
        ->and($attachment->equipment()->first()?->is($equipment))->toBeTrue()
        ->and($attachment->uploadedBy()->first()?->is($admin))->toBeTrue()
        ->and($history->order()->first()?->is($order))->toBeTrue()
        ->and($history->equipment()->first()?->is($equipment))->toBeTrue()
        ->and($history->user()->first()?->is($admin))->toBeTrue()
        ->and($alert->order()->first()?->is($order))->toBeTrue()
        ->and($alert->equipment()->first()?->is($equipment))->toBeTrue()
        ->and($auditLog->user()->first()?->is($admin))->toBeTrue()
        ->and($auditLog->auditable()->first()?->is($equipment))->toBeTrue()
        ->and($owner->canManageCompany())->toBeTrue()
        ->and($viewer->canManageCompany())->toBeFalse()
        ->and($technician->isTechnician())->toBeTrue()
        ->and($admin->isTechnician())->toBeFalse();

    $checklistItem->update(['is_checked' => true]);

    expect($order->fresh()->hasPendingRequiredChecklistItems())->toBeFalse();

    $checksAccess = new class
    {
        use ChecksCompanyAccess;

        public function sameCompanyFor(User $user, object $model): bool
        {
            return $this->sameCompany($user, $model);
        }

        public function canManageFor(User $user): bool
        {
            return $this->canManage($user);
        }

        public function canUpdateOperationalDataFor(User $user): bool
        {
            return $this->canUpdateOperationalData($user);
        }
    };

    expect($checksAccess->sameCompanyFor($owner, $equipment))->toBeTrue()
        ->and($checksAccess->sameCompanyFor($outsider, $equipment))->toBeFalse()
        ->and($checksAccess->canManageFor($owner))->toBeTrue()
        ->and($checksAccess->canManageFor($viewer))->toBeFalse()
        ->and($checksAccess->canUpdateOperationalDataFor($technician))->toBeTrue()
        ->and($checksAccess->canUpdateOperationalDataFor($viewer))->toBeFalse();

    $equipmentPolicy = new EquipmentPolicy;
    $categoryPolicy = new EquipmentCategoryPolicy;
    $planPolicy = new MaintenancePlanPolicy;
    $orderPolicy = new MaintenanceOrderPolicy;
    $alertPolicy = new AlertPolicy;

    expect($equipmentPolicy->viewAny($viewer))->toBeTrue()
        ->and($equipmentPolicy->view($viewer, $equipment))->toBeTrue()
        ->and($equipmentPolicy->create($viewer))->toBeFalse()
        ->and($equipmentPolicy->update($owner, $equipment))->toBeTrue()
        ->and($equipmentPolicy->delete($owner, $equipment))->toBeTrue()
        ->and($equipmentPolicy->restore($owner, $equipment))->toBeTrue()
        ->and($equipmentPolicy->forceDelete($owner, $equipment))->toBeFalse()
        ->and($categoryPolicy->create($owner))->toBeTrue()
        ->and($categoryPolicy->update($viewer, $category))->toBeFalse()
        ->and($categoryPolicy->delete($owner, $category))->toBeTrue()
        ->and($categoryPolicy->restore($owner, $category))->toBeTrue()
        ->and($categoryPolicy->forceDelete($owner, $category))->toBeFalse()
        ->and($planPolicy->create($owner))->toBeTrue()
        ->and($planPolicy->update($viewer, $plan))->toBeFalse()
        ->and($planPolicy->delete($owner, $plan))->toBeTrue()
        ->and($planPolicy->restore($owner, $plan))->toBeTrue()
        ->and($planPolicy->forceDelete($owner, $plan))->toBeFalse()
        ->and($orderPolicy->create($owner))->toBeTrue()
        ->and($orderPolicy->update($technician, $order))->toBeTrue()
        ->and($orderPolicy->update($viewer, $order))->toBeFalse()
        ->and($orderPolicy->delete($owner, $order))->toBeTrue()
        ->and($orderPolicy->restore($owner, $order))->toBeTrue()
        ->and($orderPolicy->forceDelete($owner, $order))->toBeFalse()
        ->and($orderPolicy->complete($technician, $order))->toBeTrue()
        ->and($orderPolicy->reopen($owner, $order))->toBeTrue()
        ->and($orderPolicy->reopen($technician, $order))->toBeFalse()
        ->and($alertPolicy->viewAny($viewer))->toBeTrue()
        ->and($alertPolicy->view($viewer, $alert))->toBeTrue()
        ->and($alertPolicy->create($owner))->toBeTrue()
        ->and($alertPolicy->update($viewer, $alert))->toBeTrue()
        ->and($alertPolicy->delete($owner, $alert))->toBeFalse()
        ->and($alertPolicy->restore($owner, $alert))->toBeFalse()
        ->and($alertPolicy->forceDelete($owner, $alert))->toBeFalse();
});

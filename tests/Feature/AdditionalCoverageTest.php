<?php

use App\Actions\Inventory\AdjustPartStockAction;
use App\Actions\Maintenance\ConvertCorrectiveRequestToOrderAction;
use App\Enums\ChecklistInputType;
use App\Enums\CorrectiveRequestStatus;
use App\Enums\ImpactLevel;
use App\Enums\MaintenancePeriodicity;
use App\Enums\MaintenancePriority;
use App\Enums\PartMovementType;
use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateItem;
use App\Models\Company;
use App\Models\CorrectiveRequest;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenanceChecklistItem;
use App\Models\MaintenanceOrder;
use App\Models\MaintenanceOrderPart;
use App\Models\MaintenancePlan;
use App\Models\Part;
use App\Models\PartStockMovement;
use App\Models\User;
use App\Policies\ChecklistTemplatePolicy;
use App\Policies\CompanyPolicy;
use App\Policies\CorrectiveRequestPolicy;
use App\Policies\UserPolicy;
use App\Services\MaintenancePlanScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

it('covers auxiliary model relations, policies and helper methods across the domain', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();

    $owner = User::factory()->forCompany($company)->owner()->create();
    $admin = User::factory()->forCompany($company)->admin()->create();
    $technician = User::factory()->forCompany($company)->technician()->create();
    $viewer = User::factory()->forCompany($company)->viewer()->create();
    $outsider = User::factory()->forCompany($otherCompany)->owner()->create();

    $category = EquipmentCategory::factory()->forCompany($company)->create();
    $equipment = Equipment::factory()->forCompany($company)->forCategory($category)->responsible($technician)->create();

    $template = ChecklistTemplate::factory()->create([
        'company_id' => $company->id,
    ]);
    $templateItem = ChecklistTemplateItem::factory()->create([
        'checklist_template_id' => $template->id,
        'input_type' => ChecklistInputType::YES_NO,
    ]);

    $plan = MaintenancePlan::factory()->forEquipment($equipment)->responsible($technician)->create([
        'checklist_template_id' => $template->id,
    ]);

    $order = MaintenanceOrder::factory()->forPlan($plan)->assignedTo($technician)->create([
        'opened_by_user_id' => $owner->id,
        'closed_by_user_id' => $admin->id,
    ]);

    $part = Part::factory()->create([
        'company_id' => $company->id,
        'current_stock' => 1,
        'minimum_stock' => 2,
    ]);

    $orderPart = MaintenanceOrderPart::factory()->create([
        'maintenance_order_id' => $order->id,
        'part_id' => $part->id,
    ]);

    $movement = PartStockMovement::factory()->create([
        'company_id' => $company->id,
        'part_id' => $part->id,
        'related_order_id' => $order->id,
        'performed_by_user_id' => $admin->id,
    ]);

    $correctiveRequest = CorrectiveRequest::factory()->create([
        'company_id' => $company->id,
        'equipment_id' => $equipment->id,
        'maintenance_order_id' => $order->id,
        'created_by_user_id' => $owner->id,
    ]);

    $checklistResponse = MaintenanceChecklistItem::factory()->forOrder($order)->checked($technician)->create([
        'checklist_template_item_id' => $templateItem->id,
        'input_type' => ChecklistInputType::YES_NO,
    ]);

    $attachment = MaintenanceAttachment::factory()->forOrder($order, $admin)->create([
        'maintenance_plan_id' => $plan->id,
    ]);

    expect($company->checklistTemplates()->count())->toBe(1)
        ->and($company->parts()->count())->toBe(1)
        ->and($company->correctiveRequests()->count())->toBe(1)
        ->and($owner->company()->first()?->is($company))->toBeTrue()
        ->and($technician->assignedOrders()->count())->toBe(1)
        ->and($technician->plannedOrders()->count())->toBe(1)
        ->and($owner->openedOrders()->count())->toBe(1)
        ->and($admin->partsMovements()->count())->toBe(1)
        ->and($owner->correctiveRequests()->count())->toBe(1)
        ->and($category->company()->first()?->is($company))->toBeTrue()
        ->and($category->equipments()->count())->toBe(1)
        ->and($template->company()->first()?->is($company))->toBeTrue()
        ->and($template->items()->count())->toBe(1)
        ->and($template->maintenancePlans()->count())->toBe(1)
        ->and($templateItem->template()->first()?->is($template))->toBeTrue()
        ->and($templateItem->orderResponses()->count())->toBe(1)
        ->and($checklistResponse->checkedBy()->first()?->is($technician))->toBeTrue()
        ->and($checklistResponse->templateItem()->first()?->is($templateItem))->toBeTrue()
        ->and($attachment->plan()->first()?->is($plan))->toBeTrue()
        ->and($order->openedByUser()->first()?->is($owner))->toBeTrue()
        ->and($order->closedByUser()->first()?->is($admin))->toBeTrue()
        ->and($orderPart->order()->first()?->is($order))->toBeTrue()
        ->and($orderPart->part()->first()?->is($part))->toBeTrue()
        ->and($part->orderParts()->count())->toBe(1)
        ->and($part->isLowStock())->toBeTrue()
        ->and($movement->company()->first()?->is($company))->toBeTrue()
        ->and($movement->part()->first()?->is($part))->toBeTrue()
        ->and($movement->order()->first()?->is($order))->toBeTrue()
        ->and($movement->performedBy()->first()?->is($admin))->toBeTrue();

    $companyPolicy = new CompanyPolicy;
    $userPolicy = new UserPolicy;
    $templatePolicy = new ChecklistTemplatePolicy;
    $correctivePolicy = new CorrectiveRequestPolicy;

    expect($companyPolicy->view($owner, $company))->toBeTrue()
        ->and($companyPolicy->view($outsider, $company))->toBeFalse()
        ->and($companyPolicy->update($owner, $company))->toBeTrue()
        ->and($companyPolicy->update($viewer, $company))->toBeFalse()
        ->and($userPolicy->viewAny($owner))->toBeTrue()
        ->and($userPolicy->viewAny($viewer))->toBeFalse()
        ->and($userPolicy->view($owner, $technician))->toBeTrue()
        ->and($userPolicy->view($outsider, $technician))->toBeFalse()
        ->and($userPolicy->create($owner))->toBeTrue()
        ->and($userPolicy->delete($viewer, $technician))->toBeFalse()
        ->and($templatePolicy->viewAny($viewer))->toBeTrue()
        ->and($templatePolicy->view($outsider, $template))->toBeFalse()
        ->and($templatePolicy->delete($viewer, $template))->toBeFalse()
        ->and($correctivePolicy->viewAny($viewer))->toBeTrue()
        ->and($correctivePolicy->view($outsider, $correctiveRequest))->toBeFalse()
        ->and($correctivePolicy->delete($owner, $correctiveRequest))->toBeTrue()
        ->and($correctivePolicy->convert($viewer, $correctiveRequest))->toBeFalse();
});

it('covers stock validation guards, schedule helper branches and remaining corrective priority mappings', function () {
    $company = Company::factory()->create();
    $owner = User::factory()->forCompany($company)->owner()->create();
    $equipment = Equipment::factory()
        ->forCompany($company)
        ->forCategory(EquipmentCategory::factory()->forCompany($company)->create())
        ->create();

    $scheduleService = app(MaintenancePlanScheduleService::class);
    $reflection = new ReflectionMethod($scheduleService, 'toImmutable');
    $reflection->setAccessible(true);

    $immutable = CarbonImmutable::parse('2026-04-02 10:00:00');
    $dateTime = new DateTimeImmutable('2026-04-02 11:00:00');

    expect($reflection->invoke($scheduleService, $immutable))->toBe($immutable)
        ->and($reflection->invoke($scheduleService, $dateTime))->toBeInstanceOf(CarbonImmutable::class)
        ->and($reflection->invoke($scheduleService, '2026-04-02 12:00:00'))->toBeInstanceOf(CarbonImmutable::class)
        ->and($reflection->invoke($scheduleService, ''))->toBeNull()
        ->and($reflection->invoke($scheduleService, null))->toBeNull();

    $floatingPlan = MaintenancePlan::factory()->forEquipment($equipment)->create([
        'periodicity' => MaintenancePeriodicity::MONTHLY,
        'last_run_at' => null,
        'next_due_at' => null,
        'starts_at' => null,
    ]);

    expect($scheduleService->nextDueAtForPlan($floatingPlan))->toBeInstanceOf(CarbonImmutable::class);

    $stockAction = app(AdjustPartStockAction::class);
    $part = Part::factory()->create([
        'company_id' => $company->id,
        'current_stock' => 1,
        'minimum_stock' => 0,
    ]);

    expect(fn () => $stockAction->handle($part, PartMovementType::EXIT, 0, null, null, $owner))
        ->toThrow(ValidationException::class);

    expect(fn () => $stockAction->handle($part, PartMovementType::EXIT, 3, null, null, $owner))
        ->toThrow(ValidationException::class);

    expect((float) $part->fresh()->current_stock)->toBe(1.0);

    $convertAction = app(ConvertCorrectiveRequestToOrderAction::class);

    $criticalRequest = CorrectiveRequest::factory()->create([
        'company_id' => $company->id,
        'equipment_id' => $equipment->id,
        'created_by_user_id' => $owner->id,
        'impact_level' => ImpactLevel::CRITICAL,
        'status' => CorrectiveRequestStatus::NEW,
    ]);
    $lowRequest = CorrectiveRequest::factory()->create([
        'company_id' => $company->id,
        'equipment_id' => $equipment->id,
        'created_by_user_id' => $owner->id,
        'impact_level' => ImpactLevel::LOW,
        'status' => CorrectiveRequestStatus::NEW,
    ]);

    $criticalOrder = $convertAction->handle($criticalRequest, $owner);
    $lowOrder = $convertAction->handle($lowRequest, $owner);

    expect($criticalOrder->priority)->toBe(MaintenancePriority::CRITICAL)
        ->and($lowOrder->priority)->toBe(MaintenancePriority::LOW);
});

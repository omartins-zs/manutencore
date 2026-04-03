<?php

namespace App\Services;

use App\Enums\MaintenancePeriodicity;
use App\Models\MaintenancePlan;
use Carbon\CarbonImmutable;
use DateTimeInterface;

class MaintenancePlanScheduleService
{
    public function nextDueAtForPlan(
        MaintenancePlan $plan,
        ?CarbonImmutable $baseDate = null,
    ): ?CarbonImmutable {
        $reference = $baseDate
            ?? $this->toImmutable($plan->last_run_at)
            ?? $this->toImmutable($plan->next_due_at)
            ?? $this->toImmutable($plan->starts_at)
            ?? now()->toImmutable();

        if ($plan->periodicity === MaintenancePeriodicity::USAGE_HOURS) {
            return null;
        }

        return $plan->periodicity->nextDate($reference);
    }

    private function toImmutable(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof CarbonImmutable) {
            return $value;
        }

        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value);
        }

        if (is_string($value) && $value !== '') {
            return CarbonImmutable::parse($value);
        }

        return null;
    }
}

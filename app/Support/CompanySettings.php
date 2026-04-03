<?php

namespace App\Support;

use App\Enums\CriticalityLevel;
use App\Enums\MaintenancePriority;
use App\Models\Company;

final class CompanySettings
{
    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'alert_days_ahead' => 7,
            'warranty_alert_days' => 30,
            'critical_maintenance_gap_days' => 45,
            'require_checklist_completion' => true,
            'default_cost_hour' => 120,
            'brand_primary' => '#0EA5E9',
            'initial_technicians' => 1,
            'equipment_types' => [],
            'maintenance_policy' => [
                'auto_generate_orders' => true,
                'require_checklist_completion' => true,
                'default_priority' => MaintenancePriority::MEDIUM->value,
            ],
            'schedule' => [
                'conflict_buffer_minutes' => 0,
            ],
            'sla' => [
                'low' => ['response_hours' => 72, 'resolution_hours' => 120],
                'medium' => ['response_hours' => 24, 'resolution_hours' => 48],
                'high' => ['response_hours' => 8, 'resolution_hours' => 24],
                'critical' => ['response_hours' => 2, 'resolution_hours' => 8],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function for(?Company $company): array
    {
        /** @var array<string, mixed> $settings */
        $settings = $company instanceof Company ? ($company->settings ?? []) : [];

        return self::mergeRecursive(self::defaults(), $settings);
    }

    public static function alertDaysAhead(?Company $company): int
    {
        return (int) data_get(self::for($company), 'alert_days_ahead', 7);
    }

    public static function warrantyAlertDays(?Company $company): int
    {
        return (int) data_get(self::for($company), 'warranty_alert_days', 30);
    }

    public static function criticalMaintenanceGapDays(?Company $company): int
    {
        return (int) data_get(self::for($company), 'critical_maintenance_gap_days', 45);
    }

    public static function scheduleConflictBufferMinutes(?Company $company): int
    {
        return (int) data_get(self::for($company), 'schedule.conflict_buffer_minutes', 0);
    }

    public static function requireChecklistCompletion(?Company $company): bool
    {
        return (bool) data_get(self::for($company), 'maintenance_policy.require_checklist_completion', true);
    }

    public static function defaultPriority(?Company $company): string
    {
        return (string) data_get(self::for($company), 'maintenance_policy.default_priority', MaintenancePriority::MEDIUM->value);
    }

    public static function responseHours(?Company $company, MaintenancePriority $priority, ?CriticalityLevel $criticality = null): int
    {
        $priorityHours = (int) data_get(self::for($company), "sla.{$priority->value}.response_hours", $priority->responseHours());
        $criticalityHours = $criticality instanceof CriticalityLevel
            ? (int) data_get(self::for($company), "sla.{$criticality->value}.response_hours", $priorityHours)
            : $priorityHours;

        return min($priorityHours, $criticalityHours);
    }

    public static function resolutionHours(?Company $company, MaintenancePriority $priority, ?CriticalityLevel $criticality = null): int
    {
        $defaultResolution = match ($priority) {
            MaintenancePriority::CRITICAL => 8,
            MaintenancePriority::HIGH => 24,
            MaintenancePriority::MEDIUM => 48,
            MaintenancePriority::LOW => 120,
        };

        $priorityHours = (int) data_get(self::for($company), "sla.{$priority->value}.resolution_hours", $defaultResolution);
        $criticalityHours = $criticality instanceof CriticalityLevel
            ? (int) data_get(self::for($company), "sla.{$criticality->value}.resolution_hours", $priorityHours)
            : $priorityHours;

        return min($priorityHours, $criticalityHours);
    }

    /**
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private static function mergeRecursive(array $defaults, array $settings): array
    {
        foreach ($settings as $key => $value) {
            if (is_array($value) && isset($defaults[$key]) && is_array($defaults[$key])) {
                $defaults[$key] = self::mergeRecursive($defaults[$key], $value);

                continue;
            }

            $defaults[$key] = $value;
        }

        return $defaults;
    }
}

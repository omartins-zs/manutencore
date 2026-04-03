<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

enum MaintenancePeriodicity: string
{
    case DAILY = 'daily';
    case WEEKLY = 'weekly';
    case BIWEEKLY = 'biweekly';
    case MONTHLY = 'monthly';
    case BIMONTHLY = 'bimonthly';
    case QUARTERLY = 'quarterly';
    case SEMIANNUAL = 'semiannual';
    case ANNUAL = 'annual';
    case USAGE_HOURS = 'usage_hours';

    public function label(): string
    {
        return match ($this) {
            self::DAILY => 'Diária',
            self::WEEKLY => 'Semanal',
            self::BIWEEKLY => 'Quinzenal',
            self::MONTHLY => 'Mensal',
            self::BIMONTHLY => 'Bimestral',
            self::QUARTERLY => 'Trimestral',
            self::SEMIANNUAL => 'Semestral',
            self::ANNUAL => 'Anual',
            self::USAGE_HOURS => 'Por horas de uso',
        };
    }

    public function nextDate(CarbonImmutable $from): ?CarbonImmutable
    {
        return match ($this) {
            self::DAILY => $from->addDay(),
            self::WEEKLY => $from->addWeek(),
            self::BIWEEKLY => $from->addWeeks(2),
            self::MONTHLY => $from->addMonth(),
            self::BIMONTHLY => $from->addMonths(2),
            self::QUARTERLY => $from->addMonths(3),
            self::SEMIANNUAL => $from->addMonths(6),
            self::ANNUAL => $from->addYear(),
            self::USAGE_HOURS => null,
        };
    }
}

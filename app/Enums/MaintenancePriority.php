<?php

namespace App\Enums;

enum MaintenancePriority: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';
    case CRITICAL = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Baixa',
            self::MEDIUM => 'Média',
            self::HIGH => 'Alta',
            self::CRITICAL => 'Crítica',
        };
    }

    public function responseHours(): int
    {
        return match ($this) {
            self::CRITICAL => 2,
            self::HIGH => 8,
            self::MEDIUM => 24,
            self::LOW => 72,
        };
    }
}

<?php

namespace App\Enums;

enum PlanTier: string
{
    case BASIC = 'basic';
    case PROFESSIONAL = 'professional';
    case ENTERPRISE = 'enterprise';

    public function equipmentLimit(): ?int
    {
        return match ($this) {
            self::BASIC => 20,
            self::PROFESSIONAL => 200,
            self::ENTERPRISE => null,
        };
    }

    public function userLimit(): ?int
    {
        return match ($this) {
            self::BASIC => 2,
            self::PROFESSIONAL => 10,
            self::ENTERPRISE => null,
        };
    }
}

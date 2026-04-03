<?php

namespace App\Enums;

enum EquipmentStatus: string
{
    case ACTIVE = 'active';
    case UNDER_MAINTENANCE = 'under_maintenance';
    case INACTIVE = 'inactive';
    case STOPPED = 'stopped';
    case DISCARDED = 'discarded';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Ativo',
            self::UNDER_MAINTENANCE => 'Em manutenção',
            self::INACTIVE => 'Inativo',
            self::STOPPED => 'Parado',
            self::DISCARDED => 'Descartado',
        };
    }
}

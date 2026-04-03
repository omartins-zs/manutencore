<?php

namespace App\Enums;

enum PartMovementType: string
{
    case ENTRY = 'entry';
    case EXIT = 'exit';
    case ADJUSTMENT = 'adjustment';
    case RESERVATION = 'reservation';

    public function label(): string
    {
        return match ($this) {
            self::ENTRY => 'Entrada',
            self::EXIT => 'Saída',
            self::ADJUSTMENT => 'Ajuste',
            self::RESERVATION => 'Reserva',
        };
    }
}

<?php

namespace App\Enums;

enum CorrectiveRequestStatus: string
{
    case NEW = 'new';
    case TRIAGED = 'triaged';
    case CONVERTED = 'converted';
    case CANCELED = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::NEW => 'Novo',
            self::TRIAGED => 'Triado',
            self::CONVERTED => 'Convertido em ordem',
            self::CANCELED => 'Cancelado',
        };
    }
}

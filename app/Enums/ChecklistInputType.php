<?php

namespace App\Enums;

enum ChecklistInputType: string
{
    case CHECKBOX = 'checkbox';
    case TEXT = 'text';
    case NUMBER = 'number';
    case YES_NO = 'yes_no';
    case PHOTO_REQUIRED = 'photo_required';

    public function label(): string
    {
        return match ($this) {
            self::CHECKBOX => 'Checkbox',
            self::TEXT => 'Texto',
            self::NUMBER => 'Número',
            self::YES_NO => 'Sim / Não',
            self::PHOTO_REQUIRED => 'Foto obrigatória',
        };
    }
}

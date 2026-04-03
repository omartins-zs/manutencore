<?php

namespace App\Enums;

enum UserRole: string
{
    case OWNER = 'owner';
    case ADMIN = 'admin';
    case TECHNICIAN = 'technician';
    case VIEWER = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::OWNER => 'Proprietário',
            self::ADMIN => 'Administrador',
            self::TECHNICIAN => 'Técnico',
            self::VIEWER => 'Visualizador',
        };
    }

    public function isManager(): bool
    {
        return in_array($this, [self::OWNER, self::ADMIN], true);
    }
}

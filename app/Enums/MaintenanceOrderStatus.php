<?php

namespace App\Enums;

enum MaintenanceOrderStatus: string
{
    case OPEN = 'open';
    case SCHEDULED = 'scheduled';
    case PENDING = 'pending';
    case IN_PROGRESS = 'in_progress';
    case WAITING_PART = 'waiting_part';
    case PAUSED = 'paused';
    case COMPLETED = 'completed';
    case CANCELED = 'canceled';
    case OVERDUE = 'overdue';
    case REOPENED = 'reopened';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Aberta',
            self::SCHEDULED => 'Agendada',
            self::PENDING => 'Pendente',
            self::IN_PROGRESS => 'Em execução',
            self::WAITING_PART => 'Aguardando peça',
            self::PAUSED => 'Pausada',
            self::COMPLETED => 'Concluída',
            self::CANCELED => 'Cancelada',
            self::OVERDUE => 'Atrasada',
            self::REOPENED => 'Reaberta',
        };
    }
}

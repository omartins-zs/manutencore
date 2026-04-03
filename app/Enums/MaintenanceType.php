<?php

namespace App\Enums;

enum MaintenanceType: string
{
    case PREVENTIVE = 'preventive';
    case CORRECTIVE = 'corrective';
    case INSPECTION = 'inspection';
    case CALIBRATION = 'calibration';
    case CLEANING = 'cleaning';
    case REVIEW = 'review';
    case CHECKLIST = 'checklist';
    case EMERGENCY = 'emergency';
    case SCHEDULED_REPLACEMENT = 'scheduled_replacement';

    public function label(): string
    {
        return match ($this) {
            self::PREVENTIVE => 'Preventiva',
            self::CORRECTIVE => 'Corretiva',
            self::INSPECTION => 'Inspeção',
            self::CALIBRATION => 'Calibração',
            self::CLEANING => 'Limpeza',
            self::REVIEW => 'Revisão',
            self::CHECKLIST => 'Checklist',
            self::EMERGENCY => 'Emergência',
            self::SCHEDULED_REPLACEMENT => 'Troca programada',
        };
    }
}

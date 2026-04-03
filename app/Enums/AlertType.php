<?php

namespace App\Enums;

enum AlertType: string
{
    case UPCOMING_MAINTENANCE = 'upcoming_maintenance';
    case OVERDUE_MAINTENANCE = 'overdue_maintenance';
    case EQUIPMENT_STOPPED = 'equipment_stopped';
    case LOW_STOCK = 'low_stock';
    case WARRANTY_EXPIRING = 'warranty_expiring';
    case CRITICAL_NO_RECENT_MAINTENANCE = 'critical_no_recent_maintenance';
    case SYSTEM = 'system';
}

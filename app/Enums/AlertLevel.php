<?php

namespace App\Enums;

enum AlertLevel: string
{
    case INFO = 'info';
    case WARNING = 'warning';
    case DANGER = 'danger';
    case SUCCESS = 'success';
}

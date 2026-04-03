<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('maintenance:generate-orders')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('alerts:generate-operational')
    ->hourly()
    ->withoutOverlapping();

<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Keep Spatie System Health dashboard fresh automatically (every 5 minutes)
Schedule::command('health:check')->everyFiveMinutes()->withoutOverlapping();

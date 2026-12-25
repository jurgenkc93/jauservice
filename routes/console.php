<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('memory:run sync --batch=50')->everyFiveMinutes()->withoutOverlapping(60);
Schedule::command('memory:run reconcile --batch=50')->hourly()->withoutOverlapping(120);

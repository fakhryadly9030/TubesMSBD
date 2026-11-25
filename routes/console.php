<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('aerofind:expire-pending')->everyMinute()->withoutOverlapping();

Schedule::command('airlabs:sync')
    ->cron((string) config('services.airlabs.sync_cron', '0 */12 * * *'))
    ->withoutOverlapping()
    ->when(fn (): bool => filled(config('services.airlabs.key')));
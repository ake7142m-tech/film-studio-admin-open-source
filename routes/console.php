<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('seriesjeen:sync')
    ->everySixHours()
    ->onOneServer()
    ->withoutOverlapping(300)
    ->when(fn (): bool => (bool) config('services.seriesjeen.sync_enabled', true));

Schedule::command('db:backup')
    ->daily()
    ->onOneServer()
    ->withoutOverlapping(120);

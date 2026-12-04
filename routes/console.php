<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('events:publish-scheduled')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::call(function () {
    Log::info('WorkPulse scheduler is running!');
})->everyMinute();

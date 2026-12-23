<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:send-appointment-reminders')
    ->everyMinute()
    ->withoutOverlapping();
    
Schedule::command('app:send-weekly-wellbeing-reminders')
    ->weeklyOn(1, '09:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
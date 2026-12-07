<?php

use App\Console\Commands\ReconcileEventCapacityCommand;
use App\Console\Commands\SendEventRemindersCommand;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(ReconcileEventCapacityCommand::class)->dailyAt('03:10')->withoutOverlapping();
Schedule::command(SendEventRemindersCommand::class)->dailyAt('09:00')->withoutOverlapping();

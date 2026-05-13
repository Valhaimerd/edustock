<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('borrowing:mark-overdue')->daily();
Schedule::command('edustock:logs:archive')->dailyAt('01:15');
Schedule::command('edustock:storage:check')->dailyAt('01:30');
Schedule::command('edustock:backup database')->weekly()->mondays()->at('02:00');
Schedule::command('edustock:backup files')->weekly()->sundays()->at('02:00');
Schedule::command('edustock:backup full')->monthlyOn(1, '02:00');
Schedule::command('edustock:backups:cleanup')->dailyAt('02:30');

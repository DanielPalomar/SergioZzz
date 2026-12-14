<?php

use Illuminate\Support\Facades\Schedule;

// Tareas programadas reutilizadas de TicketW (ejecutadas mediante el cron de Plesk: php artisan schedule:run)
if (filled(config('backup.backup.password'))) {
    Schedule::command('backup:run --disable-notifications')->dailyAt('02:15')->withoutOverlapping();
    Schedule::command('backup:clean --disable-notifications')->dailyAt('03:00')->withoutOverlapping();
}

Schedule::command('activitylog:clean')->dailyAt('03:30')->withoutOverlapping();

Schedule::command('turnoges:apply-retention')->dailyAt('04:00')->withoutOverlapping();

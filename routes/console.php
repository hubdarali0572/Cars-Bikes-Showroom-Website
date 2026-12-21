<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// database backup command
Schedule::command('app:database-backup')->daily();
// Schedule your cache clear command to run hourly
Schedule::command('app:cache-clear')->hourly();
// Schedule your cache clear command to run daily
//The scheduler needs this cron entry on the server:> * * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('sitemap:generate')->hourly();
// Automatically expire overdue vehicle bookings and release stock.
Schedule::command('bookings:expire')->everyFifteenMinutes();

<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Schedule & Commands
|--------------------------------------------------------------------------
*/

// Daily Task Digest Report sent every morning at 08:00 AM
Schedule::command('tasks:send-digest')
    ->dailyAt('08:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/digest.log'));

// Data Retention Policy: Prune completed operational logs older than 6 months every Sunday night at 02:00 AM
Schedule::command('tasks:prune-logs --days=180 --force')
    ->weeklyOn(0, '02:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/retention-prune.log'));

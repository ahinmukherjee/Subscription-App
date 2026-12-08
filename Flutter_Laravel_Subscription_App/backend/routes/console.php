<?php

use App\Console\Commands\ExpireSubscriptions;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ─── Scheduler ────────────────────────────────────────────────────────────────
// Run the scheduler from a cron job or Windows Task Scheduler:
//   * * * * * php /path/to/backend/artisan schedule:run >> /dev/null 2>&1

Schedule::command(ExpireSubscriptions::class)
    ->everyMinute()
    ->withoutOverlapping()   // prevents duplicate runs if one is still executing
    ->runInBackground();

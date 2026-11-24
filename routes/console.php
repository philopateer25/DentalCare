<?php

use App\Services\Backup\BackupService;
use App\Services\LicenseManager;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('license:tick')->everyTenMinutes();
// The overlap lock expires after 10 minutes (default: 24 h), so a heartbeat cut
// off by a shutdown or container restart can't block every heartbeat for a day.
Schedule::command('license:heartbeat')->everyThirtyMinutes()->withoutOverlapping(10);
// Between heartbeats: "is a command waiting?" as often as Central says
// (command_check_minutes per clinic), so Sync now / Backup now arrive quickly.
Schedule::command('license:check-commands')
    ->everyMinute()
    ->when(fn () => app(LicenseManager::class)->commandCheckDue())
    ->withoutOverlapping(5);

// Nightly encrypted backup (AES-256), due once a day from 02:00 (backup.daily_at).
// Checked every 15 minutes rather than only at 02:00: clinic PCs are often off or
// asleep at night, and a job missed by the scheduler never runs later.
Schedule::command('backup:run --scheduled')
    ->everyFifteenMinutes()
    ->when(fn () => app(BackupService::class)->scheduledBackupDue())
    ->withoutOverlapping(120)
    ->runInBackground();

// Prune expired backups according to retention policy (03:00 AM)
Schedule::command('backup:clean')
    ->dailyAt('03:00')
    ->withoutOverlapping();


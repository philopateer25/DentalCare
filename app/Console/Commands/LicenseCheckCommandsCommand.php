<?php

namespace App\Console\Commands;

use App\Services\LicenseManager;
use Illuminate\Console\Command;

/**
 * Between the 30-minute heartbeats, asks Central whether commands (Sync now,
 * Backup now, room changes…) are waiting, and if so sends a heartbeat at once.
 * How often is set per clinic in Central (command_check_minutes).
 */
class LicenseCheckCommandsCommand extends Command
{
    protected $signature = 'license:check-commands';

    protected $description = 'Ask the central server whether commands are waiting (runs a heartbeat if so)';

    public function handle(LicenseManager $licenseManager): int
    {
        $result = $licenseManager->checkForCommands();
        $this->line($result['message']);

        return Command::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Services\LicenseManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Sends a heartbeat to the Central license server every 30 minutes.
 *
 * If the server responds with 'active', the grace period clock resets.
 * If 'suspended' or 'revoked', the app locks out immediately.
 * If the server is unreachable, nothing changes — the grace clock keeps ticking.
 */
class LicenseHeartbeatCommand extends Command
{
    protected $signature = 'license:heartbeat';

    protected $description = 'Send a heartbeat to the central licensing server and update local state';

    public function handle(LicenseManager $licenseManager): int
    {
        $this->info('Starting license heartbeat...');

        $result = $licenseManager->sendHeartbeat();

        if ($result['success']) {
            $this->info('✅ ' . $result['message']);
            return Command::SUCCESS;
        }

        // Scheduled runs send their output to /dev/null: the log is the only trace.
        Log::warning('License heartbeat failed.', ['message' => $result['message'], 'status' => $result['status'] ?? null]);
        $this->warn('⚠️ ' . $result['message']);

        // If the license was revoked or suspended, this is a "handled" failure.
        $status = $result['status'] ?? null;
        if (in_array($status, [LicenseManager::STATUS_REVOKED, LicenseManager::STATUS_SUSPENDED], true)) {
            $this->error("License status: {$status}. Application will be locked.");
        }

        return Command::FAILURE;
    }
}

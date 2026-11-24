<?php

namespace Tests\Feature;

use App\Filament\Pages\BackupManager;
use App\Models\Practice;
use App\Models\User;
use App\Services\Backup\BackupService;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\File;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schedule;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * A backup holds the whole install (every clinic on the PC + the .env key), so
 * clinics sharing a computer must not see, download or restore it.
 */
class BackupAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['developer', 'super_admin', 'clinic_admin', 'doctor', 'secretary'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
    }

    private function practice(string $name): Practice
    {
        return Practice::create(['name' => $name, 'currency' => 'EGP', 'is_active' => true, 'onboarding_completed_at' => now(), 'onboarding_step' => 6]);
    }

    private function user(?Practice $practice, string $role): User
    {
        $user = User::create([
            'name' => ucfirst($role), 'email' => $role.uniqid().'@test.test', 'password' => bcrypt('x'),
            'practice_id' => $practice?->id, 'role' => $role,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function canOpen(User $user, Practice $tenant): bool
    {
        $this->actingAs($user);

        return BackupManager::canAccess();
    }

    #[Test]
    public function on_a_one_clinic_pc_the_clinic_admin_manages_backups_but_doctors_do_not(): void
    {
        $clinic = $this->practice('Smile');

        $this->assertTrue($this->canOpen($this->user($clinic, 'clinic_admin'), $clinic));
        $this->assertFalse($this->canOpen($this->user($clinic, 'doctor'), $clinic), 'A restore overwrites everything; doctors no longer reach it.');
        $this->assertFalse($this->canOpen($this->user($clinic, 'secretary'), $clinic));
    }

    #[Test]
    public function on_a_shared_install_clinic_admins_cannot_see_the_backups(): void
    {
        $a = $this->practice('Clinic A');
        $b = $this->practice('Clinic B');
        $adminB = $this->user($b, 'clinic_admin');

        $this->assertFalse($this->canOpen($adminB, $b));
        $this->assertFalse($this->canOpen($this->user($a, 'clinic_admin'), $a));

        // The page itself refuses (not only the menu).
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($adminB)->get(BackupManager::getUrl(tenant: $b))->assertForbidden();

        // System admins still manage the install's backups.
        $this->assertTrue($this->canOpen($this->user($a, 'super_admin'), $a));
        $this->assertTrue($this->canOpen($this->user(null, 'developer'), $a));
    }

    #[Test]
    public function the_nightly_backup_is_checked_every_fifteen_minutes_and_pruning_runs_at_three(): void
    {
        $events = collect(Schedule::events())->mapWithKeys(fn ($e) => [trim(preg_replace('/^.*artisan[\'"]?\s+/', '', $e->command)) => $e]);

        $this->assertSame('*/15 * * * *', $events['backup:run --scheduled']?->expression);
        $this->assertSame('0 3 * * *', $events['backup:clean']?->expression);
        $this->assertSame(10, $events['license:heartbeat']?->expiresAt, 'A stale heartbeat lock must not block heartbeats for a day.');
    }

    #[Test]
    public function a_nightly_backup_missed_while_the_pc_was_off_runs_when_it_is_back_on(): void
    {
        $dir = storage_path('framework/testing/backups-'.uniqid());
        config(['backup.directory' => '../framework/testing/'.basename($dir), 'backup.daily_at' => '02:00']);
        $service = app(BackupService::class);

        try {
            // Never backed up yet: due right away.
            $this->assertTrue($service->scheduledBackupDue(Carbon::parse('2026-11-24 09:00')));

            // Backed up at 02:05 → not due again the same day, before or after midnight-to-2 window.
            $service->markScheduledBackup(Carbon::parse('2026-11-24 02:05'));
            $this->assertFalse($service->scheduledBackupDue(Carbon::parse('2026-11-24 23:59')));
            $this->assertFalse($service->scheduledBackupDue(Carbon::parse('2026-11-25 01:59')));
            $this->assertTrue($service->scheduledBackupDue(Carbon::parse('2026-11-25 02:00')));

            // PC was off from evening until 09:00 next day: due at 09:00, then done.
            $this->assertTrue($service->scheduledBackupDue(Carbon::parse('2026-11-25 09:00')));
            $service->markScheduledBackup(Carbon::parse('2026-11-25 09:00'));
            $this->assertFalse($service->scheduledBackupDue(Carbon::parse('2026-11-25 18:00')));

            // The marker is hidden from the backup list.
            $this->assertCount(0, $service->listBackups());
        } finally {
            File::deleteDirectory($dir);
        }
    }

    #[Test]
    public function a_scheduled_backup_run_records_itself(): void
    {
        $dir = storage_path('framework/testing/backups-'.uniqid());
        config(['backup.directory' => '../framework/testing/'.basename($dir)]);
        $service = app(BackupService::class);

        try {
            $this->assertNull($service->lastScheduledBackupAt());

            $this->artisan('backup:run', ['--only-files' => true])->assertSuccessful();
            $this->assertNull($service->lastScheduledBackupAt(), 'A manual backup is not the nightly one.');

            $this->artisan('backup:run', ['--only-files' => true, '--scheduled' => true])->assertSuccessful();
            $this->assertNotNull($service->lastScheduledBackupAt());
            $this->assertFalse($service->scheduledBackupDue());
        } finally {
            File::deleteDirectory($dir);
        }
    }
}

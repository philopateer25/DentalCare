<?php

namespace App\Filament\Pages;

use App\Models\Practice;
use App\Services\Backup\BackupService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupManager extends Page
{
    use \App\Filament\Concerns\TranslatesPageLabels;

    use WithFileUploads;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Backup & Security';

    protected static ?string $title = 'System Backups & Data Protection';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.backup-manager';

    public function getSubheading(): ?string
    {
        return __('Automatic encrypted backup every day at 02:00. The newest :count backups (up to :days days) are kept; older ones are removed automatically.', [
            'count' => config('backup.retention.max_backups'),
            'days' => config('backup.retention.days'),
        ]);
    }

    // Delete Modal State
    public bool $isDeleteModalOpen = false;

    public string $deleteFilename = '';

    public string $deletePassword = '';

    public string $deleteErrorMessage = '';

    // Restore Modal State
    public bool $isRestoreModalOpen = false;

    public string $restoreFilename = '';

    public string $restoreConfirmKeyword = '';

    public string $restoreCustomKey = '';

    public bool $restoreDb = true;

    public bool $restoreFiles = true;

    public string $restoreErrorMessage = '';

    // Upload & Restore Modal State
    public bool $isUploadModalOpen = false;

    public $uploadedBackup = null;

    /**
     * A backup is the WHOLE install: every clinic's database rows, all uploaded
     * files and the .env (encryption key). Restoring one overwrites everything.
     * So it belongs to whoever owns the computer:
     *  - system admins (developer / super_admin) always;
     *  - a clinic admin only when this install holds just their clinic (the
     *    normal on-premise case: one PC = one clinic).
     * On a shared install clinic admins use "Export my clinic's data" on the
     * License page instead, which only contains their own clinic.
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($user->hasAnyRole(['developer', 'super_admin'])) {
            return true;
        }

        return $user->hasRole('clinic_admin')
            && $user->practice_id !== null
            && Practice::query()->count() === 1
            && (int) Practice::query()->value('id') === (int) $user->practice_id;
    }

    /** Every action re-checks: a Livewire call must not outlive a lost permission. */
    private function guard(): void
    {
        abort_unless(static::canAccess(), 403, 'Backups contain every clinic on this computer.');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createBackup')
                ->label('Create Backup Now')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading(__('Generate Immediate Encrypted Backup'))
                ->modalDescription(__('This will create an atomic snapshot of the entire database and all clinic files (patient documents, voice notes, license, configs) encrypted with AES-256. Proceed?'))
                ->modalSubmitActionLabel(__('Start Backup'))
                ->action('createBackupNow'),

            Action::make('openUploadModal')
                ->label('Upload & Restore')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->action('openUploadModal'),
        ];
    }

    public function createBackupNow(): void
    {
        $this->guard();

        try {
            $backupService = app(BackupService::class);
            $result = $backupService->createBackup();

            Notification::make()
                ->title(__('Backup Created Successfully'))
                ->body(__('Archive') . ": {$result['filename']} ({$result['size_formatted']})")
                ->success()
                ->duration(10000)
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title(__('Backup Generation Failed'))
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function downloadBackup(string $filename): ?BinaryFileResponse
    {
        $this->guard();

        try {
            $backupService = app(BackupService::class);
            $filePath = $backupService->getDownloadPath($filename);

            Notification::make()
                ->title(__('Download Initiated'))
                ->body(__('Downloading :file...', ['file' => $filename]))
                ->info()
                ->send();

            return response()->download($filePath);
        } catch (\Throwable $e) {
            Notification::make()
                ->title(__('Download Failed'))
                ->body($e->getMessage())
                ->danger()
                ->send();

            return null;
        }
    }

    // --- Delete Modal Management ---

    public function openDeleteModal(string $filename): void
    {
        $this->guard();

        $this->deleteFilename = $filename;
        $this->deletePassword = '';
        $this->deleteErrorMessage = '';
        $this->isDeleteModalOpen = true;
    }

    public function closeDeleteModal(): void
    {
        $this->isDeleteModalOpen = false;
        $this->deleteFilename = '';
        $this->deletePassword = '';
        $this->deleteErrorMessage = '';
    }

    public function executeDelete(): void
    {
        $this->guard();

        $backupService = app(BackupService::class);

        if (! $backupService->verifyDeletePassword($this->deletePassword)) {
            $this->deleteErrorMessage = 'Incorrect security password. Deletion rejected.';
            Notification::make()
                ->title(__('Deletion Rejected'))
                ->body(__('The security password entered is incorrect.'))
                ->danger()
                ->send();

            return;
        }

        try {
            $backupService->deleteBackup($this->deleteFilename, $this->deletePassword, true);
            $deletedFile = $this->deleteFilename;
            $this->closeDeleteModal();

            Notification::make()
                ->title(__('Backup Permanently Deleted'))
                ->body(__('Archive :file was safely removed.', ['file' => $deletedFile]))
                ->success()
                ->send();
        } catch (\Throwable $e) {
            $this->deleteErrorMessage = $e->getMessage();
            Notification::make()
                ->title(__('Deletion Failed'))
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    // --- Restore Modal Management ---

    public function openRestoreModal(string $filename): void
    {
        $this->guard();

        $this->restoreFilename = $filename;
        $this->restoreConfirmKeyword = '';
        $this->restoreCustomKey = '';
        $this->restoreDb = true;
        $this->restoreFiles = true;
        $this->restoreErrorMessage = '';
        $this->isRestoreModalOpen = true;
    }

    public function closeRestoreModal(): void
    {
        $this->isRestoreModalOpen = false;
        $this->restoreFilename = '';
        $this->restoreConfirmKeyword = '';
        $this->restoreCustomKey = '';
        $this->restoreErrorMessage = '';
    }

    public function executeRestore(): void
    {
        $this->guard();

        if (strtoupper(trim($this->restoreConfirmKeyword)) !== 'RESTORE') {
            $this->restoreErrorMessage = 'Please type RESTORE in capital letters to confirm.';

            return;
        }

        try {
            $backupService = app(BackupService::class);
            $result = $backupService->restoreBackup(
                $this->restoreFilename,
                $this->restoreCustomKey ?: null,
                $this->restoreDb,
                $this->restoreFiles
            );

            $restoredFile = $this->restoreFilename;
            $this->closeRestoreModal();

            Notification::make()
                ->title(__('System Restored Successfully!'))
                ->body(__('Backup :file was restored. Database: :database | Files: :files. Refresh the page to see updated data.', [
                    'file' => $restoredFile,
                    'database' => $result['database_restored'] ? __('Restored') : __('Skipped'),
                    'files' => $result['files_restored_count'],
                ]))
                ->success()
                ->persistent()
                ->send();
        } catch (\Throwable $e) {
            $this->restoreErrorMessage = $e->getMessage();
            Notification::make()
                ->title(__('System Restore Failed'))
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }

    // --- Upload & Restore Modal Management ---

    public function openUploadModal(): void
    {
        $this->guard();

        $this->uploadedBackup = null;
        $this->isUploadModalOpen = true;
    }

    public function closeUploadModal(): void
    {
        $this->isUploadModalOpen = false;
        $this->uploadedBackup = null;
    }

    public function executeUploadAndRestore(): void
    {
        $this->guard();

        if (! $this->uploadedBackup) {
            Notification::make()
                ->title(__('No File Selected'))
                ->body(__('Please choose an encrypted (.enc) or ZIP (.zip) backup file.'))
                ->warning()
                ->send();

            return;
        }

        try {
            $backupService = app(BackupService::class);
            $backupDir = $backupService->getBackupDirectory();

            $clientName = $this->uploadedBackup->getClientOriginalName();
            if (! str_ends_with($clientName, '.enc') && ! str_ends_with($clientName, '.zip')) {
                throw new \RuntimeException('Invalid file format. Only .enc and .zip backups are supported.');
            }

            // Save uploaded file into backups directory
            $targetPath = $backupDir.'/'.basename($clientName);
            $this->uploadedBackup->storeAs(config('backup.directory', 'backups'), basename($clientName), 'local');

            $this->closeUploadModal();

            // Automatically open restore modal for the newly uploaded backup
            $this->openRestoreModal(basename($clientName));

            Notification::make()
                ->title(__('Backup Uploaded Successfully'))
                ->body(__('Archive :file is ready. Confirm below to restore.', ['file' => $clientName]))
                ->info()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title(__('Upload Failed'))
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function getBackupsProperty(): Collection
    {
        $this->guard();

        return app(BackupService::class)->listBackups();
    }

    public function getTotalSizeProperty(): string
    {
        $bytes = $this->backups->sum('size');

        return app(BackupService::class)->formatBytes($bytes);
    }

    public function getLatestBackupProperty(): ?array
    {
        return $this->backups->first();
    }
}

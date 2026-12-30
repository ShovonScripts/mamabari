<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class RunDatabaseBackup extends Command
{
    protected $signature = 'mamabari:backup-db';

    protected $description = 'Create a private database backup outside the public web root.';

    public function handle(BackupService $backups): int
    {
        try {
            $result = $backups->createDatabaseBackup();
            $this->info("Backup created: {$result['file']} (".round($result['size_bytes'] / 1024, 1).' KB)');

            return self::SUCCESS;
        } catch (Throwable $e) {
            Log::error('Scheduled database backup failed', ['error' => $e->getMessage()]);
            $this->error("Backup failed: {$e->getMessage()}");

            return self::FAILURE;
        }
    }
}

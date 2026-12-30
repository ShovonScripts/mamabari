<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Stores backups strictly outside the public web root (`storage/app/private/backups`).
 * Never exposes public download URLs or logs sensitive credentials.
 */
class BackupService
{
    private const BACKUP_DIR = 'backups';

    /**
     * Create a JSON/SQL schema-safe database backup inside private storage.
     *
     * @return array{file: string, size_bytes: int, created_at: string}
     */
    public function createDatabaseBackup(): array
    {
        $disk = Storage::disk('local');
        if (! $disk->exists(self::BACKUP_DIR)) {
            $disk->makeDirectory(self::BACKUP_DIR);
        }

        $timestamp = now('Europe/London')->format('Ymd_His');
        $filename = self::BACKUP_DIR."/mamabari_db_{$timestamp}.json";

        $tables = DB::select('SHOW TABLES');
        $dump = [
            'created_at' => now('Europe/London')->toIso8601String(),
            'database' => DB::getDatabaseName(),
            'tables' => [],
        ];

        $skipTables = ['sessions', 'cache', 'cache_locks', 'password_reset_tokens'];

        foreach ($tables as $t) {
            $name = (string) array_values((array) $t)[0];
            if (in_array($name, $skipTables, true)) {
                continue;
            }

            $dump['tables'][$name] = DB::table($name)->get()->map(fn ($row) => (array) $row)->all();
        }

        $json = json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new RuntimeException('Failed to encode database backup.');
        }

        $disk->put($filename, $json);
        $this->enforceRetention(14);

        return [
            'file' => basename($filename),
            'size_bytes' => strlen($json),
            'created_at' => now('Europe/London')->format('d/m/Y H:i:s'),
        ];
    }

    /**
     * @return list<array{name: string, size_kb: float, modified_at: string}>
     */
    public function listBackups(): array
    {
        $disk = Storage::disk('local');
        if (! $disk->exists(self::BACKUP_DIR)) {
            return [];
        }

        $files = [];
        foreach ($disk->files(self::BACKUP_DIR) as $path) {
            $files[] = [
                'name' => basename($path),
                'size_kb' => round($disk->size($path) / 1024, 1),
                'modified_at' => date('d/m/Y H:i', $disk->lastModified($path)),
            ];
        }

        usort($files, fn (array $a, array $b): int => strcmp($b['name'], $a['name']));

        return $files;
    }

    public function enforceRetention(int $keepLatest = 14): void
    {
        $disk = Storage::disk('local');
        $files = $disk->files(self::BACKUP_DIR);
        rsort($files);

        foreach (array_slice($files, $keepLatest) as $oldFile) {
            $disk->delete($oldFile);
        }
    }
}

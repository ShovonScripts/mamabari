<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property string $source_path
 * @property ?string $target_url
 * @property int $status_code
 * @property int $hits
 * @property ?Carbon $last_hit_at
 * @property bool $is_active
 * @property ?string $notes
 */
class SeoRedirect extends Model
{
    use LogsActivity;

    public const CACHE_KEY = 'mamabari.seo_redirects';

    protected $fillable = [
        'source_path',
        'target_url',
        'status_code',
        'hits',
        'last_hit_at',
        'is_active',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public static function normalisePath(string $path): string
    {
        $trimmed = trim($path);

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            $parsed = parse_url($trimmed, PHP_URL_PATH);
            $trimmed = is_string($parsed) ? $parsed : '/';
        }

        $trimmed = '/'.ltrim($trimmed, '/');

        if ($trimmed !== '/') {
            $trimmed = rtrim($trimmed, '/');
        }

        return strtolower($trimmed);
    }

    protected static function booted(): void
    {
        static::saving(function (SeoRedirect $redirect): void {
            $redirect->source_path = static::normalisePath($redirect->source_path);
        });

        static::saved(function (): void {
            Cache::forget(self::CACHE_KEY);
        });

        static::deleted(function (): void {
            Cache::forget(self::CACHE_KEY);
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['source_path', 'target_url', 'status_code', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}

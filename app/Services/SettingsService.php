<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    private const CACHE_KEY = 'mamabari.settings.all';

    /**
     * Per-request in-memory memoization to avoid repeated database cache reads.
     *
     * @var array<string, array{value: mixed, group: string}>|null
     */
    private ?array $memoized = null;

    /**
     * Get a setting value by key, returning $default if not found.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key]['value'] : $default;
    }

    /**
     * Persist a setting value and bust the settings cache.
     */
    public function set(string $key, mixed $value, string $group = 'general'): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group],
        );

        $this->forgetCache();
    }

    /**
     * Get all settings belonging to a specific group as key => value.
     *
     * @return array<string, mixed>
     */
    public function group(string $group): array
    {
        $result = [];

        foreach ($this->all() as $key => $entry) {
            if ($entry['group'] === $group) {
                $result[$key] = $entry['value'];
            }
        }

        return $result;
    }

    /**
     * Return all cached settings keyed by setting key.
     *
     * @return array<string, array{value: mixed, group: string}>
     */
    public function all(): array
    {
        if ($this->memoized !== null) {
            return $this->memoized;
        }

        /** @var array<string, array{value: mixed, group: string}> $resolved */
        $resolved = Cache::rememberForever(self::CACHE_KEY, static function (): array {
            $items = [];

            foreach (Setting::query()->get(['key', 'value', 'group']) as $setting) {
                $items[$setting->key] = [
                    'value' => $setting->value,
                    'group' => $setting->group,
                ];
            }

            return $items;
        });

        return $this->memoized = $resolved;
    }

    public function forgetCache(): void
    {
        $this->memoized = null;
        Cache::forget(self::CACHE_KEY);
    }
}

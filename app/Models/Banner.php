<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string $title
 * @property ?string $subtitle
 * @property ?string $cta_label
 * @property ?string $cta_url
 * @property ?string $image
 * @property string $placement
 * @property ?Carbon $starts_at
 * @property ?Carbon $ends_at
 * @property int $sort_order
 * @property bool $is_active
 */
class Banner extends Model
{
    public const POPUP_CACHE_KEY = 'mamabari.banner.popup';

    protected $fillable = [
        'title',
        'subtitle',
        'cta_label',
        'cta_url',
        'image',
        'placement',
        'starts_at',
        'ends_at',
        'sort_order',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::saved(static fn () => Cache::forget(self::POPUP_CACHE_KEY));
        static::deleted(static fn () => Cache::forget(self::POPUP_CACHE_KEY));
    }

    /**
     * @param  Builder<Banner>  $query
     * @return Builder<Banner>
     */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $type
 * @property ?string $title
 * @property ?array<string, mixed> $config
 * @property int $sort_order
 * @property bool $is_active
 */
class HomepageSection extends Model
{
    protected $fillable = [
        'type',
        'title',
        'config',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'config' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}

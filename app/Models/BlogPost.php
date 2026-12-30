<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

/**
 * @property int $id
 * @property ?int $author_id
 * @property string $title
 * @property string $slug
 * @property string $category
 * @property ?list<string> $tags
 * @property ?string $excerpt
 * @property string $content
 * @property ?string $featured_image
 * @property ?string $og_image
 * @property string $status
 * @property ?Carbon $published_at
 * @property ?string $meta_title
 * @property ?string $meta_description
 */
class BlogPost extends Model
{
    use HasSlug;
    use SoftDeletes;

    protected $fillable = [
        'author_id',
        'title',
        'slug',
        'category',
        'tags',
        'excerpt',
        'content',
        'featured_image',
        'og_image',
        'status',
        'published_at',
        'meta_title',
        'meta_description',
    ];

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @param  Builder<BlogPost>  $query
     * @return Builder<BlogPost>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'published_at' => 'datetime',
        ];
    }
}

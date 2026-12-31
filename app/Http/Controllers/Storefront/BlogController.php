<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BlogController extends Controller
{
    public function index(Request $request): Response
    {
        $category = $request->query('category');

        $query = BlogPost::query()
            ->published()
            ->with('author:id,name')
            ->orderByDesc('published_at');

        if (is_string($category) && $category !== '') {
            $query->where('category', $category);
        }

        $posts = $query->paginate(12)->withQueryString()->through(fn (BlogPost $post): array => [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'category' => $post->category,
            'excerpt' => $post->excerpt,
            'featured_image' => $post->featured_image ? '/storage/'.$post->featured_image : null,
            'author_name' => $post->author?->name,
            'published_at' => $post->published_at?->format('j M Y'),
        ]);

        $categories = BlogPost::query()
            ->published()
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->values()
            ->all();

        return Inertia::render('Blog/Index', [
            'posts' => $posts,
            'categories' => $categories,
            'activeCategory' => is_string($category) && $category !== '' ? $category : null,
        ]);
    }

    public function show(string $slug): Response
    {
        $post = BlogPost::query()
            ->published()
            ->with('author:id,name')
            ->where('slug', $slug)
            ->firstOrFail();

        $related = BlogPost::query()
            ->published()
            ->where('id', '!=', $post->id)
            ->where('category', $post->category)
            ->orderByDesc('published_at')
            ->limit(3)
            ->get(['id', 'title', 'slug', 'category', 'excerpt', 'featured_image', 'published_at'])
            ->map(fn (BlogPost $p): array => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'category' => $p->category,
                'excerpt' => $p->excerpt,
                'featured_image' => $p->featured_image ? '/storage/'.$p->featured_image : null,
                'published_at' => $p->published_at?->format('j M Y'),
            ])
            ->values()
            ->all();

        return Inertia::render('Blog/Show', [
            'post' => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'category' => $post->category,
                'tags' => $post->tags ?? [],
                'excerpt' => $post->excerpt,
                'content' => HtmlSanitizer::clean($post->content),
                'featured_image' => $post->featured_image ? '/storage/'.$post->featured_image : null,
                'author_name' => $post->author?->name,
                'published_at' => $post->published_at?->format('j M Y'),
                'meta_title' => $post->meta_title ?: $post->title,
                'meta_description' => $post->meta_description ?: $post->excerpt,
            ],
            'related' => $related,
        ]);
    }
}

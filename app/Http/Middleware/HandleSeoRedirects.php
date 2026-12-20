<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\SeoRedirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class HandleSeoRedirects
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = SeoRedirect::normalisePath($request->getPathInfo());

        if (
            str_starts_with($path, '/admin')
            || str_starts_with($path, '/api')
            || str_starts_with($path, '/webhooks')
            || str_starts_with($path, '/livewire')
            || $path === '/up'
        ) {
            return $next($request);
        }

        /** @var array<string, array{id: int, target_url: ?string, status_code: int}> $map */
        $map = Cache::remember(SeoRedirect::CACHE_KEY, now()->addMinutes(30), function (): array {
            if (! Schema::hasTable('seo_redirects')) {
                return [];
            }

            /** @var array<string, array{id: int, target_url: ?string, status_code: int}> $entries */
            $entries = [];
            $rows = SeoRedirect::query()
                ->where('is_active', true)
                ->get(['id', 'source_path', 'target_url', 'status_code']);

            foreach ($rows as $row) {
                $entries[$row->source_path] = [
                    'id' => $row->id,
                    'target_url' => $row->target_url,
                    'status_code' => $row->status_code,
                ];
            }

            return $entries;
        });

        if (! isset($map[$path])) {
            return $next($request);
        }

        $redirect = $map[$path];

        SeoRedirect::query()
            ->whereKey($redirect['id'])
            ->update([
                'hits' => DB::raw('hits + 1'),
                'last_hit_at' => now(),
            ]);

        if ($redirect['status_code'] === 410) {
            abort(410, 'This page has been permanently removed.');
        }

        $target = $redirect['target_url'] ?: '/';
        $status = in_array($redirect['status_code'], [301, 302], true) ? $redirect['status_code'] : 301;

        return redirect()->to($target, $status);
    }
}

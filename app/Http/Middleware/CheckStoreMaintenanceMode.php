<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckStoreMaintenanceMode
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $path = '/'.ltrim($request->path(), '/');

        if (
            str_starts_with($path, '/admin')
            || str_starts_with($path, '/livewire')
            || str_starts_with($path, '/webhooks')
            || str_starts_with($path, '/login')
            || str_starts_with($path, '/logout')
            || $path === '/up'
        ) {
            return $next($request);
        }

        $settings = app(SettingsService::class);
        if (! (bool) $settings->get('store_maintenance_mode', false)) {
            return $next($request);
        }

        $user = $request->user();
        if ($user !== null && $user->hasAnyRole(UserRole::staffRoles())) {
            return $next($request);
        }

        $message = (string) $settings->get(
            'store_maintenance_message',
            'We are carrying out scheduled maintenance and will be back shortly.',
        );

        return response()->view('errors.maintenance', [
            'message' => $message,
        ], 503);
    }
}

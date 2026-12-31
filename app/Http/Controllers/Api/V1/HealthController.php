<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => false,
            'cache' => false,
        ];

        try {
            DB::select('SELECT 1');
            $checks['database'] = true;
        } catch (Throwable $e) {
            Log::error('Health check database failure', ['error' => $e->getMessage()]);
        }

        try {
            $probeKey = 'mamabari.health.probe';
            Cache::put($probeKey, 'ok', now()->addSeconds(15));
            $checks['cache'] = Cache::get($probeKey) === 'ok';
        } catch (Throwable $e) {
            Log::error('Health check cache failure', ['error' => $e->getMessage()]);
        }

        $healthy = $checks['database'] && $checks['cache'];

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'checks' => $checks,
            'timestamp' => now()->toIso8601String(),
        ], $healthy ? 200 : 503);
    }
}

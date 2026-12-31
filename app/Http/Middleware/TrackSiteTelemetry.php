<?php

namespace App\Http\Middleware;

use App\Nahau\ClientTelemetry;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lightweight, non-blocking HTTP request telemetry for Website Traffic & Technical Monitoring
 * (response time, status codes / 4xx / 5xx, memory usage, uptime, device & traffic source).
 */
class TrackSiteTelemetry
{
    private static ?bool $tableExists = null;

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('_nh_started_at', microtime(true));

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            $path = '/' . ltrim($request->path(), '/');

            // Skip static assets, health probes, heartbeats, and high-frequency polling
            if (
                $request->isMethod('OPTIONS') ||
                $request->isMethod('HEAD') ||
                str_starts_with($path, '/engage/') ||
                str_starts_with($path, '/up') ||
                str_starts_with($path, '/build/') ||
                str_starts_with($path, '/assets/') ||
                str_starts_with($path, '/adminassets/') ||
                str_starts_with($path, '/uploads/') ||
                str_starts_with($path, '/sw.js') ||
                str_starts_with($path, '/manifest') ||
                preg_match('/\.(css|js|png|jpg|jpeg|webp|gif|svg|ico|woff2?|map|mp3|wav)$/i', $path)
            ) {
                return;
            }

            if (self::$tableExists === null) {
                self::$tableExists = \App\Nahau\SchemaCache::hasTable('nahau_request_metrics');
            }
            if (! self::$tableExists) {
                return;
            }

            $startedAt = (float) ($request->attributes->get('_nh_started_at') ?: (defined('LARAVEL_START') ? LARAVEL_START : microtime(true)));
            $durationMs = max(1, (int) round((microtime(true) - $startedAt) * 1000));
            $memoryMb = round(memory_get_peak_usage(true) / 1048576, 2);

            // Track real-time per-browser/per-account active presence
            if (! str_starts_with($path, '/presence/')) {
                \App\Nahau\ActivePresence::record($request, $path);
            }

            DB::table('nahau_request_metrics')->insert([
                'method' => strtoupper(substr($request->method(), 0, 8)),
                'path' => mb_substr($path, 0, 191),
                'status_code' => $response->getStatusCode(),
                'duration_ms' => min($durationMs, 120000),
                'memory_mb' => $memoryMb,
                'device_type' => ClientTelemetry::deviceType($request->userAgent()),
                'traffic_source' => ClientTelemetry::trafficSource($request),
                'visitor' => ClientTelemetry::visitorHash($request),
                'created_at' => now(),
            ]);

            // Opportunistically prune metrics older than 90 days (1% chance) to keep DB lean
            if (mt_rand(1, 100) === 1) {
                DB::table('nahau_request_metrics')
                    ->where('created_at', '<', now()->subDays(90))
                    ->delete();
            }
        } catch (\Throwable $e) {
            // Telemetry must never break any user request
        }
    }
}

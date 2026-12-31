<?php

namespace App\Nahau;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Real-time active user presence tracker.
 * Identifies each active user by authenticated account ID OR unique per-browser
 * cookie/session token — NEVER collapsing two Chrome profiles on the same Wi-Fi IP into 1.
 */
class ActivePresence
{
    public const WINDOW_MINUTES = 5;

    /**
     * Record live presence for this request/heartbeat and return the visitor cookie token (if guest).
     */
    public static function record(Request $request, ?string $path = null): ?string
    {
        try {
            if (! SchemaCache::hasTable('nahau_active_presence') || ClientTelemetry::isBot($request->userAgent())) {
                return null;
            }

            $cookieToken = null;
            if (Auth::guard('maanuser')->check()) {
                $uid = (int) Auth::guard('maanuser')->id();
                $key = 'reader:' . $uid;
                $type = 'reader';
                $userId = $uid;
            } elseif (Auth::guard('web')->check()) {
                $uid = (int) Auth::guard('web')->id();
                $key = 'staff:' . $uid;
                $type = 'staff';
                $userId = $uid;
            } else {
                $cookieToken = trim((string) $request->cookie('nh_vid', ''));
                if ($cookieToken === '' || strlen($cookieToken) < 16) {
                    $cookieToken = $request->hasSession() && $request->session()->getId()
                        ? $request->session()->getId()
                        : Str::random(32);
                }
                $key = 'guest:' . substr(hash('sha256', config('app.key') . '|' . $cookieToken), 0, 40);
                $type = 'guest';
                $userId = null;
            }

            $cleanPath = mb_substr('/' . ltrim((string) ($path ?? $request->path()), '/'), 0, 191);
            $now = now();

            DB::table('nahau_active_presence')->updateOrInsert(
                ['presence_key' => $key],
                [
                    'user_type' => $type,
                    'user_id' => $userId,
                    'path' => $cleanPath,
                    'last_seen_at' => $now,
                ]
            );

            if (mt_rand(1, 20) === 1) {
                DB::table('nahau_active_presence')
                    ->where('last_seen_at', '<', $now->copy()->subMinutes(15))
                    ->delete();
            }

            return $cookieToken;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Live counts of distinct users active within the last N minutes.
     */
    public static function counts(int $windowMinutes = self::WINDOW_MINUTES): array
    {
        $out = ['total' => 0, 'readers' => 0, 'guests' => 0, 'staff' => 0];
        if (! SchemaCache::hasTable('nahau_active_presence')) {
            return $out;
        }

        $cutoff = now()->subMinutes(max(1, $windowMinutes));
        $rows = DB::table('nahau_active_presence')
            ->where('last_seen_at', '>=', $cutoff)
            ->selectRaw('user_type, COUNT(*) as cnt')
            ->groupBy('user_type')
            ->pluck('cnt', 'user_type')
            ->all();

        $out['readers'] = (int) ($rows['reader'] ?? 0);
        $out['guests'] = (int) ($rows['guest'] ?? 0);
        $out['staff'] = (int) ($rows['staff'] ?? 0);
        $out['total'] = $out['readers'] + $out['guests'] + $out['staff'];

        return $out;
    }
}

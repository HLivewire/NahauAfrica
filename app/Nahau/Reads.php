<?php

namespace App\Nahau;

use App\Models\News;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Anonymous per-day story reads and unique viewer tracking (no raw IP stored, bots skipped). */
class Reads
{
    public static function record(int $newsId, ?string $lang): void
    {
        static::recordUniqueView($newsId, $lang);
    }

    public static function recordUniqueView(int $newsId, ?string $lang = null): bool
    {
        try {
            $r = request();
            if ($r->isMethod('HEAD') || preg_match('/bot|crawl|spider|slurp|preview|monitor/i', (string) $r->userAgent())) {
                return false;
            }
            if (! Schema::hasTable('nahau_reads')) {
                return false;
            }

            $sessionKey = 'nh_viewed_' . $newsId;
            $visitor = substr(hash('sha256', config('app.key').'|'.$r->ip().'|'.$r->userAgent()), 0, 32);
            $maanuserId = auth('maanuser')->id();
            $staffUserId = (! $maanuserId && auth('web')->check()) ? auth('web')->id() : null;
            $hasViewerUserCol = Schema::hasColumn('nahau_reads', 'viewer_user_id');

            // Check if already viewed in current session
            if (session()->has($sessionKey)) {
                return false;
            }

            // Check if this visitor / authenticated user has already viewed this story in database
            $existsQuery = DB::table('nahau_reads')->where('news_id', $newsId);
            if ($maanuserId) {
                $alreadyViewed = $existsQuery->where(function ($w) use ($maanuserId, $visitor) {
                    $w->where('maanuser_id', $maanuserId)->orWhere('visitor', $visitor);
                })->exists();
            } elseif ($staffUserId && $hasViewerUserCol) {
                $alreadyViewed = $existsQuery->where(function ($w) use ($staffUserId, $visitor) {
                    $w->where('viewer_user_id', $staffUserId)->orWhere('visitor', $visitor);
                })->exists();
            } else {
                $alreadyViewed = $existsQuery->where('visitor', $visitor)->exists();
            }

            session()->put($sessionKey, true);

            if ($alreadyViewed) {
                // Attach authenticated user ID onto an earlier anonymous view row if missing
                if ($maanuserId) {
                    DB::table('nahau_reads')
                        ->where('news_id', $newsId)
                        ->where('visitor', $visitor)
                        ->whereNull('maanuser_id')
                        ->update(['maanuser_id' => $maanuserId]);
                } elseif ($staffUserId && $hasViewerUserCol) {
                    DB::table('nahau_reads')
                        ->where('news_id', $newsId)
                        ->where('visitor', $visitor)
                        ->whereNull('viewer_user_id')
                        ->update(['viewer_user_id' => $staffUserId]);
                }

                return false;
            }

            // Genuinely unique new viewer: increment viewers count
            News::where('id', $newsId)->increment('viewers');

            $country = strtoupper((string) ($r->header('CF-IPCountry') ?: $r->header('CloudFront-Viewer-Country') ?: ''));
            $country = preg_match('/^[A-Z]{2}$/', $country) && $country !== 'XX' ? $country : null;
            $seen = DB::table('nahau_reads')->where('visitor', $visitor)->where('day', '<', now()->toDateString())->exists();

            $payload = [
                'news_id' => $newsId,
                'language' => $lang === 'en' ? 'en' : ($lang ? 'sw' : null),
                'country' => $country,
                'visitor' => $visitor,
                'returning' => $seen,
                'maanuser_id' => $maanuserId,
                'day' => now()->toDateString(),
                'created_at' => now(),
            ];
            if ($hasViewerUserCol) {
                $payload['viewer_user_id'] = $staffUserId;
            }
            DB::table('nahau_reads')->insert($payload);

            return true;
        } catch (\Throwable $e) {
            // analytics must never break a story page
            return false;
        }
    }
}


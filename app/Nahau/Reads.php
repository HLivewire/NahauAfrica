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
            $userId = auth('maanuser')->id() ?: auth('web')->id();

            // Check if already viewed in current session
            if (session()->has($sessionKey)) {
                return false;
            }

            // Check if this visitor has already viewed this story in database
            $existsQuery = DB::table('nahau_reads')->where('news_id', $newsId);
            if ($userId) {
                $alreadyViewed = $existsQuery->where(function ($w) use ($userId, $visitor) {
                    $w->where('maanuser_id', $userId)->orWhere('visitor', $visitor);
                })->exists();
            } else {
                $alreadyViewed = $existsQuery->where('visitor', $visitor)->exists();
            }

            session()->put($sessionKey, true);

            if ($alreadyViewed) {
                return false;
            }

            // Genuinely unique new viewer: increment viewers count
            News::where('id', $newsId)->increment('viewers');

            $country = strtoupper((string) ($r->header('CF-IPCountry') ?: $r->header('CloudFront-Viewer-Country') ?: ''));
            $country = preg_match('/^[A-Z]{2}$/', $country) && $country !== 'XX' ? $country : null;
            $seen = DB::table('nahau_reads')->where('visitor', $visitor)->where('day', '<', now()->toDateString())->exists();

            DB::table('nahau_reads')->insert([
                'news_id' => $newsId,
                'language' => $lang === 'en' ? 'en' : ($lang ? 'sw' : null),
                'country' => $country,
                'visitor' => $visitor,
                'returning' => $seen,
                'maanuser_id' => $userId,
                'day' => now()->toDateString(),
                'created_at' => now(),
            ]);

            return true;
        } catch (\Throwable $e) {
            // analytics must never break a story page
            return false;
        }
    }
}


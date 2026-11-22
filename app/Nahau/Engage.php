<?php

namespace App\Nahau;

use App\Models\NahauReview;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Star ratings and honest reading numbers for a story (heroes are stories too). */
class Engage
{
    public const LIVE_MINUTES = 2;     // a reader is "reading now" if we heard from them in this window
    public const DONE_AT = 90;         // scrolled this far = has read it

    public static function visitor(): string
    {
        $r = request();

        return substr(hash('sha256', config('app.key').'|'.$r->ip().'|'.$r->userAgent()), 0, 32);
    }

    public static function beat(int $newsId, int $progress): void
    {
        if (! Schema::hasTable('nahau_reading') || preg_match('/bot|crawl|spider|slurp|preview|monitor/i', (string) request()->userAgent())) {
            return;
        }
        $progress = max(0, min(100, $progress));
        $v = self::visitor();
        $row = DB::table('nahau_reading')->where('news_id', $newsId)->where('visitor', $v)->first();
        if ($row) {
            DB::table('nahau_reading')->where('id', $row->id)->update(['progress' => max($row->progress, $progress), 'last_seen_at' => now()]);
        } else {
            DB::table('nahau_reading')->insert(['news_id' => $newsId, 'visitor' => $v, 'progress' => $progress, 'started_at' => now(), 'last_seen_at' => now()]);
        }
    }

    /** reading now / finished / stopped (left before the end) / rating summary */
    public static function stats(int $newsId): array
    {
        $out = ['now' => 0, 'read' => 0, 'stopped' => 0, 'avg' => 0.0, 'count' => 0];
        if (Schema::hasTable('nahau_reading')) {
            $cut = now()->subMinutes(self::LIVE_MINUTES);
            $q = DB::table('nahau_reading')->where('news_id', $newsId);
            $out['read'] = (clone $q)->where('progress', '>=', self::DONE_AT)->count();
            $out['now'] = (clone $q)->where('progress', '<', self::DONE_AT)->where('last_seen_at', '>=', $cut)->count();
            $out['stopped'] = (clone $q)->where('progress', '<', self::DONE_AT)->where('last_seen_at', '<', $cut)->count();
        }
        if (Schema::hasTable('nahau_reviews')) {
            $rv = NahauReview::where('news_id', $newsId)->where('hidden', false);
            $out['count'] = (clone $rv)->count();
            $out['avg'] = $out['count'] ? round((float) (clone $rv)->avg('stars'), 1) : 0.0;
        }

        return $out;
    }

    public static function reviews(int $newsId)
    {
        return Schema::hasTable('nahau_reviews')
            ? NahauReview::with('user')->where('news_id', $newsId)->where('hidden', false)->latest()->limit(30)->get()
            : collect();
    }
}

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
        if (Reads::isIgnoredStaffViewer()) {
            return;
        }
        if (! SchemaCache::hasTable('nahau_reading') || preg_match('/bot|crawl|spider|slurp|preview|monitor/i', (string) request()->userAgent())) {
            return;
        }
        $progress = max(0, min(100, $progress));
        $v = self::visitor();
        $userId = auth('maanuser')->id();
        $hasUserCol = SchemaCache::hasColumn('nahau_reading', 'maanuser_id');
        $hasLastCol = SchemaCache::hasColumn('nahau_reading', 'last_progress');
        $hasDismissCol = SchemaCache::hasColumn('nahau_reading', 'dismissed_at');

        $row = null;
        if ($userId && $hasUserCol) {
            $row = DB::table('nahau_reading')
                ->where('news_id', $newsId)
                ->where('maanuser_id', $userId)
                ->first();
        }
        if (! $row) {
            $row = DB::table('nahau_reading')
                ->where('news_id', $newsId)
                ->where('visitor', $v)
                ->first();
        }

        if ($row) {
            $upd = [
                'progress' => max((int) $row->progress, $progress),
                'last_seen_at' => now(),
            ];
            if ($userId && $hasUserCol && empty($row->maanuser_id)) {
                $upd['maanuser_id'] = $userId;
            }
            if ($hasLastCol) {
                $upd['last_progress'] = $progress;
            }
            if ($hasDismissCol) {
                $upd['dismissed_at'] = null;
            }
            DB::table('nahau_reading')->where('id', $row->id)->update($upd);
        } else {
            $ins = [
                'news_id' => $newsId,
                'visitor' => $v,
                'progress' => $progress,
                'started_at' => now(),
                'last_seen_at' => now(),
            ];
            if ($hasUserCol) {
                $ins['maanuser_id'] = $userId;
            }
            if ($hasLastCol) {
                $ins['last_progress'] = $progress;
            }
            DB::table('nahau_reading')->insert($ins);
        }
    }

    /** Return saved scroll percentage (0..100) for resuming where the reader stopped. */
    public static function resumeProgress(int $newsId, ?int $userId = null): int
    {
        if (! SchemaCache::hasTable('nahau_reading')) {
            return 0;
        }
        $userId = $userId ?? auth('maanuser')->id();
        $hasUserCol = SchemaCache::hasColumn('nahau_reading', 'maanuser_id');
        $hasLastCol = SchemaCache::hasColumn('nahau_reading', 'last_progress');

        $row = null;
        if ($userId && $hasUserCol) {
            $row = DB::table('nahau_reading')
                ->where('news_id', $newsId)
                ->where('maanuser_id', $userId)
                ->orderByDesc('last_seen_at')
                ->first();
        }
        if (! $row) {
            $row = DB::table('nahau_reading')
                ->where('news_id', $newsId)
                ->where('visitor', self::visitor())
                ->first();
        }
        if (! $row) {
            return 0;
        }

        $val = $hasLastCol && (int) ($row->last_progress ?? 0) > 0
            ? (int) $row->last_progress
            : (int) ($row->progress ?? 0);

        return max(0, min(100, $val));
    }

    /** reading now / finished / stopped (left before the end) / rating summary */
    public static function stats(int $newsId): array
    {
        return static::bookStats([$newsId]);
    }

    /**
     * Readership statistics for a book (single story or series chapters):
     * - have read: readers who completed the full book / final chapter (progress >= 90%)
     * - stopped reading: readers who started reading any chapter but did not finish
     */
    public static function bookStats(array $newsIds): array
    {
        $out = ['now' => 0, 'read' => 0, 'stopped' => 0, 'avg' => 0.0, 'count' => 0];
        $newsIds = array_values(array_filter($newsIds));
        if (empty($newsIds)) {
            return $out;
        }

        if (SchemaCache::hasTable('nahau_reading')) {
            $lastChapterId = end($newsIds);

            // Visitors who completed the last chapter
            $completedVisitors = DB::table('nahau_reading')
                ->where('news_id', $lastChapterId)
                ->where('progress', '>=', self::DONE_AT)
                ->pluck('visitor')
                ->unique();
            $out['read'] = $completedVisitors->count();

            // All visitors who started reading any chapter in this book
            $startedVisitors = DB::table('nahau_reading')
                ->whereIn('news_id', $newsIds)
                ->pluck('visitor')
                ->unique();

            // Stopped reading = started any chapter, but did not finish the last chapter
            $out['stopped'] = max(0, $startedVisitors->diff($completedVisitors)->count());
        }

        if (SchemaCache::hasTable('nahau_reviews')) {
            $agg = DB::table('nahau_reviews')
                ->whereIn('news_id', $newsIds)
                ->where('hidden', false)
                ->selectRaw('COUNT(*) as cnt, COALESCE(AVG(stars), 0) as avg_stars')
                ->first();
            $out['count'] = (int) ($agg->cnt ?? 0);
            $out['avg'] = $out['count'] > 0 ? round((float) ($agg->avg_stars ?? 0), 1) : 0.0;
        }

        return $out;
    }

    public static function reviews(int $newsId)
    {
        return SchemaCache::hasTable('nahau_reviews')
            ? NahauReview::with('user')->where('news_id', $newsId)->where('hidden', false)->latest()->limit(30)->get()
            : collect();
    }
}

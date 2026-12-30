<?php

namespace App\Nahau;

use App\Models\Maanuser;
use App\Models\NahauStoryMeta;
use App\Models\News;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Story-level unique viewer tracking (cross-chapter & cross-environment deduplication).
 * A reader is counted ONCE per story as soon as they start reading (even if they do not
 * finish every chapter), and the unified story viewer total is displayed consistently
 * across the story card, story summary page, and every chapter of the story.
 */
class Reads
{
    public static function record(int $newsId, ?string $lang): void
    {
        static::recordUniqueView($newsId, $lang);
    }

    /**
     * Resolve all chapter news IDs belonging to the same story/series.
     *
     * @return array<int>
     */
    public static function storyChapterIds(int $newsId, ?int $seriesId = null): array
    {
        if ($seriesId === null && Schema::hasTable('nahau_story_meta')) {
            $seriesId = NahauStoryMeta::where('news_id', $newsId)->value('series_id');
            $seriesId = $seriesId ? (int) $seriesId : null;
        }

        if ($seriesId && Schema::hasTable('nahau_story_meta')) {
            $ids = NahauStoryMeta::where('series_id', $seriesId)
                ->pluck('news_id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all();
            if (! in_array($newsId, $ids, true) && $newsId > 0) {
                $ids[] = $newsId;
            }

            return $ids ?: [$newsId];
        }

        return [$newsId];
    }

    /**
     * Unified unique viewer count for the entire story (deduplicated across chapters).
     */
    public static function storyViewersCount(int $newsId, ?int $seriesId = null): int
    {
        $storyIds = static::storyChapterIds($newsId, $seriesId);
        $sumNewsViewers = (int) News::whereIn('id', $storyIds)->sum('viewers');

        if (! Schema::hasTable('nahau_reads')) {
            return $sumNewsViewers;
        }

        $rawReads = (int) DB::table('nahau_reads')->whereIn('news_id', $storyIds)->count();
        if ($rawReads === 0) {
            return $sumNewsViewers;
        }

        $hasViewerUserCol = Schema::hasColumn('nahau_reads', 'viewer_user_id');
        $distinctExpr = $hasViewerUserCol
            ? "COUNT(DISTINCT COALESCE(CONCAT('m:', maanuser_id), CONCAT('u:', viewer_user_id), CONCAT('v:', visitor)))"
            : "COUNT(DISTINCT COALESCE(CONCAT('m:', maanuser_id), CONCAT('v:', visitor)))";

        $distinctReads = (int) DB::table('nahau_reads')
            ->whereIn('news_id', $storyIds)
            ->selectRaw("{$distinctExpr} as cnt")
            ->value('cnt');

        // Subtract any historical per-chapter duplicates so the total reflects unique story viewers
        $duplicates = max(0, $rawReads - $distinctReads);

        return max($distinctReads, $sumNewsViewers - $duplicates);
    }

    /**
     * Record a unique story visit when a reader clicks "Start reading" / enters any chapter.
     * Deduplicated across ALL chapters of the story and across environments (web/mobile/PWA)
     * by authenticated account (including matching email across reader/staff guards) or visitor hash.
     */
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

            $seriesId = Schema::hasTable('nahau_story_meta')
                ? NahauStoryMeta::where('news_id', $newsId)->value('series_id')
                : null;
            $seriesId = $seriesId ? (int) $seriesId : null;
            $storyIds = static::storyChapterIds($newsId, $seriesId);
            $storyScopeKey = $seriesId ? ('s_' . $seriesId) : ('n_' . $newsId);

            $visitor = substr(hash('sha256', config('app.key').'|'.$r->ip().'|'.$r->userAgent()), 0, 32);
            $maanuser = auth('maanuser')->user();
            $staffUser = (! $maanuser && auth('web')->check()) ? auth('web')->user() : null;
            $maanuserId = $maanuser ? (int) $maanuser->id : null;
            $staffUserId = $staffUser ? (int) $staffUser->id : null;
            $hasViewerUserCol = Schema::hasColumn('nahau_reads', 'viewer_user_id');

            // Cross-guard email link so the same person is never counted twice if switching accounts/environments
            $linkedStaffId = null;
            $linkedReaderId = null;
            if ($maanuser && ! empty($maanuser->email) && $hasViewerUserCol) {
                $linkedStaffId = User::whereRaw('LOWER(email) = ?', [strtolower((string) $maanuser->email)])->value('id');
                $linkedStaffId = $linkedStaffId ? (int) $linkedStaffId : null;
            } elseif ($staffUser && ! empty($staffUser->email)) {
                $linkedReaderId = Maanuser::whereRaw('LOWER(email) = ?', [strtolower((string) $staffUser->email)])->value('id');
                $linkedReaderId = $linkedReaderId ? (int) $linkedReaderId : null;
            }

            $sessionKey = $maanuserId
                ? ('nh_story_viewed_' . $storyScopeKey . '_m_' . $maanuserId)
                : ($staffUserId ? ('nh_story_viewed_' . $storyScopeKey . '_s_' . $staffUserId) : ('nh_story_viewed_' . $storyScopeKey . '_g'));

            if (session()->has($sessionKey)) {
                return false;
            }

            // Check if this exact user (or anonymous visitor) has already visited ANY chapter of this story
            $existsQuery = DB::table('nahau_reads')->whereIn('news_id', $storyIds);
            if ($maanuserId) {
                $alreadyViewed = $existsQuery->where(function ($w) use ($maanuserId, $linkedStaffId, $hasViewerUserCol, $visitor) {
                    $w->where('maanuser_id', $maanuserId);
                    if ($hasViewerUserCol && $linkedStaffId) {
                        $w->orWhere('viewer_user_id', $linkedStaffId);
                    }
                    $w->orWhere(function ($anon) use ($visitor, $hasViewerUserCol) {
                        $anon->where('visitor', $visitor)->whereNull('maanuser_id');
                        if ($hasViewerUserCol) {
                            $anon->whereNull('viewer_user_id');
                        }
                    });
                })->exists();
            } elseif ($staffUserId && $hasViewerUserCol) {
                $alreadyViewed = $existsQuery->where(function ($w) use ($staffUserId, $linkedReaderId, $visitor) {
                    $w->where('viewer_user_id', $staffUserId);
                    if ($linkedReaderId) {
                        $w->orWhere('maanuser_id', $linkedReaderId);
                    }
                    $w->orWhere(function ($anon) use ($visitor) {
                        $anon->where('visitor', $visitor)->whereNull('viewer_user_id')->whereNull('maanuser_id');
                    });
                })->exists();
            } else {
                $alreadyViewed = $existsQuery->where('visitor', $visitor)->exists();
            }

            session()->put($sessionKey, true);

            if ($alreadyViewed) {
                // Attach authenticated user ID onto an earlier anonymous story view row if missing
                if ($maanuserId) {
                    DB::table('nahau_reads')
                        ->whereIn('news_id', $storyIds)
                        ->where('visitor', $visitor)
                        ->whereNull('maanuser_id')
                        ->update(['maanuser_id' => $maanuserId]);
                } elseif ($staffUserId && $hasViewerUserCol) {
                    DB::table('nahau_reads')
                        ->whereIn('news_id', $storyIds)
                        ->where('visitor', $visitor)
                        ->whereNull('viewer_user_id')
                        ->update(['viewer_user_id' => $staffUserId]);
                }

                return false;
            }

            // Genuinely unique new story viewer: increment viewers count ONCE for the story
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
            if (Schema::hasColumn('nahau_reads', 'device_type')) {
                $payload['device_type'] = ClientTelemetry::deviceType($r->userAgent());
            }
            if (Schema::hasColumn('nahau_reads', 'traffic_source')) {
                $payload['traffic_source'] = ClientTelemetry::trafficSource($r);
            }
            DB::table('nahau_reads')->insert($payload);

            return true;
        } catch (\Throwable $e) {
            // analytics must never break a story page
            return false;
        }
    }
}

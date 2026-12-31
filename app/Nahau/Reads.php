<?php

namespace App\Nahau;

use App\Models\Maanuser;
use App\Models\NahauStoryMeta;
use App\Models\News;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Story-level unique viewer tracking (cross-chapter & cross-environment deduplication).
 * A reader is counted ONCE per story as soon as they start reading (even if they do not
 * finish every chapter), and the unified story viewer total is displayed consistently
 * across the story card, story summary page, and every chapter of the story.
 *
 * Internal editorial/admin staff roles (Administrator, Editor-in-Chief, Section Editor,
 * Translator) are strictly ignored in ALL book/story view tracking and viewer displays.
 */
class Reads
{
    /** Role letters that must NEVER be tracked as book viewers or shown in viewer lists. */
    public const IGNORED_STAFF_LETTERS = ['A', 'E', 'S', 'T'];

    /** @var array<string, bool> */
    private static array $ignoredViewerMemo = [];

    /** @var array{user_ids: array<int>, emails: array<string>, maanuser_ids: array<int>}|null */
    private static ?array $ignoredStaffLookupMemo = null;

    public static function clearStaticCache(): void
    {
        self::$ignoredViewerMemo = [];
        self::$ignoredStaffLookupMemo = null;
    }

    /**
     * Check whether the currently authenticated user (on either guard) belongs to
     * an internal staff role (Administrator, Editor-in-Chief, Section Editor, Translator).
     */
    public static function isIgnoredStaffViewer(): bool
    {
        $webUser = auth('web')->user();
        $readerUser = auth('maanuser')->user();

        if (! $webUser && ! $readerUser) {
            return false;
        }

        $memoKey = ($webUser ? 'w:' . $webUser->getAuthIdentifier() : 'w:0')
            . '|'
            . ($readerUser ? 'm:' . $readerUser->getAuthIdentifier() : 'm:0');

        if (array_key_exists($memoKey, self::$ignoredViewerMemo)) {
            return self::$ignoredViewerMemo[$memoKey];
        }

        if ($webUser instanceof User) {
            $letter = Panel::letter($webUser);
            if ($letter !== null && in_array($letter, self::IGNORED_STAFF_LETTERS, true)) {
                return self::$ignoredViewerMemo[$memoKey] = true;
            }
        }

        if ($readerUser && ! empty($readerUser->email)) {
            $emailLower = strtolower(trim((string) $readerUser->email));
            if ($emailLower !== '') {
                $linkedStaff = User::with('roles:id,slug')
                    ->whereRaw('LOWER(email) = ?', [$emailLower])
                    ->first(['id', 'email', 'user_type']);
                if ($linkedStaff) {
                    $letter = Panel::letter($linkedStaff);
                    if ($letter !== null && in_array($letter, self::IGNORED_STAFF_LETTERS, true)) {
                        return self::$ignoredViewerMemo[$memoKey] = true;
                    }
                }
            }
        }

        return self::$ignoredViewerMemo[$memoKey] = false;
    }

    /**
     * Resolve all user IDs, emails, and linked reader IDs belonging to ignored staff roles
     * (Administrator, Editor-in-Chief, Section Editor, Translator) so historical views by
     * internal staff are excluded from story viewer counts and card viewer strips.
     *
     * @return array{user_ids: array<int>, emails: array<string>, maanuser_ids: array<int>}
     */
    public static function ignoredStaffLookup(): array
    {
        if (self::$ignoredStaffLookupMemo !== null && ! app()->runningUnitTests()) {
            return self::$ignoredStaffLookupMemo;
        }

        $userIds = [];
        $emails = [];

        try {
            $staffUsers = User::with('roles:id,slug')->get(['id', 'email', 'user_type']);
            foreach ($staffUsers as $u) {
                $letter = Panel::letter($u);
                if ($letter !== null && in_array($letter, self::IGNORED_STAFF_LETTERS, true)) {
                    $userIds[] = (int) $u->id;
                    $em = strtolower(trim((string) ($u->email ?? '')));
                    if ($em !== '') {
                        $emails[$em] = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            // fail-safe
        }

        $emailList = array_keys($emails);
        $maanuserIds = [];
        if (! empty($emailList) && SchemaCache::hasTable('maanusers')) {
            try {
                $placeholders = implode(',', array_fill(0, count($emailList), '?'));
                $maanuserIds = DB::table('maanusers')
                    ->whereRaw("LOWER(email) IN ({$placeholders})", $emailList)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->filter(fn ($id) => $id > 0)
                    ->values()
                    ->all();
            } catch (\Throwable $e) {
                // fail-safe
            }
        }

        $result = [
            'user_ids' => array_values(array_unique($userIds)),
            'emails' => $emailList,
            'maanuser_ids' => array_values(array_unique($maanuserIds)),
        ];

        if (! app()->runningUnitTests()) {
            self::$ignoredStaffLookupMemo = $result;
        }

        return $result;
    }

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
        if ($seriesId === null && SchemaCache::hasTable('nahau_story_meta')) {
            $seriesId = NahauStoryMeta::where('news_id', $newsId)->value('series_id');
            $seriesId = $seriesId ? (int) $seriesId : null;
        }

        if ($seriesId && SchemaCache::hasTable('nahau_story_meta')) {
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
     * Unified unique viewer count for the entire story (deduplicated across chapters
     * and excluding internal staff roles: Administrator, Editor-in-Chief, Section Editor, Translator).
     */
    public static function storyViewersCount(int $newsId, ?int $seriesId = null): int
    {
        $storyIds = static::storyChapterIds($newsId, $seriesId);
        $sumNewsViewers = (int) News::whereIn('id', $storyIds)->sum('viewers');

        if (! SchemaCache::hasTable('nahau_reads')) {
            return $sumNewsViewers;
        }

        $rawReads = (int) DB::table('nahau_reads')->whereIn('news_id', $storyIds)->count();
        if ($rawReads === 0) {
            return $sumNewsViewers;
        }

        $hasViewerUserCol = SchemaCache::hasColumn('nahau_reads', 'viewer_user_id');
        $ignored = static::ignoredStaffLookup();
        $ignoredUserIds = $ignored['user_ids'];
        $ignoredMaanIds = $ignored['maanuser_ids'];

        $filteredQuery = DB::table('nahau_reads')->whereIn('news_id', $storyIds);
        if ($hasViewerUserCol && ! empty($ignoredUserIds)) {
            $filteredQuery->where(function ($q) use ($ignoredUserIds) {
                $q->whereNull('viewer_user_id')
                  ->orWhereNotIn('viewer_user_id', $ignoredUserIds);
            });
        }
        if (! empty($ignoredMaanIds)) {
            $filteredQuery->where(function ($q) use ($ignoredMaanIds) {
                $q->whereNull('maanuser_id')
                  ->orWhereNotIn('maanuser_id', $ignoredMaanIds);
            });
        }

        $validRawReads = (int) (clone $filteredQuery)->count();
        $ignoredRowsCount = max(0, $rawReads - $validRawReads);

        $distinctExpr = $hasViewerUserCol
            ? "COUNT(DISTINCT COALESCE(CONCAT('m:', maanuser_id), CONCAT('u:', viewer_user_id), CONCAT('v:', visitor)))"
            : "COUNT(DISTINCT COALESCE(CONCAT('m:', maanuser_id), CONCAT('v:', visitor)))";

        $distinctReads = $validRawReads > 0
            ? (int) (clone $filteredQuery)->selectRaw("{$distinctExpr} as cnt")->value('cnt')
            : 0;

        // Subtract any historical per-chapter duplicates and ignored staff rows
        $duplicates = max(0, $validRawReads - $distinctReads);

        return max($distinctReads, max(0, $sumNewsViewers - $duplicates - $ignoredRowsCount));
    }

    /**
     * Record a unique story visit when a reader clicks "Start reading" / enters any chapter.
     * Deduplicated across ALL chapters of the story and across environments (web/mobile/PWA)
     * by authenticated account or visitor hash.
     * Completely ignores Administrator, Editor-in-Chief, Section Editor, and Translator roles.
     */
    public static function recordUniqueView(int $newsId, ?string $lang = null): bool
    {
        try {
            if (static::isIgnoredStaffViewer()) {
                return false;
            }

            $r = request();
            if ($r->isMethod('HEAD') || preg_match('/bot|crawl|spider|slurp|preview|monitor/i', (string) $r->userAgent())) {
                return false;
            }
            if (! SchemaCache::hasTable('nahau_reads')) {
                return false;
            }

            $seriesId = SchemaCache::hasTable('nahau_story_meta')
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
            $hasViewerUserCol = SchemaCache::hasColumn('nahau_reads', 'viewer_user_id');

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
            if (SchemaCache::hasColumn('nahau_reads', 'device_type')) {
                $payload['device_type'] = ClientTelemetry::deviceType($r->userAgent());
            }
            if (SchemaCache::hasColumn('nahau_reads', 'traffic_source')) {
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

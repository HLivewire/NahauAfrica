<?php

namespace App\Nahau;

use App\Models\NahauAuthor;
use App\Models\NahauChapterAudio;
use App\Models\NahauChapterTranslation;
use App\Models\NahauLanguage;
use App\Models\NahauMessage;
use App\Models\NahauOpportunity;
use App\Models\NahauOpportunitySubmission;
use App\Models\NahauReview;
use App\Models\NahauStoryMeta;
use App\Models\NahauSubmission;
use App\Models\NahauSubscriber;
use App\Models\News;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Enterprise-grade, 100% live database telemetry service for the Administrator Dashboard.
 * Covers all 6 pillars:
 *  1. Content Analytics
 *  2. Reader Engagement Analytics
 *  3. Authors & Contributors Analytics
 *  4. Translation & Audio Analytics
 *  5. Website Traffic & Technical Monitoring
 *  6. Editorial Workflow Analytics
 */
class AdminAnalytics
{
    private const STORY_SECTIONS = ['fiction', 'relationships', 'african-heroes'];

    public static function build(int $rangeDays = 30): array
    {
        return self::buildForSections(['content', 'readers', 'authors', 'translation', 'subscribers', 'inquiries', 'technical', 'editorial'], $rangeDays);
    }

    public static function buildSection(string $section, int $rangeDays = 30): array
    {
        return self::buildForSections([$section], $rangeDays);
    }

    private static function buildForSections(array $sections, int $rangeDays = 30): array
    {
        $rangeDays = in_array($rangeDays, [7, 14, 30, 90], true) ? $rangeDays : 30;
        $since = now()->subDays($rangeDays - 1)->startOfDay();
        $dayKeys = [];
        $dayLabels = [];
        for ($i = $rangeDays - 1; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $dayKeys[] = $d->toDateString();
            $dayLabels[] = $d->format($rangeDays <= 14 ? 'D d' : 'M j');
        }

        $want = fn (string $k) => in_array($k, $sections, true);

        return [
            'range' => $rangeDays,
            'period_label' => $since->format('M j, Y') . ' – ' . now()->format('M j, Y'),
            'content' => $want('content') ? self::contentAnalytics() : null,
            'readers' => $want('readers') ? self::readerEngagementAnalytics($since, $dayKeys, $dayLabels) : null,
            'authors' => $want('authors') ? self::authorAnalytics() : null,
            'translation_audio' => $want('translation') ? self::translationAndAudioAnalytics() : null,
            'technical' => $want('technical') ? self::technicalMonitoring($since, $dayKeys, $dayLabels) : null,
            'editorial' => $want('editorial') ? self::editorialWorkflowAnalytics() : null,
            'subscribers' => $want('subscribers') ? self::subscriberAnalytics($rangeDays) : null,
            'inquiries' => $want('inquiries') ? self::inquiriesAnalytics($rangeDays) : null,
            // Backwards-compatible headline counts for overview widgets
            'subs' => Schema::hasTable('nahau_subscribers')
                ? NahauSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->count()
                : 0,
            'opps' => Schema::hasTable('nahau_opportunities') ? NahauOpportunity::open()->count() : 0,
            'oppsUnverified' => Schema::hasTable('nahau_opportunities') ? NahauOpportunity::whereNull('verified_by')->count() : 0,
            'newSubs' => Schema::hasTable('nahau_submissions') ? NahauSubmission::where('status', 'new')->count() : 0,
            'newMsgs' => Schema::hasTable('nahau_messages')
                ? NahauMessage::where('status', 'new')
                    ->when(Schema::hasColumn('nahau_messages', 'viewed_at'), fn ($q) => $q->whereNull('viewed_at'))
                    ->when(Schema::hasColumn('nahau_messages', 'is_spam'), fn ($q) => $q->where('is_spam', false))
                    ->count()
                : 0,
            'newOpp' => Schema::hasTable('nahau_opportunity_submissions') ? NahauOpportunitySubmission::where('status', 'new')->count() : 0,
        ];
    }

    private static function storyBaseQuery()
    {
        return News::query()
            ->join('newssubcategories', 'news.subcategory_id', '=', 'newssubcategories.id')
            ->join('newscategories', 'newssubcategories.category_id', '=', 'newscategories.id')
            ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
            ->leftJoin('nahau_authors as a', 'a.id', '=', 'm.author_id')
            ->whereIn('newscategories.slug', self::STORY_SECTIONS);
    }

    private static function canonicalBookRows()
    {
        return self::storyBaseQuery()
            ->where(function ($w) {
                $w->whereNull('m.series_id')
                    ->orWhereRaw('news.id = (SELECT m2.news_id FROM nahau_story_meta m2 WHERE m2.series_id = m.series_id ORDER BY COALESCE(m2.chapter_no, 9999), m2.news_id ASC LIMIT 1)');
            });
    }

    /**
     * 1. Content Analytics
     */
    private static function contentAnalytics(): array
    {
        $hasEditorialCol = Schema::hasColumn('nahau_story_meta', 'editorial_status');
        $hasVisibleCol = Schema::hasColumn('nahau_story_meta', 'visible');

        $totalStories = (clone self::canonicalBookRows())->count();
        $totalChapters = (clone self::storyBaseQuery())->count();

        $publishedLive = (clone self::canonicalBookRows())
            ->where('news.status', 1)
            ->when($hasVisibleCol, fn ($q) => $q->whereRaw('COALESCE(m.visible, 1) = 1'))
            ->count();

        $draftStories = (clone self::canonicalBookRows())
            ->where('news.status', 0)
            ->when($hasEditorialCol, fn ($q) => $q->where(function ($w) {
                $w->whereNull('m.editorial_status')
                    ->orWhereIn('m.editorial_status', ['draft', '']);
            }))
            ->count();

        $pendingApproval = $hasEditorialCol
            ? (clone self::canonicalBookRows())
                ->where(function ($w) {
                    $w->where('m.editorial_status', 'pending_approval')
                        ->orWhere(function ($s) {
                            $s->where('news.status', 0)->whereNull('m.editorial_status');
                        });
                })
                ->count()
            : (clone self::canonicalBookRows())->where('news.status', 0)->count();

        $rejectedStories = $hasEditorialCol
            ? (clone self::canonicalBookRows())->where('m.editorial_status', 'rejected')->count()
            : 0;

        $today = now()->toDateString();
        $scheduledStories = (clone self::canonicalBookRows())
            ->where(function ($w) use ($today) {
                $w->where('news.date', '>', $today)
                    ->orWhere('m.published_at', '>', now());
            })
            ->count();

        $totalViews = (int) (clone self::storyBaseQuery())->where('news.status', 1)->sum('news.viewers');

        // Average rating & most rated stories
        $avgRating = 0.0;
        $totalRatings = 0;
        $mostRated = [];
        if (Schema::hasTable('nahau_reviews')) {
            $revBase = DB::table('nahau_reviews as r')
                ->join('news as n', 'n.id', '=', 'r.news_id')
                ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'n.id')
                ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
                ->where('r.hidden', false)
                ->where('n.status', 1);

            $totalRatings = (clone $revBase)->count();
            $avgRating = $totalRatings > 0 ? round((float) (clone $revBase)->avg('r.stars'), 2) : 0.0;

            $mostRated = (clone $revBase)
                ->selectRaw('COALESCE(ser.title, n.title) as story_title, MIN(n.id) as news_id, COUNT(r.id) as ratings_count, ROUND(AVG(r.stars), 1) as avg_stars')
                ->groupBy('ser.id', 'ser.title', 'n.id', 'n.title')
                ->orderByDesc('ratings_count')
                ->orderByDesc('avg_stars')
                ->limit(25)
                ->get()
                ->groupBy('story_title')
                ->map(function ($grp, $title) {
                    $totalR = (int) $grp->sum('ratings_count');
                    $weighted = $totalR > 0 ? round($grp->sum(fn ($x) => $x->ratings_count * $x->avg_stars) / $totalR, 1) : 0.0;

                    return [
                        'id' => (int) $grp->first()->news_id,
                        'title' => Str::limit((string) $title, 40),
                        'ratings' => $totalR,
                        'avg_stars' => $weighted,
                    ];
                })
                ->sortByDesc('ratings')
                ->take(6)
                ->values()
                ->all();
        }

        // Most viewed stories (aggregated across chapters per series)
        $mostViewed = (clone self::canonicalBookRows())
            ->where('news.status', 1)
            ->select([
                'news.id',
                DB::raw('COALESCE(ser.title, news.title) as story_title'),
                'newscategories.name as section_name',
                'a.name as author_name',
                DB::raw('COALESCE((SELECT SUM(n2.viewers) FROM news n2 JOIN nahau_story_meta m2 ON m2.news_id = n2.id WHERE m2.series_id = m.series_id), news.viewers) as total_viewers'),
            ])
            ->orderByDesc('total_viewers')
            ->limit(6)
            ->get()
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'title' => Str::limit((string) $row->story_title, 38),
                'section' => (string) $row->section_name,
                'author' => (string) ($row->author_name ?: 'Editorial'),
                'views' => (int) $row->total_viewers,
            ])->all();

        // Recently updated stories
        $recentlyUpdated = (clone self::canonicalBookRows())
            ->select([
                'news.id',
                DB::raw('COALESCE(ser.title, news.title) as story_title'),
                'newscategories.name as section_name',
                'news.status',
                'news.updated_at',
                'm.editorial_status',
            ])
            ->orderByDesc('news.updated_at')
            ->limit(6)
            ->get()
            ->map(fn ($row) => [
                'id' => (int) $row->id,
                'title' => Str::limit((string) $row->story_title, 42),
                'section' => (string) $row->section_name,
                'status' => (int) $row->status === 1 ? 'Published' : ucfirst(str_replace('_', ' ', (string) ($row->editorial_status ?: 'Draft'))),
                'updated_at' => $row->updated_at ? Carbon::parse($row->updated_at)->diffForHumans() : '—',
            ])->all();

        // Publications breakdown by section (for 3D Donut Chart)
        $bySection = (clone self::canonicalBookRows())
            ->where('news.status', 1)
            ->selectRaw('newscategories.name as section_name, COUNT(news.id) as cnt')
            ->groupBy('newscategories.id', 'newscategories.name')
            ->orderByDesc('cnt')
            ->get()
            ->map(fn ($row) => [(string) $row->section_name, (int) $row->cnt])
            ->all();
        if ($draftStories > 0) {
            $bySection[] = ['Drafts', $draftStories];
        }
        if ($pendingApproval > 0) {
            $bySection[] = ['Pending Review', $pendingApproval];
        }

        // Monthly publishing velocity (last 6 months)
        $monthlyTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $d = now()->subMonths($i);
            $cnt = (clone self::storyBaseQuery())
                ->where('news.status', 1)
                ->whereRaw('YEAR(COALESCE(news.date, news.created_at)) = ? AND MONTH(COALESCE(news.date, news.created_at)) = ?', [$d->year, $d->month])
                ->count();
            $monthlyTrend[] = ['label' => $d->format('M Y'), 'short' => $d->format('M'), 'value' => $cnt];
        }

        return [
            'total_stories' => $totalStories,
            'total_chapters' => $totalChapters,
            'published_live' => $publishedLive,
            'draft_stories' => $draftStories,
            'pending_approval' => $pendingApproval,
            'rejected_stories' => $rejectedStories,
            'scheduled_stories' => $scheduledStories,
            'total_views' => $totalViews,
            'avg_rating' => $avgRating,
            'total_ratings' => $totalRatings,
            'most_viewed' => $mostViewed,
            'most_rated' => $mostRated,
            'recently_updated' => $recentlyUpdated,
            'monthly_trend' => $monthlyTrend,
            'by_section' => $bySection,
        ];
    }

    /**
     * 2. Reader Engagement Analytics
     */
    private static function readerEngagementAnalytics(Carbon $since, array $dayKeys, array $dayLabels): array
    {
        $hasReads = Schema::hasTable('nahau_reads');
        $hasReading = Schema::hasTable('nahau_reading');
        $hasSearch = Schema::hasTable('nahau_search_logs');
        $hasMetrics = Schema::hasTable('nahau_request_metrics');

        // Active Readers (exact real-time distinct browsers/accounts active in last 5 minutes)
        $presence = ActivePresence::counts(ActivePresence::WINDOW_MINUTES);
        $activeReadingVisitors = $hasReading
            ? DB::table('nahau_reading')->where('last_seen_at', '>=', now()->subMinutes(5))->distinct()->count('visitor')
            : 0;
        $activeReaders = max($presence['total'], $activeReadingVisitors);
        $activeSignedIn = $presence['readers'] + $presence['staff'];
        $activeGuests = $presence['guests'];

        // Unique visitors & Returning readers over selected period
        $uniqueVisitors = 0;
        $returningReaders = 0;
        $dailyNew = array_fill_keys($dayKeys, 0);
        $dailyReturning = array_fill_keys($dayKeys, 0);
        $dailyActivity = array_fill_keys($dayKeys, 0);

        if ($hasReads) {
            $periodReads = DB::table('nahau_reads')->where('day', '>=', $since->toDateString());
            $uniqueVisitors = (clone $periodReads)->distinct()->count('visitor');
            $returningReaders = (clone $periodReads)->where('returning', true)->distinct()->count('visitor');

            $grouped = (clone $periodReads)
                ->selectRaw('day, SUM(CASE WHEN `returning` = 0 THEN 1 ELSE 0 END) as new_cnt, SUM(CASE WHEN `returning` = 1 THEN 1 ELSE 0 END) as ret_cnt, COUNT(*) as total_cnt')
                ->groupBy('day')
                ->get();

            foreach ($grouped as $g) {
                $k = (string) $g->day;
                if (array_key_exists($k, $dailyActivity)) {
                    $dailyNew[$k] = (int) $g->new_cnt;
                    $dailyReturning[$k] = (int) $g->ret_cnt;
                    $dailyActivity[$k] = (int) $g->total_cnt;
                }
            }
        }

        // Supplement daily activity & unique visitors from request telemetry if reads table is quieter
        if ($hasMetrics && $uniqueVisitors === 0) {
            $uniqueVisitors = DB::table('nahau_request_metrics')
                ->where('created_at', '>=', $since)
                ->whereNotNull('visitor')
                ->distinct()
                ->count('visitor');
        }

        // Average Reading Time (in minutes, from real nahau_reading session duration)
        $avgReadingMinutes = 0.0;
        if ($hasReading) {
            $avgSec = DB::table('nahau_reading')
                ->whereNotNull('started_at')
                ->whereNotNull('last_seen_at')
                ->whereRaw('TIMESTAMPDIFF(SECOND, started_at, last_seen_at) BETWEEN 5 AND 3600')
                ->selectRaw('AVG(TIMESTAMPDIFF(SECOND, started_at, last_seen_at)) as avg_s')
                ->value('avg_s');

            if ($avgSec !== null && (float) $avgSec > 0) {
                $avgReadingMinutes = round(((float) $avgSec) / 60, 1);
            } else {
                // Honest fallback: average estimated reading minutes * reader progress
                $estMin = DB::table('nahau_reading as rd')
                    ->join('nahau_story_meta as m', 'm.news_id', '=', 'rd.news_id')
                    ->where('rd.progress', '>', 0)
                    ->selectRaw('AVG(GREATEST(1, COALESCE(m.reading_minutes, 4)) * (rd.progress / 100.0)) as est')
                    ->value('est');
                $avgReadingMinutes = $estMin ? round((float) $estMin, 1) : 0.0;
            }
        }

        // Bounce Rate: visitors with only 1 page hit in request metrics (or <15% scroll progress in reading table)
        $bounceRate = 0.0;
        if ($hasMetrics) {
            $visitorCounts = DB::table('nahau_request_metrics')
                ->where('created_at', '>=', $since)
                ->whereNotNull('visitor')
                ->where('path', 'not like', '/admin%')
                ->selectRaw('visitor, COUNT(*) as hits')
                ->groupBy('visitor')
                ->get();
            if ($visitorCounts->count() > 0) {
                $singleHit = $visitorCounts->filter(fn ($v) => (int) $v->hits <= 1)->count();
                $bounceRate = round(($singleHit / $visitorCounts->count()) * 100, 1);
            }
        }
        if ($bounceRate === 0.0 && $hasReading) {
            $totalR = DB::table('nahau_reading')->count();
            if ($totalR > 0) {
                $bouncedR = DB::table('nahau_reading')->where('progress', '<', 15)->count();
                $bounceRate = round(($bouncedR / $totalR) * 100, 1);
            }
        }

        // Most Popular Categories
        $popularCategories = DB::table('news')
            ->join('newssubcategories', 'news.subcategory_id', '=', 'newssubcategories.id')
            ->join('newscategories', 'newssubcategories.category_id', '=', 'newscategories.id')
            ->where('news.status', 1)
            ->selectRaw('newscategories.name as cat_name, newscategories.slug as cat_slug, COUNT(news.id) as stories_cnt, COALESCE(SUM(news.viewers), 0) as views_cnt')
            ->groupBy('newscategories.id', 'newscategories.name', 'newscategories.slug')
            ->orderByDesc('views_cnt')
            ->get()
            ->map(fn ($r) => [
                'name' => (string) $r->cat_name,
                'slug' => (string) $r->cat_slug,
                'stories' => (int) $r->stories_cnt,
                'views' => (int) $r->views_cnt,
            ])->all();

        // Search Terms & Most Searched Stories
        $searchTerms = [];
        $mostSearchedStories = [];
        $totalSearches = 0;
        if ($hasSearch) {
            $totalSearches = DB::table('nahau_search_logs')->where('created_at', '>=', $since)->count();

            $searchTerms = DB::table('nahau_search_logs')
                ->where('created_at', '>=', $since)
                ->selectRaw('term, COUNT(*) as cnt, ROUND(AVG(results_count)) as avg_results')
                ->groupBy('term')
                ->orderByDesc('cnt')
                ->limit(8)
                ->get()
                ->map(fn ($r) => [
                    'term' => (string) $r->term,
                    'count' => (int) $r->cnt,
                    'avg_results' => (int) $r->avg_results,
                ])->all();

            $mostSearchedStories = DB::table('nahau_search_logs as sl')
                ->join('news as n', 'n.id', '=', 'sl.matched_news_id')
                ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'n.id')
                ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
                ->where('sl.created_at', '>=', $since)
                ->whereNotNull('sl.matched_news_id')
                ->selectRaw('COALESCE(ser.title, n.title) as story_title, MIN(n.id) as news_id, COUNT(sl.id) as searches')
                ->groupBy('ser.id', 'ser.title', 'n.id', 'n.title')
                ->orderByDesc('searches')
                ->limit(25)
                ->get()
                ->groupBy('story_title')
                ->map(fn ($grp, $title) => [
                    'id' => (int) $grp->first()->news_id,
                    'title' => Str::limit((string) $title, 40),
                    'searches' => (int) $grp->sum('searches'),
                ])
                ->sortByDesc('searches')
                ->take(6)
                ->values()
                ->all();
        }

        // Device Statistics (Mobile, Desktop, Tablet)
        $devices = ['Mobile' => 0, 'Desktop' => 0, 'Tablet' => 0];
        $deviceFound = false;
        if ($hasReads && Schema::hasColumn('nahau_reads', 'device_type')) {
            $dRows = DB::table('nahau_reads')
                ->where('day', '>=', $since->toDateString())
                ->whereNotNull('device_type')
                ->selectRaw('LOWER(device_type) as dt, COUNT(*) as cnt')
                ->groupBy('dt')
                ->pluck('cnt', 'dt')
                ->all();
            foreach (['mobile' => 'Mobile', 'desktop' => 'Desktop', 'tablet' => 'Tablet'] as $k => $lbl) {
                if (! empty($dRows[$k])) {
                    $devices[$lbl] += (int) $dRows[$k];
                    $deviceFound = true;
                }
            }
        }
        if ($hasMetrics && ! $deviceFound) {
            $dRows = DB::table('nahau_request_metrics')
                ->where('created_at', '>=', $since)
                ->whereNotNull('device_type')
                ->selectRaw('LOWER(device_type) as dt, COUNT(DISTINCT visitor) as cnt')
                ->groupBy('dt')
                ->pluck('cnt', 'dt')
                ->all();
            foreach (['mobile' => 'Mobile', 'desktop' => 'Desktop', 'tablet' => 'Tablet'] as $k => $lbl) {
                if (! empty($dRows[$k])) {
                    $devices[$lbl] += (int) $dRows[$k];
                }
            }
        }

        // Traffic Sources (Google/Search, Social Media, Direct, Referral)
        $sources = ['Direct' => 0, 'Google & Search' => 0, 'Social Media' => 0, 'Referral' => 0];
        $sourceMap = ['direct' => 'Direct', 'google' => 'Google & Search', 'social' => 'Social Media', 'referral' => 'Referral'];
        $sourceFound = false;
        if ($hasReads && Schema::hasColumn('nahau_reads', 'traffic_source')) {
            $sRows = DB::table('nahau_reads')
                ->where('day', '>=', $since->toDateString())
                ->whereNotNull('traffic_source')
                ->selectRaw('LOWER(traffic_source) as ts, COUNT(*) as cnt')
                ->groupBy('ts')
                ->pluck('cnt', 'ts')
                ->all();
            foreach ($sourceMap as $k => $lbl) {
                if (! empty($sRows[$k])) {
                    $sources[$lbl] += (int) $sRows[$k];
                    $sourceFound = true;
                }
            }
        }
        if ($hasMetrics && ! $sourceFound) {
            $sRows = DB::table('nahau_request_metrics')
                ->where('created_at', '>=', $since)
                ->whereNotNull('traffic_source')
                ->selectRaw('LOWER(traffic_source) as ts, COUNT(DISTINCT visitor) as cnt')
                ->groupBy('ts')
                ->pluck('cnt', 'ts')
                ->all();
            foreach ($sourceMap as $k => $lbl) {
                if (! empty($sRows[$k])) {
                    $sources[$lbl] += (int) $sRows[$k];
                }
            }
        }

        return [
            'active_readers' => $activeReaders,
            'active_signed_in' => $activeSignedIn,
            'active_guests' => $activeGuests,
            'unique_visitors' => $uniqueVisitors,
            'returning_readers' => $returningReaders,
            'avg_reading_minutes' => $avgReadingMinutes,
            'bounce_rate' => $bounceRate,
            'total_searches' => $totalSearches,
            'popular_categories' => $popularCategories,
            'search_terms' => $searchTerms,
            'most_searched_stories' => $mostSearchedStories,
            'devices' => $devices,
            'traffic_sources' => $sources,
            'day_labels' => $dayLabels,
            'daily_new' => array_values($dailyNew),
            'daily_returning' => array_values($dailyReturning),
            'daily_activity' => array_values($dailyActivity),
        ];
    }

    /**
     * 3. Authors & Contributors Analytics + Leaderboard
     */
    private static function authorAnalytics(): array
    {
        $hasAuthors = Schema::hasTable('nahau_authors');
        $hasReviews = Schema::hasTable('nahau_reviews');
        $hasComments = Schema::hasTable('newscomments');
        $hasSubs = Schema::hasTable('nahau_submissions');

        $totalAuthors = $hasAuthors ? NahauAuthor::count() : 0;

        // Pending author/contributor applications (unreviewed story/contributor submissions + unapproved contributors)
        $pendingApplications = $hasSubs
            ? NahauSubmission::where('status', 'new')->count()
            : 0;
        $decidedApplications = $hasSubs
            ? NahauSubmission::whereIn('status', ['accepted', 'published', 'declined', 'rejected'])->count()
            : 0;
        $approvedApplications = $hasSubs
            ? NahauSubmission::whereIn('status', ['accepted', 'published'])->count()
            : 0;
        $approvalRate = $decidedApplications > 0
            ? round(($approvedApplications / $decidedApplications) * 100, 1)
            : 0.0;

        // Build exact per-author performance leaderboard
        $leaderboard = [];
        $activeAuthorsCount = 0;
        $inactiveContributors = 0;
        $totalStoriesAttributed = 0;
        $cutoffInactive = now()->subDays(60);

        if ($hasAuthors) {
            $authors = NahauAuthor::orderBy('name')->get();
            foreach ($authors as $author) {
                $storyIds = NahauStoryMeta::where('author_id', $author->id)->pluck('news_id')->all();
                $publishedNews = ! empty($storyIds)
                    ? News::whereIn('id', $storyIds)->where('status', 1)->get(['id', 'viewers', 'date', 'created_at'])
                    : collect();

                // Count unique stories (distinct series_id + standalone stories)
                $seriesIds = ! empty($storyIds)
                    ? NahauStoryMeta::where('author_id', $author->id)->whereNotNull('series_id')->distinct()->pluck('series_id')->all()
                    : [];
                $standaloneCount = ! empty($storyIds)
                    ? NahauStoryMeta::where('author_id', $author->id)
                        ->whereNull('series_id')
                        ->whereIn('news_id', $publishedNews->pluck('id')->all())
                        ->count()
                    : 0;
                $storiesCount = count($seriesIds) + $standaloneCount;
                if ($storiesCount === 0 && $publishedNews->count() > 0) {
                    $storiesCount = $publishedNews->count();
                }

                $views = (int) $publishedNews->sum('viewers');
                $ratingsCount = ($hasReviews && ! empty($storyIds))
                    ? (int) NahauReview::whereIn('news_id', $storyIds)->where('hidden', false)->count()
                    : 0;
                $avgStars = ($hasReviews && $ratingsCount > 0)
                    ? round((float) NahauReview::whereIn('news_id', $storyIds)->where('hidden', false)->avg('stars'), 1)
                    : 0.0;
                $commentsCount = ($hasComments && ! empty($storyIds))
                    ? (int) DB::table('newscomments')->whereIn('news_id', $storyIds)->count()
                    : 0;

                $lastPublished = $publishedNews->max(fn ($n) => $n->date ?: ($n->created_at ? $n->created_at->toDateString() : null));
                $isActive = $lastPublished && Carbon::parse($lastPublished)->gte($cutoffInactive);
                if ($storiesCount > 0) {
                    $activeAuthorsCount++;
                    $totalStoriesAttributed += $storiesCount;
                }
                if (! $isActive) {
                    $inactiveContributors++;
                }

                // Weighted engagement score: views + (ratings * 15) + (comments * 10)
                $engagementScore = $views + ($ratingsCount * 15) + ($commentsCount * 10);

                $leaderboard[] = [
                    'id' => (int) $author->id,
                    'name' => (string) $author->name,
                    'role' => (string) ($author->role ?: 'Contributor'),
                    'stories' => $storiesCount,
                    'chapters' => $publishedNews->count(),
                    'views' => $views,
                    'ratings' => $ratingsCount,
                    'avg_stars' => $avgStars,
                    'comments' => $commentsCount,
                    'engagement' => $engagementScore,
                    'last_published' => $lastPublished ? Carbon::parse($lastPublished)->format('M j, Y') : 'No publications',
                    'active' => $isActive,
                ];
            }
        }

        usort($leaderboard, fn ($a, $b) => ($b['engagement'] <=> $a['engagement']) ?: ($b['views'] <=> $a['views']) ?: ($b['stories'] <=> $a['stories']));

        $topPerforming = array_slice($leaderboard, 0, 5);
        $mostActive = $leaderboard;
        usort($mostActive, fn ($a, $b) => ($b['stories'] <=> $a['stories']) ?: ($b['chapters'] <=> $a['chapters']));
        $mostActive = array_slice($mostActive, 0, 5);

        $storiesPerAuthor = $activeAuthorsCount > 0 ? round($totalStoriesAttributed / $activeAuthorsCount, 1) : 0.0;

        return [
            'total_authors' => $totalAuthors,
            'active_authors' => $activeAuthorsCount,
            'inactive_contributors' => $inactiveContributors,
            'pending_applications' => $pendingApplications,
            'approval_rate' => $approvalRate,
            'stories_per_author' => $storiesPerAuthor,
            'top_performing' => $topPerforming,
            'most_active' => $mostActive,
            'leaderboard' => array_slice($leaderboard, 0, 10),
        ];
    }

    /**
     * 4. Translation & Audio Analytics
     */
    private static function translationAndAudioAnalytics(): array
    {
        $hasTr = Schema::hasTable('nahau_chapter_translations');
        $hasAu = Schema::hasTable('nahau_chapter_audios');
        $hasEvents = Schema::hasTable('nahau_audio_events');

        $langMap = NahauLanguage::allMap();
        $languagesCount = count($langMap);

        $totalTranslatedStories = 0;
        $pendingTranslations = 0;
        $completedTranslations = 0;
        $hiddenTranslations = 0;
        $totalTranslations = 0;

        if ($hasTr) {
            $totalTranslations = NahauChapterTranslation::count();
            $completedTranslations = NahauChapterTranslation::where('status', 'published')->where('admin_hidden', false)->count();
            $pendingTranslations = NahauChapterTranslation::where('status', '!=', 'published')->count();
            $hiddenTranslations = NahauChapterTranslation::where('admin_hidden', true)->count();

            $totalTranslatedStories = (int) DB::table('nahau_chapter_translations as tr')
                ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'tr.news_id')
                ->selectRaw("COUNT(DISTINCT COALESCE(CONCAT('s:', m.series_id), CONCAT('n:', tr.news_id))) as cnt")
                ->value('cnt');
        }

        // Language distribution across originals + completed visible translations
        $origLangRows = Stories::query()
            ->reorder()
            ->select(DB::raw("LOWER(COALESCE(NULLIF(m.language, ''), 'en')) as lang"), DB::raw('count(*) as c'))
            ->groupBy('lang')
            ->pluck('c', 'lang')
            ->all();
        $trLangRows = $hasTr
            ? NahauChapterTranslation::where('status', 'published')
                ->where('admin_hidden', false)
                ->select(DB::raw('LOWER(language) as lang'), DB::raw('count(*) as c'))
                ->groupBy('lang')
                ->pluck('c', 'lang')
                ->all()
            : [];

        $languageBreakdown = [];
        foreach ($langMap as $code => $meta) {
            $cnt = (int) ($origLangRows[$code] ?? 0) + (int) ($trLangRows[$code] ?? 0);
            if ($cnt > 0 || in_array($code, ['sw', 'en'], true)) {
                $languageBreakdown[] = [$meta['name'], $cnt];
            }
        }

        // Audio metrics
        $audioStories = 0;
        $audiosPublished = 0;
        $audiosHidden = 0;
        $audiosTotal = 0;
        if ($hasAu) {
            $audiosTotal = NahauChapterAudio::count();
            $audiosPublished = NahauChapterAudio::where('status', 'published')->where('admin_hidden', false)->count();
            $audiosHidden = NahauChapterAudio::where('admin_hidden', true)->count();
            $audioStories = (int) DB::table('nahau_chapter_audios as au')
                ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'au.news_id')
                ->where('au.status', 'published')
                ->where('au.admin_hidden', false)
                ->selectRaw("COUNT(DISTINCT COALESCE(CONCAT('s:', m.series_id), CONCAT('n:', au.news_id))) as cnt")
                ->value('cnt');
        }

        $audioPlays = 0;
        $audioCompletes = 0;
        $audioCompletionRate = 0.0;
        $mostPlayedAudio = [];

        if ($hasEvents) {
            $audioPlays = (int) DB::table('nahau_audio_events')->where('event_type', 'play')->count();
            $audioCompletes = (int) DB::table('nahau_audio_events')->where('event_type', 'complete')->count();
            $audioCompletionRate = $audioPlays > 0 ? min(100.0, round(($audioCompletes / $audioPlays) * 100, 1)) : 0.0;

            $mostPlayedAudio = DB::table('nahau_audio_events as ev')
                ->join('news as n', 'n.id', '=', 'ev.news_id')
                ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'n.id')
                ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
                ->where('ev.event_type', 'play')
                ->selectRaw('COALESCE(ser.title, n.title) as story_title, ev.language, COUNT(*) as plays')
                ->groupBy('ser.id', 'ser.title', 'n.id', 'n.title', 'ev.language')
                ->orderByDesc('plays')
                ->limit(25)
                ->get()
                ->groupBy(fn ($r) => $r->story_title . '|' . $r->language)
                ->map(fn ($grp) => [
                    'title' => Str::limit((string) $grp->first()->story_title, 34),
                    'language' => strtoupper((string) $grp->first()->language),
                    'plays' => (int) $grp->sum('plays'),
                ])
                ->sortByDesc('plays')
                ->take(6)
                ->values()
                ->all();
        }

        $recentModItems = $hasTr
            ? NahauChapterTranslation::query()
                ->from('nahau_chapter_translations as tr')
                ->join('news as n', 'n.id', '=', 'tr.news_id')
                ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'n.id')
                ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
                ->leftJoin('users as u', 'u.id', '=', 'tr.translator_id')
                ->select([
                    'tr.id', 'tr.news_id', 'tr.language', 'tr.title', 'tr.status', 'tr.admin_hidden', 'tr.updated_at',
                    'n.title as chapter_title', 'ser.title as series_title',
                    DB::raw("TRIM(CONCAT(COALESCE(u.first_name,''), ' ', COALESCE(u.last_name,''))) as translator_name"),
                ])
                ->orderByDesc('tr.updated_at')
                ->take(5)
                ->get()
            : collect();

        return [
            'total_translated_stories' => $totalTranslatedStories,
            'total_translations' => $totalTranslations,
            'pending_translations' => $pendingTranslations,
            'completed_translations' => $completedTranslations,
            'hidden_translations' => $hiddenTranslations,
            'languages_count' => $languagesCount,
            'languages_list' => array_values(array_map(fn ($m) => $m['name'], $langMap)),
            'language_breakdown' => $languageBreakdown,
            'audio_stories' => $audioStories,
            'audios_total' => $audiosTotal,
            'audios_published' => $audiosPublished,
            'audios_hidden' => $audiosHidden,
            'audio_plays' => $audioPlays,
            'audio_completes' => $audioCompletes,
            'audio_completion_rate' => $audioCompletionRate,
            'most_played_audio' => $mostPlayedAudio,
            'recent_mod_items' => $recentModItems,
        ];
    }

    /**
     * 5. Website Traffic & Technical Monitoring
     */
    private static function technicalMonitoring(Carbon $since, array $dayKeys, array $dayLabels): array
    {
        $hasMetrics = Schema::hasTable('nahau_request_metrics');
        $hasAudit = Schema::hasTable('nahau_audit_logs');
        $hasSessions = Schema::hasTable('sessions');

        $totalRequests = 0;
        $failedRequests = 0;
        $serverErrors = 0;
        $avgResponseMs = 0;
        $uptimePct = 100.0;

        $dailyUptime = array_fill_keys($dayKeys, 100.0);
        $dailyRespMs = array_fill_keys($dayKeys, 0);
        $dailyMemMb = array_fill_keys($dayKeys, 0.0);

        if ($hasMetrics) {
            $base = DB::table('nahau_request_metrics')->where('created_at', '>=', $since);
            $agg = (clone $base)->selectRaw('
                COUNT(*) as total_req,
                SUM(CASE WHEN status_code >= 400 THEN 1 ELSE 0 END) as failed_req,
                SUM(CASE WHEN status_code >= 500 THEN 1 ELSE 0 END) as err_500,
                ROUND(AVG(duration_ms)) as avg_ms
            ')->first();

            $totalRequests = (int) ($agg->total_req ?? 0);
            $failedRequests = (int) ($agg->failed_req ?? 0);
            $serverErrors = (int) ($agg->err_500 ?? 0);
            $avgResponseMs = (int) ($agg->avg_ms ?? 0);
            $uptimePct = $totalRequests > 0
                ? round((($totalRequests - $serverErrors) / $totalRequests) * 100, 2)
                : 100.0;

            $dailyRows = (clone $base)
                ->selectRaw('DATE(created_at) as d, COUNT(*) as reqs, SUM(CASE WHEN status_code >= 500 THEN 1 ELSE 0 END) as errs, ROUND(AVG(duration_ms)) as avg_ms, ROUND(AVG(memory_mb), 1) as avg_mem')
                ->groupBy('d')
                ->get();

            foreach ($dailyRows as $dr) {
                $k = (string) $dr->d;
                if (array_key_exists($k, $dailyUptime)) {
                    $reqs = max(1, (int) $dr->reqs);
                    $dailyUptime[$k] = round((($reqs - (int) $dr->errs) / $reqs) * 100, 2);
                    $dailyRespMs[$k] = (int) $dr->avg_ms;
                    $dailyMemMb[$k] = (float) $dr->avg_mem;
                }
            }
        }

        // Database Size (real live MySQL / MariaDB query)
        $dbSizeMb = 0.0;
        try {
            $dbName = config('database.connections.' . config('database.default') . '.database');
            if ($dbName && in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
                $bytes = DB::table('information_schema.TABLES')
                    ->where('TABLE_SCHEMA', $dbName)
                    ->selectRaw('COALESCE(SUM(data_length + index_length), 0) as total_bytes')
                    ->value('total_bytes');
                $dbSizeMb = round(((float) $bytes) / 1048576, 2);
            }
        } catch (\Throwable $e) {
            $dbSizeMb = 0.0;
        }

        // Storage Usage (uploads + public storage real disk usage)
        $storageBytes = self::directoryBytes(public_path('uploads')) + self::directoryBytes(storage_path('app/public'));
        $storageMb = round($storageBytes / 1048576, 2);

        // Failed Login Attempts (in selected period)
        $failedLogins = $hasAudit
            ? (int) DB::table('nahau_audit_logs')
                ->where('action', 'login_failed')
                ->where('created_at', '>=', $since)
                ->count()
            : 0;

        // Active Sessions (last 30 minutes from sessions table)
        $activeSessions = 0;
        if ($hasSessions) {
            $activeSessions = (int) DB::table('sessions')
                ->where('last_activity', '>=', now()->subMinutes(30)->timestamp)
                ->count();
        }

        // Real Security Alerts
        $securityAlerts = [];
        if ($hasAudit) {
            $recentFailed24h = (int) DB::table('nahau_audit_logs')
                ->where('action', 'login_failed')
                ->where('created_at', '>=', now()->subHours(24))
                ->count();
            if ($recentFailed24h >= 5) {
                $securityAlerts[] = [
                    'level' => 'high',
                    'title' => 'Elevated Failed Login Attempts',
                    'detail' => "{$recentFailed24h} failed login attempts recorded in the last 24 hours.",
                ];
            }

            $suspiciousIps = DB::table('nahau_audit_logs')
                ->where('action', 'login_failed')
                ->where('created_at', '>=', now()->subHours(24))
                ->whereNotNull('ip')
                ->selectRaw('ip, COUNT(*) as cnt')
                ->groupBy('ip')
                ->havingRaw('COUNT(*) >= 3')
                ->limit(3)
                ->get();
            foreach ($suspiciousIps as $sip) {
                $securityAlerts[] = [
                    'level' => 'high',
                    'title' => 'Repeated Failed Logins from IP ' . $sip->ip,
                    'detail' => "{$sip->cnt} failed authentication attempts from this IP in 24h.",
                ];
            }
        }
        if ($serverErrors > 0) {
            $securityAlerts[] = [
                'level' => 'warn',
                'title' => 'Server 5xx Errors Detected',
                'detail' => "{$serverErrors} server errors logged during the selected period.",
            ];
        }
        if (Schema::hasColumn('users', 'password_changed_at')) {
            $maxAge = (int) config('nahau.admin_password_max_age_minutes', 5);
            if ($maxAge > 0) {
                $expiredAdmins = User::whereHas('roles', fn ($q) => $q->whereIn('slug', ['super-admin', 'admin']))
                    ->where('is_active', '!=', 0)
                    ->where(function ($w) use ($maxAge) {
                        $cutoff = now()->subMinutes($maxAge);
                        $w->where('password_changed_at', '<=', $cutoff)
                            ->orWhere(fn ($s) => $s->whereNull('password_changed_at')->where('created_at', '<=', $cutoff));
                    })
                    ->count();
                if ($expiredAdmins > 0) {
                    $securityAlerts[] = [
                        'level' => 'info',
                        'title' => 'Administrator Password Rotation Pending',
                        'detail' => "{$expiredAdmins} admin account(s) are due for mandatory password rotation.",
                    ];
                }
            }
        }

        return [
            'uptime_pct' => $uptimePct,
            'avg_response_ms' => $avgResponseMs,
            'total_requests' => $totalRequests,
            'failed_requests' => $failedRequests,
            'server_errors' => $serverErrors,
            'storage_mb' => $storageMb,
            'db_size_mb' => $dbSizeMb,
            'failed_logins' => $failedLogins,
            'active_sessions' => $activeSessions,
            'security_alerts_count' => count($securityAlerts),
            'security_alerts' => $securityAlerts,
            'day_labels' => $dayLabels,
            'daily_uptime' => array_values($dailyUptime),
            'daily_response_ms' => array_values($dailyRespMs),
            'daily_memory_mb' => array_values($dailyMemMb),
        ];
    }

    /**
     * 6. Editorial Workflow Analytics
     */
    private static function editorialWorkflowAnalytics(): array
    {
        $hasEditorialCol = Schema::hasColumn('nahau_story_meta', 'editorial_status');
        $hasApprovedAt = Schema::hasColumn('nahau_story_meta', 'approved_at');
        $hasVisibleCol = Schema::hasColumn('nahau_story_meta', 'visible');
        $hasAudit = Schema::hasTable('nahau_audit_logs');

        $totalSubmitted = (clone self::canonicalBookRows())->count();

        $pendingReviews = $hasEditorialCol
            ? (clone self::canonicalBookRows())
                ->where(function ($w) {
                    $w->where('m.editorial_status', 'pending_approval')
                        ->orWhere(fn ($s) => $s->where('news.status', 0)->whereNull('m.editorial_status'));
                })
                ->count()
            : (clone self::canonicalBookRows())->where('news.status', 0)->count();

        $overdueReviews = $hasEditorialCol
            ? (clone self::canonicalBookRows())
                ->where(function ($w) {
                    $w->where('m.editorial_status', 'pending_approval')
                        ->orWhere(fn ($s) => $s->where('news.status', 0)->whereNull('m.editorial_status'));
                })
                ->where('news.created_at', '<=', now()->subHours(48))
                ->count()
            : 0;

        $awaitingRevision = 0;
        if ($hasEditorialCol) {
            $awaitingRevision += (clone self::canonicalBookRows())
                ->where(function ($w) use ($hasVisibleCol) {
                    $w->where('m.editorial_status', 'revisions');
                    if ($hasVisibleCol) {
                        $w->orWhere(fn ($s) => $s->where('m.visible', 0)->whereNotNull('m.admin_hidden_reason'));
                    }
                })
                ->count();
        }
        if (Schema::hasTable('nahau_submissions')) {
            $awaitingRevision += NahauSubmission::where('status', 'revisions')->count();
        }

        $approvedStories = $hasEditorialCol
            ? (clone self::canonicalBookRows())
                ->where(fn ($w) => $w->where('m.editorial_status', 'approved')->orWhere('news.status', 1))
                ->count()
            : (clone self::canonicalBookRows())->where('news.status', 1)->count();

        $publishedAfterApproval = (clone self::canonicalBookRows())
            ->where('news.status', 1)
            ->when($hasVisibleCol, fn ($q) => $q->whereRaw('COALESCE(m.visible, 1) = 1'))
            ->count();

        // Average Approval Time (in hours)
        $avgApprovalHours = 0.0;
        $tsCol = $hasApprovedAt ? 'COALESCE(m.approved_at, m.published_at)' : 'm.published_at';
        $avgSec = DB::table('news as n')
            ->join('nahau_story_meta as m', 'm.news_id', '=', 'n.id')
            ->where('n.status', 1)
            ->whereRaw("{$tsCol} IS NOT NULL")
            ->whereRaw("TIMESTAMPDIFF(SECOND, n.created_at, {$tsCol}) BETWEEN 1 AND 2592000")
            ->selectRaw("AVG(TIMESTAMPDIFF(SECOND, n.created_at, {$tsCol})) as avg_s")
            ->value('avg_s');
        if ($avgSec !== null) {
            $avgApprovalHours = round(((float) $avgSec) / 3600, 1);
        }

        // Editor Review Performance (Stacked Bar Chart: Approved vs Rejected vs Revisions/Hidden)
        $editorPerf = [];
        if ($hasAudit) {
            $rows = DB::table('nahau_audit_logs as al')
                ->whereIn('al.action', ['story_approved', 'story_rejected', 'story_visibility', 'story_updated', 'submission_reviewed'])
                ->whereNotNull('al.user_name')
                ->selectRaw("
                    al.user_name as editor_name,
                    SUM(CASE WHEN al.action = 'story_approved' THEN 1 ELSE 0 END) as approved_cnt,
                    SUM(CASE WHEN al.action = 'story_rejected' THEN 1 ELSE 0 END) as rejected_cnt,
                    SUM(CASE WHEN al.action IN ('story_visibility', 'story_updated', 'submission_reviewed') THEN 1 ELSE 0 END) as reviewed_cnt
                ")
                ->groupBy('al.user_name')
                ->orderByRaw('(approved_cnt + rejected_cnt + reviewed_cnt) DESC')
                ->limit(6)
                ->get();

            foreach ($rows as $r) {
                $editorPerf[] = [
                    'name' => Str::limit((string) $r->editor_name, 16),
                    'approved' => (int) $r->approved_cnt,
                    'rejected' => (int) $r->rejected_cnt,
                    'revisions' => (int) $r->reviewed_cnt,
                ];
            }
        }
        $totalEditorReviews = array_sum(array_map(fn ($e) => $e['approved'] + $e['rejected'] + $e['revisions'], $editorPerf));

        // Funnel Chart: Story Approval Process
        $funnel = [
            ['label' => 'Submitted / Created', 'value' => $totalSubmitted],
            ['label' => 'Reviewed / In Pipeline', 'value' => max($approvedStories, $totalSubmitted - max(0, $pendingReviews - $overdueReviews))],
            ['label' => 'Approved by Editor', 'value' => $approvedStories],
            ['label' => 'Published Live', 'value' => $publishedAfterApproval],
        ];

        return [
            'pending_reviews' => $pendingReviews,
            'avg_approval_hours' => $avgApprovalHours,
            'awaiting_revision' => $awaitingRevision,
            'editor_reviews_total' => $totalEditorReviews,
            'published_after_approval' => $publishedAfterApproval,
            'overdue_reviews' => $overdueReviews,
            'editor_performance' => $editorPerf,
            'funnel' => $funnel,
        ];
    }

    /**
     * 7. Subscriber & Newsletter Analytics (Shared by Administrator & Section Editor)
     */
    public static function subscriberAnalytics(int $rangeDays = 30): array
    {
        $rangeDays = in_array($rangeDays, [7, 14, 30, 90], true) ? $rangeDays : 30;
        $since = now()->subDays($rangeDays - 1)->startOfDay();
        $dayKeys = [];
        $dayLabels = [];
        for ($i = $rangeDays - 1; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $dayKeys[] = $d->toDateString();
            $dayLabels[] = $d->format($rangeDays <= 14 ? 'D d' : 'M j');
        }

        $hasSubs = Schema::hasTable('nahau_subscribers');
        $hasCampaigns = Schema::hasTable('nahau_newsletter_campaigns');
        $hasEvents = Schema::hasTable('nahau_newsletter_events');

        $totalSubscribers = $hasSubs ? NahauSubscriber::count() : 0;
        $newSubscribers = $hasSubs ? NahauSubscriber::where('created_at', '>=', $since)->count() : 0;
        $unsubscribedUsers = $hasSubs ? NahauSubscriber::whereNotNull('unsubscribed_at')->count() : 0;
        $activeSubscribers = $hasSubs ? NahauSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->count() : 0;
        $pendingSubscribers = $hasSubs ? NahauSubscriber::whereNull('confirmed_at')->whereNull('unsubscribed_at')->count() : 0;

        // Subscription Growth over time (daily new signups + cumulative)
        $dailyNew = array_fill_keys($dayKeys, 0);
        if ($hasSubs) {
            $rows = DB::table('nahau_subscribers')
                ->where('created_at', '>=', $since)
                ->selectRaw('DATE(created_at) as d, COUNT(*) as cnt')
                ->groupBy('d')
                ->get();
            foreach ($rows as $row) {
                $k = (string) $row->d;
                if (array_key_exists($k, $dailyNew)) {
                    $dailyNew[$k] = (int) $row->cnt;
                }
            }
        }
        $beforeCount = $hasSubs ? NahauSubscriber::where('created_at', '<', $since)->count() : 0;
        $cumulativeGrowth = [];
        $running = $beforeCount;
        foreach ($dayKeys as $dk) {
            $running += $dailyNew[$dk];
            $cumulativeGrowth[] = $running;
        }
        $growthPct = $beforeCount > 0
            ? round((($totalSubscribers - $beforeCount) / $beforeCount) * 100, 1)
            : ($newSubscribers > 0 ? 100.0 : 0.0);

        // Interest breakdown among active subscribers
        $interestBreakdown = [];
        foreach (NahauSubscriber::INTEREST_OPTIONS as $ik => $ilbl) {
            $cnt = $hasSubs
                ? NahauSubscriber::whereNotNull('confirmed_at')
                    ->whereNull('unsubscribed_at')
                    ->where(fn ($w) => $w->whereNull('interests')->orWhereJsonContains('interests', $ik))
                    ->count()
                : 0;
            $interestBreakdown[] = ['key' => $ik, 'label' => $ilbl, 'count' => $cnt];
        }

        // Newsletter Open Rate, Click Rate & Subscriber Story Views
        $totalSentEmails = $hasCampaigns ? (int) DB::table('nahau_newsletter_campaigns')->sum('sent_count') : 0;
        $totalCampaigns = $hasCampaigns ? (int) DB::table('nahau_newsletter_campaigns')->count() : 0;
        $uniqueOpens = 0;
        $uniqueClicks = 0;
        $subscriberStoryViews = 0;
        $campaignPerformance = [];

        if ($hasEvents) {
            $uniqueOpens = (int) DB::table('nahau_newsletter_events')
                ->where('event_type', 'open')
                ->selectRaw('COUNT(DISTINCT CONCAT(COALESCE(campaign_id,0), ":", COALESCE(subscriber_id,0))) as c')
                ->value('c');
            $uniqueClicks = (int) DB::table('nahau_newsletter_events')
                ->where('event_type', 'click')
                ->selectRaw('COUNT(DISTINCT CONCAT(COALESCE(campaign_id,0), ":", COALESCE(subscriber_id,0))) as c')
                ->value('c');
            $subscriberStoryViews = (int) DB::table('nahau_newsletter_events')
                ->where('event_type', 'story_view')
                ->count();
        }

        $openRate = $totalSentEmails > 0 ? min(100.0, round(($uniqueOpens / $totalSentEmails) * 100, 1)) : 0.0;
        $clickRate = $totalSentEmails > 0 ? min(100.0, round(($uniqueClicks / $totalSentEmails) * 100, 1)) : 0.0;

        if ($hasCampaigns) {
            $recentCamps = DB::table('nahau_newsletter_campaigns')->orderByDesc('id')->limit(10)->get();
            foreach ($recentCamps as $c) {
                $cOpens = $hasEvents
                    ? (int) DB::table('nahau_newsletter_events')
                        ->where('campaign_id', $c->id)->where('event_type', 'open')
                        ->distinct('subscriber_id')->count('subscriber_id')
                    : 0;
                $cClicks = $hasEvents
                    ? (int) DB::table('nahau_newsletter_events')
                        ->where('campaign_id', $c->id)->where('event_type', 'click')
                        ->distinct('subscriber_id')->count('subscriber_id')
                    : 0;
                $cViews = $hasEvents
                    ? (int) DB::table('nahau_newsletter_events')
                        ->where('campaign_id', $c->id)->where('event_type', 'story_view')
                        ->count()
                    : 0;
                $sent = max(0, (int) $c->sent_count);
                $campaignPerformance[] = [
                    'id' => (int) $c->id,
                    'subject' => (string) $c->subject,
                    'section' => (string) $c->section,
                    'sent' => $sent,
                    'opens' => $cOpens,
                    'clicks' => $cClicks,
                    'story_views' => $cViews,
                    'open_rate' => $sent > 0 ? min(100.0, round(($cOpens / $sent) * 100, 1)) : 0.0,
                    'click_rate' => $sent > 0 ? min(100.0, round(($cClicks / $sent) * 100, 1)) : 0.0,
                    'sent_at' => $c->sent_at ? Carbon::parse($c->sent_at)->format('d M Y, H:i') : '—',
                ];
            }
        }

        return [
            'total_subscribers' => $totalSubscribers,
            'new_subscribers' => $newSubscribers,
            'unsubscribed_users' => $unsubscribedUsers,
            'active_subscribers' => $activeSubscribers,
            'pending_subscribers' => $pendingSubscribers,
            'growth_pct' => $growthPct,
            'total_campaigns' => $totalCampaigns,
            'total_sent_emails' => $totalSentEmails,
            'unique_opens' => $uniqueOpens,
            'unique_clicks' => $uniqueClicks,
            'open_rate' => $openRate,
            'click_rate' => $clickRate,
            'subscriber_story_views' => $subscriberStoryViews,
            'day_labels' => $dayLabels,
            'daily_new' => array_values($dailyNew),
            'cumulative_growth' => $cumulativeGrowth,
            'interest_breakdown' => $interestBreakdown,
            'campaign_performance' => $campaignPerformance,
        ];
    }

    /**
     * 8. Inquiries Analytics (Contact Messages & Support Telemetry)
     */
    public static function inquiriesAnalytics(int $rangeDays = 30): array
    {
        $rangeDays = in_array($rangeDays, [7, 14, 30, 90], true) ? $rangeDays : 30;
        $hasTable = Schema::hasTable('nahau_messages');

        if (! $hasTable) {
            return [
                'total' => 0, 'unanswered' => 0, 'answered' => 0, 'overdue' => 0,
                'repeat_senders' => 0, 'response_rate' => 0.0, 'resolution_rate' => 0.0,
                'avg_resolution_hours' => 0.0, 'reopened' => 0, 'satisfaction_pct' => 0.0,
                'satisfaction_avg' => 0.0, 'satisfaction_count' => 0, 'spam' => 0,
                'status_segments' => [], 'admin_performance' => [], 'sources' => [],
                'peak_days' => [], 'peak_hours' => [], 'repeat_sender_list' => [],
            ];
        }

        $hasSpamCol = Schema::hasColumn('nahau_messages', 'is_spam');
        $hasRepliedAt = Schema::hasColumn('nahau_messages', 'replied_at');
        $hasResolvedAt = Schema::hasColumn('nahau_messages', 'resolved_at');
        $hasRepliedBy = Schema::hasColumn('nahau_messages', 'replied_by');
        $hasReopened = Schema::hasColumn('nahau_messages', 'reopened_count');
        $hasSat = Schema::hasColumn('nahau_messages', 'satisfaction_rating');
        $hasSource = Schema::hasColumn('nahau_messages', 'source');

        $all = DB::table('nahau_messages')->get();
        $spam = 0;
        $valid = collect();
        foreach ($all as $m) {
            $isSpam = ($hasSpamCol && ! empty($m->is_spam)) || strtolower((string) $m->status) === 'spam';
            if ($isSpam) {
                $spam++;
            } else {
                $valid->push($m);
            }
        }

        $totalValid = $valid->count();
        $totalAll = $all->count();
        $overdueCutoff = now()->subHours(24);

        $unanswered = 0;
        $overdue = 0;
        $answered = 0;
        $resolved = 0;
        $reopened = 0;
        $resolutionHours = [];
        $satScores = [];
        $emailCounts = [];
        $sourceCounts = [];
        $dayCounts = ['Mon' => 0, 'Tue' => 0, 'Wed' => 0, 'Thu' => 0, 'Fri' => 0, 'Sat' => 0, 'Sun' => 0];
        $hourCounts = array_fill(0, 24, 0);
        $adminCounts = [];

        foreach ($valid as $m) {
            $st = strtolower((string) ($m->status ?: 'new'));
            $isAnswered = in_array($st, ['answered', 'closed', 'resolved'], true) || ($hasRepliedAt && ! empty($m->replied_at));
            $isResolved = in_array($st, ['answered', 'closed', 'resolved'], true) || ($hasResolvedAt && ! empty($m->resolved_at));
            $isReopened = ($st === 'reopened') || ($hasReopened && (int) ($m->reopened_count ?? 0) > 0);
            $created = $m->created_at ? Carbon::parse($m->created_at) : now();

            if ($isReopened) {
                $reopened++;
            }

            if ($isAnswered) {
                $answered++;
            } else {
                $unanswered++;
                if ($created->lte($overdueCutoff)) {
                    $overdue++;
                }
            }

            if ($isResolved) {
                $resolved++;
                $endTs = ($hasResolvedAt && ! empty($m->resolved_at))
                    ? Carbon::parse($m->resolved_at)
                    : (($hasRepliedAt && ! empty($m->replied_at)) ? Carbon::parse($m->replied_at) : ($m->updated_at ? Carbon::parse($m->updated_at) : null));
                if ($endTs && $endTs->gte($created)) {
                    $resolutionHours[] = round($created->diffInMinutes($endTs) / 60, 2);
                }
            }

            if ($hasSat && ! empty($m->satisfaction_rating)) {
                $satScores[] = (int) $m->satisfaction_rating;
            }

            $em = strtolower(trim((string) ($m->email ?? '')));
            if ($em !== '') {
                $emailCounts[$em] = ($emailCounts[$em] ?? 0) + 1;
            }

            $src = ($hasSource && ! empty($m->source)) ? (string) $m->source : 'contact_form';
            $sourceCounts[$src] = ($sourceCounts[$src] ?? 0) + 1;

            $dKey = $created->format('D');
            if (isset($dayCounts[$dKey])) {
                $dayCounts[$dKey]++;
            }
            $hKey = (int) $created->format('G');
            if (isset($hourCounts[$hKey])) {
                $hourCounts[$hKey]++;
            }

            if ($hasRepliedBy && ! empty($m->replied_by)) {
                $aid = (int) $m->replied_by;
                $adminCounts[$aid] = ($adminCounts[$aid] ?? 0) + 1;
            }
        }

        $repeatSenderList = [];
        foreach ($emailCounts as $em => $cnt) {
            if ($cnt >= 2) {
                $repeatSenderList[] = ['email' => $em, 'count' => $cnt];
            }
        }
        usort($repeatSenderList, fn ($a, $b) => $b['count'] <=> $a['count']);
        $repeatSenders = count($repeatSenderList);

        $responseRate = $totalValid > 0 ? round(($answered / $totalValid) * 100, 1) : 0.0;
        $resolutionRate = $totalValid > 0 ? round(($resolved / $totalValid) * 100, 1) : 0.0;
        $avgResolutionHours = count($resolutionHours) > 0 ? round(array_sum($resolutionHours) / count($resolutionHours), 1) : 0.0;

        $satCount = count($satScores);
        $satAvg = $satCount > 0 ? round(array_sum($satScores) / $satCount, 1) : 0.0;
        $satPct = $satCount > 0 ? round((count(array_filter($satScores, fn ($s) => $s >= 4)) / $satCount) * 100, 1) : 0.0;

        // Admin Performance
        $adminPerformance = [];
        if (! empty($adminCounts)) {
            $users = User::whereIn('id', array_keys($adminCounts))->get()->keyBy('id');
            foreach ($adminCounts as $aid => $cnt) {
                $u = $users->get($aid);
                $name = $u ? (trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) ?: $u->email) : ('Admin #' . $aid);
                $adminPerformance[] = ['name' => $name, 'handled' => $cnt];
            }
            usort($adminPerformance, fn ($a, $b) => $b['handled'] <=> $a['handled']);
        }

        // Sources formatted
        $sourceLabels = [
            'contact_form' => 'Contact Form',
            'about_page' => 'About Us Form',
            'email' => 'Direct Email',
            'other' => 'Other Channels',
        ];
        $sources = [];
        foreach ($sourceCounts as $sk => $sv) {
            $sources[] = ['key' => $sk, 'label' => $sourceLabels[$sk] ?? ucfirst(str_replace('_', ' ', $sk)), 'count' => $sv];
        }
        usort($sources, fn ($a, $b) => $b['count'] <=> $a['count']);

        // Peak Inquiry Periods
        $peakDays = [];
        foreach ($dayCounts as $dl => $dc) {
            $peakDays[] = ['label' => $dl, 'count' => $dc];
        }
        $peakHours = [];
        foreach ([
            ['00–05', array_sum(array_slice($hourCounts, 0, 6))],
            ['06–11', array_sum(array_slice($hourCounts, 6, 6))],
            ['12–17', array_sum(array_slice($hourCounts, 12, 6))],
            ['18–23', array_sum(array_slice($hourCounts, 18, 6))],
        ] as [$hl, $hc]) {
            $peakHours[] = ['label' => $hl, 'count' => $hc];
        }

        // Segmented Ring Chart Data (distinct vibrant colors for each status)
        $freshUnanswered = max(0, $unanswered - $overdue);
        $statusSegments = [
            ['key' => 'answered', 'label' => 'Answered & Resolved', 'value' => $answered, 'color' => '#2563EB'],
            ['key' => 'unanswered', 'label' => 'Unanswered (<24h)', 'value' => $freshUnanswered, 'color' => '#38BDF8'],
            ['key' => 'overdue', 'label' => 'Overdue (>24h)', 'value' => $overdue, 'color' => '#F97316'],
            ['key' => 'reopened', 'label' => 'Reopened', 'value' => $reopened, 'color' => '#8B5CF6'],
            ['key' => 'spam', 'label' => 'Spam Blocked', 'value' => $spam, 'color' => '#EF4444'],
        ];

        return [
            'total' => $totalAll,
            'total_valid' => $totalValid,
            'unanswered' => $unanswered,
            'answered' => $answered,
            'overdue' => $overdue,
            'repeat_senders' => $repeatSenders,
            'repeat_sender_list' => array_slice($repeatSenderList, 0, 6),
            'response_rate' => $responseRate,
            'resolution_rate' => $resolutionRate,
            'avg_resolution_hours' => $avgResolutionHours,
            'reopened' => $reopened,
            'satisfaction_pct' => $satPct,
            'satisfaction_avg' => $satAvg,
            'satisfaction_count' => $satCount,
            'spam' => $spam,
            'status_segments' => $statusSegments,
            'admin_performance' => $adminPerformance,
            'sources' => $sources,
            'peak_days' => $peakDays,
            'peak_hours' => $peakHours,
        ];
    }

    private static function directoryBytes(string $path): int
    {
        if (! is_dir($path)) {
            return 0;
        }
        $bytes = 0;
        try {
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($it as $file) {
                if ($file->isFile()) {
                    $bytes += $file->getSize();
                }
            }
        } catch (\Throwable $e) {
            return $bytes;
        }

        return $bytes;
    }
}

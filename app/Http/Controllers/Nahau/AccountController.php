<?php

namespace App\Http\Controllers\Nahau;

use App\Http\Controllers\Controller;
use App\Models\Maanuser;
use App\Models\NahauAuthor;
use App\Models\NahauFavorite;
use App\Models\NahauFollow;
use App\Models\NahauReadingList;
use App\Models\NahauSeries;
use App\Models\NahauStoryMeta;
use App\Models\NahauSubmission;
use App\Models\News;
use App\Models\Newscategory;
use App\Models\Newssubcategory;
use App\Nahau\ReaderNotes;
use App\Nahau\Stories;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** The signed-in reader's own area (/account): dashboard, favourites, read later, history, follows, my stories, notifications, profile. */
class AccountController extends Controller
{
    private function me(): Maanuser
    {
        return auth('maanuser')->user();
    }

    private function reads()
    {
        return Schema::hasTable('nahau_reads') ? DB::table('nahau_reads')->where('maanuser_id', $this->me()->id) : DB::table('news')->whereRaw('1=0');
    }

    /** Stories for a list of ids, in that order, one page at a time. */
    private function storiesByIds($ids, int $per = 10)
    {
        $ids = collect($ids)->values();
        $page = $this->paged($ids, $per);
        $slice = collect($page->items());
        $rows = $slice->isEmpty() ? collect() : Stories::query()->whereIn('news.id', $slice)->get()->sortBy(fn ($s) => $slice->search($s->id))->values();

        return new LengthAwarePaginator($rows, $page->total(), $per, $page->currentPage(), ['path' => request()->url(), 'query' => request()->query()]);
    }

    private function paged($items, int $per = 10): LengthAwarePaginator
    {
        $items = collect($items)->values();
        $cur = max(1, (int) request()->query('page', 1));

        return new LengthAwarePaginator($items->forPage($cur, $per)->values(), $items->count(), $per, $cur, ['path' => request()->url(), 'query' => request()->query()]);
    }

    private static ?array $readingColsCache = null;

    /**
     * Collect all stories the signed-in reader stopped partway through (in-progress)
     * plus explicitly saved Read Later stories, deduplicated per book/series and ordered
     * by most recently read/saved. Completed stories (>= 90% on final chapter) are
     * excluded unless explicitly saved in Read Later.
     */
    public static function readLaterItems(Maanuser $u)
    {
        $reqKey = 'nh_read_later_' . $u->id;
        if (request() && request()->attributes->has($reqKey)) {
            return request()->attributes->get($reqKey);
        }

        if (static::$readingColsCache === null) {
            $hasReading = Schema::hasTable('nahau_reading');
            static::$readingColsCache = [
                'reading' => $hasReading,
                'user' => $hasReading && Schema::hasColumn('nahau_reading', 'maanuser_id'),
                'last' => $hasReading && Schema::hasColumn('nahau_reading', 'last_progress'),
                'dismiss' => $hasReading && Schema::hasColumn('nahau_reading', 'dismissed_at'),
                'reads' => Schema::hasTable('nahau_reads'),
            ];
        }
        $cols = static::$readingColsCache;

        $savedRows = NahauReadingList::where('maanuser_id', $u->id)
            ->orderByDesc('created_at')
            ->get()
            ->keyBy('news_id');

        $readingRows = collect();
        if ($cols['reading'] && $cols['user']) {
            $hasLastCol = $cols['last'];
            $hasDismissCol = $cols['dismiss'];
            $q = DB::table('nahau_reading')
                ->where('maanuser_id', $u->id)
                ->orderByDesc('last_seen_at')
                ->limit(150);
            if ($hasDismissCol) {
                $q->whereNull('dismissed_at');
            }
            $readingRows = $q->get()->map(function ($row) use ($hasLastCol) {
                $row->effective_progress = $hasLastCol && (int) ($row->last_progress ?? 0) > 0
                    ? (int) $row->last_progress
                    : (int) ($row->progress ?? 0);
                return $row;
            });
        }

        // Also include historical nahau_reads that aren't dismissed or completed yet
        $dismissedIds = ($cols['reading'] && $cols['dismiss'] && $cols['user'])
            ? DB::table('nahau_reading')->where('maanuser_id', $u->id)->whereNotNull('dismissed_at')->pluck('news_id')->all()
            : [];

        $readHistoryRows = $cols['reads']
            ? DB::table('nahau_reads')
                ->where('maanuser_id', $u->id)
                ->select('news_id', DB::raw('max(created_at) as last_seen_at'))
                ->groupBy('news_id')
                ->orderByDesc('last_seen_at')
                ->limit(100)
                ->get()
            : collect();

        $allCandidateIds = collect()
            ->merge($readingRows->pluck('news_id'))
            ->merge($savedRows->keys())
            ->merge($readHistoryRows->pluck('news_id'))
            ->unique()
            ->values();

        if ($allCandidateIds->isEmpty()) {
            $empty = collect();
            if (request()) {
                request()->attributes->set($reqKey, $empty);
            }
            return $empty;
        }

        $storiesById = Stories::query()
            ->whereIn('news.id', $allCandidateIds)
            ->get()
            ->keyBy('id');

        if ($storiesById->isEmpty()) {
            return collect();
        }

        // Precompute series chapter totals & last chapter IDs so we know if a series is finished
        $seriesIds = $storiesById->pluck('series_id')->filter()->unique()->values();
        $seriesStats = collect();
        if ($seriesIds->isNotEmpty()) {
            $seriesStats = DB::table('nahau_story_meta')
                ->join('news', 'news.id', '=', 'nahau_story_meta.news_id')
                ->whereIn('nahau_story_meta.series_id', $seriesIds)
                ->where('news.status', 1)
                ->select('nahau_story_meta.series_id', 'nahau_story_meta.news_id', 'nahau_story_meta.chapter_no')
                ->orderBy('nahau_story_meta.chapter_no')
                ->get()
                ->groupBy('series_id')
                ->map(fn ($grp) => (object) [
                    'total' => $grp->count(),
                    'last_news_id' => (int) ($grp->last()->news_id ?? 0),
                ]);
        }

        // Build unified timeline of candidate events (most recent first)
        $readingByNews = $readingRows->keyBy('news_id');
        $historyByNews = $readHistoryRows->keyBy('news_id');

        $grouped = [];
        foreach ($allCandidateIds as $nid) {
            $nid = (int) $nid;
            $story = $storiesById->get($nid);
            if (! $story) {
                continue;
            }

            $isSaved = $savedRows->has($nid);
            $rd = $readingByNews->get($nid);
            $hist = $historyByNews->get($nid);

            if (! $isSaved && in_array($nid, $dismissedIds, true)) {
                continue;
            }

            $progress = $rd ? (int) $rd->effective_progress : 0;
            $maxProg = $rd ? (int) ($rd->progress ?? 0) : 0;
            $ts = $rd?->last_seen_at
                ?? ($savedRows->get($nid)?->created_at?->toDateTimeString())
                ?? ($hist?->last_seen_at)
                ?? now()->toDateTimeString();

            $bookKey = $story->series_id ? ('series_' . $story->series_id) : ('news_' . $story->id);

            // Check completion: finished >= 90% on final chapter (or standalone story) and not explicitly bookmarked
            $seriesInfo = $story->series_id ? $seriesStats->get($story->series_id) : null;
            $isFinalChapter = ! $seriesInfo || ((int) $seriesInfo->last_news_id === $nid);
            $isCompleted = $isFinalChapter && $maxProg >= \App\Nahau\Engage::DONE_AT;

            if ($isCompleted && ! $isSaved) {
                // Mark series/book finished if newer than any earlier chapter
                if (! isset($grouped[$bookKey]) || $ts > $grouped[$bookKey]->sort_at) {
                    $grouped[$bookKey] = (object) ['_completed' => true, 'sort_at' => $ts];
                }
                continue;
            }

            $chapterLabel = null;
            if ($story->series_id) {
                $totalCh = $seriesInfo?->total ?? 1;
                $chNo = (int) ($story->chapter_no ?: 1);
                $chapterLabel = 'Chapter ' . $chNo . ($totalCh > 1 ? ' of ' . $totalCh : '');
            }

            $resumeUrl = $story->slug
                ? nroute('read', ['slug' => $story->slug]) . '?resume=1'
                : Stories::url($story);

            $entry = (object) [
                '_completed' => false,
                'story' => $story,
                'news_id' => $story->id,
                'series_id' => $story->series_id,
                'title' => $story->series_title ?: $story->title,
                'chapter_title' => $story->title,
                'resume_chapter' => $chapterLabel,
                'resume_url' => $resumeUrl,
                'progress' => $progress,
                'is_saved' => $isSaved,
                'sort_at' => (string) $ts,
                'last_seen_at' => \Illuminate\Support\Carbon::parse($ts),
            ];

            if (! isset($grouped[$bookKey]) || $entry->sort_at > $grouped[$bookKey]->sort_at) {
                $grouped[$bookKey] = $entry;
            }
        }

        $result = collect($grouped)
            ->reject(fn ($e) => ! empty($e->_completed))
            ->sortByDesc('sort_at')
            ->values();
        if (request()) {
            request()->attributes->set($reqKey, $result);
        }
        return $result;
    }

    public static function readLaterCount(Maanuser $u): int
    {
        return static::readLaterItems($u)->count();
    }

    public function dashboard(Request $r)
    {
        $u = $this->me();
        $subs = NahauSubmission::where('email', $u->email)->get();
        $author = $this->getOrCreateAuthor($u);
        $notes = ReaderNotes::for($u, 12);
        $readLaterAll = static::readLaterItems($u);

        // Build live per-story contributor analytics (series + standalone stories owned by this author)
        $seriesList = NahauSeries::where('author_id', $author->id)->orderByDesc('updated_at')->get();
        $allMetaRows = DB::table('nahau_story_meta as m')
            ->join('news as n', 'n.id', '=', 'm.news_id')
            ->where(function ($w) use ($author, $seriesList) {
                $w->where('m.author_id', $author->id);
                if ($seriesList->isNotEmpty()) {
                    $w->orWhereIn('m.series_id', $seriesList->pluck('id')->all());
                }
            })
            ->select([
                'n.id as news_id', 'n.title', 'n.status', 'n.viewers',
                'm.series_id', 'm.chapter_no', 'm.visible', 'm.editorial_status', 'm.published_at',
            ])
            ->get();

        $allNewsIds = $allMetaRows->pluck('news_id')->unique()->values()->all();

        $commentsByNews = (! empty($allNewsIds) && Schema::hasTable('newscomments'))
            ? DB::table('newscomments')
                ->whereIn('news_id', $allNewsIds)
                ->selectRaw('news_id, COUNT(*) as cnt')
                ->groupBy('news_id')
                ->pluck('cnt', 'news_id')
                ->all()
            : [];

        $reviewStarsByNews = (! empty($allNewsIds) && Schema::hasTable('nahau_reviews'))
            ? DB::table('nahau_reviews')
                ->whereIn('news_id', $allNewsIds)
                ->where('hidden', 0)
                ->selectRaw('news_id, SUM(stars) as s_sum')
                ->groupBy('news_id')
                ->pluck('s_sum', 'news_id')
                ->all()
            : [];

        $favsByNews = (! empty($allNewsIds) && Schema::hasTable('nahau_favorites'))
            ? DB::table('nahau_favorites')
                ->whereIn('news_id', $allNewsIds)
                ->selectRaw('news_id, COUNT(*) as cnt')
                ->groupBy('news_id')
                ->pluck('cnt', 'news_id')
                ->all()
            : [];

        $metaBySeries = $allMetaRows->whereNotNull('series_id')->groupBy('series_id');
        $standaloneMetas = $allMetaRows->whereNull('series_id');

        $storyMetrics = [];

        foreach ($seriesList as $ser) {
            $chaps = $metaBySeries->get($ser->id, collect());
            $cIds = $chaps->pluck('news_id')->map(fn ($v) => (int) $v)->values()->all();
            $chapCount = $chaps->count();

            $hasLiveVisible = $chaps->contains(fn ($c) => (int) $c->status === 1 && (int) ($c->visible ?? 1) === 1);
            $hasBlockedOrHidden = $chaps->contains(fn ($c) => ((int) $c->status === 1 && (int) ($c->visible ?? 1) === 0) || ($c->editorial_status === 'rejected'));
            $hasWaiting = $chaps->contains(fn ($c) => (int) $c->status === 0 && ($c->editorial_status === 'pending_approval' || ! empty($c->published_at)));

            if ($hasBlockedOrHidden && ! $hasLiveVisible) {
                $stKey = 'blocked';
            } elseif ($hasLiveVisible) {
                $stKey = 'verified';
            } elseif ($hasWaiting) {
                $stKey = 'waiting';
            } else {
                $stKey = 'draft';
            }

            $views = ! empty($cIds)
                ? \App\Nahau\Reads::storyViewersCount($cIds[0], (int) $ser->id)
                : 0;
            $comments = 0;
            $stars = 0;
            foreach ($cIds as $cid) {
                $comments += (int) ($commentsByNews[$cid] ?? 0);
                $stars += (int) ($reviewStarsByNews[$cid] ?? 0) + (int) ($favsByNews[$cid] ?? 0);
            }

            $storyMetrics[] = [
                'id' => (int) $ser->id,
                'title' => (string) ($ser->title ?: 'Untitled Story'),
                'status' => $stKey,
                'has_pending_chapter' => $hasWaiting,
                'progression' => ($ser->progression === 'completed') ? 'completed' : 'ongoing',
                'chapters' => $chapCount,
                'views' => $views,
                'stars' => $stars,
                'comments' => $comments,
                'manage_url' => route('account.story.edit', ['id' => $ser->id, 'tab' => 'contents']),
            ];
        }

        foreach ($standaloneMetas as $sm) {
            $cid = (int) $sm->news_id;
            $isLiveVisible = (int) $sm->status === 1 && (int) ($sm->visible ?? 1) === 1;
            $isBlocked = ((int) $sm->status === 1 && (int) ($sm->visible ?? 1) === 0) || ($sm->editorial_status === 'rejected');
            $isWaiting = (int) $sm->status === 0 && ($sm->editorial_status === 'pending_approval' || ! empty($sm->published_at));

            $stKey = $isBlocked ? 'blocked' : ($isLiveVisible ? 'verified' : ($isWaiting ? 'waiting' : 'draft'));
            $views = \App\Nahau\Reads::storyViewersCount($cid, null);
            $comments = (int) ($commentsByNews[$cid] ?? 0);
            $stars = (int) ($reviewStarsByNews[$cid] ?? 0) + (int) ($favsByNews[$cid] ?? 0);

            $storyMetrics[] = [
                'id' => $cid,
                'title' => (string) ($sm->title ?: 'Untitled Story'),
                'status' => $stKey,
                'has_pending_chapter' => $isWaiting,
                'progression' => 'completed',
                'chapters' => 1,
                'views' => $views,
                'stars' => $stars,
                'comments' => $comments,
                'manage_url' => route('account.mine'),
            ];
        }

        // Also count legacy NahauSubmission entries into status totals
        $legacyVerified = $subs->where('status', 'accepted')->count();
        $legacyBlocked = $subs->whereIn('status', ['declined', 'revisions'])->count();
        $legacyWaiting = $subs->whereIn('status', ['new', 'under_review'])->count();

        $metricsCol = collect($storyMetrics);
        $verifiedCount = $metricsCol->where('status', 'verified')->count() + $legacyVerified;
        $waitingCount = $metricsCol->where('status', 'waiting')->count() + $legacyWaiting;
        $blockedCount = $metricsCol->where('status', 'blocked')->count() + $legacyBlocked;
        $draftCount = $metricsCol->where('status', 'draft')->count();
        $ongoingCount = $metricsCol->where('progression', 'ongoing')->count();
        $completedCount = $metricsCol->where('progression', 'completed')->count() + $legacyVerified;

        $totalWorks = $subs->count() + $metricsCol->count();
        $totalChapters = (int) $metricsCol->sum('chapters');
        $totalViews = (int) $metricsCol->sum('views');
        $totalStars = (int) $metricsCol->sum('stars');
        $totalComments = (int) $metricsCol->sum('comments');

        $contribAnalytics = [
            'total_stories' => $totalWorks,
            'verified_count' => $verifiedCount,
            'waiting_count' => $waitingCount,
            'blocked_count' => $blockedCount,
            'draft_count' => $draftCount,
            'ongoing_count' => $ongoingCount,
            'completed_count' => $completedCount,
            'total_chapters' => $totalChapters,
            'total_views' => $totalViews,
            'total_stars' => $totalStars,
            'total_comments' => $totalComments,
            'status_donut' => [
                ['label' => 'Verified & Live', 'value' => $verifiedCount],
                ['label' => 'Waiting Approval', 'value' => $waitingCount],
                ['label' => 'Blocked / Revisions', 'value' => $blockedCount],
                ['label' => 'Draft', 'value' => $draftCount],
            ],
            'progression_donut' => [
                ['Ongoing Stories', $ongoingCount],
                ['Complete Stories', $completedCount],
            ],
            'stories' => $storyMetrics,
        ];

        return view('nahau-account.dashboard', [
            'u' => $u,
            'later' => $readLaterAll->count(),
            'readLaterItems' => $readLaterAll->take(5),
            'subsTotal' => $totalWorks,
            'subsOk' => $verifiedCount,
            'subsOpen' => $waitingCount,
            'contribAnalytics' => $contribAnalytics,
            'notes' => $notes,
            'unread' => ReaderNotes::unread($notes),
        ]);
    }

    public function lang(string $lang)
    {
        $this->me()->forceFill(['lang' => $lang])->save();

        return redirect()->back(fallback: route('account.dashboard'))->withCookie(cookie('nh_lang', $lang, 60 * 24 * 365));
    }

    public function favourites()
    {
        $ids = NahauFavorite::where('maanuser_id', $this->me()->id)->latest()->pluck('news_id');

        return view('nahau-account.stories', [
            'title' => 'Hadithi Nilizopenda (Favourites)',
            'sub' => 'Orodha ya hadithi zote na hadithi za mashujaa (African Heroes) ulizozipenda.',
            'stories' => $this->storiesByIds($ids),
            'empty' => 'Bado hujapenda hadithi yoyote. Bonyeza alama ya kupenda kwenye hadithi au shujaa ili kuiweka hapa.',
            'action' => 'fav'
        ]);
    }

    public function later()
    {
        $u = $this->me();
        $items = static::readLaterItems($u);

        return view('nahau-account.stories', [
            'title' => 'Read Later',
            'sub' => 'Stories you started reading or saved for later. Click Continue to pick up right where you stopped.',
            'stories' => $this->paged($items, 12),
            'empty' => 'No unfinished stories yet. Start reading any story and it will appear here so you can continue right where you left off.',
            'action' => 'later',
        ]);
    }

    public function history()
    {
        return redirect()->route('account.later');
    }

    public function follows()
    {
        return redirect()->route('account.profile')->withFragment('following');
    }

    public function followToggle(int $author)
    {
        abort_unless(NahauAuthor::whereKey($author)->exists(), 404);
        $row = NahauFollow::where('maanuser_id', $this->me()->id)->where('author_id', $author)->first();
        $isFollowing = false;
        if ($row) {
            $row->delete();
        } else {
            NahauFollow::create(['maanuser_id' => $this->me()->id, 'author_id' => $author]);
            $isFollowing = true;
        }

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'following' => $isFollowing,
                'count' => NahauFollow::where('author_id', $author)->count(),
            ]);
        }

        return back();
    }

    public function laterToggle(Request $r, int $news)
    {
        $u = auth('maanuser')->user();
        if (! $u) {
            return response()->json(['login' => true, 'message' => __('Please log in to save stories.')], 401);
        }
        abort_unless(Stories::query()->where('news.id', $news)->exists(), 404);
        $row = NahauReadingList::where('maanuser_id', $u->id)->where('news_id', $news)->first();

        // When explicitly removing from Read Later page, also dismiss in-progress tracking for this book
        if ($r->input('dismiss') === '1') {
            $seriesId = DB::table('nahau_story_meta')->where('news_id', $news)->value('series_id');
            $bookNewsIds = $seriesId
                ? DB::table('nahau_story_meta')->where('series_id', $seriesId)->pluck('news_id')->all()
                : [$news];

            NahauReadingList::where('maanuser_id', $u->id)->whereIn('news_id', $bookNewsIds)->delete();

            if (Schema::hasTable('nahau_reading') && Schema::hasColumn('nahau_reading', 'dismissed_at') && Schema::hasColumn('nahau_reading', 'maanuser_id')) {
                foreach ($bookNewsIds as $bnid) {
                    $existing = DB::table('nahau_reading')->where('maanuser_id', $u->id)->where('news_id', $bnid)->first();
                    if ($existing) {
                        DB::table('nahau_reading')->where('id', $existing->id)->update(['dismissed_at' => now()]);
                    } else {
                        DB::table('nahau_reading')->insert([
                            'news_id' => $bnid,
                            'maanuser_id' => $u->id,
                            'visitor' => 'u:' . $u->id,
                            'progress' => 0,
                            'last_progress' => 0,
                            'started_at' => now(),
                            'last_seen_at' => now(),
                            'dismissed_at' => now(),
                        ]);
                    }
                }
            }

            if ($r->expectsJson()) {
                return response()->json(['later' => false]);
            }
            return back()->with('ok', __('Removed from Read Later.'));
        }

        $row ? $row->delete() : NahauReadingList::create(['maanuser_id' => $u->id, 'news_id' => $news]);
        if ($r->expectsJson()) {
            return response()->json(['later' => ! $row]);
        }

        return back();
    }

    public function favToggle(int $news)
    {
        $row = NahauFavorite::where('maanuser_id', $this->me()->id)->where('news_id', $news)->first();
        $row ? $row->delete() : null;

        return back();
    }

    public function mine()
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        // Reader submissions
        $subs = NahauSubmission::where('email', $u->email)->orderByDesc('id')->get();

        // Platform stories authored by this user (standalone stories only, excluding series chapters)
        $liveStories = Stories::query(false)
            ->where('m.author_id', $author->id)
            ->whereNull('m.series_id')
            ->get();

        // Series / Novels created by this author
        $mySeries = NahauSeries::where('author_id', $author->id)
            ->withCount('chapters')
            ->orderByDesc('updated_at')
            ->get();

        return view('nahau-account.mine', [
            'subs' => $subs,
            'liveStories' => $liveStories,
            'mySeries' => $mySeries,
            'u' => $u,
            'author' => $author,
        ]);
    }

    public function storyCreate()
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        // Find or create a draft series
        $series = NahauSeries::where('author_id', $author->id)
            ->where('title', 'Untitled Story')
            ->whereNull('cover')
            ->latest()
            ->first();

        if (! $series) {
            $slugBase = 'story-' . $author->id . '-' . time();
            $series = NahauSeries::create([
                'title' => 'Untitled Story',
                'slug' => $slugBase,
                'author_id' => $author->id,
                'language' => $u->lang ?: 'en',
                'story_type' => 'fiction',
                'progression' => 'ongoing',
                'copyright' => 'All Rights Reserved',
                'rating' => 'general',
            ]);
        }

        return redirect()->route('account.story.edit', ['id' => $series->id, 'tab' => 'details']);
    }

    public function storyEdit(Request $r, int $id)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);
        $series = NahauSeries::where('id', $id)->where('author_id', $author->id)->firstOrFail();

        $chapters = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('m.series_id', $series->id)
            ->select('news.id', 'news.title', 'news.description', 'news.status', 'news.viewers', 'news.date', 'news.created_at', 'news.updated_at', 'm.chapter_no', 'm.slug', 'm.published_at')
            ->orderBy('m.chapter_no')
            ->get();

        $genres = [
            'fiction' => ['Collection', 'Short Story', 'Flash Fiction', 'Serialized'],
            'relationships' => ['Family', 'Personal Essay', 'Love', 'Friendship', 'Interview', 'Reader Story'],
            'african-heroes' => ['Biography', 'Interview', 'Community Hero', 'Historical Essay', 'Photo Story'],
        ];

        $copyrights = [
            'All Rights Reserved' => 'You do not allow your work to be used or adapted in any way without your permission.',
            'Public Domain' => 'Anyone can use, adapt, or distribute your work without restriction.',
            'Creative Commons (CC) Attribution' => 'Others can distribute and adapt your work, provided you are credited.',
            '(CC) Attrib. NonCommercial' => 'Others can adapt your work non-commercially with attribution.',
            '(CC) Attrib. NonComm. NoDerivs' => 'Others can share your work non-commercially in its original form only.',
            '(CC) Attrib. NonComm. ShareAlike' => 'Others can adapt non-commercially, sharing under identical terms.',
            '(CC) Attribution-ShareAlike' => 'Others can adapt commercially with credit and identical license.',
            '(CC) Attribution-NoDerivs' => 'Others can reuse commercially or non-commercially unchanged with credit.',
        ];

        $activeTab = in_array($r->query('tab'), ['details', 'contents', 'publish'], true) ? $r->query('tab') : 'details';

        return view('nahau-account.story-studio', [
            'u' => $u,
            'author' => $author,
            'series' => $series,
            'chapters' => $chapters,
            'genres' => $genres,
            'copyrights' => $copyrights,
            'activeTab' => $activeTab,
        ]);
    }

    public function storySaveDetails(Request $r)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        $d = $r->validate([
            'id' => 'required|integer',
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:2000',
            'language' => 'required|string|in:en,sw',
            'story_type' => 'required|string|in:fiction,relationships,african-heroes',
            'genre' => 'required|string|max:80',
            'genre_2' => 'nullable|string|max:80',
            'genre_3' => 'nullable|string|max:80',
            'copyright' => 'required|string|max:100',
            'rating' => 'required|string|in:general,mature',
            'cover' => 'nullable|image|max:5120',
        ]);

        // Auto-assign story_type if genre specifically matches relationships or heroes
        $relGenres = ['family', 'personal essay', 'love', 'friendship', 'interview', 'reader story', 'reader'];
        $heroGenres = ['biography', 'community hero', 'historical essay', 'photo story'];
        $chosenGenreLower = strtolower($d['genre']);
        if (in_array($chosenGenreLower, $relGenres, true) && $d['story_type'] === 'fiction') {
            $d['story_type'] = 'relationships';
        } elseif (in_array($chosenGenreLower, $heroGenres, true) && $d['story_type'] === 'fiction') {
            $d['story_type'] = 'african-heroes';
        }

        $series = NahauSeries::where('id', $d['id'])->where('author_id', $author->id)->firstOrFail();

        if ($r->hasFile('cover')) {
            $filename = 'series_cover_' . $series->id . '_' . time();
            $d['cover'] = imageUpload($r->file('cover'), 'public/uploads/series/', $series->cover, $filename);
        }

        if ($series->title === 'Untitled Story' && $d['title'] !== 'Untitled Story') {
            $slugBase = Str::slug($d['title']) ?: 'story-' . $series->id;
            $slug = $slugBase;
            $c = 1;
            while (NahauSeries::where('slug', $slug)->where('id', '!=', $series->id)->exists()) {
                $slug = $slugBase . '-' . (++$c);
            }
            $d['slug'] = $slug;
        }

        $series->fill($d)->save();

        if (!empty($series->genre)) {
            NahauStoryMeta::where('series_id', $series->id)->update([
                'label' => $series->genre,
                'format' => $series->genre,
            ]);
        }

        // Keep chapter news subcategory synchronized with series story_type
        $targetCatSlug = $series->story_type ?: 'fiction';
        $cat = Newscategory::where('slug', $targetCatSlug)->first();
        if ($cat) {
            $sub = Newssubcategory::where('category_id', $cat->id)->first() ?: Newssubcategory::first();
            if ($sub) {
                $chapterNewsIds = NahauStoryMeta::where('series_id', $series->id)->pluck('news_id');
                if ($chapterNewsIds->isNotEmpty()) {
                    News::whereIn('id', $chapterNewsIds)->update(['subcategory_id' => $sub->id]);
                }
            }
        }

        if ($r->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Story details saved successfully.',
                'series_id' => $series->id,
                'redirect' => route('account.story.edit', ['id' => $series->id, 'tab' => 'contents']),
            ]);
        }

        return redirect()->route('account.story.edit', ['id' => $series->id, 'tab' => 'contents'])->with('ok', 'Story details saved successfully.');
    }

    public function partCreate(Request $r, int $id)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);
        $series = NahauSeries::where('id', $id)->where('author_id', $author->id)->firstOrFail();

        // Calculate next chapter number
        $maxChapter = (int) DB::table('nahau_story_meta')->where('series_id', $series->id)->max('chapter_no');
        $nextNo = $maxChapter + 1;
        $title = 'Untitled Part ' . $nextNo;

        // Determine category & subcategory
        $cat = Newscategory::where('slug', $series->story_type ?: 'fiction')->first() ?: Newscategory::first();
        $sub = Newssubcategory::where('category_id', $cat->id)->first() ?: Newssubcategory::first();

        $news = News::create([
            'title' => $title,
            'summary' => '',
            'description' => '',
            'subcategory_id' => $sub->id,
            'speciality_id' => 1,
            'reporter_id' => 1,
            'user_id' => 1,
            'breaking_news' => 0,
            'viewers' => 0,
            'status' => 0, // Draft
            'date' => now()->toDateString(),
            'image' => json_encode([]),
        ]);

        $slugBase = Str::slug($series->title . '-part-' . $nextNo) ?: 'part-' . $nextNo;
        $slug = $slugBase . '-' . $news->id;

        NahauStoryMeta::updateOrCreate(
            ['news_id' => $news->id],
            [
                'slug' => $slug,
                'series_id' => $series->id,
                'author_id' => $author->id,
                'chapter_no' => $nextNo,
                'language' => $series->language ?: 'en',
                'label' => $series->genre ?: 'Short Story',
                'format' => $series->genre ?: 'Short Story',
            ]
        );

        return redirect()->route('account.story.partWrite', ['id' => $series->id, 'partId' => $news->id]);
    }

    public function partWrite(int $id, int $partId)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);
        $series = NahauSeries::where('id', $id)->where('author_id', $author->id)->firstOrFail();

        $part = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('news.id', $partId)
            ->where('m.series_id', $series->id)
            ->select('news.id', 'news.title', 'news.description', 'news.status', 'news.updated_at', 'm.chapter_no', 'm.slug', 'm.published_at')
            ->firstOrFail();

        $chapters = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('m.series_id', $series->id)
            ->select('news.id', 'news.title', 'news.status', 'm.chapter_no', 'news.updated_at')
            ->orderBy('m.chapter_no')
            ->get();

        $wordCount = str_word_count(strip_tags((string) $part->description));

        return view('nahau-account.story-write', [
            'u' => $u,
            'author' => $author,
            'series' => $series,
            'part' => $part,
            'chapters' => $chapters,
            'wordCount' => $wordCount,
        ]);
    }

    public function partSave(Request $r, int $partId)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        $part = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('news.id', $partId)
            ->where('m.author_id', $author->id)
            ->select('news.*')
            ->firstOrFail();

        $title = trim($r->input('title', ''));
        $body = nclean(trim((string) $r->input('description', '')));

        $part->title = $title ?: 'Untitled Part';
        $part->description = $body;
        $part->summary = Str::limit(strip_tags($body), 200);

        if ($r->hasFile('photo')) {
            $filename = 'part_img_' . $part->id . '_' . time();
            $imgPath = imageUpload($r->file('photo'), 'public/uploads/images/nahau/', null, $filename);
            $part->image = json_encode([$imgPath]);
        }

        $part->save();

        // Update meta slug if title changed
        $meta = NahauStoryMeta::where('news_id', $part->id)->first();
        if ($meta) {
            $meta->touch();
        }

        $wordCount = str_word_count(strip_tags($body));

        return response()->json([
            'status' => 'saved',
            'words' => $wordCount,
            'saved_at' => now()->format('h:i A'),
            'message' => 'Draft saved successfully',
        ]);
    }

    public function partUploadImage(Request $r, int $partId)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        $part = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('news.id', $partId)
            ->where('m.author_id', $author->id)
            ->select('news.id')
            ->firstOrFail();

        $r->validate([
            'image' => 'required|image|max:5120',
        ]);

        $filename = 'part_inline_' . $part->id . '_' . time() . '_' . Str::lower(Str::random(4));
        $imgPath = imageUpload($r->file('image'), 'public/uploads/images/nahau/', null, $filename);

        return response()->json([
            'ok' => true,
            'url' => media_url($imgPath),
            'path' => $imgPath,
        ]);
    }

    public function partPublish(Request $r, int $partId)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        $part = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('news.id', $partId)
            ->where('m.author_id', $author->id)
            ->select('news.*', 'm.series_id')
            ->firstOrFail();

        $now = now();
        // All submitted/published stories from normal users await Editor-in-Chief approval before appearing publicly
        $part->status = 0;
        $part->date = $now->toDateString();
        if ($r->filled('title')) {
            $part->title = $r->input('title');
        }
        if ($r->filled('description')) {
            $cleanBody = nclean((string) $r->input('description'));
            $part->description = $cleanBody;
            $part->summary = Str::limit(strip_tags($cleanBody), 200);
        }
        $part->save();

        $meta = NahauStoryMeta::where('news_id', $part->id)->first();
        if ($meta) {
            $meta->published_at = $now;
            $meta->editorial_status = 'pending_approval';
            $meta->save();
        }

        if ($part->series_id) {
            $series = NahauSeries::find($part->series_id);
            if ($series) {
                if ($r->filled('progression')) {
                    $series->progression = $r->input('progression');
                }
                if (! $series->published_at) {
                    $series->published_at = $now;
                }
                $series->save();
            }
        }

        $msg = 'Chapter submitted! Your chapter is waiting for approval and will go live once approved.';
        if ($r->expectsJson()) {
            return response()->json([
                'status' => 'pending_approval',
                'published_at' => $now->format('M d, Y · h:i A'),
                'time_ago' => $now->diffForHumans(),
                'message' => $msg,
            ]);
        }

        return redirect()->route('account.story.edit', ['id' => $part->series_id, 'tab' => 'contents'])->with('ok', $msg);
    }

    public function partDelete(int $partId)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        $part = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('news.id', $partId)
            ->where('m.author_id', $author->id)
            ->select('news.*', 'm.series_id')
            ->firstOrFail();

        $seriesId = $part->series_id;
        NahauStoryMeta::where('news_id', $part->id)->delete();
        $part->delete();

        return redirect()->route('account.story.edit', ['id' => $seriesId, 'tab' => 'contents'])->with('ok', 'Part deleted.');
    }

    public function storyDelete(int $id)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        // Check if it's a series owned by this author
        $series = NahauSeries::where('id', $id)->where('author_id', $author->id)->first();
        if ($series) {
            $chapterIds = NahauStoryMeta::where('series_id', $series->id)->pluck('news_id')->toArray();
            if (!empty($chapterIds)) {
                DB::table('nahau_reads')->whereIn('news_id', $chapterIds)->delete();
                DB::table('nahau_reading')->whereIn('news_id', $chapterIds)->delete();
                DB::table('nahau_reviews')->whereIn('news_id', $chapterIds)->delete();
                DB::table('nahau_favorites')->whereIn('news_id', $chapterIds)->delete();
                DB::table('newscomments')->whereIn('news_id', $chapterIds)->delete();
                NahauStoryMeta::whereIn('news_id', $chapterIds)->delete();
                News::whereIn('id', $chapterIds)->delete();
            }
            $series->delete();

            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Story deleted successfully!']);
            }
            return redirect()->route('account.mine')->with('ok', 'Story deleted successfully!');
        }

        // Or an individual story (liveStory) authored by this author
        $story = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('news.id', $id)
            ->where('m.author_id', $author->id)
            ->select('news.*')
            ->first();

        if ($story) {
            DB::table('nahau_reads')->where('news_id', $story->id)->delete();
            DB::table('nahau_reading')->where('news_id', $story->id)->delete();
            DB::table('nahau_reviews')->where('news_id', $story->id)->delete();
            DB::table('nahau_favorites')->where('news_id', $story->id)->delete();
            DB::table('newscomments')->where('news_id', $story->id)->delete();
            NahauStoryMeta::where('news_id', $story->id)->delete();
            $story->delete();

            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Story deleted successfully!']);
            }
            return redirect()->route('account.mine')->with('ok', 'Story deleted successfully!');
        }

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'Story not found or unauthorized.'], 404);
        }
        return redirect()->route('account.mine')->with('error', 'Story not found.');
    }

    public function storyReaderPreview(int $id, ?int $partId = null)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);
        $series = NahauSeries::where('id', $id)->firstOrFail();

        $chapters = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('m.series_id', $series->id)
            ->select('news.id', 'news.title', 'news.description', 'news.status', 'news.viewers', 'm.chapter_no', 'm.slug')
            ->orderBy('m.chapter_no')
            ->get();

        if ($partId) {
            $part = $chapters->firstWhere('id', $partId) ?: $chapters->first();
        } else {
            $part = $chapters->first();
        }

        if (! $part) {
            return redirect()->route('account.story.edit', ['id' => $series->id, 'tab' => 'contents'])->with('error', 'Please add a part to preview.');
        }

        $authorAvatar = $author->photo ? media_url($author->photo) : null;
        $authorName = $author->name;
        $authorSlug = '@' . $author->slug;
        $seriesCover = $series->cover ? media_url($series->cover) : null;

        // Real telemetry
        $views = (int) ($part->viewers ?? 0);
        $stars = \App\Models\NahauFavorite::where('news_id', $part->id)->count();
        $commentsCount = \App\Models\NahauReview::where('news_id', $part->id)->count();

        return view('nahau-account.story-reader-preview', [
            'series' => $series,
            'part' => $part,
            'chapters' => $chapters,
            'author' => $author,
            'authorName' => $authorName,
            'authorSlug' => $authorSlug,
            'authorAvatar' => $authorAvatar,
            'seriesCover' => $seriesCover,
            'views' => $views,
            'stars' => $stars,
            'commentsCount' => $commentsCount,
        ]);
    }

    /** The reader's own submission: preview, status and the editor's note. */
    public function submission(int $id)
    {
        $s = NahauSubmission::where('id', $id)->where('email', $this->me()->email)->firstOrFail();
        $live = null;
        if ($s->hero_id && ($h = \App\Models\NahauHero::find($s->hero_id)) && ($st = Stories::query()->where('news.id', $h->news_id)->first())) {
            $live = Stories::url($st);
        }

        return view('nahau-account.submission', ['s' => $s, 'live' => $live]);
    }

    public function submissionFile(int $id)
    {
        $s = NahauSubmission::where('id', $id)->where('email', $this->me()->email)->firstOrFail();
        abort_unless($s->file_path && \Illuminate\Support\Facades\Storage::exists($s->file_path), 404);

        return \Illuminate\Support\Facades\Storage::response($s->file_path, basename($s->file_path), [], 'inline');
    }

    public function notifications()
    {
        $all = ReaderNotes::for($this->me(), 200);

        return view('nahau-account.notifications', [
            'pageNotes' => $this->paged($all, 12),
            'unread' => ReaderNotes::unread($all),
            'totalNotes' => count($all),
        ]);
    }

    public function notificationsOpen(Request $r)
    {
        $u = $this->me();
        $key = trim((string) $r->query('key', ''));
        $to = trim((string) $r->query('to', ''));

        if ($key !== '') {
            ReaderNotes::dismiss((int) $u->id, [$key]);

            if (str_starts_with($key, 'editorial:') && Schema::hasTable('nahau_editorial_alerts')) {
                $alertId = (int) substr($key, strlen('editorial:'));
                if ($alertId > 0) {
                    \App\Models\NahauEditorialAlert::where('id', $alertId)
                        ->whereRaw('LOWER(recipient_email) = ?', [strtolower((string) $u->email)])
                        ->update(['read_at' => now()]);
                }
            }
        }

        // Allow only safe relative paths or same-host URLs
        $safeTarget = route('account.notifications');
        if ($to !== '') {
            if (str_starts_with($to, '/')) {
                $safeTarget = $to;
            } else {
                $toHost = parse_url($to, PHP_URL_HOST);
                $appHost = parse_url(url('/'), PHP_URL_HOST);
                if ($toHost && ($toHost === $appHost || $toHost === $r->getHost())) {
                    $safeTarget = $to;
                }
            }
        }

        return redirect()->to($safeTarget);
    }

    public function notificationsRead()
    {
        $this->me()->forceFill(['notif_seen_at' => now()])->save();

        return back();
    }

    public function notificationsClear(Request $r)
    {
        $u = $this->me();
        $all = ReaderNotes::for($u, 200);
        $keys = array_column($all, 'key');

        ReaderNotes::dismiss((int) $u->id, $keys);

        if (Schema::hasTable('nahau_editorial_alerts') && ! empty($u->email)) {
            \App\Models\NahauEditorialAlert::where('audience', \App\Models\NahauEditorialAlert::AUDIENCE_AUTHOR)
                ->whereRaw('LOWER(recipient_email) = ?', [strtolower((string) $u->email)])
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        $u->forceFill(['notif_seen_at' => now()])->save();

        if ($r->expectsJson()) {
            return response()->json(['ok' => true, 'cleared' => count($keys)]);
        }

        return back()->with('ok', 'All notifications cleared.');
    }

    public function getOrCreateAuthor(Maanuser $u): NahauAuthor
    {
        $author = NahauAuthor::where('email', $u->email)->first();
        if (! $author) {
            $name = trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) ?: 'Author';
            $slugBase = \Illuminate\Support\Str::slug($name) ?: 'author-' . $u->id;
            $slug = $slugBase;
            $c = 1;
            while (NahauAuthor::where('slug', $slug)->exists()) {
                $slug = $slugBase . '-' . (++$c);
            }
            $author = NahauAuthor::create([
                'name' => $name,
                'slug' => $slug,
                'email' => $u->email,
                'role' => null,
                'is_official_author' => false,
                'bio' => $u->bio ?: 'Storyteller sharing original stories on Nahau Africa.',
                'photo' => $u->photo,
                'cover' => $u->cover,
                'country' => $u->country ?: 'Tanzania',
                'city' => $u->country ?: 'Dar es Salaam',
            ]);
        }
        return $author;
    }

    public function profile()
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);
        $followers = NahauFollow::where('author_id', $author->id)->with('maanuser')->latest()->get();

        // All users / authors followed by this account (moved from dashboard to Profile)
        $followedRows = NahauFollow::where('maanuser_id', $u->id)->with('author')->latest()->get();
        $followingAuthors = $followedRows->map(function ($flw) {
            $a = $flw->author;
            if (! $a) {
                return null;
            }
            $mu = $a->email ? Maanuser::where('email', $a->email)->first() : null;
            $a->display_photo = ($a->photo ? media_url($a->photo) : null) ?: (($mu && $mu->photo) ? media_url($mu->photo) : null);
            $a->stories_count = DB::table('nahau_story_meta')->where('author_id', $a->id)->count();
            $a->followers_count = NahauFollow::where('author_id', $a->id)->count();
            $a->followed_at = $flw->created_at;
            return $a;
        })->filter()->values();

        $rawPublished = Stories::query(false)->where('m.author_id', $author->id)->get();
        $myPublishedStories = $rawPublished
            ->groupBy(fn ($row) => ! empty($row->series_id) ? ('series:' . $row->series_id) : ('story:' . $row->id))
            ->map(function ($group) {
                $sorted = $group->sortBy(fn ($r) => [(int) ($r->chapter_no ?? 9999), (int) $r->id])->values();
                $first = clone $sorted->first();
                $first->display_title = (string) ($first->series_title ?: $first->title);
                $first->display_cover = ! empty($first->series_cover) ? media_url($first->series_cover) : nimage($first);
                $first->chapter_count = $sorted->count();
                $first->viewers = (int) $sorted->sum('viewers');

                return $first;
            })
            ->values();
        $countries = [
            'Tanzania', 'Kenya', 'Uganda', 'Rwanda', 'Burundi', 'DR Congo',
            'South Sudan', 'Somalia', 'Nigeria', 'Ghana', 'South Africa',
            'Egypt', 'Ethiopia', 'Zambia', 'Zimbabwe', 'Malawi', 'Mozambique',
            'Namibia', 'Botswana', 'United Kingdom', 'United States', 'Canada',
            'Germany', 'France', 'India', 'United Arab Emirates'
        ];

        return view('nahau-account.profile', [
            'u' => $u,
            'author' => $author,
            'followers' => $followers,
            'followingAuthors' => $followingAuthors,
            'myPublishedStories' => $myPublishedStories,
            'countries' => $countries,
        ]);
    }

    public function profileSave(Request $r)
    {
        $u = $this->me();
        $d = $r->validate([
            'first_name' => 'required|string|max:80',
            'last_name' => 'nullable|string|max:80',
            'phone' => 'nullable|string|max:30',
            'country' => 'nullable|string|max:80',
            'bio' => 'nullable|string|max:2000',
            'lang' => 'nullable|in:sw,en',
            'reading_goal' => 'nullable|integer|min:1|max:120',
            'photo' => 'nullable|image|max:15360',
            'cover' => 'nullable|image|max:15360',
            'featured_stories' => 'nullable|array',
        ]);

        if (empty($d['lang'])) {
            $d['lang'] = $u->lang ?: 'en';
        }
        if (empty($d['reading_goal'])) {
            $d['reading_goal'] = $u->reading_goal ?: 15;
        }

        if ($r->hasFile('photo')) {
            $filename = 'author_avatar_' . $u->id . '_' . time();
            $d['photo'] = imageUpload($r->file('photo'), 'public/uploads/authors/', $u->photo, $filename);
        }

        if ($r->hasFile('cover')) {
            $filename = 'author_cover_' . $u->id . '_' . time();
            $d['cover'] = imageUpload($r->file('cover'), 'public/uploads/authors/', $u->cover, $filename);
        }

        if ($r->has('featured_stories')) {
            $d['featured_stories'] = json_encode($r->input('featured_stories', []));
        }

        $u->forceFill($d)->save();

        // Sync with ALL matching author records (updates author name across every story automatically)
        $fullName = trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) ?: 'Author';
        $author = $this->getOrCreateAuthor($u);
        $syncFields = [
            'name' => $fullName,
            'bio' => $u->bio,
            'country' => $u->country,
            'city' => $u->country,
        ];
        if (! empty($d['photo'])) {
            $syncFields['photo'] = $d['photo'];
        } elseif (! empty($u->photo)) {
            $syncFields['photo'] = $u->photo;
        }
        if (! empty($d['cover'])) {
            $syncFields['cover'] = $d['cover'];
        } elseif (! empty($u->cover)) {
            $syncFields['cover'] = $u->cover;
        }
        if (isset($d['featured_stories'])) {
            $syncFields['featured_stories'] = $d['featured_stories'];
        }
        $author->fill($syncFields)->save();

        // Ensure any duplicate author rows with the same email also stay in sync
        if (! empty($u->email)) {
            NahauAuthor::whereRaw('LOWER(email) = ?', [strtolower((string) $u->email)])
                ->where('id', '!=', $author->id)
                ->update(['name' => $fullName]);

            // Sync matching staff User account if the same person also has a staff account
            \App\Models\User::whereRaw('LOWER(email) = ?', [strtolower((string) $u->email)])
                ->update([
                    'first_name' => (string) $u->first_name,
                    'last_name' => (string) ($u->last_name ?? ''),
                ]);
        }

        return back()->with('ok', __('Profile updated successfully.'))->withCookie(cookie('nh_lang', $d['lang'], 60 * 24 * 365));
    }

    public function password(Request $r)
    {
        $d = $r->validate(['current' => 'required', 'password' => 'required|string|min:8|confirmed']);
        $u = $this->me();
        if (! Hash::check($d['current'], $u->password)) {
            return back()->withErrors(['current' => 'Nenosiri la sasa si sahihi.']);
        }
        $u->forceFill(['password' => Hash::make($d['password'])])->save();

        return back()->with('ok', 'Nenosiri limebadilishwa.');
    }
}

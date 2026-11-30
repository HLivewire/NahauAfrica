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

    public function dashboard(Request $r)
    {
        $u = $this->me();
        $range = in_array((int) $r->query('range'), [7, 30, 90], true) ? (int) $r->query('range') : 30;
        $from = now()->subDays($range - 1)->startOfDay();
        $byDay = $this->reads()->whereBetween('day', [$from->toDateString(), now()->toDateString()])
            ->select('day', DB::raw('count(*) as c'), DB::raw('count(distinct news_id) as s'))->groupBy('day')->get()->keyBy('day');
        $labels = $a = $b = [];
        for ($t = $from->copy(); $t <= now(); $t->addDay()) {
            $row = $byDay[$t->toDateString()] ?? null;
            $labels[] = $t->format('d M'); $a[] = (int) ($row->c ?? 0); $b[] = (int) ($row->s ?? 0);
        }
        $monthReads = (int) $this->reads()->whereYear('day', now()->year)->whereMonth('day', now()->month)->distinct()->count('news_id');
        $goal = max(1, (int) ($u->reading_goal ?: 6));
        $week = collect(range(6, 0))->map(fn ($i) => (int) $this->reads()->where('day', now()->subDays($i)->toDateString())->count())->all();
        $subs = NahauSubmission::where('email', $u->email)->get();
        $notes = ReaderNotes::for($u, 12);
        $recent = $this->reads()->join('news', 'news.id', '=', 'nahau_reads.news_id')->select('news.id', 'news.title', DB::raw('max(nahau_reads.created_at) as at'))
            ->groupBy('news.id', 'news.title')->orderByDesc('at')->limit(5)->get();
        $meta = DB::table('nahau_story_meta as m')->leftJoin('nahau_authors as a', 'a.id', '=', 'm.author_id')->whereIn('m.news_id', $recent->pluck('id'))->select('m.news_id', 'm.language', 'a.name as author')->get()->keyBy('news_id');

        return view('nahau-account.dashboard', [
            'u' => $u, 'range' => $range, 'labels' => $labels, 'a' => $a, 'b' => $b, 'week' => $week,
            'readTotal' => (int) $this->reads()->distinct()->count('news_id'), 'goal' => $goal, 'monthReads' => $monthReads,
            'goalPct' => min(100, (int) round($monthReads / $goal * 100)),
            'favs' => NahauFavorite::where('maanuser_id', $u->id)->count(), 'later' => NahauReadingList::where('maanuser_id', $u->id)->count(),
            'follows' => NahauFollow::where('maanuser_id', $u->id)->count(),
            'subsTotal' => $subs->count(), 'subsOk' => $subs->whereIn('status', ['accepted'])->count(), 'subsOpen' => $subs->whereIn('status', ['new', 'under_review', 'revisions'])->count(),
            'notes' => $notes, 'unread' => ReaderNotes::unread($notes), 'recent' => $recent, 'meta' => $meta,
            'newStories' => Stories::query()->where('news.date', '>=', now()->subDays(7)->toDateString())->count(),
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
        // 1. Explicitly saved to reading list
        $savedIds = NahauReadingList::where('maanuser_id', $u->id)->latest()->pluck('news_id');
        // 2. In-progress reads (ambazo hakuzimaliza kusoma, kaishia njiani)
        $readIds = $this->reads()
            ->select('news_id', DB::raw('max(created_at) as at'))
            ->groupBy('news_id')
            ->orderByDesc('at')
            ->limit(100)
            ->pluck('news_id');

        $mergedIds = $readIds->merge($savedIds)->unique()->values();

        return view('nahau-account.stories', [
            'title' => 'Soma Baadaye (In-Progress Reads)',
            'sub' => 'Hadithi au visa vya mashujaa ulivyoviacha njiani, bonyeza "Endelea Kusoma" uendelee pale ulipoishia.',
            'stories' => $this->storiesByIds($mergedIds),
            'empty' => 'Huna hadithi uliyoishia kusoma njiani. Anza kusoma hadithi au riwaya yoyote!',
            'action' => 'later'
        ]);
    }

    public function history()
    {
        return redirect()->route('account.later');
    }

    public function follows()
    {
        $u = $this->me();
        $myAuthor = $this->getOrCreateAuthor($u);

        // 1. Authors the user is actively following
        $followedIds = NahauFollow::where('maanuser_id', $u->id)->pluck('author_id')->all();

        $followingAuthors = NahauAuthor::whereIn('id', $followedIds)
            ->whereNotNull('email')
            ->get()->each(function ($a) {
                $a->following = true;
                $a->stories_count = DB::table('nahau_story_meta')->where('author_id', $a->id)->count();
                $a->followers_count = NahauFollow::where('author_id', $a->id)->count();
            });

        // 2. Followers (People who follow the current user / author) with mutual follow-back status
        $followerRows = NahauFollow::where('author_id', $myAuthor->id)->with('maanuser')->latest()->get();
        $myFollowers = $followerRows->map(function ($flw) use ($followedIds) {
            $m = $flw->maanuser;
            if (! $m) return null;
            $mAuthor = NahauAuthor::where('email', $m->email)->first();
            if (! $mAuthor) {
                $mAuthor = $this->getOrCreateAuthor($m);
            }
            if ($m->photo && $mAuthor->photo !== $m->photo) {
                $mAuthor->photo = $m->photo;
                $mAuthor->save();
            }
            $isFollowingBack = in_array($mAuthor->id, $followedIds, true);
            return (object) [
                'user' => $m,
                'author' => $mAuthor,
                'is_following_back' => $isFollowingBack,
                'created_at' => $flw->created_at,
            ];
        })->filter()->values();

        // 3. Genuine registered users with DB accounts to discover & follow (strictly exclude sample authors where email is null, and exclude myself)
        $discoverMaanusers = Maanuser::whereNotNull('email')
            ->where('id', '!=', $u->id)
            ->get();

        $discoverAuthors = $discoverMaanusers->map(function ($mu) use ($followedIds) {
            $a = NahauAuthor::where('email', $mu->email)->first();
            if (! $a) {
                $a = $this->getOrCreateAuthor($mu);
            }
            if ($mu->photo && $a->photo !== $mu->photo) {
                $a->photo = $mu->photo;
                $a->save();
            }
            $a->following = in_array($a->id, $followedIds, true);
            $a->stories_count = DB::table('nahau_story_meta')->where('author_id', $a->id)->count();
            $a->followers_count = NahauFollow::where('author_id', $a->id)->count();
            return $a;
        })->filter(function ($a) use ($followedIds) {
            return ! in_array($a->id, $followedIds, true);
        })->values();

        return view('nahau-account.follows', [
            'followingAuthors' => $followingAuthors,
            'myFollowers' => $myFollowers,
            'discoverAuthors' => $discoverAuthors,
        ]);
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
        $body = trim($r->input('description', ''));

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
        $part->status = 1; // Published
        $part->date = $now->toDateString();
        if ($r->filled('title')) {
            $part->title = $r->input('title');
        }
        if ($r->filled('description')) {
            $part->description = $r->input('description');
            $part->summary = Str::limit(strip_tags($r->input('description')), 200);
        }
        $part->save();

        $meta = NahauStoryMeta::where('news_id', $part->id)->first();
        if ($meta) {
            $meta->published_at = $now;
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

        if ($r->expectsJson()) {
            return response()->json([
                'status' => 'published',
                'published_at' => $now->format('M d, Y · h:i A'),
                'time_ago' => $now->diffForHumans(),
                'message' => 'Chapter published successfully!',
            ]);
        }

        return redirect()->route('account.story.edit', ['id' => $part->series_id, 'tab' => 'contents'])->with('ok', 'Chapter published successfully!');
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

        return view('nahau-account.notifications', ['pageNotes' => $this->paged($all, 10), 'unread' => ReaderNotes::unread($all)]);
    }

    public function notificationsRead()
    {
        $this->me()->forceFill(['notif_seen_at' => now()])->save();

        return back();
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
                'role' => 'Author',
                'bio' => $u->bio ?: 'Author sharing captivating stories on Nahau Africa.',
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
        $myPublishedStories = Stories::query(false)->where('m.author_id', $author->id)->get();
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

        // Sync with author record
        $author = $this->getOrCreateAuthor($u);
        $author->name = trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) ?: 'Author';
        $author->bio = $u->bio;
        $author->country = $u->country;
        $author->city = $u->country;
        if (!empty($d['photo'])) {
            $author->photo = $d['photo'];
        } elseif (!empty($u->photo)) {
            $author->photo = $u->photo;
        }
        if (!empty($d['cover'])) {
            $author->cover = $d['cover'];
        } elseif (!empty($u->cover)) {
            $author->cover = $u->cover;
        }
        if (isset($d['featured_stories'])) {
            $author->featured_stories = $d['featured_stories'];
        }
        $author->save();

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

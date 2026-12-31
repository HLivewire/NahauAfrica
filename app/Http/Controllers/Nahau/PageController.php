<?php

namespace App\Http\Controllers\Nahau;

use App\Http\Controllers\Controller;
use App\Models\NahauAuthor;
use App\Models\NahauHero;
use App\Models\NahauPage;
use App\Models\NahauSeries;
use App\Models\NahauTeam;
use App\Nahau\Stories;
use Illuminate\Http\Request;

class PageController extends Controller
{
    private const SHOWCASE_SECTIONS = ['fiction', 'relationships', 'african-heroes'];
    private const LATEST_PAGE_SIZE = 20;

    private function buildCarouselSlide(\App\Models\NahauSlide $sl, bool $publishedOnly = true): ?array
    {
        if ($sl->kind === 'hero') {
            $h = $sl->hero;
            $st = null;
            if ($h && $h->news_id) {
                $st = Stories::query($publishedOnly)->where('news.id', $h->news_id)->first()
                    ?: Stories::query(false)->where('news.id', $h->news_id)->first();
            } elseif ($sl->news_id) {
                $st = Stories::query($publishedOnly)->where('news.id', $sl->news_id)->first()
                    ?: Stories::query(false)->where('news.id', $sl->news_id)->first();
            }
            if (! $st) {
                return null;
            }
            $img = ($sl->image ? nimage($sl->image) : null)
                ?: ($h && $h->portrait ? nimage($h->portrait) : null)
                ?: ($st->series_cover ? media_url($st->series_cover) : null)
                ?: nimage($st);
            $kicker = __('African Heroes');
            $title = $sl->headline ?: ($h ? $h->name : Stories::title($st));
            $sum = $sl->summary ?: ($h && $h->spotlight_summary ? $h->spotlight_summary : ($st->series_description ?: ($st->dek ?: ($st->summary ?? ''))));
            $cta = __('Read more');
        } else {
            $st = Stories::query($publishedOnly)->where('news.id', $sl->news_id)->first();
            if (! $st && $sl->news_id) {
                // If linked chapter is draft, prefer the first published chapter of its series; else render the linked story so active carousel slides never vanish
                $seriesId = \App\Models\NahauStoryMeta::where('news_id', $sl->news_id)->value('series_id');
                if ($seriesId) {
                    $st = Stories::query(true)->where('m.series_id', $seriesId)->reorder('m.chapter_no')->first();
                }
                if (! $st) {
                    $st = Stories::query(false)->where('news.id', $sl->news_id)->first();
                }
            }
            if (! $st) {
                return null;
            }
            $img = ($sl->image ? nimage($sl->image) : null)
                ?: ($st->series_cover ? media_url($st->series_cover) : null)
                ?: nimage($st);
            $kicker = $sl->kicker ?: ($st->section === 'relationships' ? __('Relationships') : __('Fiction'));
            $title = $sl->headline ?: Stories::title($st);
            $sum = $sl->summary ?: ($st->series_description ?: ($st->dek ?: ($st->summary ?? '')));
            $cta = __('Read more');
        }

        return [
            'id' => $sl->id,
            'slot' => $sl->slot,
            'color' => $sl->color ?: 'dark',
            'kind' => $sl->kind,
            'kicker' => $kicker,
            'title' => $title,
            'img' => $img,
            'sum' => \Illuminate\Support\Str::limit(strip_tags((string) $sum), 320),
            'url' => Stories::url($st),
            'cta' => $cta,
        ];
    }

    public function home(Request $request)
    {
        // Featured New Story spotlight: rotates every 2 days continuously across the 3 latest published stories
        // across Fiction, Relationships, and African Heroes (never Jobs).
        $latestThree = Stories::inCatalog()
            ->whereIn('newscategories.slug', self::SHOWCASE_SECTIONS)
            ->reorder()
            ->orderByRaw('COALESCE(ser.published_at, m.published_at, news.created_at) DESC')
            ->orderByDesc('news.id')
            ->limit(3)
            ->get()
            ->values();

        $featured = null;
        if ($latestThree->isNotEmpty()) {
            $slotIndex = ((int) floor(now()->timestamp / (2 * 86400))) % $latestThree->count();
            $featured = $latestThree->get($slotIndex);
        }

        $latestBase = Stories::inCatalog()->whereIn('newscategories.slug', self::SHOWCASE_SECTIONS);
        $latestTotal = (clone $latestBase)->count();
        $latest = (clone $latestBase)->limit(self::LATEST_PAGE_SIZE)->get();
        Stories::hydrateCardStats($latest);
        $hasMoreLatest = $latestTotal > $latest->count();
        $latestPageSize = self::LATEST_PAGE_SIZE;

        // "New Story Chapters" homepage spotlights (up to 3 slides, manually curated by Section Editor — NEVER auto-added)
        $newChaptersSlides = [];
        $nscSavedList = array_slice(\App\Nahau\SiteContent::newStoryChaptersList(), 0, 3);
        $allNscChapterIds = [];
        foreach ($nscSavedList as $nscSaved) {
            foreach ((array) ($nscSaved['chapter_ids'] ?? []) as $cid) {
                $cid = (int) $cid;
                if ($cid > 0) {
                    $allNscChapterIds[$cid] = true;
                }
            }
        }
        $nscRowsById = ! empty($allNscChapterIds)
            ? Stories::query(true)->whereIn('news.id', array_keys($allNscChapterIds))->get()->keyBy('id')
            : collect();

        foreach ($nscSavedList as $nscSaved) {
            if (empty($nscSaved['chapter_ids'])) {
                continue;
            }
            $orderedChapters = collect($nscSaved['chapter_ids'])
                ->map(fn ($cid) => $nscRowsById->get((int) $cid))
                ->filter()
                ->values();

            if ($orderedChapters->isNotEmpty()) {
                $anchor = $orderedChapters->first();
                $newChaptersSlides[] = [
                    'id' => $nscSaved['id'],
                    'title' => Stories::title($anchor),
                    'story_url' => Stories::url($anchor),
                    'section' => nsection($anchor->section, 'name'),
                    'author' => Stories::authorName($anchor),
                    'description' => $nscSaved['description'] !== ''
                        ? $nscSaved['description']
                        : trim(strip_tags((string) ($anchor->series_description ?: ($anchor->dek ?: $anchor->summary)))),
                    'chapters' => $orderedChapters,
                ];
            }
            if (count($newChaptersSlides) >= 3) {
                break;
            }
        }
        $newChaptersSpotlight = $newChaptersSlides[0] ?? null;

        // "Explore our sections" cards (editable & show/hide controlled by Section Editor)
        $exploreSections = \App\Nahau\SiteContent::exploreSections();

        $series = null;
        $chapters = collect();

        // Meet the voices: count DISTINCT published visible stories (1 per series + standalone stories, NEVER raw chapters) in 1 batch query
        $voices = NahauAuthor::where('show_on_home', 1)->orderBy('home_order')->limit(12)->get();
        if ($voices->isNotEmpty()) {
            $voiceIds = $voices->pluck('id')->all();
            $voiceStoryCounts = \Illuminate\Support\Facades\DB::table('news')
                ->join('newssubcategories', 'news.subcategory_id', '=', 'newssubcategories.id')
                ->join('newscategories', 'newssubcategories.category_id', '=', 'newscategories.id')
                ->join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
                ->where('news.status', 1)
                ->whereRaw('COALESCE(m.visible, 1) = 1')
                ->whereIn('newscategories.slug', array_keys(config('nahau.sections')))
                ->whereIn('m.author_id', $voiceIds)
                ->groupBy('m.author_id')
                ->selectRaw("m.author_id, COUNT(DISTINCT COALESCE(CONCAT('s:', m.series_id), CONCAT('n:', news.id))) as cnt")
                ->pluck('cnt', 'author_id');
            $voices->each(function ($a) use ($voiceStoryCounts) {
                $a->story_count = (int) ($voiceStoryCounts[$a->id] ?? 0);
            });
        }

        // Home carousel: up to 4 active slides (heroes or stories), each for a set number of days (App\Models\NahauSlide).
        $slides = \App\Models\NahauSlide::with('hero')->live()->orderBy('slot')->limit(\App\Models\NahauSlide::MAX_ACTIVE)->get()
            ->map(fn ($sl) => $this->buildCarouselSlide($sl, true))
            ->filter()
            ->values();

        // Preview redirect support (?slide=ID): bring the requested slide to index 0 so it displays immediately
        $previewSlideId = (int) $request->query('slide', 0);
        if ($previewSlideId > 0) {
            $existingIdx = $slides->search(fn ($s) => (int) ($s['id'] ?? 0) === $previewSlideId);
            if ($existingIdx !== false) {
                $target = $slides->pull($existingIdx);
                $slides = $slides->prepend($target)->values();
            } elseif (auth('web')->check()) {
                $previewRow = \App\Models\NahauSlide::with('hero')->find($previewSlideId);
                if ($previewRow && ($built = $this->buildCarouselSlide($previewRow, false))) {
                    $slides = $slides->prepend($built)->values();
                }
            }
        }

        return view('nahau.home', compact('featured', 'latest', 'latestTotal', 'hasMoreLatest', 'latestPageSize', 'series', 'chapters', 'newChaptersSpotlight', 'newChaptersSlides', 'exploreSections', 'voices', 'slides'));
    }

    /**
     * Paginated JSON endpoint for the Bento/Masonry Latest Stories "More" button (+20 cards per click).
     */
    public function latestStories(Request $request)
    {
        $offset = max(0, (int) $request->query('offset', 0));
        $limit = min(40, max(1, (int) $request->query('limit', self::LATEST_PAGE_SIZE)));

        $base = Stories::inCatalog()->whereIn('newscategories.slug', self::SHOWCASE_SECTIONS);
        $total = (clone $base)->count();
        $stories = (clone $base)->offset($offset)->limit($limit)->get();
        Stories::hydrateCardStats($stories);

        $html = view('nahau.partials.latest_cards', ['stories' => $stories])->render();
        $nextOffset = $offset + $stories->count();

        return response()->json([
            'ok' => true,
            'html' => $html,
            'count' => $stories->count(),
            'next_offset' => $nextOffset,
            'total' => $total,
            'has_more' => $nextOffset < $total,
        ]);
    }

    public function write()
    {
        if (! auth('web')->check() && ! \App\Nahau\SiteContent::isSectionVisible('write_for_us')) {
            return redirect()->route('home');
        }

        return view('nahau.write', [
            'writeIntro' => \App\Nahau\SiteContent::writeIntro(),
            'publishCards' => \App\Nahau\SiteContent::whatWePublishCards(),
            'stepsCards' => \App\Nahau\SiteContent::howItWorksCards(),
        ]);
    }

    public function about()
    {
        return view('nahau.about', [
            'team' => NahauTeam::where('visible', 1)->orderBy('sort')->orderBy('id')->get(),
            'standards' => NahauPage::where('slug', 'editorial-standards')->first(),
            'missionVision' => \App\Nahau\SiteContent::missionVision(),
            'standForCards' => \App\Nahau\SiteContent::standForCards(),
            'editorialStandards' => \App\Nahau\SiteContent::editorialStandards(),
            'contact' => \App\Nahau\SiteContent::contact(),
        ]);
    }

    public function contact()
    {
        if (! auth('web')->check() && ! \App\Nahau\SiteContent::isSectionVisible('contact_us')) {
            return redirect()->route('home');
        }

        return view('nahau.contact', [
            'contact' => \App\Nahau\SiteContent::contact(),
        ]);
    }

    public function policy(string $page)
    {
        if (! auth('web')->check()) {
            if ($page === 'editorial-standards' && ! \App\Nahau\SiteContent::isSectionVisible('editorial_standards')) {
                return redirect()->route('home');
            }
            if ($page !== 'editorial-standards' && ! \App\Nahau\SiteContent::isSectionVisible('policy_pages')) {
                return redirect()->route('home');
            }
        }
        $q = NahauPage::where('slug', $page);
        if (! auth('web')->check()) {
            $q->where('visible', 1);
        }
        $p = $q->first();
        if (! $p && $page === 'editorial-standards') {
            $es = \App\Nahau\SiteContent::editorialStandards();
            $p = new NahauPage([
                'slug' => 'editorial-standards',
                'title_en' => $es['title'],
                'title_sw' => $es['title'],
                'body_en' => $es['full_body_en'],
                'body_sw' => $es['full_body_sw'] ?: $es['full_body_en'],
                'visible' => true,
            ]);
        }
        abort_unless($p, 404);

        return view('nahau.policy', compact('p'));
    }
}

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
        $hasMoreLatest = $latestTotal > $latest->count();
        $latestPageSize = self::LATEST_PAGE_SIZE;

        // "New Story Chapters" homepage spotlight curated by Section Editor (with live fallback to latest published story chapters)
        $newChaptersSpotlight = null;
        $nscSaved = \App\Nahau\SiteContent::newStoryChapters();
        if (! empty($nscSaved['chapter_ids'])) {
            $pickedRows = Stories::query(true)
                ->whereIn('news.id', $nscSaved['chapter_ids'])
                ->get()
                ->keyBy('id');

            $orderedChapters = collect($nscSaved['chapter_ids'])
                ->map(fn ($cid) => $pickedRows->get((int) $cid))
                ->filter()
                ->values();

            if ($orderedChapters->isNotEmpty()) {
                $anchor = $orderedChapters->first();
                $newChaptersSpotlight = [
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
        }

        // Graceful fallback when Section Editor hasn't saved one yet (never render an empty right column!)
        if (! $newChaptersSpotlight) {
            $fallbackSeries = NahauSeries::where('featured', 1)->first();
            $fallbackChapters = collect();
            if ($fallbackSeries) {
                $fallbackChapters = Stories::query(true)
                    ->where('m.series_id', $fallbackSeries->id)
                    ->reorder('m.chapter_no')
                    ->limit(3)
                    ->get();
            }
            if ($fallbackChapters->isEmpty()) {
                $fallbackBook = Stories::inCatalog()
                    ->whereIn('newscategories.slug', self::SHOWCASE_SECTIONS)
                    ->first();
                if ($fallbackBook) {
                    $fallbackChapters = $fallbackBook->series_id
                        ? Stories::query(true)->where('m.series_id', $fallbackBook->series_id)->reorder('m.chapter_no')->limit(3)->get()
                        : collect([$fallbackBook]);
                }
            }
            if ($fallbackChapters->isNotEmpty()) {
                $anchor = $fallbackChapters->first();
                $newChaptersSpotlight = [
                    'title' => Stories::title($anchor),
                    'story_url' => Stories::url($anchor),
                    'section' => nsection($anchor->section, 'name'),
                    'author' => Stories::authorName($anchor),
                    'description' => trim(strip_tags((string) ($anchor->series_description ?: ($anchor->dek ?: $anchor->summary)))),
                    'chapters' => $fallbackChapters,
                ];
            }
        }

        $series = null;
        $chapters = collect();

        $voices = NahauAuthor::where('show_on_home', 1)->orderBy('home_order')->limit(12)->get()->map(function ($a) {
            $a->story_count = Stories::query()->where('m.author_id', $a->id)->count();
            return $a;
        });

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

        return view('nahau.home', compact('featured', 'latest', 'latestTotal', 'hasMoreLatest', 'latestPageSize', 'series', 'chapters', 'newChaptersSpotlight', 'voices', 'slides'));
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
        return view('nahau.contact', [
            'contact' => \App\Nahau\SiteContent::contact(),
        ]);
    }

    public function policy(string $page)
    {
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

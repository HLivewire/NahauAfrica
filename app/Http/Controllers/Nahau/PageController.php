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

    public function home()
    {
        // Jobs & Careers live independently in the Jobs section — never mixed into Latest stories.
        $featured = Stories::inCatalog()->whereIn('newscategories.slug', self::SHOWCASE_SECTIONS)->where('m.featured', 1)->first()
            ?: Stories::inCatalog()->whereIn('newscategories.slug', self::SHOWCASE_SECTIONS)->first();

        $latestBase = Stories::inCatalog()->whereIn('newscategories.slug', self::SHOWCASE_SECTIONS);
        $latestTotal = (clone $latestBase)->count();
        $latest = (clone $latestBase)->limit(self::LATEST_PAGE_SIZE)->get();
        $hasMoreLatest = $latestTotal > $latest->count();
        $latestPageSize = self::LATEST_PAGE_SIZE;

        $series = NahauSeries::where('featured', 1)->first();
        $chapters = collect();
        if ($series) {
            $chapters = Stories::query()->where('m.series_id', $series->id)->reorder('m.chapter_no')->get();
        }

        $voices = NahauAuthor::where('show_on_home', 1)->orderBy('home_order')->limit(12)->get()->map(function ($a) {
            $a->story_count = Stories::query()->where('m.author_id', $a->id)->count();
            return $a;
        });

        // Home carousel: up to 4 active slides (heroes or books), each for a set number of days (App\Models\NahauSlide).
        $slides = \App\Models\NahauSlide::live()->orderBy('slot')->limit(\App\Models\NahauSlide::MAX_ACTIVE)->get()->map(function ($sl) {
            if ($sl->kind === 'hero') {
                $h = $sl->hero;
                $st = $h ? Stories::query()->where('news.id', $h->news_id)->first() : null;
                if (! $h || ! $st) {
                    return null;
                }
                $img = ($sl->image ? nimage($sl->image) : null) ?: ($h->portrait ? nimage($h->portrait) : null) ?: nimage($st);
                $kicker = __('African Heroes');
                $title = $sl->headline ?: $h->name;
                $sum = $sl->summary ?: ($h->spotlight_summary ?: ($st->summary ?? ''));
            } else {
                $st = Stories::query()->where('news.id', $sl->news_id)->first();
                if (! $st) {
                    return null;
                }
                $img = ($sl->image ? nimage($sl->image) : null) ?: nimage($st);
                $kicker = $sl->kicker ?: __('Book');
                $title = $sl->headline ?: $st->title;
                $sum = $sl->summary ?: ($st->dek ?: ($st->summary ?? ''));
            }

            return ['slot' => $sl->slot, 'color' => $sl->color, 'kind' => $sl->kind, 'kicker' => $kicker, 'title' => $title, 'img' => $img,
                'sum' => \Illuminate\Support\Str::limit(strip_tags((string) $sum), 320), 'url' => Stories::url($st),
                'cta' => $sl->kind === 'book' ? __('Read the book') : __('Read more')];
        })->filter()->values();

        return view('nahau.home', compact('featured', 'latest', 'latestTotal', 'hasMoreLatest', 'latestPageSize', 'series', 'chapters', 'voices', 'slides'));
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
        return view('nahau.write');
    }

    public function about()
    {
        return view('nahau.about', [
            'team' => NahauTeam::where('visible', 1)->orderBy('sort')->get(),
            'standards' => NahauPage::where('slug', 'editorial-standards')->first(),
        ]);
    }

    public function contact()
    {
        return view('nahau.contact');
    }

    public function policy(string $page)
    {
        $q = NahauPage::where('slug', $page);
        if (! auth('web')->check()) {
            $q->where('visible', 1);
        }
        $p = $q->firstOrFail();

        return view('nahau.policy', compact('p'));
    }
}

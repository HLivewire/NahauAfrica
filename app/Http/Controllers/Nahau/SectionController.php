<?php

namespace App\Http\Controllers\Nahau;

use App\Http\Controllers\Controller;
use App\Models\NahauOpportunity;
use App\Nahau\Stories;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    public function show(Request $request, string $section)
    {
        $cfg = config("nahau.sections.$section");
        abort_unless($cfg, 404);

        // Jobs: Opportunities is the default tab; stories open with ?view=stories
        if ($section === 'jobs-careers' && ! $request->ajax() && ! $request->hasAny(['view', 'q', 'format', 'page'])) {
            return redirect(nroute('opportunities'));
        }

        $format = in_array($request->query('format'), $cfg['formats'], true)
            ? $request->query('format')
            : (collect($cfg['formats'])->first(fn ($f) => strcasecmp($f, (string) $request->query('format')) === 0 || \Illuminate\Support\Str::slug($f) === $request->query('format')));
        $q = trim((string) $request->query('q', ''));

        $query = Stories::inCatalog($section)->reorder();
        if ($format) {
            $fmtLower = strtolower($format);
            $query->where(function ($w) use ($fmtLower) {
                $w->whereRaw('LOWER(COALESCE(m.format, "")) = ?', [$fmtLower])
                  ->orWhereRaw('LOWER(COALESCE(m.label, "")) = ?', [$fmtLower])
                  ->orWhereRaw('LOWER(COALESCE(ser.genre, "")) = ?', [$fmtLower]);
                if (in_array($fmtLower, ['serialized', 'serialised'], true)) {
                    $w->orWhereRaw('LOWER(COALESCE(m.format, "")) IN ("serialized", "serialised")')
                      ->orWhereRaw('LOWER(COALESCE(ser.genre, "")) IN ("serialized", "serialised")');
                }
                if (in_array($fmtLower, ['reader story', 'reader'], true)) {
                    $w->orWhereRaw('LOWER(COALESCE(m.format, "")) IN ("reader story", "reader")')
                      ->orWhereRaw('LOWER(COALESCE(ser.genre, "")) IN ("reader story", "reader")');
                }
            });
        }
        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
            $query->where(function ($w) use ($like) {
                $w->where('news.title', 'like', $like)->orWhere('m.dek', 'like', $like)
                    ->orWhere('news.summary', 'like', $like)->orWhere('a.name', 'like', $like)
                    ->orWhere('news.tags', 'like', $like);
            });
        }
        // Site language first, other language after (with a language tag on the card)
        $query->orderByRaw("CASE WHEN COALESCE(m.language,'en') = ? THEN 0 ELSE 1 END", [nlocale()])
            ->orderByDesc('news.date')->orderByDesc('news.id');

        $stories = $query->paginate(12)->withQueryString();
        Stories::hydrateCardStats($stories->items());

        if ($request->ajax() || $request->header('X-Nahau-Fragment')) {
            return view('nahau.partials.results', compact('section', 'cfg', 'stories', 'format', 'q'));
        }

        return view('nahau.section', compact('section', 'cfg', 'stories', 'format', 'q'));
    }

    public function opportunities(Request $request)
    {
        $type = array_key_exists($request->query('type'), config('nahau.opportunity_types')) ? $request->query('type') : null;
        $list = NahauOpportunity::open()->when($type, fn ($q) => $q->where('type', $type))
            ->orderByRaw('COALESCE(published_at, created_at) DESC')->orderByDesc('id')->get();   // newest first
        $jobStories = Stories::inCatalog('jobs-careers')->limit(12)->get();
        Stories::hydrateCardStats($jobStories);

        $view = $request->ajax() ? 'nahau.partials.opportunity_list' : 'nahau.opportunities';

        return view($view, ['section' => 'jobs-careers', 'cfg' => config('nahau.sections.jobs-careers'), 'list' => $list, 'type' => $type, 'jobStories' => $jobStories]);
    }

    public function opportunity(string $slug)
    {
        $o = NahauOpportunity::open()->where('slug', $slug)->first();
        if (! $o && auth('web')->check()) {
            $o = NahauOpportunity::where('slug', $slug)->where('status', 'published')->first();
        }
        abort_unless($o, 404);

        return view('nahau.opportunity', ['o' => $o, 'section' => 'jobs-careers', 'cfg' => config('nahau.sections.jobs-careers')]);
    }
}

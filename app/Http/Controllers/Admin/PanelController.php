<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\Role;
use App\Models\User;
use App\Nahau\AdminAnalytics;
use App\Nahau\Audit;
use App\Nahau\Panel;
use App\Nahau\Stories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** NahauAfrica admin shell: dashboard, users and roles, my profile, my password. */
class PanelController extends Controller
{
    private function view(Request $r, string $name, array $data = [], string $title = 'Admin')
    {
        // Modal requests get only the partial; direct visits get the partial inside the shell.
        return $r->ajax()
            ? view('nahau-admin.'.$name, $data)
            : view('nahau-admin.page', ['partial' => 'nahau-admin.'.$name, 'data' => $data, 'title' => $title]);
    }

    public function dashboard(Request $r)
    {
        $role = Panel::letter();
        $u = auth()->user();

        if ($role === 'E' && ($r->is('admin') || $r->is('admin/dashboard'))) {
            return redirect()->route('editor.dashboard');
        }

        // 1. Writer Studio Dashboard ([W] and legacy [C])
        if (in_array($role, ['W', 'C'], true)) {
            $author = \App\Models\NahauAuthor::where('email', $u->email)->first();
            if (! $author) {
                $fullName = trim(($u->first_name ?? '').' '.($u->last_name ?? ''));
                $baseSlug = Str::slug($fullName) ?: 'mwandishi-'.$u->id;
                $author = \App\Models\NahauAuthor::create([
                    'email' => $u->email,
                    'name' => $fullName ?: ($u->user_name ?? 'Mwandishi'),
                    'slug' => $baseSlug,
                    'role' => 'Writer',
                    'bio' => 'Mwandishi kwenye Nahau Africa.',
                ]);
            }

            $followersCount = \App\Models\NahauFollow::where('author_id', $author->id)->count();

            // Stories created by this writer
            $myStories = News::query()
                ->where('news.user_id', $u->id)
                ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
                ->select('news.*', 'm.language', 'm.series_id', 'm.chapter_no', 'm.corrections')
                ->latest('news.created_at')
                ->get();

            $liveStories = $myStories->where('status', 1);
            $pendingStories = $myStories->where('status', 0);
            $totalViews = (int) $liveStories->sum('viewers');

            // Submissions & editorial notes
            $editorialSubmissions = \App\Models\NahauSubmission::where('email', $u->email)
                ->latest()
                ->get();
            $revisionStories = $editorialSubmissions->where('status', 'revisions');

            // Serials / Novels by this author
            $mySeries = \App\Models\NahauSeries::where('author_id', $author->id)->latest()->get();

            // Editorial inbox messages & alerts (including Admin-hidden reasons forwarded by EIC & rejections)
            $editorialNotes = \App\Models\NahauMessage::where('email', $u->email)->latest()->take(6)->get();
            $editorialAlerts = \Illuminate\Support\Facades\Schema::hasTable('nahau_editorial_alerts')
                ? \App\Models\NahauEditorialAlert::where('audience', \App\Models\NahauEditorialAlert::AUDIENCE_AUTHOR)
                    ->whereRaw('LOWER(recipient_email) = ?', [strtolower(trim((string) $u->email))])
                    ->whereNull('read_at')
                    ->orderByDesc('id')
                    ->get()
                : collect();

            return view('nahau-admin.dashboard', [
                'role' => 'W',
                'u' => $u,
                'author' => $author,
                'followersCount' => $followersCount,
                'liveStories' => $liveStories,
                'pendingStories' => $pendingStories,
                'revisionStories' => $revisionStories,
                'editorialSubmissions' => $editorialSubmissions,
                'mySeries' => $mySeries,
                'totalViews' => $totalViews,
                'editorialNotes' => $editorialNotes,
                'editorialAlerts' => $editorialAlerts,
            ]);
        }

        // 2. Editor-in-Chief Dashboard ([E])
        if ($role === 'E') {
            $unverifiedOpps = \App\Models\NahauOpportunity::whereNull('verified_by')->latest()->get();
            $pendingSubmissions = \App\Models\NahauSubmission::whereIn('status', ['new', 'under_review'])->latest()->get();
            $expiringSlides = \App\Nahau\Panel::canRes('carousel') ? \App\Models\NahauSlide::expiring()->orderBy('ends_at')->get() : collect();
            $recentReviews = \App\Models\NahauReview::latest()->take(6)->get();
            $allPublished = Stories::inCatalog()->count();

            // Stories submitted/published by normal users, contributors, or admins awaiting Editor-in-Chief approval
            $pendingStories = News::query()
                ->join('newssubcategories', 'news.subcategory_id', '=', 'newssubcategories.id')
                ->join('newscategories', 'newssubcategories.category_id', '=', 'newscategories.id')
                ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
                ->leftJoin('nahau_authors as a', 'a.id', '=', 'm.author_id')
                ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
                ->whereIn('newscategories.slug', ['fiction', 'relationships', 'african-heroes'])
                ->where('news.status', 0)
                ->where(function ($w) {
                    $w->whereNull('m.series_id')
                        ->orWhereRaw('news.id = (SELECT m2.news_id FROM nahau_story_meta m2 WHERE m2.series_id = m.series_id ORDER BY COALESCE(m2.chapter_no, 9999), m2.news_id ASC LIMIT 1)');
                })
                ->select(
                    'news.id',
                    'news.title',
                    'news.created_at',
                    'news.updated_at',
                    'newscategories.name as section_name',
                    'newscategories.slug as section_slug',
                    'm.language',
                    'm.editorial_status',
                    'm.editorial_note',
                    'm.series_id',
                    'a.name as author_name',
                    'a.email as author_email',
                    'ser.title as series_title'
                )
                ->orderByDesc('news.updated_at')
                ->limit(30)
                ->get();

            $allDrafts = $pendingStories->count();

            // Stories hidden by Administrator with reason — EIC can review & notify the Author/User
            $adminHiddenAlerts = \Illuminate\Support\Facades\Schema::hasTable('nahau_editorial_alerts')
                ? \App\Models\NahauEditorialAlert::where('audience', \App\Models\NahauEditorialAlert::AUDIENCE_EIC)
                    ->whereNull('read_at')
                    ->orderByDesc('id')
                    ->get()
                : collect();

            return view('nahau-admin.dashboard', [
                'role' => 'E',
                'u' => $u,
                'unverifiedOpps' => $unverifiedOpps,
                'pendingSubmissions' => $pendingSubmissions,
                'pendingStories' => $pendingStories,
                'adminHiddenAlerts' => $adminHiddenAlerts,
                'expiringSlides' => $expiringSlides,
                'recentReviews' => $recentReviews,
                'allPublished' => $allPublished,
                'allDrafts' => $allDrafts,
            ]);
        }

        // 3. Section Editor Dashboard ([S]) — dedicated /sectioneditor workspace
        if ($role === 'S') {
            return redirect()->route('sectioneditor.dashboard');
        }

        // 4. Translator Dashboard ([T]) — dedicated /translator workspace
        if ($role === 'T') {
            return redirect()->route('translator.dashboard');
        }

        // 5. Administrator Dashboard ([A]): 100% exact live database records
        $published = Stories::query()->count();
        $drafts = Stories::query(false)->where('news.status', 0)->count();
        $views = (int) Stories::query(false)->where('news.status', 1)->sum('news.viewers');

        // Exact language distribution across all active languages (originals + published visible translations)
        $langMap = \App\Models\NahauLanguage::allMap();
        $origLangRows = Stories::query()
            ->reorder()
            ->select(DB::raw("LOWER(COALESCE(NULLIF(m.language, ''), 'en')) as lang"), DB::raw('count(*) as c'))
            ->groupBy('lang')
            ->pluck('c', 'lang')
            ->all();
        $trLangRows = \Illuminate\Support\Facades\Schema::hasTable('nahau_chapter_translations')
            ? \App\Models\NahauChapterTranslation::where('status', 'published')
                ->where('admin_hidden', false)
                ->select(DB::raw('LOWER(language) as lang'), DB::raw('count(*) as c'))
                ->groupBy('lang')
                ->pluck('c', 'lang')
                ->all()
            : [];
        $languagesChart = [];
        foreach ($langMap as $code => $meta) {
            $cnt = (int) ($origLangRows[$code] ?? 0) + (int) ($trLangRows[$code] ?? 0);
            if ($cnt > 0 || in_array($code, ['sw', 'en'], true)) {
                $languagesChart[] = [$meta['name'], $cnt];
            }
        }

        // Exact published Nahau stories per month (last 6 months, using COALESCE(date, DATE(created_at)))
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $d = now()->subMonths($i);
            $cnt = Stories::query(false)
                ->where('news.status', 1)
                ->whereRaw('YEAR(COALESCE(news.date, news.created_at)) = ? AND MONTH(COALESCE(news.date, news.created_at)) = ?', [$d->year, $d->month])
                ->count();
            $months[] = [$d->translatedFormat('M'), $cnt];
        }
        $top = Stories::query()
            ->reorder()
            ->where('news.viewers', '>', 0)
            ->orderByDesc('news.viewers')
            ->take(6)
            ->get()
            ->map(fn ($n) => [Str::limit((string) ($n->series_title ?: $n->title), 34), (int) $n->viewers])
            ->all();

        // Live Translation & Chapter Audio Moderation Metrics
        $hasTr = \Illuminate\Support\Facades\Schema::hasTable('nahau_chapter_translations');
        $hasAu = \Illuminate\Support\Facades\Schema::hasTable('nahau_chapter_audios');
        $trStats = [
            'translations_total' => $hasTr ? \App\Models\NahauChapterTranslation::count() : 0,
            'translations_visible' => $hasTr ? \App\Models\NahauChapterTranslation::where('status', 'published')->where('admin_hidden', false)->count() : 0,
            'translations_hidden' => $hasTr ? \App\Models\NahauChapterTranslation::where('admin_hidden', true)->count() : 0,
            'audios_total' => $hasAu ? \App\Models\NahauChapterAudio::count() : 0,
            'audios_visible' => $hasAu ? \App\Models\NahauChapterAudio::where('status', 'published')->where('admin_hidden', false)->count() : 0,
            'audios_hidden' => $hasAu ? \App\Models\NahauChapterAudio::where('admin_hidden', true)->count() : 0,
        ];

        $recentModItems = $hasTr
            ? \App\Models\NahauChapterTranslation::query()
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

        $d = [
            'role' => 'A',
            'published' => $published,
            'drafts' => $drafts,
            'views' => $views,
            'subs' => \App\Models\NahauSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->count(),
            'opps' => \App\Models\NahauOpportunity::open()->count(),
            'oppsUnverified' => \App\Models\NahauOpportunity::whereNull('verified_by')->count(),
            'newSubs' => \App\Models\NahauSubmission::where('status', 'new')->count(),
            'newMsgs' => \App\Models\NahauMessage::where('status', 'new')->count(),
            'newOpp' => \App\Models\NahauOpportunitySubmission::where('status', 'new')->count(),
            'authors' => \App\Models\NahauAuthor::count(),
            'languages' => $languagesChart,
            'months' => $months, 'top' => $top,
            'trStats' => $trStats,
            'recentModItems' => $recentModItems,
            'pending' => \App\Models\NahauSubmission::where('status', 'new')->latest()->take(5)->get(),
            'expiring' => \App\Nahau\Panel::canRes('carousel') ? \App\Models\NahauSlide::expiring()->orderBy('ends_at')->get() : collect(),
        ];

        $d += $this->analytics($r);
        $analyticsRange = in_array((int) $r->query('range'), [7, 14, 30, 90], true) ? (int) $r->query('range') : 30;
        $d['adminAnalytics'] = AdminAnalytics::build($analyticsRange);

        return view('nahau-admin.dashboard', $d + ['canInbox' => Panel::canRes('submissions'), 'full' => in_array(Panel::letter(), ['A', 'E'], true)]);
    }

    /**
     * Dedicated Administrator Analytics sub-pages accessed from the Dashboard sidebar dropdown:
     * /admin/analytics/{content|readers|authors|translation|technical|editorial}
     */
    public function analyticsSection(Request $r, string $section)
    {
        abort_unless(Panel::isAdmin(), 403);
        $catalog = [
            'content' => [
                'title' => 'Content Analytics',
                'subtitle' => 'Stories inventory, drafts, pending approvals, rejections, ratings, scheduled releases, and top-performing titles.',
                'icon' => 'fa-book-open',
                'color' => '#2563eb',
                'bg' => 'rgba(37,99,235,.12)',
                'cta_label' => 'Manage All Stories',
                'cta_url' => route('admin.stories'),
            ],
            'readers' => [
                'title' => 'Reader Engagement Analytics',
                'subtitle' => 'Live readership activity, new vs returning readers, reading duration, device breakdown, traffic channels, and search insights.',
                'icon' => 'fa-users',
                'color' => '#d91c24',
                'bg' => 'rgba(217,28,36,.12)',
            ],
            'authors' => [
                'title' => 'Authors & Contributors Analytics',
                'subtitle' => 'Contributor productivity, approval rates, inactive writers, engagement impact, and live Author Leaderboard.',
                'icon' => 'fa-feather-pointed',
                'color' => '#7c3aed',
                'bg' => 'rgba(124,58,237,.12)',
                'cta_label' => 'Manage Contributors',
                'cta_url' => route('admin.nahau.index', 'authors'),
            ],
            'translation' => [
                'title' => 'Translation & Audio Analytics',
                'subtitle' => 'Multilingual coverage, pending vs completed translations, audio stories, playback counts, and completion rates.',
                'icon' => 'fa-headphones',
                'color' => '#0891b2',
                'bg' => 'rgba(8,145,178,.12)',
                'cta_label' => 'Moderate Translations & Audio',
                'cta_url' => route('admin.translations.index'),
            ],
            'subscribers' => [
                'title' => 'Subscriber & Newsletter Analytics',
                'subtitle' => 'Total & active subscribers, growth rate, unsubscribes, newsletter open & click rates, and subscriber story views.',
                'icon' => 'fa-envelope-open-text',
                'color' => '#2563eb',
                'bg' => 'rgba(37,99,235,.12)',
                'cta_label' => 'View Subscribers Directory',
                'cta_url' => route('admin.subscribers.index'),
            ],
            'inquiries' => [
                'title' => 'Inquiries Analytics',
                'subtitle' => 'Unanswered & overdue inquiries, response & resolution rates, admin handling performance, repeat senders, peak hours, and spam protection.',
                'icon' => 'fa-comments',
                'color' => '#d91c24',
                'bg' => 'rgba(217,28,36,.12)',
                'cta_label' => 'Open Contact Messages',
                'cta_url' => route('admin.nahau.index', 'messages'),
            ],
            'technical' => [
                'title' => 'Website Traffic & Technical Monitoring',
                'subtitle' => 'Real-time website uptime, server response time, failed/500 requests, storage & DB footprint, sessions, and security alerts.',
                'icon' => 'fa-server',
                'color' => '#16a34a',
                'bg' => 'rgba(22,163,74,.12)',
                'cta_label' => 'View Audit Logs',
                'cta_url' => route('admin.audit'),
            ],
            'editorial' => [
                'title' => 'Editorial Workflow Analytics',
                'subtitle' => 'Pending reviews, average approval turnaround, revision bottlenecks, overdue reviews, editor output, and publishing funnel.',
                'icon' => 'fa-clipboard-check',
                'color' => '#ea580c',
                'bg' => 'rgba(234,88,12,.12)',
                'cta_label' => 'Open Stories Queue',
                'cta_url' => route('admin.stories'),
            ],
        ];

        abort_unless(isset($catalog[$section]), 404);
        $range = in_array((int) $r->query('range'), [7, 14, 30, 90], true) ? (int) $r->query('range') : 30;
        $data = AdminAnalytics::buildSection($section, $range);

        return view('nahau-admin.analytics-section', [
            'section' => $section,
            'meta' => $catalog[$section],
            'adminAnalytics' => $data,
        ]);
    }

    /** Date-range analytics: reads per day, countries, most-read, returning readers, monthly stories. */
    private function analytics(Request $r): array
    {
        $range = in_array((int) $r->query('range'), [7, 30, 90, 365], true) ? (int) $r->query('range') : 30;
        $to = now()->endOfDay();
        $from = now()->subDays($range - 1)->startOfDay();
        $prevFrom = $from->copy()->subDays($range);
        $has = \Illuminate\Support\Facades\Schema::hasTable('nahau_reads');
        $reads = fn () => DB::table('nahau_reads');

        // reads + unique readers per bucket (day, or month for the 1-year view)
        $labels = $a = $b = [];
        if ($range <= 90) {
            $byDay = $has ? $reads()->whereBetween('day', [$from->toDateString(), $to->toDateString()])
                ->select('day', DB::raw('count(*) as c'), DB::raw('count(distinct visitor) as u'))->groupBy('day')->get()->keyBy('day') : collect();
            for ($t = $from->copy(); $t <= $to; $t->addDay()) {
                $row = $byDay[$t->toDateString()] ?? null;
                $labels[] = $t->format('d M'); $a[] = (int) ($row->c ?? 0); $b[] = (int) ($row->u ?? 0);
            }
        } else {
            for ($i = 11; $i >= 0; $i--) {
                $m = now()->subMonths($i);
                $q = $has ? $reads()->whereYear('day', $m->year)->whereMonth('day', $m->month) : null;
                $labels[] = $m->translatedFormat('M'); $a[] = $q ? (int) $q->count() : 0; $b[] = $q ? (int) $q->distinct()->count('visitor') : 0;
            }
        }
        $uniq = fn ($f, $t) => $has ? (int) $reads()->whereBetween('day', [$f->toDateString(), $t->toDateString()])->distinct()->count('visitor') : 0;
        $uNow = $uniq($from, $to); $uPrev = $uniq($prevFrom, $from->copy()->subDay());

        $pubNow = Stories::query(false)
            ->where('news.status', 1)
            ->whereRaw('DATE(COALESCE(news.date, news.created_at)) BETWEEN ? AND ?', [$from->toDateString(), $to->toDateString()])
            ->count();
        $pubPrev = Stories::query(false)
            ->where('news.status', 1)
            ->whereRaw('DATE(COALESCE(news.date, news.created_at)) BETWEEN ? AND ?', [$prevFrom->toDateString(), $from->copy()->subDay()->toDateString()])
            ->count();

        // Exact 7-day sparklines: published stories/day AND unique readers/day (fixes old subSpark mismatch!)
        $pubSpark = collect(range(6, 0))->map(function ($i) {
            $day = now()->subDays($i)->toDateString();

            return Stories::query(false)
                ->where('news.status', 1)
                ->whereRaw('DATE(COALESCE(news.date, news.created_at)) = ?', [$day])
                ->count();
        })->all();

        $uniqueSpark = collect(range(6, 0))->map(function ($i) use ($has, $reads) {
            if (! $has) {
                return 0;
            }
            $day = now()->subDays($i)->toDateString();

            return (int) $reads()->where('day', $day)->distinct()->count('visitor');
        })->all();

        $countries = $has ? $reads()->whereBetween('day', [$from->toDateString(), $to->toDateString()])->whereNotNull('country')
            ->select('country', DB::raw('count(distinct visitor) as c'))->groupBy('country')->orderByDesc('c')->get() : collect();
        $names = ['TZ' => 'Tanzania', 'KE' => 'Kenya', 'UG' => 'Uganda', 'NG' => 'Nigeria', 'RW' => 'Rwanda', 'ZA' => 'South Africa', 'GH' => 'Ghana', 'ET' => 'Ethiopia', 'US' => 'United States', 'GB' => 'United Kingdom'];
        $cList = $countries->take(4)->map(fn ($c) => [$names[$c->country] ?? $c->country, (int) $c->c])->all();
        if ($countries->count() > 4) {
            $cList[] = ['Nyingine', (int) $countries->slice(4)->sum('c')];
        }

        $mostRead = $has ? $reads()->join('news', 'news.id', '=', 'nahau_reads.news_id')->whereBetween('day', [$from->toDateString(), $to->toDateString()])
            ->select('news.title', 'nahau_reads.language', DB::raw('count(*) as c'))->groupBy('news.id', 'news.title', 'nahau_reads.language')->orderByDesc('c')->take(5)->get()
            ->map(fn ($x) => [Str::limit($x->title, 48), strtoupper($x->language ?: 'en'), (int) $x->c])->all() : [];
        $mostReadFallback = false;
        if (empty($mostRead)) {
            $mostRead = Stories::query()
                ->reorder()
                ->where('news.viewers', '>', 0)
                ->orderByDesc('news.viewers')
                ->take(5)
                ->get()
                ->map(fn ($x) => [Str::limit((string) ($x->series_title ?: $x->title), 48), strtoupper($x->language ?: 'en'), (int) $x->viewers])
                ->all();
            $mostReadFallback = ! empty($mostRead);
        }

        $mLabels = $mSw = $mEn = [];
        for ($i = 9; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $q = fn ($lang) => Stories::query(false)
                ->where('news.status', 1)
                ->whereRaw('YEAR(COALESCE(news.date, news.created_at)) = ? AND MONTH(COALESCE(news.date, news.created_at)) = ?', [$m->year, $m->month])
                ->whereRaw("LOWER(COALESCE(NULLIF(m.language, ''), 'en')) = ?", [$lang])
                ->count();
            $mLabels[] = $m->translatedFormat('M'); $mSw[] = $q('sw'); $mEn[] = $q('en');
        }

        // share of each month's readers who had already visited before (returning)
        $rLabels = $rRet = $rNew = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $tot = $has ? (int) $reads()->whereYear('day', $m->year)->whereMonth('day', $m->month)->distinct()->count('visitor') : 0;
            $ret = $has ? (int) $reads()->whereYear('day', $m->year)->whereMonth('day', $m->month)->where('returning', 1)->distinct()->count('visitor') : 0;
            $rLabels[] = $m->translatedFormat('M'); $rRet[] = $tot ? round($ret / $tot * 100) : 0; $rNew[] = $tot ? 100 - round($ret / $tot * 100) : 0;
        }

        $subsNow = \App\Models\NahauSubscriber::whereNotNull('confirmed_at')->whereBetween('confirmed_at', [$from, $to])->count();
        $subsPrev = \App\Models\NahauSubscriber::whereNotNull('confirmed_at')->whereBetween('confirmed_at', [$prevFrom, $from->copy()->subSecond()])->count();
        $pct = fn ($n, $p) => $p > 0 ? round(($n - $p) / $p * 100, 1) : null;
        $oppTotal = \App\Models\NahauOpportunity::count();
        $oppOpen = (int) \App\Models\NahauOpportunity::open()->count();
        $closed = max(0, $oppTotal - $oppOpen);

        $stories = Stories::query(false)
            ->reorder()
            ->select('news.id', 'news.title', 'news.status', 'news.date', 'news.created_at', 'm.language', 'm.slug', 'm.visible', 'a.name as author', 'ser.title as series_title')
            ->orderByDesc(DB::raw('COALESCE(news.date, DATE(news.created_at))'))
            ->orderByDesc('news.id')
            ->paginate(10, ['*'], 'sp')
            ->withQueryString();

        return [
            'range' => $range, 'rFrom' => $from, 'rTo' => $to, 'hasReads' => $has,
            'readsTotal' => array_sum($a), 'rLabels2' => $labels, 'rReads' => $a, 'rUniq' => $b,
            'uNow' => $uNow, 'uDelta' => $pct($uNow, $uPrev), 'pubNow' => $pubNow, 'pubDelta' => $pubNow - $pubPrev,
            'subsNow' => $subsNow, 'subsDelta' => $pct($subsNow, $subsPrev), 'pubSpark' => $pubSpark,
            'subSpark' => $uniqueSpark,
            'cList' => $cList, 'cTotal' => (int) $countries->sum('c'), 'mostRead' => $mostRead, 'mostReadFallback' => $mostReadFallback,
            'mLabels' => $mLabels, 'mSw' => $mSw, 'mEn' => $mEn, 'ret' => [$rLabels, $rRet, $rNew],
            'oppOpen' => $oppOpen, 'oppClosed' => (int) $closed, 'stories' => $stories,
        ];
    }

    public function classic()
    {
        return app(AdminController::class)->maanDashboard();
    }

    /* ---------------- users and roles (Administrator only) ---------------- */

    private function staffRoleSlugs(): array
    {
        return collect(Panel::ROLES)->except('C')->flatMap(fn ($r) => [$r[1][0]])->merge(['contributor'])->values()->all();
    }

    public function users(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $users = User::with('roles')
            ->whereHas('roles', fn ($qr) => $qr->whereIn('slug', collect(Panel::ROLES)->flatMap(fn ($x) => $x[1])->all()))
            ->when($q !== '', function ($qr) use ($q) {
                $like = '%' . $q . '%';
                $qr->where(function ($w) use ($like) {
                    $w->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        return view('nahau-admin.users', ['users' => $users, 'admins' => $this->adminCount(), 'q' => $q]);
    }

    private function adminCount(): int
    {
        return User::whereHas('roles', fn ($q) => $q->whereIn('slug', ['super-admin', 'admin']))->where('is_active', 1)->count();
    }

    private function roleOptions(): array
    {
        return [
            'admin' => 'Administrator',
            'editor' => 'Editor-in-Chief',
            'section-editor' => 'Section editor',
            'translator' => 'Translator',
            'contributor' => 'Contributor (Author)',
        ];
    }

    public function userCreate(Request $r)
    {
        return $this->view($r, 'user-form', ['row' => null, 'roles' => $this->roleOptions()], 'Alika mtumiaji');
    }

    public function userStore(Request $r)
    {
        $data = $r->validate([
            'first_name' => 'required|max:100', 'last_name' => 'nullable|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'role' => ['required', Rule::in(array_keys($this->roleOptions()))],
        ]);
        $token = Str::random(64);
        $temp = Str::password(16, symbols: false);
        $u = new User;
        $u->forceFill([
            'first_name' => $data['first_name'], 'last_name' => $data['last_name'] ?? '', 'email' => $data['email'],
            'user_name' => Str::slug($data['first_name']).'-'.Str::lower(Str::random(4)),
            'password' => Hash::make($temp),
            'must_change_password' => true,
            'is_active' => 1,
            'is_approve' => 1,
            'invitation_token' => $token,
            'invitation_sent_at' => now(),
            'user_type' => Panel::USER_TYPE[$data['role']] ?? '0',
        ])->save();
        $this->setRole($u, $data['role']);

        if (in_array($data['role'], ['author', 'writer', 'contributor'], true)) {
            $fullName = trim($data['first_name'].' '.($data['last_name'] ?? ''));
            $baseSlug = Str::slug($fullName) ?: Str::slug($data['first_name']);
            $slug = $baseSlug;
            $counter = 1;
            while (\App\Models\NahauAuthor::where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$counter++;
            }
            \App\Models\NahauAuthor::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $fullName,
                    'slug' => $slug,
                    'role' => 'Author',
                    'is_official_author' => true,
                    'user_id' => $u->id,
                    'bio' => 'Contributor at Nahau Africa.',
                ]
            );
        }

        $roleLabel = $this->roleOptions()[$data['role']] ?? $data['role'];
        $inviteUrl = route('invitation.accept', ['token' => $token]);

        $mailSent = false;
        $mailError = null;
        try {
            @set_time_limit(60);
            \Illuminate\Support\Facades\Mail::to($u->email)->send(
                new \App\Mail\UserInvitationMail($u, $inviteUrl, $roleLabel)
            );
            $mailSent = true;
        } catch (\Throwable $e) {
            $mailError = $e->getMessage();
            \Illuminate\Support\Facades\Log::warning('Invitation email sending failed: ' . $mailError, ['email' => $u->email]);
        }

        $msgText = $mailSent
            ? "Invitation email has been sent to {$data['email']} for the role of {$roleLabel}.\nThe recipient will open the link in Gmail (Android/iOS or Web) to create a secure password and sign in."
            : "User added as {$roleLabel}, but Gmail delivery failed ({$mailError}).\nYou can click Resend or share this invitation link:\n{$inviteUrl}";

        return response()->json([
            'message' => $mailSent ? 'Invitation Sent!' : 'User Created (Email Pending)',
            'text' => $msgText,
            'mail_sent' => $mailSent,
            'invite_url' => $inviteUrl,
            'stay' => false,
        ]);
    }

    /** Resend Gmail invitation email to a pending staff member. */
    public function userResendInvite(User $user)
    {
        $token = $user->invitation_token ?: Str::random(64);
        $user->forceFill([
            'invitation_token' => $token,
            'invitation_sent_at' => now(),
        ])->save();

        $roleLabel = Panel::roleName($user);
        $inviteUrl = route('invitation.accept', ['token' => $token]);

        try {
            @set_time_limit(60);
            \Illuminate\Support\Facades\Mail::to($user->email)->send(
                new \App\Mail\UserInvitationMail($user, $inviteUrl, $roleLabel)
            );

            return response()->json([
                'message' => 'Invitation Re-sent!',
                'text' => "A fresh Gmail invitation has been sent to {$user->email}.",
                'mail_sent' => true,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Invitation resend failed: ' . $e->getMessage(), ['email' => $user->email]);

            return response()->json([
                'message' => 'Email delivery failed: ' . $e->getMessage(),
                'mail_sent' => false,
                'invite_url' => $inviteUrl,
            ], 500);
        }
    }

    public function userEdit(Request $r, User $user)
    {
        return $this->view($r, 'user-form', ['row' => $user, 'roles' => $this->roleOptions()], 'Badilisha role');
    }

    private function setRole(User $u, string $slug): void
    {
        $role = Role::where('slug', $slug)->firstOrFail();
        $old = $u->roles()->count() ? Panel::roleName($u->unsetRelation('roles')) : '—';
        $u->roles()->sync([$role->id]);
        $new = $this->roleOptions()[$slug] ?? $role->name;
        if ($old !== $new) {
            \App\Nahau\Audit::log('role_change', $u, 'Role ya '.\App\Nahau\Audit::label($u).': '.$old.' → '.$new, ['role' => [$old, $new]]);
        }
        $u->forceFill(['user_type' => Panel::USER_TYPE[$slug] ?? '0'])->save();
    }

    public function userUpdate(Request $r, User $user)
    {
        $data = $r->validate(['role' => ['required', Rule::in(array_keys($this->roleOptions()))], 'is_active' => 'nullable|boolean']);
        $wasAdmin = Panel::isAdmin($user);
        $stillAdmin = $data['role'] === 'admin';
        $active = $r->boolean('is_active', true);
        if ($wasAdmin && (! $stillAdmin || ! $active) && $this->adminCount() <= 1) {
            return response()->json(['message' => 'Administrator wa mwisho hawezi kushushwa wala kuzimwa.'], 422);
        }
        if ($user->id === auth()->id() && ! $stillAdmin) {
            return response()->json(['message' => 'Huwezi kujishusha mwenyewe. Mwombe Administrator mwingine.'], 422);
        }
        $this->setRole($user, $data['role']);
        $user->forceFill(['is_active' => $active ? 1 : 0])->save();

        return response()->json(['message' => 'Role imebadilishwa']);
    }

    public function userDestroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return response()->json(['message' => 'Huwezi kujifuta mwenyewe.'], 422);
        }
        if (Panel::isAdmin($user) && $this->adminCount() <= 1) {
            return response()->json(['message' => 'Administrator wa mwisho hawezi kufutwa.'], 422);
        }
        if (News::where('user_id', $user->id)->orWhere('reporter_id', $user->id)->exists()) {
            $user->roles()->detach();
            $user->forceFill(['is_active' => 0])->save();

            return response()->json(['message' => 'Amezimwa (ana hadithi, kwa hiyo hajafutwa kabisa)']);
        }
        $user->roles()->detach();
        $user->delete();

        return response()->json(['message' => 'Mtumiaji ameondolewa']);
    }

    /* ---------------- my profile and password ---------------- */

    public function profile(Request $r)
    {
        return $this->view($r, 'profile', ['u' => auth()->user()], 'Wasifu wangu');
    }

    public function profileSave(Request $r)
    {
        $u = auth()->user();
        $oldEmail = strtolower(trim((string) $u->email));
        $data = $r->validate(['first_name' => 'required|max:100', 'last_name' => 'nullable|max:100', 'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($u->id)], 'phone' => 'nullable|max:50']);
        $data['last_name'] = $data['last_name'] ?? '';
        $u->forceFill($data)->save();

        // Sync first/last name (and email) across NahauAuthor rows and matching reader account so all stories update automatically
        $fullName = trim($u->first_name . ' ' . $u->last_name) ?: $u->email;
        $newEmail = strtolower(trim((string) $u->email));
        \App\Models\NahauAuthor::where('user_id', $u->id)
            ->orWhereRaw('LOWER(email) = ?', [$oldEmail])
            ->orWhereRaw('LOWER(email) = ?', [$newEmail])
            ->update([
                'name' => $fullName,
                'email' => $u->email,
            ]);

        \App\Models\Maanuser::whereRaw('LOWER(email) = ?', [$oldEmail])
            ->orWhereRaw('LOWER(email) = ?', [$newEmail])
            ->update([
                'first_name' => (string) $u->first_name,
                'last_name' => (string) $u->last_name,
            ]);

        return response()->json(['message' => 'Profile updated successfully']);
    }

    public function duties(Request $r)
    {
        return $this->view($r, 'duties', [], 'Majukumu');
    }

    public function password(Request $r)
    {
        return $this->view($r, 'password', ['forced' => (bool) auth()->user()->must_change_password], 'Badilisha nenosiri');
    }

    public function passwordSave(Request $r)
    {
        $u = auth()->user();
        $r->validate([
            'current_password' => 'required',
            'password' => ['required', 'confirmed', 'min:10', 'regex:/\d/', 'different:current_password'],
        ], [
            'password.min' => 'Nenosiri jipya liwe na angalau herufi 10.', 'password.regex' => 'Weka angalau namba moja.',
            'password.confirmed' => 'Manenosiri mapya hayafanani.', 'password.different' => 'Nenosiri jipya lazima litofautiane na la sasa.',
        ]);
        if (! Hash::check($r->current_password, $u->password)) {
            return response()->json(['message' => 'Nenosiri la sasa si sahihi.', 'errors' => ['current_password' => ['Nenosiri la sasa si sahihi.']]], 422);
        }
        $pwUpdates = ['password' => Hash::make($r->password), 'must_change_password' => false];
        if (Schema::hasColumn('users', 'password_changed_at')) {
            $pwUpdates['password_changed_at'] = now();
        }
        $u->forceFill($pwUpdates)->save();
        $r->session()->forget('force_pw');
        Audit::log('password_changed', $u, 'User updated password via panel');

        return response()->json(['message' => 'Nenosiri limebadilishwa', 'text' => 'Tumia nenosiri jipya utakapoingia tena.']);
    }

    /**
     * Mandatory Administrator Password Rotation Screen (blocked from all other admin pages until completed).
     */
    public function passwordExpiredForm(Request $r)
    {
        $u = auth()->user();
        if (! Panel::isAdmin($u)) {
            return redirect()->to(Panel::homeRoute($u));
        }

        $maxAgeMinutes = (int) config('nahau.admin_password_max_age_minutes', 5);
        $lastChanged = $u->password_changed_at ?: $u->created_at;

        return view('nahau-admin.password-expired', [
            'user' => $u,
            'maxAgeMinutes' => $maxAgeMinutes,
            'lastChanged' => $lastChanged,
        ]);
    }

    /**
     * Verify current password, validate strength & confirmation, update password + password_changed_at.
     */
    public function passwordExpiredUpdate(Request $r)
    {
        $u = auth()->user();
        if (! Panel::isAdmin($u)) {
            return redirect()->to(Panel::homeRoute($u));
        }

        $validated = $r->validate([
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'confirmed',
                'different:current_password',
                \Illuminate\Validation\Rules\Password::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'current_password.required' => 'Please enter your current password.',
            'password.confirmed' => 'New password confirmation does not match.',
            'password.different' => 'Your new password must be different from your current password.',
        ]);

        if (! Hash::check($validated['current_password'], $u->password)) {
            return back()
                ->withErrors(['current_password' => 'The current password you entered is incorrect.'])
                ->withInput($r->except(['current_password', 'password', 'password_confirmation']));
        }

        $updates = [
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ];
        if (Schema::hasColumn('users', 'password_changed_at')) {
            $updates['password_changed_at'] = now();
        }
        $u->forceFill($updates)->save();

        $r->session()->forget('force_pw');
        $r->session()->put('nahau_last_activity', time());
        Audit::log('admin_password_rotated', $u, 'Administrator completed mandatory password change');

        $intended = $r->session()->pull('nahau_pw_intended');
        $target = ($intended && ! str_contains($intended, '/password/expired'))
            ? $intended
            : route('admin.dashboard');

        return redirect()->to($target)
            ->with('message', 'Your administrator password has been updated securely.')
            ->with('type', 'success');
    }
}

@php
    use App\Nahau\Icons; use App\Nahau\Panel;
    $u = auth()->user();
    $nav = Panel::nav();
    $initials = strtoupper(mb_substr($u->first_name ?? 'A', 0, 1).mb_substr($u->last_name ?? '', 0, 1)) ?: 'A';
    $cur = url()->current();
    // active = longest nav url that matches the current url
    $best = null; $bestLen = 0; $flat = [];
    foreach ($nav as $it) {
        if (isset($it['url'])) { $flat[] = [$it['label'], $it['url'], 'k:'.$it['key']]; }
        foreach ($it['kids'] ?? [] as $c) { $flat[] = [$c[0], $c[1], 'k:'.$c[3]]; }
    }
    $homeUrl = Panel::homeRoute($u);
    $isEic = Panel::isEditorInChief($u);
    $nahauIndexRoute = $isEic ? 'editor.nahau.index' : 'admin.nahau.index';
    foreach ($flat as $f) {
        $m = ($f[1] === $homeUrl || $f[1] === route('admin.dashboard') || $f[1] === route('editor.dashboard') || $f[1] === route('sectioneditor.dashboard') || $f[1] === route('translator.dashboard'))
            ? ($cur === $f[1])
            : ($cur === $f[1] || str_starts_with($cur, $f[1].'/'));
        if ($m && strlen($f[1]) > $bestLen) { $best = $f[2]; $bestLen = strlen($f[1]); }
    }
    $newMsgsQuery = \App\Models\NahauMessage::where('status', 'new');
    if (\Illuminate\Support\Facades\Schema::hasColumn('nahau_messages', 'viewed_at')) {
        $newMsgsQuery->whereNull('viewed_at');
    }
    if (\Illuminate\Support\Facades\Schema::hasColumn('nahau_messages', 'is_spam')) {
        $newMsgsQuery->where('is_spam', false);
    }
    $new = [
        ['submissions', \App\Models\NahauSubmission::where('status', 'new')->latest()->take(4)->get(), fn ($r) => $r->section === 'african-heroes' ? [(\App\Nahau\AdminLang::current() === 'en' ? 'Hero story · ' : 'Hero story · ').$r->name, (\App\Nahau\AdminLang::current() === 'en' ? 'sent the hero story "'.$r->title.'". Preview it, then reject or publish.' : 'ametuma hero story "'.$r->title.'". Ikague, kisha ikatae au uichapishe.')] : [$r->name, 'Ametuma hadithi "'.$r->title.'"'], 'fa-book-open', 'rgba(37,99,235,.12)', '#2563eb'],
        ['messages', $newMsgsQuery->latest()->take(3)->get(), fn ($r) => [$r->name, 'Inquiry: '.\Illuminate\Support\Str::limit($r->message, 60)], 'fa-envelope', 'rgba(220,38,38,.12)', '#dc2626'],
        ['opportunity-submissions', \App\Models\NahauOpportunitySubmission::where('status', 'new')->latest()->take(3)->get(), fn ($r) => [$r->organisation, 'New opportunity: '.$r->title], 'fa-briefcase', 'rgba(22,163,74,.12)', '#16a34a'],
    ];
    $notes = [];
    if (Panel::isTranslator($u)) {
        foreach (\App\Http\Controllers\Translator\TranslatorController::unreadAdminAlertsForUser((int) $u->id)->take(4) as $al) {
            $kindLbl = $al['kind'] === 'audio_hidden' ? 'Audio Hidden · Admin' : 'Translation Hidden · Admin';
            $notes[] = [
                $kindLbl,
                $al['title'] . ' (' . strtoupper($al['language']) . ')' . ($al['reason'] ? ' — ' . \Illuminate\Support\Str::limit($al['reason'], 55) : ''),
                trim(($al['days_label'] ?? '') . (!empty($al['exact_datetime']) ? ' · ' . $al['exact_datetime'] : '')) ?: 'Just now',
                $al['studio_url'],
                $al['kind'] === 'audio_hidden' ? 'fa-volume-xmark' : 'fa-eye-slash',
                'rgba(220,38,38,.12)',
                '#dc2626',
            ];
        }
        foreach (\App\Http\Controllers\Translator\TranslatorController::unreadNotificationsForUser((int) $u->id)->take(4) as $tn) {
            $notes[] = [
                $tn['section_name'] . ' · New Story',
                $tn['title'] . ' — ready for translation',
                trim(($tn['days_label'] ?? '') . (!empty($tn['exact_datetime']) ? ' · ' . $tn['exact_datetime'] : '')) ?: 'Published',
                route('translator.stories.show', ['news' => $tn['book_id'], 'from_notif' => 1]),
                'fa-language',
                'rgba(37,99,235,.12)',
                '#2563eb',
            ];
        }
    } elseif (Panel::isSectionEditor($u)) {
        foreach (array_slice(\App\Http\Controllers\SectionEditor\SectionEditorController::unreadChapterGroupsForUser((int) $u->id), 0, 5) as $sg) {
            $cnt = count($sg['chapters']);
            $notes[] = [
                $sg['section'] . ' · New Chapters',
                $sg['title'] . ' — ' . $cnt . ' new ' . ($cnt === 1 ? 'chapter' : 'chapters'),
                $sg['latest_human'] ?? 'Published',
                route('sectioneditor.notifications.index'),
                'fa-layer-group',
                'rgba(124,58,237,.12)',
                '#7c3aed',
            ];
        }
    } else {
        // Editor-in-Chief & Administrator: surface EVERY pending chapter awaiting approval (including new chapters of ongoing stories)
        if (Panel::isEditorInChief($u) || Panel::isAdmin($u)) {
            $pendingApprovalRows = \App\Models\News::query()
                ->join('newssubcategories', 'news.subcategory_id', '=', 'newssubcategories.id')
                ->join('newscategories', 'newssubcategories.category_id', '=', 'newscategories.id')
                ->join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
                ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
                ->leftJoin('nahau_authors as a', 'a.id', '=', 'm.author_id')
                ->whereIn('newscategories.slug', ['fiction', 'relationships', 'african-heroes'])
                ->where('news.status', 0)
                ->where(function ($w) {
                    $w->where('m.editorial_status', 'pending_approval')
                        ->orWhere(function ($s) {
                            $s->whereNotNull('m.published_at')
                                ->where(function ($x) {
                                    $x->whereNull('m.editorial_status')
                                        ->orWhere('m.editorial_status', '!=', 'rejected');
                                });
                        });
                })
                ->select([
                    'news.id', 'news.title', 'news.updated_at',
                    'newscategories.name as section_name',
                    'm.chapter_no', 'm.series_id',
                    'ser.title as series_title',
                    'a.name as author_name',
                ])
                ->orderByDesc('news.updated_at')
                ->limit(8)
                ->get();

            $approveUrl = $isEic ? route('editor.dashboard') : route('admin.stories', ['status' => 0]);
            foreach ($pendingApprovalRows as $pr) {
                $bookTitle = $pr->series_title ?: $pr->title;
                $chapPart = $pr->series_id
                    ? (' (Ch ' . ((int) ($pr->chapter_no ?: 1)) . ': ' . \Illuminate\Support\Str::limit($pr->title, 28) . ')')
                    : '';
                $byTxt = $pr->author_name ? (' by ' . $pr->author_name) : '';
                $notes[] = [
                    'Chapter Awaiting Approval · ' . ($pr->section_name ?: 'Story'),
                    '"' . \Illuminate\Support\Str::limit($bookTitle, 34) . '"' . $chapPart . $byTxt,
                    $pr->updated_at ? \Illuminate\Support\Carbon::parse($pr->updated_at)->diffForHumans() : 'Just now',
                    $approveUrl,
                    'fa-file-signature',
                    'rgba(217,119,6,.15)',
                    '#d97706',
                ];
            }

            if ($isEic && \Illuminate\Support\Facades\Schema::hasTable('nahau_editorial_alerts')) {
                $eicAlerts = \App\Models\NahauEditorialAlert::where('audience', \App\Models\NahauEditorialAlert::AUDIENCE_EIC)
                    ->whereNull('read_at')
                    ->orderByDesc('id')
                    ->limit(4)
                    ->get();
                foreach ($eicAlerts as $al) {
                    $notes[] = [
                        'Hidden by Admin',
                        '"' . \Illuminate\Support\Str::limit($al->story_title, 40) . '" — ' . \Illuminate\Support\Str::limit($al->reason, 50),
                        $al->created_at?->diffForHumans() ?: 'Just now',
                        route('editor.dashboard'),
                        'fa-eye-slash',
                        'rgba(220,38,38,.12)',
                        '#dc2626',
                    ];
                }
            }
        }

        foreach ($new as [$res, $rows, $fmt, $faIco, $faBg, $faCol]) { if (!Panel::canRes($res)) continue; foreach ($rows as $r) { [$a, $b] = $fmt($r); $notes[] = [$a, $b, $r->created_at?->diffForHumans(), route($nahauIndexRoute, $res), $faIco, $faBg, $faCol]; } }
    }
    if (Panel::canRes('carousel')) {
        foreach (\App\Models\NahauSlide::expiring()->orderBy('ends_at')->get() as $sl) {
            $en = \App\Nahau\AdminLang::current() === 'en';
            $notes[] = [$sl->expired() ? ($en ? 'Slide expired' : 'Slide imeisha') : ($en ? 'Slide ending soon' : 'Slide inaisha karibu'),
                $sl->title.' · '.($en ? ($sl->expired() ? 'removed from Home' : $sl->daysLeft().' day(s) left').'. Add days or remove it.' : ($sl->expired() ? 'imeondoka kwenye Home' : 'siku '.$sl->daysLeft().' zimebaki').'. Ongeza siku au iondoe.'),
                $sl->ends_at?->locale($en ? 'en' : 'sw')->diffForHumans(), route($nahauIndexRoute, 'carousel'), 'fa-clock', 'rgba(217,119,6,.14)', '#d97706'];
        }
    }
@endphp
<!doctype html>
<html lang="{{ \App\Nahau\AdminLang::current() }}" data-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Admin') · NahauAfrica</title>
<link rel="icon" type="image/png" href="{{ asset('adminassets/img/nahau/favicon-180.png') }}"><link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('frontend/fontawesome/all.css') }}">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<link rel="stylesheet" href="{{ asset('adminassets/css/nahau-admin.css') }}?v={{ @filemtime(public_path('adminassets/css/nahau-admin.css')) }}">
<script>try{var t=localStorage.getItem('nh_theme');if(t==='dark'||t==='light')document.documentElement.setAttribute('data-theme',t);else document.documentElement.removeAttribute('data-theme');}catch(e){}</script>
</head>
<body>
<script>try{if(localStorage.getItem('nh_col')==='1')document.body.classList.add('sb-c')}catch(e){}</script>
<header class="tb">
  <div class="tb-l">
    <button class="burger" id="burger" aria-label="Fungua menyu"><svg class="ic lg" viewBox="0 0 24 24"><path d="M3 12h18M3 6h18M3 18h18"/></svg></button>
    <a class="logo" href="{{ $homeUrl }}" aria-label="NahauAfrica">
      <img class="l" alt="NahauAfrica" src="{{ asset('adminassets/img/nahau/logo-light.png') }}">
      <img class="d" alt="" aria-hidden="true" src="{{ asset('adminassets/img/nahau/logo-dark.png') }}">
    </a>
  </div>
  <div class="search" id="searchBox">
    <svg class="ic" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
    <input id="gs" type="search" autocomplete="off" placeholder="Tafuta ukurasa au kazi…" aria-label="Tafuta">
    <kbd>/</kbd>
    <div class="sres" id="sres" role="listbox"></div>
  </div>
  <div class="tb-r">
    <button class="ib theme hide-s" id="themeBtn" aria-label="Badilisha mwonekano (giza au mwanga)"><svg class="ic s" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg><svg class="ic m" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg></button>
    @php $lg = \App\Nahau\AdminLang::current(); @endphp
    <a class="backsite" href="{{ url('/') }}" target="_blank" rel="noopener" title="Tembelea site">{!! Icons::svg('globe', 'sm') !!}<span>Tembelea site</span></a>
    <a class="ib lang" href="{{ route('admin.lang', $lg === 'en' ? 'sw' : 'en') }}" aria-label="Badilisha lugha" title="{{ $lg === 'en' ? 'Kiswahili' : 'English' }}">{!! Icons::svg('globe') !!}<b>{{ strtoupper($lg) }}</b></a>
    <div class="dwrap"><button class="ib" data-dd="ddN" aria-label="Arifa" aria-haspopup="true">{!! Icons::svg('bell') !!}@if(count($notes))<span class="dot"></span>@endif</button>
      <div class="dd dd-n" id="ddN" role="menu">
        <div class="dd-h"><b>Arifa</b>@if(count($notes))<span class="dd-cnt">{{ count($notes) }}</span>@endif</div>
        <div class="nlist">@forelse($notes as $n)<a class="nrow un" href="{{ $n[3] }}"><span class="av" aria-hidden="true" style="background:{{ $n[5] ?? 'rgba(37,99,235,.12)' }};color:{{ $n[6] ?? '#2563eb' }};display:inline-flex;align-items:center;justify-content:center;font-size:14px"><i class="fas {{ $n[4] ?? 'fa-bell' }}"></i></span><div class="nrow-body"><b>{{ $n[0] }}</b><span>{{ $n[1] }}</span><small>{{ $n[2] }}</small></div></a>@empty<div class="empty">Hakuna arifa mpya</div>@endforelse</div>
        @if(Panel::isTranslator($u))
          <div class="dd-f"><a href="{{ route('translator.notifications.index') }}">View all notifications</a></div>
        @elseif(Panel::isSectionEditor($u))
          <div class="dd-f"><a href="{{ route('sectioneditor.notifications.index') }}">View all chapter notifications</a></div>
        @elseif(Panel::canRes('messages'))
          <div class="dd-f"><a href="{{ route($nahauIndexRoute, 'messages') }}">Fungua Inbox</a></div>
        @endif
      </div></div>
    <div class="dwrap"><button class="ib" data-dd="ddP" aria-label="Akaunti yangu" aria-haspopup="true"><span class="av">{{ $initials }}</span></button>
      <div class="dd dd-p" id="ddP" role="menu">
        <div class="pcard"><span class="av lgv">{{ $initials }}</span><b>{{ trim(($u->first_name ?? '').' '.($u->last_name ?? '')) ?: $u->email }}</b><span class="chip">{{ Panel::roleName() }}</span></div>
        <div class="pm" style="margin-top:8px">
          @unless(Panel::isAdmin($u) || Panel::isEditorInChief($u))
            <button data-modal="{{ route('admin.panel.profile') }}">{!! Icons::svg('user') !!}Wasifu wangu</button>
          @endunless
          <a class="pmx" href="{{ $homeUrl }}">{!! Icons::svg('home') !!}Dashboard</a>
          <a class="pmx js-theme only-s" href="#" role="button">{!! Icons::svg('sun') !!}Badilisha mwonekano</a>
          <button data-modal="{{ route('admin.panel.password') }}">{!! Icons::svg('shield') !!}Usalama na nenosiri</button>
          <button data-modal="{{ route('admin.panel.duties') }}">{!! Icons::svg('check') !!}Majukumu</button>
          @if(Panel::isAdmin())<hr><button data-modal="{{ route('admin.panel.users.create') }}">{!! Icons::svg('userplus') !!}Alika Administrator mwingine</button>@endif
        </div>
        <a class="so" href="{{ route('logout') }}">{!! Icons::svg('logout', 'sm') !!}Toka</a>
        <div class="pf">NahauAfrica</div>
      </div></div>
  </div>
</header>

<aside class="side" id="side" aria-label="Menyu kuu">
  <nav class="sb" id="nav">
  @foreach($nav as $it)
    @if(isset($it['section']))<div class="sl">{{ $it['section'] }}</div>
    @elseif(isset($it['url']))
      <a class="ni{{ $best === 'k:'.$it['key'] ? ' on' : '' }}" href="{{ $it['url'] }}" title="{{ $it['label'] }}">{!! Icons::svg($it['icon']) !!}<span class="lb">{{ $it['label'] }}</span>@if(isset($it['badge']) && (int) $it['badge'] > 0)<span class="bd" id="nav-badge-{{ $it['key'] }}">{{ (int) $it['badge'] }}</span>@endif</a>
    @else
      @php $act = collect($it['kids'])->contains(fn ($c) => $best === 'k:'.$c[3]) || (Panel::isSectionEditor() && ($it['label'] ?? '') === 'Site') || (Panel::isTranslator() && ($it['label'] ?? '') === 'Stories'); @endphp
      <button class="ni{{ $act ? ' open' : '' }}" data-g="{{ $it['label'] }}" title="{{ $it['label'] }}" aria-expanded="{{ $act ? 'true' : 'false' }}">{!! Icons::svg('chev', 'car') !!}{!! Icons::svg($it['icon']) !!}<span class="lb">{{ $it['label'] }}</span>@if(isset($it['badge']))<span class="bd{{ (int) $it['badge'] === 0 ? ' z' : '' }}">{{ (int) $it['badge'] }}</span>@endif</button>
      <div class="gr{{ $act ? ' open' : '' }}"><div>@foreach($it['kids'] as $c)<a class="sub{{ $best === 'k:'.$c[3] ? ' on' : '' }}" href="{{ $c[1] }}">{{ $c[0] }}</a>@endforeach</div></div>
    @endif
  @endforeach
  </nav>
  <div class="sf"><button id="collapseBtn" aria-label="Punguza sidebar"><svg class="ic" viewBox="0 0 24 24"><path d="M11 17l-5-5 5-5M18 17l-5-5 5-5"/></svg><span>Collapsed View</span></button></div>
</aside>
<div class="scrim" id="scrim"></div>
<main class="main"><div class="content" id="content">
  @if($u->must_change_password)<div class="forcepw">Tafadhali badilisha nenosiri lako la mwanzo sasa hivi. <a href="#" data-modal="{{ route('admin.panel.password') }}">Badilisha nenosiri</a></div>@endif
  @yield('content')
</div></main>
<div class="ov" id="ov" role="dialog" aria-modal="true"><div class="modal" id="modal"></div></div>

<script>window.NH={dict:(function(){try{return JSON.parse(decodeURIComponent(escape(atob('{{ \App\Nahau\AdminLang::current() === 'en' ? base64_encode(json_encode(\App\Nahau\AdminLang::DICT, JSON_UNESCAPED_UNICODE)) : base64_encode('{}') }}'))))}catch(e){return {}}})(),csrf:document.querySelector('meta[name=csrf-token]').content,go:@json(collect($flat)->map(fn($f)=>[$f[0],$f[1]])->values()),flash:@json(session('success')),err:@json(session('error')),forcePw:@json((bool)$u->must_change_password),pwUrl:@json(route('admin.panel.password')),icons:@json(\App\Nahau\Icons::P)};</script>
<script src="{{ asset('adminassets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('adminassets/js/nahau-admin.js') }}?v={{ @filemtime(public_path('adminassets/js/nahau-admin.js')) }}"></script>
@stack('scripts')
</body>
</html>

@php
    use App\Nahau\Icons;
    $u = auth()->user();
    $A = $adminAnalytics ?? \App\Nahau\AdminAnalytics::build(30);
    $C = $A['content'];
    $R = $A['readers'];
    $AU = $A['authors'];
    $TA = $A['translation_audio'];
    $SUB = $A['subscribers'] ?? \App\Nahau\AdminAnalytics::subscriberAnalytics($A['range'] ?? 30);
    $INQ = $A['inquiries'] ?? \App\Nahau\AdminAnalytics::inquiriesAnalytics($A['range'] ?? 30);
    $T = $A['technical'];
    $ED = $A['editorial'];
    $pwMins = (int) config('nahau.admin_password_max_age_minutes', 5);
    $sessMins = (int) config('nahau.session_idle_timeout_minutes', 30);

    $pillars = [
        [
            'title' => 'Content Analytics',
            'href' => route('admin.analytics', 'content'),
            'icon' => 'fa-book-open',
            'color' => '#2563eb',
            'bg' => 'rgba(37,99,235,.12)',
            'big' => number_format($C['total_stories']),
            'unit' => 'stories',
            'sub' => number_format($C['published_live']) . ' live · ' . number_format($C['pending_approval']) . ' pending · ' . number_format($C['avg_rating'], 1) . '★ avg',
        ],
        [
            'title' => 'Reader Engagement',
            'href' => route('admin.analytics', 'readers'),
            'icon' => 'fa-users',
            'color' => '#d91c24',
            'bg' => 'rgba(217,28,36,.12)',
            'big' => number_format($R['unique_visitors']),
            'unit' => 'visitors',
            'sub' => number_format($R['active_readers']) . ' active now · ' . number_format($R['returning_readers']) . ' returning · ' . number_format($R['avg_reading_minutes'], 1) . 'm avg',
        ],
        [
            'title' => 'Authors & Contributors',
            'href' => route('admin.analytics', 'authors'),
            'icon' => 'fa-feather-pointed',
            'color' => '#7c3aed',
            'bg' => 'rgba(124,58,237,.12)',
            'big' => number_format($AU['total_authors']),
            'unit' => 'contributors',
            'sub' => number_format($AU['active_authors']) . ' active · ' . number_format($AU['pending_applications']) . ' pending · ' . number_format($AU['approval_rate'], 0) . '% approval',
        ],
        [
            'title' => 'Translation & Audio',
            'href' => route('admin.analytics', 'translation'),
            'icon' => 'fa-headphones',
            'color' => '#0891b2',
            'bg' => 'rgba(8,145,178,.12)',
            'big' => number_format($TA['completed_translations']),
            'unit' => 'translations',
            'sub' => number_format($TA['audio_stories']) . ' audio stories · ' . number_format($TA['audio_plays']) . ' plays · ' . number_format($TA['languages_count']) . ' langs',
        ],
        [
            'title' => 'Subscriber & Newsletter',
            'href' => route('admin.analytics', 'subscribers'),
            'icon' => 'fa-envelope-open-text',
            'color' => '#2563eb',
            'bg' => 'rgba(37,99,235,.12)',
            'big' => number_format($SUB['active_subscribers']),
            'unit' => 'active',
            'sub' => number_format($SUB['total_subscribers']) . ' total · ' . number_format($SUB['open_rate'], 1) . '% open · ' . number_format($SUB['click_rate'], 1) . '% click',
        ],
        [
            'title' => 'Inquiries Analytics',
            'href' => route('admin.analytics', 'inquiries'),
            'icon' => 'fa-comments',
            'color' => '#d91c24',
            'bg' => 'rgba(217,28,36,.12)',
            'big' => number_format($INQ['unanswered']),
            'unit' => 'unanswered',
            'sub' => number_format($INQ['response_rate'], 1) . '% response · ' . number_format($INQ['overdue']) . ' overdue · ' . number_format($INQ['spam']) . ' spam',
        ],
        [
            'title' => 'Technical Monitoring',
            'href' => route('admin.analytics', 'technical'),
            'icon' => 'fa-server',
            'color' => '#16a34a',
            'bg' => 'rgba(22,163,74,.12)',
            'big' => number_format($T['uptime_pct'], 1) . '%',
            'unit' => 'uptime',
            'sub' => number_format($T['avg_response_ms']) . 'ms avg · ' . number_format($T['active_sessions']) . ' sessions · ' . number_format($T['security_alerts_count']) . ' alerts',
        ],
        [
            'title' => 'Editorial Workflow',
            'href' => route('admin.analytics', 'editorial'),
            'icon' => 'fa-clipboard-check',
            'color' => '#ea580c',
            'bg' => 'rgba(234,88,12,.12)',
            'big' => number_format($ED['pending_reviews']),
            'unit' => 'pending reviews',
            'sub' => number_format($ED['avg_approval_hours'], 1) . 'h avg approval · ' . number_format($ED['overdue_reviews']) . ' overdue · ' . number_format($ED['published_after_approval']) . ' live',
        ],
    ];
@endphp

<style>
  .nh-sec-pill { display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 999px; font-size: 11.5px; font-weight: 600; background: var(--hov); color: var(--tx); border: 1px solid var(--bd); }
  .nh-hub-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-bottom: 20px; }
  .nh-hub-card { display: flex; flex-direction: column; justify-content: space-between; gap: 10px; text-decoration: none; color: inherit; background: var(--card); border: 1px solid var(--bd); border-radius: 14px; padding: 16px 18px; transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease; }
  .nh-hub-card:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(15, 23, 42, .08); border-color: var(--pri); }
  .nh-hub-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
  .nh-hub-ico { width: 36px; height: 36px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-size: 15px; flex: none; }
  .nh-hub-title { font-size: 13.5px; font-weight: 700; color: var(--tx); }
  .nh-hub-big { font-size: 26px; font-weight: 800; letter-spacing: -.02em; color: var(--tx); line-height: 1.15; }
  .nh-hub-big small { font-size: 12.5px; font-weight: 600; color: var(--mut); margin-left: 4px; }
  .nh-hub-sub { font-size: 12px; color: var(--mut); line-height: 1.45; }
  .nh-hub-go { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 700; color: var(--pri); }
  .nh-2col { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 20px; }
  @media (max-width: 1080px) { .nh-hub-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 720px) { .nh-hub-grid, .nh-2col { grid-template-columns: 1fr; } }
</style>

{{-- Executive Overview Header --}}
<div class="ph rise">
  <div>
    <h2>Welcome back, {{ $u->first_name ?: 'Administrator' }}</h2>
    <p>Executive Overview — open any section below or from the <b>Dashboard</b> dropdown in the sidebar for deep-dive charts and tables.</p>
  </div>
  <div class="sp"></div>
  @if(App\Nahau\Panel::canRes('story'))
    <button class="btn" data-modal="{{ route('admin.stories.create') }}">{!! Icons::svg('plus') !!}New Story</button>
  @endif
  @if(App\Nahau\Panel::canRes('opportunities'))
    <button class="btn sec" data-modal="{{ route('admin.nahau.create','opportunities') }}">{!! Icons::svg('briefcase') !!}New Opportunity</button>
  @endif
</div>

{{-- Expiring Carousel Banners --}}
@foreach($expiring as $sl)
<div class="alert-soft rise" style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-bottom:12px;border-color:var(--org)">
  <div style="flex:1;min-width:220px"><b>{{ $sl->kind === 'hero' ? 'Hero' : 'Book' }} slide: {{ $sl->title }}</b><br>
    {{ $sl->expired() ? 'Time is up and the slide was removed from Home.' : $sl->daysLeft().' day(s) left on Home.' }} Add days or remove it.
  </div>
  <form method="post" action="{{ route('admin.nahau.carousel.extend', $sl->id) }}" style="display:flex;gap:6px;align-items:center">@csrf
    <select name="days" style="height:34px"><option value="4">4 days</option><option value="7" selected>7 days</option><option value="14">14 days</option><option value="30">30 days</option></select>
    <button class="btn sm" type="submit" data-busy>Extend</button>
  </form>
  <form method="post" action="{{ route('admin.nahau.destroy', ['carousel', $sl->id]) }}" onsubmit="return confirm('Remove this slide?')">@csrf @method('DELETE')<button class="btn sm dng" type="submit">Remove</button></form>
</div>
@endforeach

{{-- Period Filter + Active Security Policy Indicators --}}
<div class="rangebar rise" style="justify-content:space-between;flex-wrap:wrap">
  <form method="get" action="{{ route('admin.dashboard') }}" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
    <b style="font-size:13px"><i class="far fa-calendar-alt" style="margin-right:5px;color:var(--pri)"></i>Period</b>
    <select name="range" onchange="this.form.submit()">
      @foreach([7 => 'Last 7 days', 14 => 'Last 14 days', 30 => 'Last 30 days', 90 => 'Last 90 days'] as $k => $v)
        <option value="{{ $k }}" @selected($A['range'] == $k)>{{ $v }}</option>
      @endforeach
    </select>
    <span class="sub-t" style="margin:0">{{ $A['period_label'] }}</span>
  </form>
  <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
    <span class="nh-sec-pill"><i class="fas fa-clock" style="color:var(--pri)"></i>Idle Timeout: {{ $sessMins }}m</span>
    <span class="nh-sec-pill"><i class="fas fa-shield-halved" style="color:var(--grn)"></i>Password Rotation: {{ $pwMins >= 1440 ? round($pwMins / 1440).'d' : $pwMins.'m' }}</span>
  </div>
</div>

{{-- 6 Dedicated Analytics Section Cards (Click any card to open its full analytics page) --}}
<div class="nh-hub-grid rise">
  @foreach($pillars as $p)
    <a class="nh-hub-card" href="{{ $p['href'] }}">
      <div class="nh-hub-top">
        <span class="nh-hub-title">{{ $p['title'] }}</span>
        <span class="nh-hub-ico" style="background:{{ $p['bg'] }};color:{{ $p['color'] }}"><i class="fas {{ $p['icon'] }}"></i></span>
      </div>
      <div>
        <div class="nh-hub-big">{{ $p['big'] }}<small>{{ $p['unit'] }}</small></div>
        <div class="nh-hub-sub">{{ $p['sub'] }}</div>
      </div>
      <div class="nh-hub-go">Open full analytics <i class="fas fa-arrow-right" style="font-size:11px"></i></div>
    </a>
  @endforeach
</div>

{{-- High-Level Executive Snapshot Charts --}}
<div class="nh-2col rise">
  <div class="card">
    <div class="sechd" style="margin-bottom:4px">
      <div><h4>Published Stories Trend</h4><p class="sub-t">Monthly output over the last 6 months</p></div>
      <a class="btn sm soft" href="{{ route('admin.analytics', 'content') }}">Content Details</a>
    </div>
    <div class="cwrap" id="chOvMonthly" style="margin-top:8px"></div>
  </div>
  <div class="card">
    <div class="sechd" style="margin-bottom:4px">
      <div><h4>New vs Returning Readers</h4><p class="sub-t">Daily readership over {{ $A['range'] }} days</p></div>
      <a class="btn sm soft" href="{{ route('admin.analytics', 'readers') }}">Reader Details</a>
    </div>
    <div class="cwrap" id="chOvReaders" style="margin-top:8px"></div>
  </div>
</div>

{{-- Quick Moderation: Recent Translations & Chapter Audios --}}
<div class="card rise" style="margin-bottom:20px">
  <div class="sechd" style="margin-bottom:12px">
    <div>
      <h4><i class="fas fa-language" style="color:var(--pri);margin-right:6px" aria-hidden="true"></i>Translations &amp; Chapter Audios</h4>
      <p class="sub-t">
        <b>{{ $TA['completed_translations'] }}</b> visible translations · <b>{{ $TA['audios_published'] }}</b> visible audios
        @if(($TA['hidden_translations'] + $TA['audios_hidden']) > 0)
          · <span style="color:var(--red);font-weight:700">{{ $TA['hidden_translations'] + $TA['audios_hidden'] }} hidden by Admin</span>
        @endif
      </p>
    </div>
    <div class="sp"></div>
    <a class="btn sm sec" href="{{ route('admin.analytics', 'translation') }}">Analytics</a>
    <a class="btn sm" href="{{ route('admin.translations.index') }}"><i class="fas fa-sliders-h" aria-hidden="true"></i>Manage</a>
  </div>
  @if(!empty($TA['recent_mod_items']) && $TA['recent_mod_items']->isNotEmpty())
    <div class="tw">
      <table>
        <thead>
          <tr><th>Translated Story / Chapter</th><th>Language</th><th>Translator</th><th>Status</th><th style="text-align:right">Preview</th></tr>
        </thead>
        <tbody>
          @foreach($TA['recent_mod_items'] as $rm)
            @php
              $rmHidden = (bool) $rm->admin_hidden;
              $rmPub = $rm->status === 'published';
            @endphp
            <tr>
              <td>
                <div class="t">{{ \Illuminate\Support\Str::limit($rm->title, 48) }}</div>
                <div class="s">{{ \Illuminate\Support\Str::limit($rm->series_title ?: $rm->chapter_title, 44) }}</div>
              </td>
              <td><span class="bdg {{ $rm->language === 'sw' ? 'sw' : 'en' }}">{{ \App\Models\NahauLanguage::label((string) $rm->language) }} ({{ strtoupper($rm->language) }})</span></td>
              <td>{{ $rm->translator_name ?: 'Translator' }}</td>
              <td><span class="bdg {{ $rmHidden ? 'er' : ($rmPub ? 'ok' : 'wr') }}">{{ $rmHidden ? 'Hidden by Admin' : ($rmPub ? 'Visible' : 'Draft') }}</span></td>
              <td style="text-align:right">
                <a class="btn sm soft" target="_blank" rel="noopener" href="{{ route('admin.translations.preview', ['news' => $rm->news_id, 'lang' => $rm->language]) }}"><i class="fas fa-eye" aria-hidden="true"></i>Preview</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="empty" style="padding:16px 10px">No translations saved yet.</div>
  @endif
</div>

{{-- Quick Access: All Stories --}}
<div class="card rise" style="margin-bottom:20px">
  <div class="sechd">
    <div><h4>All Stories Overview</h4><p class="sub-t">Published and draft stories, newest first</p></div>
    <div class="sp"></div>
    <a class="btn sm sec" href="{{ route('admin.stories') }}">Manage</a>
  </div>
  <div class="tw">
    <table>
      <thead><tr><th>Title</th><th>Contributor</th><th>Language</th><th>Status</th><th>Date</th><th></th></tr></thead>
      <tbody>
        @forelse($stories as $st)
          <tr>
            <td><div class="t">{{ \Illuminate\Support\Str::limit($st->series_title ?: $st->title, 46) }}</div></td>
            <td>{{ $st->author ?: 'Nahau Africa' }}</td>
            <td><span class="bdg {{ ($st->language ?: 'en')==='en'?'en':'sw' }}">{{ \App\Models\NahauLanguage::label((string) ($st->language ?: 'en')) }}</span></td>
            <td><span class="tag {{ $st->status?'g':'o' }}">{{ $st->status?'Published':'Draft' }}</span></td>
            <td>{{ \Illuminate\Support\Carbon::parse($st->date ?: $st->created_at)->format('d M Y') }}</td>
            <td style="text-align:right"><a class="btn sm soft" target="_blank" rel="noopener" href="{{ route('admin.stories.preview', $st->id) }}">Preview</a></td>
          </tr>
        @empty
          <tr><td colspan="6"><div class="empty">No stories yet.</div></td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($stories->total())
    <div class="pgn">
      <span style="margin-right:auto;color:var(--mut)">{{ $stories->firstItem() }}–{{ $stories->lastItem() }} of {{ $stories->total() }}</span>
      @if($stories->currentPage()>1)<a href="{{ $stories->previousPageUrl() }}">&lsaquo;</a>@endif
      @foreach(range(max(1,$stories->currentPage()-2), min($stories->lastPage(),$stories->currentPage()+2)) as $pg)
        @if($pg==$stories->currentPage())<span class="on">{{ $pg }}</span>@else<a href="{{ $stories->url($pg) }}">{{ $pg }}</a>@endif
      @endforeach
      @if($stories->hasMorePages())<a href="{{ $stories->nextPageUrl() }}">&rsaquo;</a>@endif
    </div>
  @endif
</div>

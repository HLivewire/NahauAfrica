@php
    use App\Nahau\Icons;
    $u = auth()->user();
    $A = $adminAnalytics ?? \App\Nahau\AdminAnalytics::build(30);
    $C = $A['content'];
    $R = $A['readers'];
    $AU = $A['authors'];
    $TA = $A['translation_audio'];
    $T = $A['technical'];
    $ED = $A['editorial'];
    $pwMins = (int) config('nahau.admin_password_max_age_minutes', 5);
    $sessMins = (int) config('nahau.session_idle_timeout_minutes', 30);
@endphp

<style>
  @keyframes nhFadeIn { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: translateY(0); } }
  .nh-adm-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 18px; padding: 6px; background: var(--card); border: 1px solid var(--bd); border-radius: 14px; }
  .nh-adm-tab { border: 0; background: transparent; color: var(--mut); font: 600 12.5px var(--font); padding: 8px 13px; border-radius: 10px; cursor: pointer; display: inline-flex; align-items: center; gap: 7px; transition: all .18s ease; }
  .nh-adm-tab:hover { color: var(--tx); background: var(--hov); }
  .nh-adm-tab.active { background: var(--pri); color: #fff; box-shadow: 0 4px 12px rgba(37, 99, 235, .24); }
  .nh-pillar { margin-bottom: 24px; animation: nhFadeIn .35s ease; }
  .nh-pillar.is-hidden { display: none !important; }
  .nh-pillar-hd { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin: 0 0 12px; }
  .nh-pillar-hd h3 { margin: 0; font-size: 16.5px; font-weight: 800; letter-spacing: -.015em; display: inline-flex; align-items: center; gap: 9px; }
  .nh-pillar-ico { width: 32px; height: 32px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-size: 14px; }
  .nh-pillar-sub { font-size: 12.5px; color: var(--mut); margin: 2px 0 0; }
  .nh-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 12px; margin-bottom: 14px; }
  .nh-kpi-card { background: var(--card); border: 1px solid var(--bd); border-radius: 14px; padding: 14px 16px; transition: transform .18s ease, box-shadow .18s ease; }
  .nh-kpi-card:hover { transform: translateY(-2px); box-shadow: 0 8px 22px rgba(15, 23, 42, .06); }
  .nh-kpi-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 8px; }
  .nh-kpi-lbl { font-size: 12px; font-weight: 600; color: var(--mut); }
  .nh-kpi-val { font-size: 24px; font-weight: 800; letter-spacing: -.02em; color: var(--tx); line-height: 1.15; }
  .nh-kpi-meta { font-size: 11.5px; color: var(--mut); margin-top: 4px; }
  .nh-2col { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
  .nh-3col { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
  .nh-sec-pill { display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 999px; font-size: 11.5px; font-weight: 600; background: var(--hov); color: var(--tx); border: 1px solid var(--bd); }
  .nh-alert-item { display: flex; align-items: flex-start; gap: 10px; padding: 11px 13px; border-radius: 11px; border: 1px solid var(--bd); margin-bottom: 8px; font-size: 12.5px; }
  .nh-alert-item.high { background: rgba(220, 38, 38, .07); border-color: rgba(220, 38, 38, .28); }
  .nh-alert-item.warn { background: rgba(245, 158, 11, .08); border-color: rgba(245, 158, 11, .3); }
  .nh-alert-item.info { background: rgba(37, 99, 235, .07); border-color: rgba(37, 99, 235, .25); }
  .nh-rank-badge { width: 24px; height: 24px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; font-size: 11.5px; background: var(--hov); color: var(--tx); }
  .nh-rank-badge.top1 { background: #fef3c7; color: #b45309; }
  .nh-rank-badge.top2 { background: #e2e8f0; color: #334155; }
  .nh-rank-badge.top3 { background: #ffedd5; color: #c2410c; }
  @media (max-width: 980px) { .nh-2col, .nh-3col { grid-template-columns: 1fr; } }
</style>

{{-- Executive Header --}}
<div class="ph rise">
  <div>
    <h2>Welcome back, {{ $u->first_name ?: 'Administrator' }}</h2>
    <p>Nahau Africa Executive Analytics — 100% live database metrics across content, readership, authors, audio, technical health, and editorial workflow.</p>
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
@php $en = \App\Nahau\AdminLang::current() === 'en'; @endphp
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

{{-- Interactive Pillar Switcher --}}
<div class="nh-adm-tabs rise" role="tablist" aria-label="Analytics sections">
  <button type="button" class="nh-adm-tab active" data-pillar-tab="all"><i class="fas fa-layer-group"></i>All 6 Pillars</button>
  <button type="button" class="nh-adm-tab" data-pillar-tab="content"><i class="fas fa-book-open"></i>1. Content</button>
  <button type="button" class="nh-adm-tab" data-pillar-tab="readers"><i class="fas fa-users"></i>2. Readers</button>
  <button type="button" class="nh-adm-tab" data-pillar-tab="authors"><i class="fas fa-feather-pointed"></i>3. Authors</button>
  <button type="button" class="nh-adm-tab" data-pillar-tab="translation"><i class="fas fa-headphones"></i>4. Translation &amp; Audio</button>
  <button type="button" class="nh-adm-tab" data-pillar-tab="technical"><i class="fas fa-server"></i>5. Technical Health</button>
  <button type="button" class="nh-adm-tab" data-pillar-tab="editorial"><i class="fas fa-clipboard-check"></i>6. Editorial Workflow</button>
</div>

{{-- =====================================================================
     PILLAR 1: CONTENT ANALYTICS
===================================================================== --}}
<section class="nh-pillar" data-pillar="content">
  <div class="nh-pillar-hd">
    <div>
      <h3><span class="nh-pillar-ico" style="background:rgba(37,99,235,.12);color:#2563eb"><i class="fas fa-book-open"></i></span>1. Content Analytics</h3>
      <p class="nh-pillar-sub">Complete inventory of stories, drafts, approval queue, ratings, scheduled releases, and top performers.</p>
    </div>
    <a class="btn sm sec" href="{{ route('admin.stories') }}">Manage All Stories</a>
  </div>

  <div class="nh-kpi-grid">
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Total Stories</span><i class="fas fa-books" style="color:#2563eb"></i></div>
      <div class="nh-kpi-val">{{ number_format($C['total_stories']) }}</div>
      <div class="nh-kpi-meta">{{ number_format($C['total_chapters']) }} total chapters · {{ number_format($C['published_live']) }} live</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Draft Stories</span><i class="fas fa-file-pen" style="color:#64748b"></i></div>
      <div class="nh-kpi-val">{{ number_format($C['draft_stories']) }}</div>
      <div class="nh-kpi-meta">Not yet published</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Pending Approval</span><i class="fas fa-hourglass-half" style="color:#d97706"></i></div>
      <div class="nh-kpi-val">{{ number_format($C['pending_approval']) }}</div>
      <div class="nh-kpi-meta">Awaiting Editor-in-Chief</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Rejected Stories</span><i class="fas fa-ban" style="color:#dc2626"></i></div>
      <div class="nh-kpi-val">{{ number_format($C['rejected_stories']) }}</div>
      <div class="nh-kpi-meta">Returned / declined by editors</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Average Story Rating</span><i class="fas fa-star" style="color:#eab308"></i></div>
      <div class="nh-kpi-val">{{ number_format($C['avg_rating'], 2) }} <small style="font-size:13px;color:var(--mut)">/ 5</small></div>
      <div class="nh-kpi-meta">Across {{ number_format($C['total_ratings']) }} reader ratings</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Scheduled Stories</span><i class="fas fa-calendar-clock" style="color:#7c3aed"></i></div>
      <div class="nh-kpi-val">{{ number_format($C['scheduled_stories']) }}</div>
      <div class="nh-kpi-meta">Queued for future publish</div>
    </div>
  </div>

  <div class="nh-2col">
    <div class="card">
      <h4>Published Stories Trend (Line Chart)</h4>
      <p class="sub-t">Stories published per month over the last 6 months</p>
      <div class="cwrap" id="chContentMonthly" style="margin-top:10px"></div>
    </div>
    <div class="card">
      <h4>Most Viewed Stories</h4>
      <p class="sub-t">Highest cumulative readership across all live stories ({{ number_format($C['total_views']) }} total views)</p>
      <div id="chMostViewed" style="margin-top:8px"></div>
    </div>
  </div>

  <div class="nh-2col">
    <div class="card">
      <h4>Most Rated Stories</h4>
      <p class="sub-t">Published stories receiving the highest reader ratings</p>
      @if(count($C['most_rated']))
        <div class="tw">
          <table>
            <thead><tr><th>Story</th><th>Ratings</th><th>Avg Stars</th></tr></thead>
            <tbody>
              @foreach($C['most_rated'] as $mr)
                <tr>
                  <td><div class="t">{{ $mr['title'] }}</div></td>
                  <td><b>{{ number_format($mr['ratings']) }}</b></td>
                  <td><span class="bdg ok"><i class="fas fa-star" style="margin-right:4px"></i>{{ number_format($mr['avg_stars'], 1) }}</span></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @else
        <div class="empty" style="padding:18px 10px">No reader star ratings recorded yet.</div>
      @endif
    </div>
    <div class="card">
      <h4>Recently Updated Stories</h4>
      <p class="sub-t">Latest stories edited or published across all sections</p>
      @if(count($C['recently_updated']))
        <div class="tw">
          <table>
            <thead><tr><th>Story</th><th>Section</th><th>Status</th><th>Updated</th></tr></thead>
            <tbody>
              @foreach($C['recently_updated'] as $ru)
                <tr>
                  <td><div class="t">{{ $ru['title'] }}</div></td>
                  <td>{{ $ru['section'] }}</td>
                  <td><span class="tag {{ $ru['status'] === 'Published' ? 'g' : 'o' }}">{{ $ru['status'] }}</span></td>
                  <td style="color:var(--mut);font-size:12px">{{ $ru['updated_at'] }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @else
        <div class="empty" style="padding:18px 10px">No stories found yet.</div>
      @endif
    </div>
  </div>
</section>

{{-- =====================================================================
     PILLAR 2: READER ENGAGEMENT ANALYTICS
===================================================================== --}}
<section class="nh-pillar" data-pillar="readers">
  <div class="nh-pillar-hd">
    <div>
      <h3><span class="nh-pillar-ico" style="background:rgba(217,28,36,.12);color:#d91c24"><i class="fas fa-users"></i></span>2. Reader Engagement Analytics</h3>
      <p class="nh-pillar-sub">Live reader behaviour, new vs returning retention, device breakdown, traffic channels, and search insights.</p>
    </div>
  </div>

  <div class="nh-kpi-grid">
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Active Readers</span><i class="fas fa-signal" style="color:#16a34a"></i></div>
      <div class="nh-kpi-val">{{ number_format($R['active_readers']) }}</div>
      <div class="nh-kpi-meta">Active in last 15 minutes</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Unique Visitors</span><i class="fas fa-user-check" style="color:#2563eb"></i></div>
      <div class="nh-kpi-val">{{ number_format($R['unique_visitors']) }}</div>
      <div class="nh-kpi-meta">Distinct visitors ({{ $A['range'] }}d)</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Returning Readers</span><i class="fas fa-rotate" style="color:#7c3aed"></i></div>
      <div class="nh-kpi-val">{{ number_format($R['returning_readers']) }}</div>
      <div class="nh-kpi-meta">Readers visiting again</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Avg Reading Time</span><i class="fas fa-stopwatch" style="color:#0891b2"></i></div>
      <div class="nh-kpi-val">{{ number_format($R['avg_reading_minutes'], 1) }} <small style="font-size:13px;color:var(--mut)">min</small></div>
      <div class="nh-kpi-meta">Average active reading session</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Bounce Rate</span><i class="fas fa-arrow-right-from-bracket" style="color:#ea580c"></i></div>
      <div class="nh-kpi-val">{{ number_format($R['bounce_rate'], 1) }}%</div>
      <div class="nh-kpi-meta">Single-hit / shallow visits</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Site Searches</span><i class="fas fa-magnifying-glass" style="color:#d91c24"></i></div>
      <div class="nh-kpi-val">{{ number_format($R['total_searches']) }}</div>
      <div class="nh-kpi-meta">Logged search queries ({{ $A['range'] }}d)</div>
    </div>
  </div>

  <div class="nh-2col">
    <div class="card">
      <h4>New vs Returning Readers (Multi-Line Chart)</h4>
      <p class="sub-t">Daily comparison of first-time readers against returning audience</p>
      <div class="cwrap" id="chNewVsReturning" style="margin-top:8px"></div>
    </div>
    <div class="card">
      <h4>Daily Reader Activity (Area Chart)</h4>
      <p class="sub-t">Total daily story reads across the selected {{ $A['range'] }}-day window</p>
      <div class="cwrap" id="chDailyActivity" style="margin-top:8px"></div>
    </div>
  </div>

  <div class="nh-3col">
    <div class="card">
      <h4>Readers by Device (Pie Chart)</h4>
      <p class="sub-t">Mobile vs Desktop vs Tablet distribution</p>
      <div id="chDevicePie" style="margin-top:10px"></div>
    </div>
    <div class="card">
      <h4>Most Searched Keywords (Horizontal Bar)</h4>
      <p class="sub-t">Top search terms entered by readers</p>
      <div id="chSearchTerms" style="margin-top:8px"></div>
    </div>
    <div class="card">
      <h4>Traffic Sources &amp; Popular Categories</h4>
      <p class="sub-t">Where visitors arrive from and what they read most</p>
      <div id="chTrafficSources" style="margin-top:8px"></div>
      @if(count($R['popular_categories']))
        <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--bd)">
          <div style="font-size:11.5px;font-weight:700;color:var(--mut);text-transform:uppercase;margin-bottom:6px">Popular Categories</div>
          @foreach($R['popular_categories'] as $cat)
            <div class="lg-row">
              <i style="background:var(--pri)"></i>
              <span>{{ $cat['name'] }} ({{ $cat['stories'] }})</span>
              <strong>{{ number_format($cat['views']) }} views</strong>
            </div>
          @endforeach
        </div>
      @endif
    </div>
  </div>

  @if(count($R['most_searched_stories']))
    <div class="card" style="margin-bottom:16px">
      <h4>Most Searched Stories</h4>
      <p class="sub-t">Stories most frequently matched by reader search queries</p>
      <div class="tw">
        <table>
          <thead><tr><th>Story Title</th><th style="text-align:right">Search Matches</th></tr></thead>
          <tbody>
            @foreach($R['most_searched_stories'] as $ms)
              <tr>
                <td><div class="t">{{ $ms['title'] }}</div></td>
                <td style="text-align:right"><b>{{ number_format($ms['searches']) }}</b></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif
</section>

{{-- =====================================================================
     PILLAR 3: AUTHORS & CONTRIBUTORS ANALYTICS
===================================================================== --}}
<section class="nh-pillar" data-pillar="authors">
  <div class="nh-pillar-hd">
    <div>
      <h3><span class="nh-pillar-ico" style="background:rgba(124,58,237,.12);color:#7c3aed"><i class="fas fa-feather-pointed"></i></span>3. Authors &amp; Contributors Analytics</h3>
      <p class="nh-pillar-sub">Contributor activity, approval rates, engagement impact, and live Author Leaderboard.</p>
    </div>
    <a class="btn sm sec" href="{{ route('admin.nahau.index', 'authors') }}">Manage Contributors</a>
  </div>

  <div class="nh-kpi-grid">
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Total Contributors</span><i class="fas fa-user-pen" style="color:#7c3aed"></i></div>
      <div class="nh-kpi-val">{{ number_format($AU['total_authors']) }}</div>
      <div class="nh-kpi-meta">{{ number_format($AU['active_authors']) }} published authors</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Pending Applications</span><i class="fas fa-inbox" style="color:#d97706"></i></div>
      <div class="nh-kpi-val">{{ number_format($AU['pending_applications']) }}</div>
      <div class="nh-kpi-meta">Waiting for contributor review</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Author Approval Rate</span><i class="fas fa-badge-check" style="color:#16a34a"></i></div>
      <div class="nh-kpi-val">{{ number_format($AU['approval_rate'], 1) }}%</div>
      <div class="nh-kpi-meta">Approved out of decided submissions</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Stories per Author</span><i class="fas fa-layer-group" style="color:#2563eb"></i></div>
      <div class="nh-kpi-val">{{ number_format($AU['stories_per_author'], 1) }}</div>
      <div class="nh-kpi-meta">Average published stories / author</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Inactive Contributors</span><i class="fas fa-user-clock" style="color:#64748b"></i></div>
      <div class="nh-kpi-val">{{ number_format($AU['inactive_contributors']) }}</div>
      <div class="nh-kpi-meta">No new publication in 60+ days</div>
    </div>
  </div>

  <div class="card">
    <div class="sechd" style="margin-bottom:10px">
      <div>
        <h4><i class="fas fa-trophy" style="color:#eab308;margin-right:6px"></i>Author Leaderboard</h4>
        <p class="sub-t">Ranked by combined reader engagement (views, star ratings, and chapter comments)</p>
      </div>
    </div>
    @if(count($AU['leaderboard']))
      <div class="tw">
        <table>
          <thead>
            <tr>
              <th>Rank</th>
              <th>Author / Contributor</th>
              <th>Stories</th>
              <th>Views</th>
              <th>Ratings</th>
              <th>Comments</th>
              <th>Engagement</th>
              <th>Last Published</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            @foreach($AU['leaderboard'] as $idx => $lb)
              <tr>
                <td><span class="nh-rank-badge {{ $idx === 0 ? 'top1' : ($idx === 1 ? 'top2' : ($idx === 2 ? 'top3' : '')) }}">#{{ $idx + 1 }}</span></td>
                <td><div class="t">{{ $lb['name'] }}</div><div class="s">{{ $lb['role'] }}</div></td>
                <td><b>{{ number_format($lb['stories']) }}</b> <small style="color:var(--mut)">({{ $lb['chapters'] }} ch)</small></td>
                <td><b>{{ number_format($lb['views']) }}</b></td>
                <td>{{ $lb['ratings'] ? number_format($lb['avg_stars'], 1).'★ ('.$lb['ratings'].')' : '—' }}</td>
                <td>{{ number_format($lb['comments']) }}</td>
                <td><b style="color:var(--pri)">{{ number_format($lb['engagement']) }}</b></td>
                <td style="font-size:12px;color:var(--mut)">{{ $lb['last_published'] }}</td>
                <td><span class="tag {{ $lb['active'] ? 'g' : 'o' }}">{{ $lb['active'] ? 'Active' : 'Inactive' }}</span></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <div class="empty" style="padding:18px 10px">No author performance records yet.</div>
    @endif
  </div>
</section>

{{-- =====================================================================
     PILLAR 4: TRANSLATION & AUDIO ANALYTICS
===================================================================== --}}
<section class="nh-pillar" data-pillar="translation">
  <div class="nh-pillar-hd">
    <div>
      <h3><span class="nh-pillar-ico" style="background:rgba(8,145,178,.12);color:#0891b2"><i class="fas fa-headphones"></i></span>4. Translation &amp; Audio Analytics</h3>
      <p class="nh-pillar-sub">Multilingual coverage, translation queue health, synchronized audio playback, and completion rates.</p>
    </div>
    <a class="btn sm" href="{{ route('admin.translations.index') }}"><i class="fas fa-sliders-h"></i>Moderate Translations &amp; Audio</a>
  </div>

  <div class="nh-kpi-grid">
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Translated Stories</span><i class="fas fa-language" style="color:#0891b2"></i></div>
      <div class="nh-kpi-val">{{ number_format($TA['total_translated_stories']) }}</div>
      <div class="nh-kpi-meta">{{ number_format($TA['total_translations']) }} chapter translations total</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Pending Translations</span><i class="fas fa-hourglass-start" style="color:#d97706"></i></div>
      <div class="nh-kpi-val">{{ number_format($TA['pending_translations']) }}</div>
      <div class="nh-kpi-meta">Drafts awaiting publish · {{ $TA['hidden_translations'] }} hidden</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Completed Translations</span><i class="fas fa-circle-check" style="color:#16a34a"></i></div>
      <div class="nh-kpi-val">{{ number_format($TA['completed_translations']) }}</div>
      <div class="nh-kpi-meta">Approved &amp; visible to readers</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Translation Languages</span><i class="fas fa-globe" style="color:#2563eb"></i></div>
      <div class="nh-kpi-val">{{ number_format($TA['languages_count']) }}</div>
      <div class="nh-kpi-meta">{{ implode(', ', array_slice($TA['languages_list'], 0, 4)) }}</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Audio Stories</span><i class="fas fa-volume-high" style="color:#7c3aed"></i></div>
      <div class="nh-kpi-val">{{ number_format($TA['audio_stories']) }}</div>
      <div class="nh-kpi-meta">{{ number_format($TA['audios_published']) }} published chapter audios</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Audio Plays &amp; Completion</span><i class="fas fa-play-circle" style="color:#d91c24"></i></div>
      <div class="nh-kpi-val">{{ number_format($TA['audio_plays']) }} <small style="font-size:13px;color:var(--grn)">({{ number_format($TA['audio_completion_rate'], 1) }}%)</small></div>
      <div class="nh-kpi-meta">{{ number_format($TA['audio_completes']) }} completed listens (≥85%)</div>
    </div>
  </div>

  <div class="nh-2col">
    <div class="card">
      <h4>Stories by Language</h4>
      <p class="sub-t">Originals + visible published translations across active platform languages</p>
      <div id="chLangDonut" style="margin-top:10px"></div>
    </div>
    <div class="card">
      <h4>Most Played Audio Stories</h4>
      <p class="sub-t">Top listened-to narrated chapters from live reader playback events</p>
      <div id="chMostPlayedAudio" style="margin-top:8px"></div>
    </div>
  </div>

  <div class="card">
    <div class="sechd" style="margin-bottom:12px">
      <div>
        <h4><i class="fas fa-language" style="color:var(--pri);margin-right:6px" aria-hidden="true"></i>Translations &amp; Chapter Audios</h4>
        <p class="sub-t">Recent translator submissions ready for quick preview or visibility moderation</p>
      </div>
      <div class="sp"></div>
      <a class="btn sm sec" href="{{ route('admin.translations.index') }}">View All</a>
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
      <div class="empty" style="padding:16px 10px">No translations saved yet. Translations and chapter audios will appear here as soon as translators publish them.</div>
    @endif
  </div>
</section>

{{-- =====================================================================
     PILLAR 5: WEBSITE TRAFFIC & TECHNICAL MONITORING
===================================================================== --}}
<section class="nh-pillar" data-pillar="technical">
  <div class="nh-pillar-hd">
    <div>
      <h3><span class="nh-pillar-ico" style="background:rgba(22,163,74,.12);color:#16a34a"><i class="fas fa-server"></i></span>5. Website Traffic &amp; Technical Monitoring</h3>
      <p class="nh-pillar-sub">Real-time uptime, response latency, HTTP error tracking, storage &amp; database footprint, active sessions, and security alerts.</p>
    </div>
    <a class="btn sm sec" href="{{ route('admin.audit') }}">View Audit Logs</a>
  </div>

  <div class="nh-kpi-grid">
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Website Uptime</span><i class="fas fa-heart-pulse" style="color:#16a34a"></i></div>
      <div class="nh-kpi-val">{{ number_format($T['uptime_pct'], 2) }}%</div>
      <div class="nh-kpi-meta">{{ number_format($T['total_requests']) }} tracked requests</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Avg Response Time</span><i class="fas fa-gauge-high" style="color:#2563eb"></i></div>
      <div class="nh-kpi-val">{{ number_format($T['avg_response_ms']) }} <small style="font-size:13px;color:var(--mut)">ms</small></div>
      <div class="nh-kpi-meta">Server processing speed</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Failed Requests / 500s</span><i class="fas fa-triangle-exclamation" style="color:#dc2626"></i></div>
      <div class="nh-kpi-val">{{ number_format($T['failed_requests']) }} <small style="font-size:13px;color:#dc2626">/ {{ number_format($T['server_errors']) }} 5xx</small></div>
      <div class="nh-kpi-meta">4xx &amp; 5xx HTTP responses</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Storage &amp; Database</span><i class="fas fa-database" style="color:#7c3aed"></i></div>
      <div class="nh-kpi-val">{{ number_format($T['storage_mb'], 1) }} <small style="font-size:12px;color:var(--mut)">MB</small></div>
      <div class="nh-kpi-meta">DB size: <b>{{ number_format($T['db_size_mb'], 2) }} MB</b></div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Failed Login Attempts</span><i class="fas fa-user-shield" style="color:#ea580c"></i></div>
      <div class="nh-kpi-val">{{ number_format($T['failed_logins']) }}</div>
      <div class="nh-kpi-meta">Recorded in last {{ $A['range'] }} days</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Active Sessions</span><i class="fas fa-plug-circle-check" style="color:#0891b2"></i></div>
      <div class="nh-kpi-val">{{ number_format($T['active_sessions']) }}</div>
      <div class="nh-kpi-meta">Live sessions (last 30 mins)</div>
    </div>
  </div>

  <div class="nh-2col">
    <div class="card">
      <h4>Website Uptime (Line Chart)</h4>
      <p class="sub-t">Daily availability percentage based on successful non-5xx responses</p>
      <div class="cwrap" id="chUptimeLine" style="margin-top:8px"></div>
    </div>
    <div class="card">
      <h4>Server Resource Usage (Multi-Line Chart)</h4>
      <p class="sub-t">Daily average response time (ms) and PHP peak memory usage (MB)</p>
      <div class="cwrap" id="chServerResources" style="margin-top:8px"></div>
    </div>
  </div>

  <div class="card">
    <h4><i class="fas fa-shield-halved" style="color:{{ $T['security_alerts_count'] ? '#dc2626' : '#16a34a' }};margin-right:6px"></i>Security Alerts ({{ $T['security_alerts_count'] }})</h4>
    <p class="sub-t">Automated checks across failed login bursts, server errors, and admin password compliance</p>
    @if(count($T['security_alerts']))
      <div style="margin-top:10px">
        @foreach($T['security_alerts'] as $al)
          <div class="nh-alert-item {{ $al['level'] }}">
            <i class="fas {{ $al['level'] === 'high' ? 'fa-circle-exclamation' : ($al['level'] === 'warn' ? 'fa-triangle-exclamation' : 'fa-circle-info') }}" style="margin-top:2px"></i>
            <div>
              <strong>{{ $al['title'] }}</strong><br>
              <span style="color:var(--mut)">{{ $al['detail'] }}</span>
            </div>
          </div>
        @endforeach
      </div>
    @else
      <div class="empty" style="padding:16px 10px;color:#16a34a"><i class="fas fa-circle-check" style="margin-right:6px"></i>All security checks are green — no suspicious activity detected.</div>
    @endif
  </div>
</section>

{{-- =====================================================================
     PILLAR 6: EDITORIAL WORKFLOW ANALYTICS
===================================================================== --}}
<section class="nh-pillar" data-pillar="editorial">
  <div class="nh-pillar-hd">
    <div>
      <h3><span class="nh-pillar-ico" style="background:rgba(234,88,12,.12);color:#ea580c"><i class="fas fa-clipboard-check"></i></span>6. Editorial Workflow Analytics</h3>
      <p class="nh-pillar-sub">Review queue speed, revision bottlenecks, overdue approvals, editor review output, and publishing funnel.</p>
    </div>
  </div>

  <div class="nh-kpi-grid">
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Pending Story Reviews</span><i class="fas fa-list-check" style="color:#d97706"></i></div>
      <div class="nh-kpi-val">{{ number_format($ED['pending_reviews']) }}</div>
      <div class="nh-kpi-meta">Waiting in editorial queue</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Average Approval Time</span><i class="fas fa-clock-rotate-left" style="color:#2563eb"></i></div>
      <div class="nh-kpi-val">{{ number_format($ED['avg_approval_hours'], 1) }} <small style="font-size:13px;color:var(--mut)">hrs</small></div>
      <div class="nh-kpi-meta">Creation to editorial approval</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Awaiting Revision</span><i class="fas fa-pen-to-square" style="color:#ea580c"></i></div>
      <div class="nh-kpi-val">{{ number_format($ED['awaiting_revision']) }}</div>
      <div class="nh-kpi-meta">Returned to authors / hidden</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Editor Activity</span><i class="fas fa-user-check" style="color:#7c3aed"></i></div>
      <div class="nh-kpi-val">{{ number_format($ED['editor_reviews_total']) }}</div>
      <div class="nh-kpi-meta">Total logged editorial reviews</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Published After Approval</span><i class="fas fa-rocket" style="color:#16a34a"></i></div>
      <div class="nh-kpi-val">{{ number_format($ED['published_after_approval']) }}</div>
      <div class="nh-kpi-meta">Live stories on site</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Overdue Reviews</span><i class="fas fa-bell-exclamation" style="color:#dc2626"></i></div>
      <div class="nh-kpi-val" style="color:{{ $ED['overdue_reviews'] ? '#dc2626' : 'var(--tx)' }}">{{ number_format($ED['overdue_reviews']) }}</div>
      <div class="nh-kpi-meta">Pending longer than 48 hours</div>
    </div>
  </div>

  <div class="nh-2col">
    <div class="card">
      <h4>Editor Review Performance (Stacked Bar Chart)</h4>
      <p class="sub-t">Approved, rejected, and revised/reviewed actions per editor</p>
      <div id="chEditorStacked" style="margin-top:8px"></div>
    </div>
    <div class="card">
      <h4>Story Approval Process (Funnel Chart)</h4>
      <p class="sub-t">End-to-end story conversion from submission to live publication</p>
      <div id="chApprovalFunnel" style="margin-top:10px"></div>
    </div>
  </div>
</section>

{{-- Quick Access: All Stories & Recent Submissions --}}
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

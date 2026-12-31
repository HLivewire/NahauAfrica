@extends('nahau-admin.layout')
@section('title', $meta['title'])
@section('content')
@php
    $A = $adminAnalytics;
    $C = $A['content'] ?? null;
    $R = $A['readers'] ?? null;
    $AU = $A['authors'] ?? null;
    $TA = $A['translation_audio'] ?? null;
    $T = $A['technical'] ?? null;
    $ED = $A['editorial'] ?? null;
    $SUB = $A['subscribers'] ?? null;
    $INQ = $A['inquiries'] ?? null;
@endphp

<style>
  @keyframes nhFadeIn { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: translateY(0); } }
  .nh-crumb { display: inline-flex; align-items: center; gap: 7px; font-size: 12px; color: var(--mut); margin-bottom: 8px; }
  .nh-crumb a { color: var(--mut); text-decoration: none; font-weight: 600; }
  .nh-crumb a:hover { color: var(--pri); }
  .nh-pillar-ico { width: 38px; height: 38px; border-radius: 11px; display: inline-flex; align-items: center; justify-content: center; font-size: 16px; flex: none; }
  .nh-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 12px; margin-bottom: 18px; }
  .nh-kpi-card { background: var(--card); border: 1px solid var(--bd); border-radius: 14px; padding: 15px 17px; transition: transform .18s ease, box-shadow .18s ease; }
  .nh-kpi-card:hover { transform: translateY(-2px); box-shadow: 0 8px 22px rgba(15, 23, 42, .06); }
  .nh-kpi-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 8px; }
  .nh-kpi-lbl { font-size: 12px; font-weight: 600; color: var(--mut); }
  .nh-kpi-val { font-size: 25px; font-weight: 800; letter-spacing: -.02em; color: var(--tx); line-height: 1.15; }
  .nh-kpi-meta { font-size: 11.5px; color: var(--mut); margin-top: 4px; }
  .nh-2col { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
  .nh-3col { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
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

<div class="nh-crumb rise">
  <a href="{{ route('admin.dashboard') }}"><i class="fas fa-home"></i> Dashboard</a>
  <i class="fas fa-chevron-right" style="font-size:9px"></i>
  <span>{{ $meta['title'] }}</span>
</div>

<div class="ph rise">
  <div style="display:flex;align-items:center;gap:12px">
    <span class="nh-pillar-ico" style="background:{{ $meta['bg'] }};color:{{ $meta['color'] }}"><i class="fas {{ $meta['icon'] }}"></i></span>
    <div>
      <h2>{{ $meta['title'] }}</h2>
      <p>{{ $meta['subtitle'] }}</p>
    </div>
  </div>
  <div class="sp"></div>
  <a class="btn sm sec" href="{{ route('admin.dashboard') }}"><i class="fas fa-arrow-left"></i>Overview</a>
  @if(!empty($meta['cta_url']))
    <a class="btn sm" href="{{ $meta['cta_url'] }}">{{ $meta['cta_label'] }}</a>
  @endif
</div>

<form class="rangebar rise" method="get" action="{{ route('admin.analytics', $section) }}">
  <b style="font-size:13px"><i class="far fa-calendar-alt" style="margin-right:5px;color:var(--pri)"></i>Period</b>
  <select name="range" onchange="this.form.submit()">
    @foreach([7 => 'Last 7 days', 14 => 'Last 14 days', 30 => 'Last 30 days', 90 => 'Last 90 days'] as $k => $v)
      <option value="{{ $k }}" @selected($A['range'] == $k)>{{ $v }}</option>
    @endforeach
  </select>
  <span class="sub-t" style="margin:0">{{ $A['period_label'] }}</span>
</form>

{{-- =====================================================================
     1. CONTENT ANALYTICS
===================================================================== --}}
@if($section === 'content' && $C)
  <div class="nh-kpi-grid rise">
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Total Stories</span><i class="fas fa-book" style="color:#2563eb"></i></div>
      <div class="nh-kpi-val">{{ number_format($C['total_stories']) }}</div>
      <div class="nh-kpi-meta">{{ number_format($C['total_chapters']) }} chapters · {{ number_format($C['published_live']) }} live</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Draft Stories</span><i class="fas fa-file-pen" style="color:#64748b"></i></div>
      <div class="nh-kpi-val">{{ number_format($C['draft_stories']) }}</div>
      <div class="nh-kpi-meta">Stories not yet published</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Pending Approval</span><i class="fas fa-hourglass-half" style="color:#d97706"></i></div>
      <div class="nh-kpi-val">{{ number_format($C['pending_approval']) }}</div>
      <div class="nh-kpi-meta">Waiting for Editor-in-Chief</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Rejected Stories</span><i class="fas fa-ban" style="color:#dc2626"></i></div>
      <div class="nh-kpi-val">{{ number_format($C['rejected_stories']) }}</div>
      <div class="nh-kpi-meta">Rejected by editors</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Average Story Rating</span><i class="fas fa-star" style="color:#eab308"></i></div>
      <div class="nh-kpi-val">{{ number_format($C['avg_rating'], 2) }} <small style="font-size:13px;color:var(--mut)">/ 5</small></div>
      <div class="nh-kpi-meta">Across {{ number_format($C['total_ratings']) }} reader ratings</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Scheduled Stories</span><i class="fas fa-calendar-day" style="color:#7c3aed"></i></div>
      <div class="nh-kpi-val">{{ number_format($C['scheduled_stories']) }}</div>
      <div class="nh-kpi-meta">Scheduled for future publish</div>
    </div>
  </div>

  <div class="nh-2col rise">
    <div class="card">
      <h4>Publications by Category (3D Ring Chart)</h4>
      <p class="sub-t">Live share of stories across sections &amp; editorial statuses</p>
      <div id="chContentDonut3d" style="margin-top:6px"></div>
    </div>
    <div class="card">
      <h4>Published Stories Trend (Line Chart)</h4>
      <p class="sub-t">Stories published per month over the last 6 months</p>
      <div class="cwrap" id="chContentMonthly" style="margin-top:10px"></div>
    </div>
  </div>

  <div class="card rise" style="margin-bottom:16px">
    <h4>Most Viewed Stories</h4>
    <p class="sub-t">Highest views across all published stories ({{ number_format($C['total_views']) }} total views)</p>
    <div id="chMostViewed" style="margin-top:8px"></div>
  </div>

  <div class="nh-2col rise">
    <div class="card">
      <h4>Most Rated Stories</h4>
      <p class="sub-t">Published stories receiving the most reader ratings</p>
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
        <div class="empty" style="padding:18px 10px">No reader ratings recorded yet.</div>
      @endif
    </div>
    <div class="card">
      <h4>Recently Updated Stories</h4>
      <p class="sub-t">Stories recently edited or updated across sections</p>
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

{{-- =====================================================================
     2. READER ENGAGEMENT ANALYTICS
===================================================================== --}}
@elseif($section === 'readers' && $R)
  <div class="nh-kpi-grid rise">
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Active Readers</span><i class="fas fa-signal" style="color:#16a34a"></i></div>
      <div class="nh-kpi-val">{{ number_format($R['active_readers']) }}</div>
      <div class="nh-kpi-meta">Live now (last 5m) · {{ number_format($R['active_signed_in'] ?? 0) }} signed-in · {{ number_format($R['active_guests'] ?? 0) }} guests</div>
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
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Average Reading Time</span><i class="fas fa-stopwatch" style="color:#0891b2"></i></div>
      <div class="nh-kpi-val">{{ number_format($R['avg_reading_minutes'], 1) }} <small style="font-size:13px;color:var(--mut)">min</small></div>
      <div class="nh-kpi-meta">Average active reading session</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Bounce Rate</span><i class="fas fa-arrow-right-from-bracket" style="color:#ea580c"></i></div>
      <div class="nh-kpi-val">{{ number_format($R['bounce_rate'], 1) }}%</div>
      <div class="nh-kpi-meta">Visitors leaving without further reads</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Site Searches</span><i class="fas fa-magnifying-glass" style="color:#d91c24"></i></div>
      <div class="nh-kpi-val">{{ number_format($R['total_searches']) }}</div>
      <div class="nh-kpi-meta">Search queries logged ({{ $A['range'] }}d)</div>
    </div>
  </div>

  <div class="nh-2col rise">
    <div class="card">
      <h4>New vs Returning Readers (Multi-Line Chart)</h4>
      <p class="sub-t">Daily comparison of new readers against returning readers</p>
      <div class="cwrap" id="chNewVsReturning" style="margin-top:8px"></div>
    </div>
    <div class="card">
      <h4>Daily Reader Activity (Area Chart)</h4>
      <p class="sub-t">Daily story readership trend over the selected period</p>
      <div class="cwrap" id="chDailyActivity" style="margin-top:8px"></div>
    </div>
  </div>

  <div class="nh-3col rise">
    <div class="card">
      <h4>Readers by Device (Pie Chart)</h4>
      <p class="sub-t">Mobile, Desktop, and Tablet audience distribution</p>
      <div id="chDevicePie" style="margin-top:10px"></div>
    </div>
    <div class="card">
      <h4>Most Searched Keywords (Horizontal Bar)</h4>
      <p class="sub-t">Top keywords visitors search on Nahau Africa</p>
      <div id="chSearchTerms" style="margin-top:8px"></div>
    </div>
    <div class="card">
      <h4>Traffic Sources &amp; Popular Categories</h4>
      <p class="sub-t">Google, social media, direct visits, and top sections</p>
      <div id="chTrafficSources" style="margin-top:8px"></div>
      @if(count($R['popular_categories']))
        <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--bd)">
          <div style="font-size:11.5px;font-weight:700;color:var(--mut);text-transform:uppercase;margin-bottom:6px">Most Popular Categories</div>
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

  <div class="card rise">
    <h4>Most Searched Stories</h4>
    <p class="sub-t">Stories readers search for most frequently</p>
    @if(count($R['most_searched_stories']))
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
    @else
      <div class="empty" style="padding:18px 10px">No matched story searches recorded in this period yet.</div>
    @endif
  </div>

{{-- =====================================================================
     3. AUTHORS & CONTRIBUTORS ANALYTICS
===================================================================== --}}
@elseif($section === 'authors' && $AU)
  <div class="nh-kpi-grid rise">
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Total Contributors</span><i class="fas fa-user-pen" style="color:#7c3aed"></i></div>
      <div class="nh-kpi-val">{{ number_format($AU['total_authors']) }}</div>
      <div class="nh-kpi-meta">{{ number_format($AU['active_authors']) }} published authors</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Pending Applications</span><i class="fas fa-inbox" style="color:#d97706"></i></div>
      <div class="nh-kpi-val">{{ number_format($AU['pending_applications']) }}</div>
      <div class="nh-kpi-meta">People waiting to become contributors</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Author Approval Rate</span><i class="fas fa-circle-check" style="color:#16a34a"></i></div>
      <div class="nh-kpi-val">{{ number_format($AU['approval_rate'], 1) }}%</div>
      <div class="nh-kpi-meta">Percentage of applications approved</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Stories per Author</span><i class="fas fa-layer-group" style="color:#2563eb"></i></div>
      <div class="nh-kpi-val">{{ number_format($AU['stories_per_author'], 1) }}</div>
      <div class="nh-kpi-meta">Average stories contributed</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Inactive Contributors</span><i class="fas fa-user-clock" style="color:#64748b"></i></div>
      <div class="nh-kpi-val">{{ number_format($AU['inactive_contributors']) }}</div>
      <div class="nh-kpi-meta">No new stories in 60+ days</div>
    </div>
  </div>

  <div class="nh-2col rise">
    <div class="card">
      <h4>Top Performing Authors (by Views)</h4>
      <p class="sub-t">Authors whose stories receive the highest readership</p>
      <div id="chTopAuthorsViews" style="margin-top:8px"></div>
    </div>
    <div class="card">
      <h4>Most Active Authors (by Stories)</h4>
      <p class="sub-t">Authors publishing the highest number of stories</p>
      <div id="chMostActiveAuthors" style="margin-top:8px"></div>
    </div>
  </div>

  <div class="card rise">
    <div class="sechd" style="margin-bottom:10px">
      <div>
        <h4><i class="fas fa-trophy" style="color:#eab308;margin-right:6px"></i>Author Leaderboard</h4>
        <p class="sub-t">Complete contributor ranking by views, star ratings, comments, and engagement score</p>
      </div>
    </div>
    @if(count($AU['leaderboard']))
      <div class="tw">
        <table>
          <thead>
            <tr>
              <th>Rank</th><th>Author / Contributor</th><th>Stories</th><th>Views</th><th>Ratings</th><th>Comments</th><th>Engagement</th><th>Last Published</th><th>Status</th>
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

{{-- =====================================================================
     4. TRANSLATION & AUDIO ANALYTICS
===================================================================== --}}
@elseif($section === 'translation' && $TA)
  <div class="nh-kpi-grid rise">
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Total Translated Stories</span><i class="fas fa-language" style="color:#0891b2"></i></div>
      <div class="nh-kpi-val">{{ number_format($TA['total_translated_stories']) }}</div>
      <div class="nh-kpi-meta">{{ number_format($TA['total_translations']) }} chapter translations</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Pending Translations</span><i class="fas fa-hourglass-start" style="color:#d97706"></i></div>
      <div class="nh-kpi-val">{{ number_format($TA['pending_translations']) }}</div>
      <div class="nh-kpi-meta">Awaiting review · {{ $TA['hidden_translations'] }} hidden</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Completed Translations</span><i class="fas fa-circle-check" style="color:#16a34a"></i></div>
      <div class="nh-kpi-val">{{ number_format($TA['completed_translations']) }}</div>
      <div class="nh-kpi-meta">Approved &amp; visible to readers</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Translation Languages</span><i class="fas fa-globe" style="color:#2563eb"></i></div>
      <div class="nh-kpi-val">{{ number_format($TA['languages_count']) }}</div>
      <div class="nh-kpi-meta">{{ implode(', ', array_slice($TA['languages_list'], 0, 5)) }}</div>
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

  <div class="nh-2col rise">
    <div class="card">
      <h4>Stories by Language (3D Ring Chart)</h4>
      <p class="sub-t">Originals + visible published translations per language</p>
      <div id="chLangDonut" style="margin-top:6px"></div>
    </div>
    <div class="card">
      <h4>Most Played Audio (Horizontal Bar)</h4>
      <p class="sub-t">Most listened-to story chapters from live audio playback events</p>
      <div id="chMostPlayedAudio" style="margin-top:8px"></div>
    </div>
  </div>

  <div class="card rise">
    <div class="sechd" style="margin-bottom:12px">
      <div>
        <h4><i class="fas fa-language" style="color:var(--pri);margin-right:6px" aria-hidden="true"></i>Translations &amp; Chapter Audios</h4>
        <p class="sub-t">Recent translator submissions ready for preview or moderation</p>
      </div>
      <div class="sp"></div>
      <a class="btn sm" href="{{ route('admin.translations.index') }}">Open Full Moderation</a>
    </div>
    @if(!empty($TA['recent_mod_items']) && $TA['recent_mod_items']->isNotEmpty())
      <div class="tw">
        <table>
          <thead><tr><th>Translated Story / Chapter</th><th>Language</th><th>Translator</th><th>Status</th><th style="text-align:right">Preview</th></tr></thead>
          <tbody>
            @foreach($TA['recent_mod_items'] as $rm)
              @php $rmHidden = (bool) $rm->admin_hidden; $rmPub = $rm->status === 'published'; @endphp
              <tr>
                <td><div class="t">{{ \Illuminate\Support\Str::limit($rm->title, 48) }}</div><div class="s">{{ \Illuminate\Support\Str::limit($rm->series_title ?: $rm->chapter_title, 44) }}</div></td>
                <td><span class="bdg {{ $rm->language === 'sw' ? 'sw' : 'en' }}">{{ \App\Models\NahauLanguage::label((string) $rm->language) }} ({{ strtoupper($rm->language) }})</span></td>
                <td>{{ $rm->translator_name ?: 'Translator' }}</td>
                <td><span class="bdg {{ $rmHidden ? 'er' : ($rmPub ? 'ok' : 'wr') }}">{{ $rmHidden ? 'Hidden by Admin' : ($rmPub ? 'Visible' : 'Draft') }}</span></td>
                <td style="text-align:right"><a class="btn sm soft" target="_blank" rel="noopener" href="{{ route('admin.translations.preview', ['news' => $rm->news_id, 'lang' => $rm->language]) }}"><i class="fas fa-eye"></i>Preview</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <div class="empty" style="padding:16px 10px">No translations saved yet.</div>
    @endif
  </div>

{{-- =====================================================================
     5. WEBSITE TRAFFIC & TECHNICAL MONITORING
===================================================================== --}}
@elseif($section === 'technical' && $T)
  <div class="nh-kpi-grid rise">
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Website Uptime</span><i class="fas fa-heart-pulse" style="color:#16a34a"></i></div>
      <div class="nh-kpi-val">{{ number_format($T['uptime_pct'], 2) }}%</div>
      <div class="nh-kpi-meta">{{ number_format($T['total_requests']) }} tracked HTTP requests</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Avg Response Time</span><i class="fas fa-gauge-high" style="color:#2563eb"></i></div>
      <div class="nh-kpi-val">{{ number_format($T['avg_response_ms']) }} <small style="font-size:13px;color:var(--mut)">ms</small></div>
      <div class="nh-kpi-meta">Page load processing time</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Failed Requests / 500s</span><i class="fas fa-triangle-exclamation" style="color:#dc2626"></i></div>
      <div class="nh-kpi-val">{{ number_format($T['failed_requests']) }} <small style="font-size:13px;color:#dc2626">/ {{ number_format($T['server_errors']) }} 5xx</small></div>
      <div class="nh-kpi-meta">4xx &amp; 500-level server errors</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Storage Usage</span><i class="fas fa-hard-drive" style="color:#7c3aed"></i></div>
      <div class="nh-kpi-val">{{ number_format($T['storage_mb'], 1) }} <small style="font-size:12px;color:var(--mut)">MB</small></div>
      <div class="nh-kpi-meta">Uploaded media &amp; assets</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Database Size</span><i class="fas fa-database" style="color:#0891b2"></i></div>
      <div class="nh-kpi-val">{{ number_format($T['db_size_mb'], 2) }} <small style="font-size:12px;color:var(--mut)">MB</small></div>
      <div class="nh-kpi-meta">Live MySQL tables + indexes</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Failed Logins / Sessions</span><i class="fas fa-user-shield" style="color:#ea580c"></i></div>
      <div class="nh-kpi-val">{{ number_format($T['failed_logins']) }} <small style="font-size:12px;color:var(--mut)">/ {{ number_format($T['active_sessions']) }} live</small></div>
      <div class="nh-kpi-meta">Failed logins ({{ $A['range'] }}d) &amp; active sessions</div>
    </div>
  </div>

  <div class="nh-2col rise">
    <div class="card">
      <h4>Website Uptime (Line Chart)</h4>
      <p class="sub-t">Daily availability percentage across tracked requests</p>
      <div class="cwrap" id="chUptimeLine" style="margin-top:8px"></div>
    </div>
    <div class="card">
      <h4>Server Resource Usage (Multi-Line Chart)</h4>
      <p class="sub-t">Daily average response latency (ms) and PHP peak memory (MB)</p>
      <div class="cwrap" id="chServerResources" style="margin-top:8px"></div>
    </div>
  </div>

  <div class="card rise">
    <h4><i class="fas fa-shield-halved" style="color:{{ $T['security_alerts_count'] ? '#dc2626' : '#16a34a' }};margin-right:6px"></i>Security Alerts ({{ $T['security_alerts_count'] }})</h4>
    <p class="sub-t">Suspicious login activity, 500 server errors, and admin password rotation compliance</p>
    @if(count($T['security_alerts']))
      <div style="margin-top:10px">
        @foreach($T['security_alerts'] as $al)
          <div class="nh-alert-item {{ $al['level'] }}">
            <i class="fas {{ $al['level'] === 'high' ? 'fa-circle-exclamation' : ($al['level'] === 'warn' ? 'fa-triangle-exclamation' : 'fa-circle-info') }}" style="margin-top:2px"></i>
            <div><strong>{{ $al['title'] }}</strong><br><span style="color:var(--mut)">{{ $al['detail'] }}</span></div>
          </div>
        @endforeach
      </div>
    @else
      <div class="empty" style="padding:16px 10px;color:#16a34a"><i class="fas fa-circle-check" style="margin-right:6px"></i>All security checks are green — no suspicious activity detected.</div>
    @endif
  </div>

{{-- =====================================================================
     6. EDITORIAL WORKFLOW ANALYTICS
===================================================================== --}}
@elseif($section === 'editorial' && $ED)
  <div class="nh-kpi-grid rise">
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Pending Story Reviews</span><i class="fas fa-list-check" style="color:#d97706"></i></div>
      <div class="nh-kpi-val">{{ number_format($ED['pending_reviews']) }}</div>
      <div class="nh-kpi-meta">Stories awaiting editorial review</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Average Approval Time</span><i class="fas fa-clock-rotate-left" style="color:#2563eb"></i></div>
      <div class="nh-kpi-val">{{ number_format($ED['avg_approval_hours'], 1) }} <small style="font-size:13px;color:var(--mut)">hrs</small></div>
      <div class="nh-kpi-meta">How long editors take to approve</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Stories Awaiting Revision</span><i class="fas fa-pen-to-square" style="color:#ea580c"></i></div>
      <div class="nh-kpi-val">{{ number_format($ED['awaiting_revision']) }}</div>
      <div class="nh-kpi-meta">Returned to authors / hidden</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Editor Activity</span><i class="fas fa-user-check" style="color:#7c3aed"></i></div>
      <div class="nh-kpi-val">{{ number_format($ED['editor_reviews_total']) }}</div>
      <div class="nh-kpi-meta">Total stories reviewed by editors</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Published After Approval</span><i class="fas fa-rocket" style="color:#16a34a"></i></div>
      <div class="nh-kpi-val">{{ number_format($ED['published_after_approval']) }}</div>
      <div class="nh-kpi-meta">Successfully approved &amp; live</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Overdue Reviews</span><i class="fas fa-bell" style="color:#dc2626"></i></div>
      <div class="nh-kpi-val" style="color:{{ $ED['overdue_reviews'] ? '#dc2626' : 'var(--tx)' }}">{{ number_format($ED['overdue_reviews']) }}</div>
      <div class="nh-kpi-meta">Waiting longer than 48 hours</div>
    </div>
  </div>

  <div class="nh-2col rise">
    <div class="card">
      <h4>Editor Review Performance (Stacked Bar Chart)</h4>
      <p class="sub-t">Approved, revised/moderated, and rejected reviews per editor</p>
      <div id="chEditorStacked" style="margin-top:8px"></div>
    </div>
    <div class="card">
      <h4>Story Approval Process (Funnel Chart)</h4>
      <p class="sub-t">End-to-end story conversion from submission to live publication</p>
      <div id="chApprovalFunnel" style="margin-top:10px"></div>
    </div>
  </div>

{{-- =====================================================================
     7. SUBSCRIBER & NEWSLETTER ANALYTICS
===================================================================== --}}
@elseif($section === 'subscribers' && $SUB)
  <div class="nh-kpi-grid rise">
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Total Subscribers</span><i class="fas fa-users" style="color:#2563eb"></i></div>
      <div class="nh-kpi-val">{{ number_format($SUB['total_subscribers']) }}</div>
      <div class="nh-kpi-meta">All registered subscribers</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">New Subscribers</span><i class="fas fa-user-plus" style="color:#16a34a"></i></div>
      <div class="nh-kpi-val">{{ number_format($SUB['new_subscribers']) }}</div>
      <div class="nh-kpi-meta">Gained in last {{ $A['range'] }} days</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Active Subscribers</span><i class="fas fa-circle-check" style="color:#0891b2"></i></div>
      <div class="nh-kpi-val">{{ number_format($SUB['active_subscribers']) }}</div>
      <div class="nh-kpi-meta">Confirmed &amp; active ({{ number_format($SUB['pending_subscribers']) }} pending)</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Unsubscribed Users</span><i class="fas fa-user-slash" style="color:#dc2626"></i></div>
      <div class="nh-kpi-val">{{ number_format($SUB['unsubscribed_users']) }}</div>
      <div class="nh-kpi-meta">Opted out of newsletters</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Subscription Growth</span><i class="fas fa-arrow-trend-up" style="color:#16a34a"></i></div>
      <div class="nh-kpi-val">+{{ number_format($SUB['growth_pct'], 1) }}%</div>
      <div class="nh-kpi-meta">Growth over selected period</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Newsletter Open Rate</span><i class="fas fa-envelope-open-text" style="color:#7c3aed"></i></div>
      <div class="nh-kpi-val">{{ number_format($SUB['open_rate'], 1) }}%</div>
      <div class="nh-kpi-meta">{{ number_format($SUB['unique_opens']) }} opens / {{ number_format($SUB['total_sent_emails']) }} sent</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Newsletter Click Rate</span><i class="fas fa-arrow-pointer" style="color:#ea580c"></i></div>
      <div class="nh-kpi-val">{{ number_format($SUB['click_rate'], 1) }}%</div>
      <div class="nh-kpi-meta">{{ number_format($SUB['unique_clicks']) }} unique clicks</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Subscriber Story Views</span><i class="fas fa-book-open-reader" style="color:#d91c24"></i></div>
      <div class="nh-kpi-val">{{ number_format($SUB['subscriber_story_views']) }}</div>
      <div class="nh-kpi-meta">Story opens from newsletters</div>
    </div>
  </div>

  <div class="nh-2col rise">
    <div class="card">
      <h4>Subscription Growth Over Time (Multi-Line Chart)</h4>
      <p class="sub-t">Cumulative audience growth vs daily new subscribers</p>
      <div class="cwrap" id="chSubGrowth" style="margin-top:8px"></div>
    </div>
    <div class="card">
      <h4>Active Subscribers by Story Interest</h4>
      <p class="sub-t">Distribution across Fiction, Relationships, and African Heroes</p>
      <div id="chSubInterests" style="margin-top:10px"></div>
    </div>
  </div>

  <div class="card rise">
    <h4>Newsletter Campaign Performance</h4>
    <p class="sub-t">Live delivery, open rate, click rate, and story views for each sent campaign</p>
    @if(count($SUB['campaign_performance']))
      <div class="tw">
        <table>
          <thead><tr><th>Subject</th><th>Section</th><th>Delivered</th><th>Open Rate</th><th>Click Rate</th><th>Story Views</th><th>Sent</th></tr></thead>
          <tbody>
            @foreach($SUB['campaign_performance'] as $cp)
              <tr>
                <td><div class="t">{{ $cp['subject'] }}</div></td>
                <td><span class="bdg in">{{ ucfirst(str_replace('-', ' ', $cp['section'])) }}</span></td>
                <td><b>{{ number_format($cp['sent']) }}</b></td>
                <td><span class="bdg ok">{{ number_format($cp['open_rate'], 1) }}%</span></td>
                <td><span class="bdg pr">{{ number_format($cp['click_rate'], 1) }}%</span></td>
                <td><b>{{ number_format($cp['story_views']) }}</b></td>
                <td style="font-size:12px;color:var(--mut)">{{ $cp['sent_at'] }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <div class="empty" style="padding:18px 10px">No newsletter campaigns dispatched yet.</div>
    @endif
  </div>

{{-- =====================================================================
     8. INQUIRIES ANALYTICS
===================================================================== --}}
@elseif($section === 'inquiries' && $INQ)
  <div class="nh-kpi-grid rise">
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Unanswered Inquiries</span><i class="fas fa-envelope" style="color:#d97706"></i></div>
      <div class="nh-kpi-val" style="color:{{ $INQ['unanswered'] ? '#d97706' : 'var(--tx)' }}">{{ number_format($INQ['unanswered']) }}</div>
      <div class="nh-kpi-meta">Waiting for an admin reply</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Overdue Inquiries</span><i class="fas fa-clock" style="color:#dc2626"></i></div>
      <div class="nh-kpi-val" style="color:{{ $INQ['overdue'] ? '#dc2626' : 'var(--tx)' }}">{{ number_format($INQ['overdue']) }}</div>
      <div class="nh-kpi-meta">Exceeded 24-hour response target</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Response Rate</span><i class="fas fa-reply-all" style="color:#2563eb"></i></div>
      <div class="nh-kpi-val">{{ number_format($INQ['response_rate'], 1) }}%</div>
      <div class="nh-kpi-meta">{{ number_format($INQ['answered']) }} of {{ number_format($INQ['total_valid']) }} answered</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Resolution Rate</span><i class="fas fa-circle-check" style="color:#16a34a"></i></div>
      <div class="nh-kpi-val">{{ number_format($INQ['resolution_rate'], 1) }}%</div>
      <div class="nh-kpi-meta">Successfully resolved inquiries</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Avg Resolution Time</span><i class="fas fa-stopwatch" style="color:#0891b2"></i></div>
      <div class="nh-kpi-val">{{ number_format($INQ['avg_resolution_hours'], 1) }} <small style="font-size:13px;color:var(--mut)">hrs</small></div>
      <div class="nh-kpi-meta">Average time to answer</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Repeat Senders</span><i class="fas fa-user-group" style="color:#7c3aed"></i></div>
      <div class="nh-kpi-val">{{ number_format($INQ['repeat_senders']) }}</div>
      <div class="nh-kpi-meta">Users submitting 2+ inquiries</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Reopened Inquiries</span><i class="fas fa-rotate-left" style="color:#8b5cf6"></i></div>
      <div class="nh-kpi-val">{{ number_format($INQ['reopened']) }}</div>
      <div class="nh-kpi-meta">Reopened after resolution</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Inquiry Satisfaction</span><i class="fas fa-face-smile" style="color:#16a34a"></i></div>
      <div class="nh-kpi-val">{{ number_format($INQ['satisfaction_pct'], 1) }}%</div>
      <div class="nh-kpi-meta">{{ number_format($INQ['satisfaction_avg'], 1) }}/5 ({{ number_format($INQ['satisfaction_count']) }} ratings)</div>
    </div>
    <div class="nh-kpi-card">
      <div class="nh-kpi-top"><span class="nh-kpi-lbl">Spam Inquiries</span><i class="fas fa-shield-halved" style="color:#ef4444"></i></div>
      <div class="nh-kpi-val">{{ number_format($INQ['spam']) }}</div>
      <div class="nh-kpi-meta">Blocked suspicious submissions</div>
    </div>
  </div>

  <div class="nh-2col rise">
    <div class="card">
      <h4>Inquiries by Status (Interactive Segmented Ring)</h4>
      <p class="sub-t">Hover a segment for its percentage · Click a segment to inspect its exact inquiry count</p>
      <div id="chInquiryRing" style="margin-top:14px"></div>
    </div>
    <div class="card">
      <h4>Admin Performance &amp; Inquiry Sources</h4>
      <p class="sub-t">Inquiries answered per administrator and origin channels</p>
      <div id="chAdminPerf" style="margin-top:10px"></div>
      <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--bd)">
        <div style="font-size:11.5px;font-weight:700;color:var(--mut);text-transform:uppercase;margin-bottom:8px">Inquiry Sources</div>
        <div id="chInquirySources"></div>
      </div>
    </div>
  </div>

  <div class="nh-2col rise">
    <div class="card">
      <h4>Peak Inquiry Periods (By Day &amp; Time Block)</h4>
      <p class="sub-t">Days of the week and 6-hour windows receiving the most inquiries</p>
      <div id="chPeakDays" style="margin-top:10px"></div>
      <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--bd)">
        <div style="font-size:11.5px;font-weight:700;color:var(--mut);text-transform:uppercase;margin-bottom:8px">Peak Hours</div>
        <div id="chPeakHours"></div>
      </div>
    </div>
    <div class="card">
      <h4>Repeat Senders</h4>
      <p class="sub-t">Senders who have submitted multiple inquiries</p>
      @if(count($INQ['repeat_sender_list']))
        <div class="tw">
          <table>
            <thead><tr><th>Email</th><th style="text-align:right">Inquiries</th></tr></thead>
            <tbody>
              @foreach($INQ['repeat_sender_list'] as $rs)
                <tr>
                  <td><div class="t">{{ $rs['email'] }}</div></td>
                  <td style="text-align:right"><span class="bdg pr">{{ number_format($rs['count']) }}</span></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @else
        <div class="empty" style="padding:18px 10px">No repeat senders recorded yet.</div>
      @endif
    </div>
  </div>
@endif
@endsection

@push('scripts')
<script>
(function () {
  var sec = @json($section);

  if (sec === 'content') {
    var C = @json($C ?? []);
    NH.donut3d(document.getElementById('chContentDonut3d'), C.by_section || [], { empty: 'No published stories found yet.' });
    NH.line(document.getElementById('chContentMonthly'), (C.monthly_trend || []).map(function (x) { return x.short; }), (C.monthly_trend || []).map(function (x) { return x.value; }), '#2563eb');
    NH.hbars(document.getElementById('chMostViewed'), (C.most_viewed || []).map(function (x) { return [x.title, x.views, x.section]; }), { color: 'linear-gradient(90deg, #2563eb, #60a5fa)', suffix: ' views', empty: 'No story views recorded yet.' });
  } else if (sec === 'readers') {
    var R = @json($R ?? []);
    NH.multi(document.getElementById('chNewVsReturning'), R.day_labels || [], [
      { name: 'New Readers', vals: R.daily_new || [], color: '#2563eb' },
      { name: 'Returning Readers', vals: R.daily_returning || [], color: '#d91c24' }
    ], { dots: (R.day_labels || []).length <= 15 });
    NH.area(document.getElementById('chDailyActivity'), R.day_labels || [], R.daily_activity || [], { color: '#16a34a' });
    NH.pie(document.getElementById('chDevicePie'), Object.keys(R.devices || {}).map(function (k) { return [k, R.devices[k]]; }), { colors: ['#2563eb', '#d91c24', '#16a34a'] });
    NH.hbars(document.getElementById('chSearchTerms'), (R.search_terms || []).map(function (x) { return [x.term, x.count, x.avg_results + ' results']; }), { color: 'linear-gradient(90deg, #d91c24, #f97316)', empty: 'No reader search keywords logged in this period yet.' });
    NH.hbars(document.getElementById('chTrafficSources'), Object.keys(R.traffic_sources || {}).map(function (k) { return [k, R.traffic_sources[k]]; }), { color: 'linear-gradient(90deg, #7c3aed, #a855f7)', empty: 'Traffic source telemetry is collecting now.' });
  } else if (sec === 'authors') {
    var AU = @json($AU ?? []);
    NH.hbars(document.getElementById('chTopAuthorsViews'), (AU.top_performing || []).map(function (a) { return [a.name, a.views, a.stories + ' stories']; }), { color: 'linear-gradient(90deg, #7c3aed, #a855f7)', suffix: ' views', empty: 'No author views recorded yet.' });
    NH.hbars(document.getElementById('chMostActiveAuthors'), (AU.most_active || []).map(function (a) { return [a.name, a.stories, a.chapters + ' chapters']; }), { color: 'linear-gradient(90deg, #2563eb, #38bdf8)', suffix: ' stories', empty: 'No published author stories yet.' });
  } else if (sec === 'translation') {
    var TA = @json($TA ?? []);
    NH.donut3d(document.getElementById('chLangDonut'), TA.language_breakdown || [], { empty: 'No language data recorded yet.' });
    NH.hbars(document.getElementById('chMostPlayedAudio'), (TA.most_played_audio || []).map(function (x) { return [x.title, x.plays, x.language]; }), { color: 'linear-gradient(90deg, #0891b2, #06b6d4)', suffix: ' plays', empty: 'No chapter audio playback events recorded yet.' });
  } else if (sec === 'technical') {
    var T = @json($T ?? []);
    NH.line(document.getElementById('chUptimeLine'), T.day_labels || [], T.daily_uptime || [], '#16a34a', { max: 100, suffix: '%' });
    NH.multi(document.getElementById('chServerResources'), T.day_labels || [], [
      { name: 'Avg Response (ms)', vals: T.daily_response_ms || [], color: '#2563eb' },
      { name: 'Peak Memory (MB)', vals: T.daily_memory_mb || [], color: '#ea580c' }
    ]);
  } else if (sec === 'editorial') {
    var ED = @json($ED ?? []);
    NH.sbars(document.getElementById('chEditorStacked'), (ED.editor_performance || []).map(function (e) { return e.name; }), [
      { name: 'Approved', vals: (ED.editor_performance || []).map(function (e) { return e.approved; }), color: '#16a34a' },
      { name: 'Revisions / Moderated', vals: (ED.editor_performance || []).map(function (e) { return e.revisions; }), color: '#f59e0b' },
      { name: 'Rejected', vals: (ED.editor_performance || []).map(function (e) { return e.rejected; }), color: '#dc2626' }
    ]);
    NH.funnel(document.getElementById('chApprovalFunnel'), ED.funnel || []);
  } else if (sec === 'subscribers') {
    var SUB = @json($SUB ?? []);
    NH.multi(document.getElementById('chSubGrowth'), SUB.day_labels || [], [
      { name: 'Total Subscribers', vals: SUB.cumulative_growth || [], color: '#2563eb' },
      { name: 'New Daily Signups', vals: SUB.daily_new || [], color: '#16a34a' }
    ], { dots: (SUB.day_labels || []).length <= 15 });
    NH.hbars(document.getElementById('chSubInterests'), (SUB.interest_breakdown || []).map(function (i) { return [i.label, i.count]; }), { color: 'linear-gradient(90deg, #2563eb, #38bdf8)', suffix: ' active', empty: 'No confirmed subscribers yet.' });
  } else if (sec === 'inquiries') {
    var INQ = @json($INQ ?? []);
    NH.inquiryRing(document.getElementById('chInquiryRing'), INQ.status_segments || []);
    NH.hbars(document.getElementById('chAdminPerf'), (INQ.admin_performance || []).map(function (a) { return [a.name, a.handled]; }), { color: 'linear-gradient(90deg, #16a34a, #4ade80)', suffix: ' answered', empty: 'No administrator replies recorded yet.' });
    NH.hbars(document.getElementById('chInquirySources'), (INQ.sources || []).map(function (s) { return [s.label, s.count]; }), { color: 'linear-gradient(90deg, #2563eb, #60a5fa)', empty: 'No inquiry sources logged yet.' });
    NH.hbars(document.getElementById('chPeakDays'), (INQ.peak_days || []).map(function (d) { return [d.label, d.count]; }), { color: 'linear-gradient(90deg, #d91c24, #f97316)', empty: 'No inquiry timing data yet.' });
    NH.hbars(document.getElementById('chPeakHours'), (INQ.peak_hours || []).map(function (h) { return [h.label + ' hrs', h.count]; }), { color: 'linear-gradient(90deg, #7c3aed, #a855f7)', empty: 'No hourly inquiry data yet.' });
  }
})();
</script>
@endpush

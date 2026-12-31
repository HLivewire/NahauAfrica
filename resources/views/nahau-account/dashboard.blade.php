@extends('nahau-account.layout')
@section('title', 'Dashboard')
@section('content')
@php
    use App\Nahau\Icons;
    use Illuminate\Support\Str;
    $firstName = $u->first_name ?: 'Writer';
    $CA = $contribAnalytics ?? [];
    $storyRows = $CA['stories'] ?? [];
@endphp

<style>
  .ac-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 12px; margin-bottom: 20px; }
  .ac-kpi-card { background: var(--card); border: 1px solid var(--bd); border-radius: 14px; padding: 14px 16px; transition: transform .18s ease, box-shadow .18s ease; }
  .ac-kpi-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(15, 23, 42, .06); }
  .ac-kpi-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 6px; }
  .ac-kpi-lbl { font-size: 12px; font-weight: 700; color: var(--mut); }
  .ac-kpi-val { font-size: 24px; font-weight: 800; letter-spacing: -.02em; color: var(--tx); line-height: 1.15; }
  .ac-kpi-sub { font-size: 11.5px; color: var(--mut); margin-top: 3px; }
  .ac-2col { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 20px; }
  @media (max-width: 960px) { .ac-2col { grid-template-columns: 1fr; } }
</style>

<div class="ph rise">
  <div>
    <h2>Welcome back, {{ $firstName }}</h2>
    <p>Track your submitted stories, chapters, reader views, stars, comments, and reading progress in real time.</p>
  </div>
  <div class="sp"></div>
  <div class="pha">
    <a class="btn" href="{{ route('account.story.create') }}" style="background:var(--pri);color:#fff;display:inline-flex;align-items:center;gap:8px;border-radius:9999px;padding:9px 22px;font-weight:700">
      <i class="fas fa-plus" aria-hidden="true"></i>
      <span>Add New Story</span>
    </a>
  </div>
</div>

{{-- Contributor Live KPI Cards --}}
<div class="ac-kpi-grid rise">
  <a class="ac-kpi-card" href="{{ route('account.mine') }}" style="text-decoration:none;color:inherit">
    <div class="ac-kpi-top"><span class="ac-kpi-lbl">Verified Stories</span><i class="fas fa-circle-check" style="color:#16a34a"></i></div>
    <div class="ac-kpi-val">{{ number_format($CA['verified_count'] ?? 0) }}</div>
    <div class="ac-kpi-sub">Approved &amp; live stories</div>
  </a>
  <div class="ac-kpi-card">
    <div class="ac-kpi-top"><span class="ac-kpi-lbl">Waiting Approval</span><i class="fas fa-hourglass-half" style="color:#d97706"></i></div>
    <div class="ac-kpi-val">{{ number_format($CA['waiting_count'] ?? 0) }}</div>
    <div class="ac-kpi-sub">Submitted for review</div>
  </div>
  <div class="ac-kpi-card">
    <div class="ac-kpi-top"><span class="ac-kpi-lbl">Blocked / Hidden</span><i class="fas fa-ban" style="color:#dc2626"></i></div>
    <div class="ac-kpi-val">{{ number_format($CA['blocked_count'] ?? 0) }}</div>
    <div class="ac-kpi-sub">Revisions or hidden</div>
  </div>
  <div class="ac-kpi-card">
    <div class="ac-kpi-top"><span class="ac-kpi-lbl">Total Chapters</span><i class="fas fa-layer-group" style="color:#2563eb"></i></div>
    <div class="ac-kpi-val">{{ number_format($CA['total_chapters'] ?? 0) }}</div>
    <div class="ac-kpi-sub">{{ number_format($CA['ongoing_count'] ?? 0) }} ongoing · {{ number_format($CA['completed_count'] ?? 0) }} complete</div>
  </div>
  <div class="ac-kpi-card">
    <div class="ac-kpi-top"><span class="ac-kpi-lbl">Total Story Views</span><i class="fas fa-eye" style="color:#0891b2"></i></div>
    <div class="ac-kpi-val">{{ number_format($CA['total_views'] ?? 0) }}</div>
    <div class="ac-kpi-sub">Readers across your stories</div>
  </div>
  <div class="ac-kpi-card">
    <div class="ac-kpi-top"><span class="ac-kpi-lbl">Total Stars</span><i class="fas fa-star" style="color:#eab308"></i></div>
    <div class="ac-kpi-val">{{ number_format($CA['total_stars'] ?? 0) }}</div>
    <div class="ac-kpi-sub">Reader stars &amp; likes</div>
  </div>
  <div class="ac-kpi-card">
    <div class="ac-kpi-top"><span class="ac-kpi-lbl">Total Comments</span><i class="fas fa-comments" style="color:#7c3aed"></i></div>
    <div class="ac-kpi-val">{{ number_format($CA['total_comments'] ?? 0) }}</div>
    <div class="ac-kpi-sub">Reader discussions</div>
  </div>
  <a class="ac-kpi-card" href="{{ route('account.later') }}" style="text-decoration:none;color:inherit">
    <div class="ac-kpi-top"><span class="ac-kpi-lbl">Read Later</span><i class="fas fa-bookmark" style="color:#ea580c"></i></div>
    <div class="ac-kpi-val">{{ number_format($later) }}</div>
    <div class="ac-kpi-sub">Saved &amp; in-progress reads</div>
  </a>
</div>

{{-- Charts Row 1: Story Status 3D Donut + Ongoing vs Complete Donut --}}
<div class="ac-2col rise">
  <div class="card">
    <div class="sechd" style="margin-bottom:8px">
      <div>
        <h4 style="margin-bottom:2px"><i class="fas fa-chart-pie" style="color:var(--pri);margin-right:6px"></i>Submitted Stories Status</h4>
        <p class="sub-t" style="margin:0">Verified, waiting approval, blocked/hidden, and draft stories</p>
      </div>
    </div>
    <div id="chContribStatusDonut" style="margin-top:6px"></div>
  </div>

  <div class="card">
    <div class="sechd" style="margin-bottom:8px">
      <div>
        <h4 style="margin-bottom:2px"><i class="fas fa-circle-half-stroke" style="color:#2563eb;margin-right:6px"></i>Ongoing vs Complete Stories</h4>
        <p class="sub-t" style="margin:0">Progression status across all stories you have written</p>
      </div>
    </div>
    <div id="chContribProgDonut" style="margin-top:16px"></div>
  </div>
</div>

{{-- Charts Row 2: Views per Story + Chapters per Story --}}
<div class="ac-2col rise">
  <div class="card">
    <h4 style="margin-bottom:2px"><i class="fas fa-eye" style="color:#0891b2;margin-right:6px"></i>Readers Viewing Each Story</h4>
    <p class="sub-t">Total reader views per submitted story</p>
    <div id="chContribViews" style="margin-top:10px"></div>
  </div>

  <div class="card">
    <h4 style="margin-bottom:2px"><i class="fas fa-book-open" style="color:#2563eb;margin-right:6px"></i>Chapters per Story</h4>
    <p class="sub-t">Number of chapters written inside each story</p>
    <div id="chContribChapters" style="margin-top:10px"></div>
  </div>
</div>

{{-- Charts Row 3: Stars & Comments per Story (Grouped Bar Chart) --}}
<div class="card rise" style="margin-bottom:20px">
  <div class="sechd" style="margin-bottom:10px">
    <div>
      <h4 style="margin-bottom:2px"><i class="fas fa-star" style="color:#eab308;margin-right:6px"></i>Stars &amp; Comments per Story</h4>
      <p class="sub-t" style="margin:0">Reader stars and chapter comments received on each of your stories</p>
    </div>
    <div class="sp"></div>
    <a href="{{ route('account.mine') }}" class="btn sm sec" style="border-radius:9999px">Manage My Stories →</a>
  </div>
  @if(count($storyRows))
    <div class="cwrap" id="chContribEngagement" style="margin-top:8px"></div>
  @else
    <div class="empty" style="padding:26px 14px">Submit your first story to see live Stars &amp; Comments charts here.</div>
  @endif
</div>

{{-- Per-Story Performance Summary Table --}}
@if(count($storyRows))
<div class="card rise" style="margin-bottom:20px">
  <div class="sechd" style="margin-bottom:12px">
    <div>
      <h4 style="margin-bottom:2px">My Stories Breakdown</h4>
      <p class="sub-t" style="margin:0">Status, chapters, views, stars, and comments for every story you submitted</p>
    </div>
  </div>
  <div class="tw">
    <table>
      <thead>
        <tr>
          <th>Story</th>
          <th>Status</th>
          <th>Progression</th>
          <th>Chapters</th>
          <th>Views</th>
          <th>Stars</th>
          <th>Comments</th>
          <th style="text-align:right">Action</th>
        </tr>
      </thead>
      <tbody>
        @foreach($storyRows as $sr)
          @php
            [$stTxt, $stCls] = match ($sr['status']) {
                'verified' => ['Verified & Live', 'ok'],
                'blocked' => ['Blocked / Hidden', 'er'],
                'waiting' => ['Waiting Approval', 'wr'],
                default => ['Draft', ''],
            };
          @endphp
          <tr>
            <td>
              <div class="t">{{ Str::limit($sr['title'], 44) }}</div>
              @if($sr['status'] === 'verified' && !empty($sr['has_pending_chapter']))
                <small style="color:#d97706;font-weight:700">New chapter waiting approval</small>
              @endif
            </td>
            <td><span class="bdg {{ $stCls }}">{{ $stTxt }}</span></td>
            <td><span class="bdg {{ $sr['progression'] === 'completed' ? 'ok' : 'in' }}">{{ $sr['progression'] === 'completed' ? 'Complete' : 'Ongoing' }}</span></td>
            <td><b>{{ number_format($sr['chapters']) }}</b></td>
            <td><b>{{ number_format($sr['views']) }}</b></td>
            <td><span style="color:#ca8a04;font-weight:700"><i class="fas fa-star" style="margin-right:3px"></i>{{ number_format($sr['stars']) }}</span></td>
            <td><span style="color:#7c3aed;font-weight:700"><i class="fas fa-comment" style="margin-right:3px"></i>{{ number_format($sr['comments']) }}</span></td>
            <td style="text-align:right"><a href="{{ $sr['manage_url'] }}" class="btn sm sec">Manage</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

{{-- Read Later & Notifications --}}
<div class="ac-2col rise">
  <div class="card">
    <div class="sechd" style="margin-bottom:14px">
      <div>
        <h4 style="margin-bottom:2px">Read Later</h4>
        <p class="sub-t" style="margin:0">Stories you stopped partway through — pick up right where you left off.</p>
      </div>
      <div class="sp"></div>
      <a href="{{ route('account.later') }}" class="btn sm sec" style="border-radius:9999px;font-size:12px;white-space:nowrap">View All ({{ $later }})</a>
    </div>

    @if(isset($readLaterItems) && $readLaterItems->isNotEmpty())
      <div style="display:flex;flex-direction:column;gap:12px">
        @foreach($readLaterItems as $item)
          @php
            $st = $item->story;
            $img = nimage($st);
            $pct = max(0, min(100, (int) ($item->progress ?? 0)));
          @endphp
          <div class="ac-rl-row">
            <div class="ac-rl-cover" style="@if($img) background-image:url('{{ $img }}') @endif"></div>
            <div class="ac-rl-info">
              <b class="ac-rl-title">{{ $item->title }}</b>
              <div class="ac-rl-meta">
                @if($item->resume_chapter)
                  <span>{{ $item->resume_chapter }}</span> ·
                @endif
                <span>{{ $pct > 0 ? $pct . '% read' : 'Saved to read' }}</span>
              </div>
              @if($pct > 0)
                <div style="margin-top:6px;height:5px;border-radius:999px;background:rgba(15,23,42,0.1);overflow:hidden;max-width:190px">
                  <div style="height:100%;width:{{ $pct }}%;background:var(--pri);border-radius:999px"></div>
                </div>
              @endif
            </div>
            <a class="btn sm ac-rl-btn" href="{{ $item->resume_url }}">
              <i class="fas fa-play" style="font-size:10px"></i>
              <span>Continue</span>
            </a>
          </div>
        @endforeach
      </div>
    @else
      <div class="empty" style="padding:28px 16px;text-align:center">
        <p style="font-size:13.5px;color:var(--mut);margin:0 0 12px">You have no unfinished stories yet. Start reading any story and it will be tracked here automatically.</p>
        <a href="{{ nroute('fiction') }}" class="btn sm sec" style="border-radius:9999px">Explore Stories</a>
      </div>
    @endif
  </div>

  <div class="card">
    <div class="sechd">
      <div>
        <h4>Recent Notifications</h4>
        <p class="sub-t">Approved chapters, editorial updates, and story alerts.</p>
      </div>
      <div class="sp"></div>
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        @if(count($notes))
          <form method="post" action="{{ route('account.notifications.clear') }}">@csrf<button class="btn sm dng" type="submit" style="border-radius:9999px">Clear All</button></form>
        @endif
        <a class="btn sm sec" href="{{ route('account.notifications') }}" style="border-radius:9999px">View All</a>
      </div>
    </div>
    @include('nahau-account._notes', ['list' => array_slice($notes, 0, 5)])
  </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
  if (!window.NH) return;
  var CA = @json($CA);
  var stories = CA.stories || [];

  // 1. Story Status 3D Donut
  var statusEl = document.getElementById('chContribStatusDonut');
  if (statusEl && NH.donut3d) {
    NH.donut3d(statusEl, CA.status_donut || [], { empty: 'No stories submitted yet.' });
  }

  // 2. Ongoing vs Complete Donut
  var progEl = document.getElementById('chContribProgDonut');
  if (progEl && NH.donut) {
    NH.donut(progEl, CA.progression_donut || []);
  }

  // 3. Views per Story (Horizontal Bar Chart)
  var viewsEl = document.getElementById('chContribViews');
  if (viewsEl && NH.hbars) {
    NH.hbars(viewsEl, stories.slice(0, 8).map(function (s) {
      return [s.title.length > 32 ? s.title.slice(0, 32) + '…' : s.title, s.views, s.chapters + ' ch'];
    }), { color: 'linear-gradient(90deg, #0891b2, #38bdf8)', suffix: ' views', empty: 'No story views recorded yet.' });
  }

  // 4. Chapters per Story (Horizontal Bar Chart)
  var chapEl = document.getElementById('chContribChapters');
  if (chapEl && NH.hbars) {
    NH.hbars(chapEl, stories.slice(0, 8).map(function (s) {
      return [s.title.length > 32 ? s.title.slice(0, 32) + '…' : s.title, s.chapters, s.progression === 'completed' ? 'Complete' : 'Ongoing'];
    }), { color: 'linear-gradient(90deg, #2563eb, #60a5fa)', suffix: ' ch', empty: 'No chapters added yet.' });
  }

  // 5. Stars & Comments per Story (Grouped Bar Chart)
  var engEl = document.getElementById('chContribEngagement');
  if (engEl && stories.length && NH.gbars) {
    var top = stories.slice(0, 8);
    NH.gbars(engEl, top.map(function (s) {
      return s.title.length > 16 ? s.title.slice(0, 15) + '…' : s.title;
    }), [
      { name: 'Stars', vals: top.map(function (s) { return s.stars; }), color: '#eab308' },
      { name: 'Comments', vals: top.map(function (s) { return s.comments; }), color: '#7c3aed' }
    ]);
  }
})();
</script>
@endpush

@extends('nahau-account.layout')
@section('title', 'Dashboard')
@section('content')
@php
    use App\Nahau\Icons;
    $firstName = $u->first_name ?: 'Writer';
@endphp

<div class="ph rise">
  <div>
    <h2>Welcome back, {{ $firstName }}</h2>
    <p>Manage your library, follow favorite authors, and track your authoring workflow.</p>
  </div>
  <div class="sp"></div>
  <div class="pha">
    <a class="btn" href="{{ route('account.story.create') }}" style="background:var(--pri);color:#fff;display:inline-flex;align-items:center;gap:8px;border-radius:9999px;padding:9px 22px;font-weight:700">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
      <span>Add New Story</span>
    </a>
  </div>
</div>

{{-- KPI Summary Chips --}}
<div class="chips rise" style="margin:0 0 24px 0">
  <a class="chip2" href="{{ route('account.favourites') }}" style="color:inherit;text-decoration:none">
    <div class="bl" style="background:var(--pri-soft);color:var(--pri)">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
    </div>
    <div><b>{{ number_format($favs) }}</b><span>Favourites</span></div>
  </a>

  <a class="chip2" href="{{ route('account.later') }}" style="color:inherit;text-decoration:none">
    <div class="bl" style="background:var(--org-bg);color:var(--org)">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
    </div>
    <div><b>{{ number_format($later) }}</b><span>Read Later</span></div>
  </a>

  <a class="chip2" href="{{ route('account.follows') }}" style="color:inherit;text-decoration:none">
    <div class="bl" style="background:var(--grn-bg);color:var(--grn)">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    </div>
    <div><b>{{ number_format($follows) }}</b><span>Following</span></div>
  </a>

  <a class="chip2" href="{{ route('account.mine') }}" style="color:inherit;text-decoration:none">
    <div class="bl" style="background:var(--cy-bg);color:var(--cy)">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
    </div>
    <div><b>{{ number_format($subsTotal) }}</b><span>My Stories</span></div>
  </a>
</div>

{{-- Main Dashboard Grid (Cleaned: No reading activity graphs) --}}
<div class="dgrid rise" style="margin-bottom:24px;grid-template-columns:1fr 1fr">
  {{-- Card 1: My Library Overview --}}
  <div class="card">
    <h4 style="margin-bottom:4px">My Library Breakdown</h4>
    <p class="sub-t" style="margin-bottom:16px">Saved stories, reading lists, and followed voices.</p>
    <div id="cLib"></div>
    <div style="display:flex;gap:14px;margin-top:14px;flex-wrap:wrap">
      <a href="{{ route('account.favourites') }}" class="btn sm sec" style="border-radius:9999px;font-size:12px">View Favourites ({{ $favs }})</a>
      <a href="{{ route('account.later') }}" class="btn sm sec" style="border-radius:9999px;font-size:12px">View Read Later ({{ $later }})</a>
    </div>
  </div>

  {{-- Card 2: My Stories & Publishing Pipeline --}}
  <div class="card">
    <h4 style="margin-bottom:4px">Writing & Publications</h4>
    <p class="sub-t" style="margin-bottom:16px">Stories published versus total authored works.</p>
    <div id="cSub"></div>
    <div class="lg-row"><i style="background:var(--pri)"></i>Published<span>{{ $subsOk }}</span></div>
    <div class="lg-row"><i style="background:var(--hov)"></i>Total Works<span>{{ $subsTotal }}</span></div>
    <div style="margin-top:14px">
      <a href="{{ route('account.mine') }}" class="btn sm" style="background:var(--pri);color:#fff;border-radius:9999px;font-size:12px;display:inline-flex;align-items:center;gap:6px">
        <span>Go to Story Pipeline →</span>
      </a>
    </div>
  </div>
</div>

{{-- Recent Notifications --}}
<div class="card rise">
  <div class="sechd">
    <div>
      <h4>Recent Notifications</h4>
      <p class="sub-t">New releases, editorial updates, story reviews, and community alerts.</p>
    </div>
    <div class="sp"></div>
    <a class="btn sm sec" href="{{ route('account.notifications') }}" style="border-radius:9999px">View All</a>
  </div>
  @include('nahau-account._notes', ['list' => array_slice($notes, 0, 5)])
</div>
@endsection

@push('scripts')
<script>
(function(){
  NH.donut(document.getElementById('cLib'),[['Favourites',{{ $favs }}],['Read Later',{{ $later }}],['Following',{{ $follows }}]]);
  NH.gauge(document.getElementById('cSub'),{{ $subsTotal ? (int) round($subsOk / $subsTotal * 100) : 0 }});
})();
</script>
@endpush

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
    <p>Continue reading stories you stopped partway through and track your writing pipeline.</p>
  </div>
  <div class="sp"></div>
  <div class="pha">
    <a class="btn" href="{{ route('account.story.create') }}" style="background:var(--pri);color:#fff;display:inline-flex;align-items:center;gap:8px;border-radius:9999px;padding:9px 22px;font-weight:700">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
      <span>Add New Story</span>
    </a>
  </div>
</div>

{{-- KPI Summary Chips (Read Later & My Stories only) --}}
<div class="chips rise" style="margin:0 0 24px 0;grid-template-columns:repeat(auto-fit, minmax(220px, 1fr))">
  <a class="chip2" href="{{ route('account.later') }}" style="color:inherit;text-decoration:none">
    <div class="bl" style="background:var(--org-bg);color:var(--org)">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
    </div>
    <div><b>{{ number_format($later) }}</b><span>Read Later</span></div>
  </a>

  <a class="chip2" href="{{ route('account.mine') }}" style="color:inherit;text-decoration:none">
    <div class="bl" style="background:var(--cy-bg);color:var(--cy)">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
    </div>
    <div><b>{{ number_format($subsTotal) }}</b><span>My Stories</span></div>
  </a>
</div>

{{-- Main Dashboard Grid --}}
<div class="dgrid rise" style="margin-bottom:24px;grid-template-columns:1.35fr 1fr">
  {{-- Card 1: Read Later / Continue Reading --}}
  <div class="card">
    <div class="sechd" style="margin-bottom:14px">
      <div>
        <h4 style="margin-bottom:2px">Read Later</h4>
        <p class="sub-t" style="margin:0">Stories you stopped partway through — pick up right where you left off.</p>
      </div>
      <div class="sp"></div>
      <a href="{{ route('account.later') }}" class="btn sm sec" style="border-radius:9999px;font-size:12px">View All ({{ $later }})</a>
    </div>

    @if(isset($readLaterItems) && $readLaterItems->isNotEmpty())
      <div style="display:flex;flex-direction:column;gap:12px">
        @foreach($readLaterItems as $item)
          @php
            $st = $item->story;
            $img = nimage($st);
            $pct = max(0, min(100, (int) ($item->progress ?? 0)));
          @endphp
          <div style="display:flex;align-items:center;gap:12px;padding:10px 12px;border:1px solid var(--border-col, #E5E7EB);border-radius:12px;background:var(--hov, #F9FAFB)">
            <div style="width:42px;height:58px;border-radius:7px;background-size:cover;background-position:center;background-color:#E5E7EB;flex-shrink:0;@if($img) background-image:url('{{ $img }}') @endif"></div>
            <div style="min-width:0;flex:1">
              <b style="font-size:14px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--fg, #111827)">{{ $item->title }}</b>
              <div style="font-size:12px;color:var(--mut);margin-top:2px">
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
            <a class="btn sm" href="{{ $item->resume_url }}" style="background:var(--pri);color:#fff;display:inline-flex;align-items:center;gap:5px;border-radius:9999px;padding:7px 14px;font-weight:700;flex-shrink:0">
              <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg>
              <span>Continue</span>
            </a>
          </div>
        @endforeach
      </div>
    @else
      <div class="empty" style="padding:32px 16px;text-align:center">
        <p style="font-size:13.5px;color:var(--mut);margin:0 0 12px">You have no unfinished stories yet. Start reading any story and it will be tracked here automatically.</p>
        <a href="{{ nroute('fiction') }}" class="btn sm sec" style="border-radius:9999px">Explore Stories</a>
      </div>
    @endif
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
  if (window.NH && typeof NH.gauge === 'function') {
    NH.gauge(document.getElementById('cSub'), {{ $subsTotal ? (int) round($subsOk / $subsTotal * 100) : 0 }});
  }
})();
</script>
@endpush

@extends('nahau-admin.layout')
@section('title', 'Dashboard')
@section('content')
@php
    $currRole = $role ?? \App\Nahau\Panel::letter();
@endphp

@if($currRole === 'W' || $currRole === 'C')
    @include('nahau-admin.dashboards.writer')
@elseif($currRole === 'E')
    @include('nahau-admin.dashboards.editor')
@elseif($currRole === 'S')
    @include('nahau-admin.dashboards.section')
@elseif($currRole === 'T')
    @include('nahau-admin.dashboards.translator')
@else
    @include('nahau-admin.dashboards.admin')
@endif
@endsection
@push('scripts')
@if(!isset($role) || $role === 'A')
@php
    $A = $adminAnalytics ?? \App\Nahau\AdminAnalytics::build(30);
    $C = $A['content'];
    $R = $A['readers'];
    $TA = $A['translation_audio'];
    $T = $A['technical'];
    $ED = $A['editorial'];
@endphp
<script>
(function () {
  var C = @json($C);
  var R = @json($R);
  var TA = @json($TA);
  var T = @json($T);
  var ED = @json($ED);

  // Pillar filter tabs (instant switch without page reload)
  var tabs = document.querySelectorAll('[data-pillar-tab]');
  var sections = document.querySelectorAll('[data-pillar]');
  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      var target = tab.getAttribute('data-pillar-tab');
      tabs.forEach(function (t) { t.classList.toggle('active', t === tab); });
      sections.forEach(function (sec) {
        sec.classList.toggle('is-hidden', target !== 'all' && sec.getAttribute('data-pillar') !== target);
      });
    });
  });

  // 1. Content Analytics Charts
  NH.line(
    document.getElementById('chContentMonthly'),
    (C.monthly_trend || []).map(function (x) { return x.short; }),
    (C.monthly_trend || []).map(function (x) { return x.value; }),
    '#2563eb'
  );
  NH.hbars(
    document.getElementById('chMostViewed'),
    (C.most_viewed || []).map(function (x) { return [x.title, x.views, x.section]; }),
    { color: 'linear-gradient(90deg, #2563eb, #60a5fa)', suffix: ' views', empty: 'No story views recorded yet.' }
  );

  // 2. Reader Engagement Charts
  NH.multi(
    document.getElementById('chNewVsReturning'),
    R.day_labels || [],
    [
      { name: 'New Readers', vals: R.daily_new || [], color: '#2563eb' },
      { name: 'Returning Readers', vals: R.daily_returning || [], color: '#d91c24' }
    ],
    { dots: (R.day_labels || []).length <= 15 }
  );
  NH.area(
    document.getElementById('chDailyActivity'),
    R.day_labels || [],
    R.daily_activity || [],
    { color: '#16a34a' }
  );
  NH.pie(
    document.getElementById('chDevicePie'),
    Object.keys(R.devices || {}).map(function (k) { return [k, R.devices[k]]; }),
    { colors: ['#2563eb', '#d91c24', '#16a34a'] }
  );
  NH.hbars(
    document.getElementById('chSearchTerms'),
    (R.search_terms || []).map(function (x) { return [x.term, x.count, x.avg_results + ' results']; }),
    { color: 'linear-gradient(90deg, #d91c24, #f97316)', empty: 'No reader search keywords logged in this period yet.' }
  );
  NH.hbars(
    document.getElementById('chTrafficSources'),
    Object.keys(R.traffic_sources || {}).map(function (k) { return [k, R.traffic_sources[k]]; }),
    { color: 'linear-gradient(90deg, #7c3aed, #a855f7)', empty: 'Traffic source telemetry is collecting now.' }
  );

  // 4. Translation & Audio Charts
  NH.donut(document.getElementById('chLangDonut'), TA.language_breakdown || []);
  NH.hbars(
    document.getElementById('chMostPlayedAudio'),
    (TA.most_played_audio || []).map(function (x) { return [x.title, x.plays, x.language]; }),
    { color: 'linear-gradient(90deg, #0891b2, #06b6d4)', suffix: ' plays', empty: 'No chapter audio playback events recorded yet.' }
  );

  // 5. Technical Monitoring Charts
  NH.line(
    document.getElementById('chUptimeLine'),
    T.day_labels || [],
    T.daily_uptime || [],
    '#16a34a',
    { max: 100, suffix: '%' }
  );
  NH.multi(
    document.getElementById('chServerResources'),
    T.day_labels || [],
    [
      { name: 'Avg Response (ms)', vals: T.daily_response_ms || [], color: '#2563eb' },
      { name: 'Peak Memory (MB)', vals: T.daily_memory_mb || [], color: '#ea580c' }
    ]
  );

  // 6. Editorial Workflow Charts
  NH.sbars(
    document.getElementById('chEditorStacked'),
    (ED.editor_performance || []).map(function (e) { return e.name; }),
    [
      { name: 'Approved', vals: (ED.editor_performance || []).map(function (e) { return e.approved; }), color: '#16a34a' },
      { name: 'Revisions / Moderated', vals: (ED.editor_performance || []).map(function (e) { return e.revisions; }), color: '#f59e0b' },
      { name: 'Rejected', vals: (ED.editor_performance || []).map(function (e) { return e.rejected; }), color: '#dc2626' }
    ]
  );
  NH.funnel(document.getElementById('chApprovalFunnel'), ED.funnel || []);
})();
</script>
@endif
@endpush

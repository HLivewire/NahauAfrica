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
@endphp
<script>
(function () {
  var C = @json($C);
  var R = @json($R);

  NH.line(
    document.getElementById('chOvMonthly'),
    (C.monthly_trend || []).map(function (x) { return x.short; }),
    (C.monthly_trend || []).map(function (x) { return x.value; }),
    '#2563eb'
  );
  NH.multi(
    document.getElementById('chOvReaders'),
    R.day_labels || [],
    [
      { name: 'New Readers', vals: R.daily_new || [], color: '#2563eb' },
      { name: 'Returning Readers', vals: R.daily_returning || [], color: '#d91c24' }
    ],
    { dots: (R.day_labels || []).length <= 15 }
  );
})();
</script>
@endif
@endpush

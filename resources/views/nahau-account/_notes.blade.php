@php use App\Nahau\Icons; $lg = \App\Nahau\AdminLang::current(); @endphp
@forelse($list as $n)
<a class="nrow2{{ $n['unread'] ? ' un' : '' }}" href="{{ $n['url'] }}">
  <span class="ni2 t-{{ $n['type'] }}">{!! Icons::svg($n['icon'], 'sm') !!}</span>
  <div style="min-width:0;flex:1">
    <b>{{ $n['title'] }}</b>
    <span>{{ $n['body'] }}</span>
    <small>{{ $n['label'] }} · {{ $n['at']->locale($lg)->diffForHumans() }}</small>
  </div>
</a>
@empty
<div class="empty">No notifications right now. New approved stories and editorial updates will appear here.</div>
@endforelse

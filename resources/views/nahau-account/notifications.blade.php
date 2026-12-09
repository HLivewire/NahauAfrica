@extends('nahau-account.layout')
@section('title', 'Notifications')
@section('content')
<div class="ph rise">
  <div>
    <h2>Notifications</h2>
    <p>New approved stories across Fiction, Relationships, and African Heroes, plus editorial updates on your writing.</p>
  </div>
  <div class="sp"></div>
  @if(($totalNotes ?? 0) > 0)
    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
      @if($unread)
        <form method="post" action="{{ route('account.notifications.read') }}">@csrf<button class="btn sec sm" type="submit">Mark all read</button></form>
      @endif
      <form method="post" action="{{ route('account.notifications.clear') }}">@csrf<button class="btn dng sm" type="submit">Clear All</button></form>
    </div>
  @endif
</div>
<div class="card rise">
  @include('nahau-account._notes', ['list' => $pageNotes->items()])
  @include('nahau-account._pager', ['p' => $pageNotes])
</div>
@endsection

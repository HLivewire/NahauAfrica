@extends('nahau.layout')
@section('nx_title'){{ __('Write for Us') }}@endsection
@section('nx_desc'){{ __('Your story could find its home here.') }}@endsection
@section('nx')
@php
    $intro = $writeIntro ?? \App\Nahau\SiteContent::writeIntro();
    $kinds = $publishCards ?? \App\Nahau\SiteContent::whatWePublishCards();
    $steps = $stepsCards ?? \App\Nahau\SiteContent::howItWorksCards();
@endphp
<div class="nx-grey"><div class="nx-wrap" style="padding-top:72px;padding-bottom:72px">
    <p class="nx-eyebrow" style="color:var(--nx-red-text)">{{ __($intro['eyebrow']) }}</p>
    <h1 class="nx-h1" style="margin:16px 0 26px;max-width:860px">{{ __($intro['headline']) }}</h1>
    <p class="nx-lead" style="max-width:760px;margin-bottom:16px">{{ __($intro['paragraph_1']) }}</p>
    @if(!empty($intro['paragraph_2']))
        <p class="nx-lead" style="max-width:760px;margin-bottom:0">{{ __($intro['paragraph_2']) }}</p>
    @endif
</div></div>

<div class="nx-sec nx-sec--sm"><div class="nx-wrap">
    <h2 class="nx-h2">{{ __('What we publish') }}</h2>
    <div class="nx-grid nx-grid--4">@foreach($kinds as $card)<div class="nx-tile"><h3>{{ __($card['title'] ?? '') }}</h3><p>{{ __($card['content'] ?? '') }}</p>@if(!empty($card['length']))<span class="nx-meta" style="margin-top:auto;padding-top:6px">{{ __('Length') }}: {{ __($card['length']) }}</span>@endif</div>@endforeach</div>
</div></div>

<div class="nx-sec nx-sec--sm" style="padding-top:0"><div class="nx-wrap">
    <h2 class="nx-h2">{{ __('How it works') }}</h2>
    <div class="nx-grid nx-grid--4">@foreach($steps as $i => $step)<div class="nx-step"><span class="n">{{ $i+1 }}</span><h3>{{ __($step['title'] ?? '') }}</h3><p style="color:#4A4A4A">{{ __($step['content'] ?? '') }}</p></div>@endforeach</div>
</div></div>

<div class="nx-sec nx-sec--sm" style="padding-top:0;padding-bottom:72px"><div class="nx-wrap"><div class="nx-grid nx-grid--3">
    <div class="nx-note"><h3>{{ __('Your rights') }}</h3><p>{{ __('You keep ownership of your work unless a separate agreement says otherwise. Our publication agreement sets out exactly what permission you grant us to display, promote, translate or adapt your piece.') }}</p></div>
    <div class="nx-note"><h3>{{ __('Originality and previous publication') }}</h3><p>{{ __('Work must be your own, with sources credited. Previously published work: [policy to be confirmed].') }}</p></div>
    <div class="nx-note"><h3>{{ __('Payment and consent') }}</h3><p>{{ __('[Payment arrangements to be confirmed.] Personal accounts need consent from the people involved, and we can protect identities.') }}</p></div>
</div></div></div>
@endsection

@extends('frontend.master')

@section('nx_lite', '1')

@section('title'){{ trim($__env->yieldContent('nx_title')) ? trim($__env->yieldContent('nx_title')).' — ' : '' }}Nahau Africa @endsection

@section('meta_content')
    @php
        $nxTitle = trim($__env->yieldContent('nx_title')) ?: 'Nahau Africa';
        $nxDesc = trim($__env->yieldContent('nx_desc')) ?: __('Fiction, lived experiences, and remarkable lives from African perspectives.');
        $nxImage = trim($__env->yieldContent('nx_image'));
        $nxIsStory = request()->routeIs('n.*.story');
        $hasAlt = ! $nxIsStory || request()->attributes->get('nahau.translation_url');
        $resolvedOg = isset($ogMeta) && is_array($ogMeta)
            ? $ogMeta
            : \App\Nahau\Seo::forPage($nxTitle, $nxDesc, $nxImage ?: null, url()->current(), $nxIsStory ? 'article' : 'website');
    @endphp
    <meta name="robots" content="index,follow">
    @include('nahau.partials.og_meta', ['og' => $resolvedOg])
    @if((request()->routeIs('n.*') || request()->routeIs('home','search')) && $hasAlt)
        <link rel="alternate" hreflang="{{ nlocale() }}" href="{{ url()->current() }}">
        <link rel="alternate" hreflang="{{ nlocale()==='en' ? 'sw' : 'en' }}" href="{{ nswitch_url() }}">
        <link rel="alternate" hreflang="x-default" href="{{ nlocale()==='en' ? url()->current() : nswitch_url() }}">
    @endif
    @yield('nx_ld')
@endsection

@section('main_content')
<div class="nx @yield('nx_class')" lang="{{ nlocale() }}">
    <a class="nx-skip" href="#nx-main">{{ __('Skip to content') }}</a>
    @if(session('nahau_notice') && !session('nahau_panel'))<div class="nx-notice" role="status">{{ session('nahau_notice') }}</div>@endif
    <div id="nx-main" tabindex="-1">
        @yield('nx')
    </div>
</div>
<script>
(function () {
    if (window.__nhPresenceInit) return;
    window.__nhPresenceInit = true;
    var url = @json(route('presence.ping'));
    function ping() {
        if (document.visibilityState === 'hidden') return;
        var csrf = document.querySelector('meta[name="csrf-token"]');
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf ? csrf.getAttribute('content') : ''
            },
            credentials: 'same-origin',
            body: JSON.stringify({ path: window.location.pathname }),
            keepalive: true
        }).catch(function () {});
    }
    // Defer initial presence ping slightly so it never contends with initial page render/DB pool
    setTimeout(ping, 3000);
    setInterval(ping, 60000);
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') ping();
    });
})();
</script>
@endsection

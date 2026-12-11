@php $nxLite = trim($__env->yieldContent('nx_lite')) === '1'; @endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @php
    $googleanalytics =  googleanalytics();
    $headers =  headers();
    $footer =  footer();
    @endphp
    <meta charset="{{ config('app.charset') }}">

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="nahau-auth" content="{{ auth('maanuser')->check() ? 1 : 0 }}">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="copyright" content="{{ __('Maan News') }}">
    <meta name="robots" content="{{ __('Maan News') }}">
    <meta http-equiv="X-UA-Compatible" content="{{ __('IE=edge') }}">

    @yield('meta_content')

    <meta property="og:image:type" content="image/jpeg" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="630" />

    <title>@yield('title', $settings->title)</title>

    <!-- PWA Manifest & App Icon -->
    <link rel="manifest" href="{{ asset('manifest.json') }}?v=7" crossorigin="use-credentials">
    <style>
        html.pwa-installed [data-nx-pwa],
        html.pwa-installed .nx-pwa,
        .pwa-installed [data-nx-pwa],
        .pwa-installed .nx-pwa,
        .nx-pwa.is-hidden,
        .nx-pwa.pwa-installed,
        [data-nx-pwa][hidden],
        .nx-pwa[hidden] {
            display: none !important;
        }
        #nx-app-splash,
        .nx-app-splash {
            display: none !important;
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            height: 100dvh;
            background-color: #F9F9FB;
            z-index: 999999;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 24px;
            opacity: 1;
            visibility: visible;
            transition: opacity 0.4s ease-out, visibility 0.4s ease-out;
            pointer-events: auto;
        }
        html.is-pwa-launch #nx-app-splash,
        html.is-pwa-launch .nx-app-splash {
            display: flex !important;
        }
        .nx-app-splash.is-hidden {
            opacity: 0 !important;
            visibility: hidden !important;
            pointer-events: none !important;
        }
        .nx-splash-inner {
            display: flex;
            flex-direction: column;
            align-items: center;
            max-width: 440px;
            width: 100%;
            animation: nxSplashPop 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        @keyframes nxSplashPop {
            0% { transform: scale(0.92); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        img.nx-splash-logo,
        .nx-splash-logo {
            width: 110px !important;
            height: 110px !important;
            max-width: 110px !important;
            max-height: 110px !important;
            object-fit: contain !important;
            object-position: center !important;
            margin: 0 auto 22px auto !important;
            border: none !important;
            background: transparent !important;
            display: block !important;
        }
        .nx-splash-title {
            font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            font-size: clamp(24px, 5.5vw, 30px);
            font-weight: 800;
            color: #111827;
            letter-spacing: -0.4px;
            margin: 0 0 4px 0;
            line-height: 1.2;
        }
        .nx-splash-tagline-wrap {
            position: relative;
            display: inline-block;
            margin-top: 2px;
        }
        .nx-splash-tagline {
            font-family: 'Caveat', cursive;
            font-size: clamp(30px, 6.5vw, 38px);
            font-weight: 700;
            font-style: italic;
            color: #0B1E36;
            line-height: 1.1;
            letter-spacing: 0.3px;
            white-space: nowrap;
            display: block;
        }
        .nx-splash-underline {
            display: block;
            width: 100%;
            height: 8px;
            margin-top: 1px;
            overflow: visible;
        }
    </style>
    <script>
        (function() {
            var isPwa = window.matchMedia('(display-mode: standalone)').matches ||
                        window.navigator.standalone === true ||
                        (document.referrer && document.referrer.indexOf('android-app://') !== -1) ||
                        (window.location.search && window.location.search.indexOf('source=pwa') !== -1);
            var isForced = window.location.search && (window.location.search.indexOf('splash=1') !== -1 || window.location.search.indexOf('welcome=1') !== -1);
            var isStaffSession = {{ auth('web')->check() ? 'true' : 'false' }};
            var isSameOriginNav = !!(document.referrer && document.referrer.indexOf(window.location.origin) === 0);
            var isPreviewUrl = !!(window.location.search && window.location.search.indexOf('admin_preview=1') !== -1);

            // Never show welcome splash for staff (Visit Site / Preview) or same-origin navigation!
            if (!isStaffSession && !isSameOriginNav && !isPreviewUrl && (isPwa || isForced) && !sessionStorage.getItem('nx_pwa_splash_seen')) {
                document.documentElement.classList.add('is-pwa-launch');
                try {
                    sessionStorage.setItem('nx_pwa_splash_seen', '1');
                } catch(e){}
            }

            if (window.location.search && window.location.search.indexOf('pwa_reset=1') !== -1) {
                try {
                    localStorage.removeItem('pwa_installed');
                    localStorage.removeItem('nx_pwa_splash_seen');
                    sessionStorage.removeItem('nx_pwa_splash_seen');
                    document.cookie = "pwa_installed=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; SameSite=Lax";
                } catch(e){}
                return;
            }
            var isIosDevice = /iPhone|iPad|iPod/i.test(window.navigator.userAgent || '') ||
                              (window.navigator.platform === 'MacIntel' && (window.navigator.maxTouchPoints || 0) > 1);
            // On iOS, only hide Install App when genuinely launched in standalone Home Screen mode;
            // in normal Safari/Chrome tabs, keep Install App available so users can install or re-install anytime.
            var installed = isPwa ||
                            (!isIosDevice && (localStorage.getItem('pwa_installed') === 'true' ||
                            document.cookie.indexOf('pwa_installed=1') !== -1));
            if (installed) {
                document.documentElement.classList.add('pwa-installed');
                if (!isIosDevice) {
                    try {
                        localStorage.setItem('pwa_installed', 'true');
                        document.cookie = "pwa_installed=1; path=/; max-age=31536000; SameSite=Lax";
                    } catch(e){}
                }
            }
        })();
    </script>
    <meta name="theme-color" content="#ffffff">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Nahau Africa">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('frontend/img/pwa/apple-touch-icon-180.png') }}?v=7">
    <link rel="apple-touch-icon" sizes="192x192" href="{{ asset('frontend/img/pwa/icon-maskable-192.png') }}?v=7">
    <link rel="apple-touch-icon" href="{{ asset('frontend/img/pwa/apple-touch-icon-180.png') }}?v=7">
    <!-- All Device Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('uploads/images/logo/broadcast_favicon.png') }}?v=6">
    <link rel="shortcut icon" type="image/png" href="{{ asset('uploads/images/logo/broadcast_favicon.png') }}?v=6">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{ asset('frontend/fontawesome/all.css') }}">
@if($nxLite)
    {{-- ONE merged + purged theme stylesheet (rebuild: node tools/build-theme-css.cjs) instead of 10 separate files --}}
    <link rel="stylesheet" href="{{ asset('frontend/css/theme-core.min.css') . '?v=' . @filemtime(public_path('frontend/css/theme-core.min.css')) }}">
@else
    <!-- Fonts -->
    <link rel="stylesheet" href="{{ asset('frontend/fonts/fonts.css') }}">

    <link rel="stylesheet" href="{{ asset('frontend/fonts/front_clock.css') }}">
    <!-- Bootstrap -->
    <link rel="stylesheet" href="{{ asset('frontend/css/bootstrap.min.css') }}">
    <!-- Normalize -->
    <link rel="stylesheet" href="{{ asset('frontend/css/normalize.css') }}">
    <!-- Default -->
    <link rel="stylesheet" href="{{ asset('frontend/css/default.css') }}">

    <!-- swiper slider css -->
@unless($nxLite)
    <link rel="stylesheet" href="{{ asset('frontend/css/swiper-bundle.min.css') }}">
@endunless
    <!-- Slick -->
@unless($nxLite)
    <link rel="stylesheet" href="{{ asset('frontend/css/slick.css') }}">
@endunless
    <!-- Venobox -->
@unless($nxLite)
    <link rel="stylesheet" href="{{ asset('frontend/css/venobox.min.css') }}">
@endunless
    <!-- Style -->
    <link rel="stylesheet" href="{{ asset('frontend/css/style.css') }}">
    <!-- Responsive -->
    <link rel="stylesheet" href="{{ asset('frontend/css/responsive.css') }}">
    <!-- toastr -->
@unless($nxLite)
    <link rel="stylesheet" href="{{ asset('adminassets/plugins/toastr/toastr.css') }}">
@endunless
    <!-- Style for maannews-->
    <link rel="stylesheet" href="{{ asset('frontend/css/maan_news_style.css') }}">
    <!-- color change for maannews-->
    <link rel="stylesheet" href="{{ asset('frontend/css/color-change.css') }}">
@endif
    <link rel="stylesheet" href="{{ asset('frontend/css/nahau-drawer.css') . '?v=' . @filemtime(public_path('frontend/css/nahau-drawer.css')) }}">
    <link rel="stylesheet" href="{{ asset('frontend/css/nahau-home.css') . '?v=' . @filemtime(public_path('frontend/css/nahau-home.css')) }}">
    <link rel="stylesheet" href="{{ asset('frontend/css/nahau-site.css') . '?v=' . @filemtime(public_path('frontend/css/nahau-site.css')) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=DM+Sans:ital,opsz,wght@0,9..40,500;0,9..40,600;0,9..40,700;0,9..40,800;1,9..40,500;1,9..40,700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,500;8..60,700&display=swap" media="print" onload="this.media='all'"><noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,500;8..60,700&display=swap"></noscript>

    @stack('styles')

    @if ($googleanalytics)
    <!-- Global site tag (gtag.js) - Google Analytics -->
        @foreach($googleanalytics as  $googleanalytic)
            {!! $googleanalytic->google_analytics !!}
        @endforeach
    @endif

</head>

<body class="{{$settings->theme_color??'theme-broadcast'}}">

@unless(auth('web')->check() || request()->boolean('admin_preview'))
<!-- App Opening / Welcome Splash Screen (Clean off-white background, anthem logo, no borders or cards) -->
<div id="nx-app-splash" class="nx-app-splash" aria-hidden="true">
    <div class="nx-splash-inner">
        <img class="nx-splash-logo" src="{{ asset('frontend/img/pwa/anthem-logo.png') }}" alt="Nahau Africa">
        <h1 class="nx-splash-title">Welcome NahauAfrica.</h1>
        <div class="nx-splash-tagline-wrap">
            <span class="nx-splash-tagline">Our Stories, Our Voices</span>
            <svg class="nx-splash-underline" viewBox="0 0 240 8" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M 4 5 Q 120 7 236 5" stroke="#E60000" stroke-width="3" stroke-linecap="round"/>
            </svg>
        </div>
    </div>
</div>
@endunless

<div id="main-wrapper">
    @empty($headers)
            <!-- Maan Top Bar Start -->
            @include('frontend.layouts._topheader')
            <!-- Maan Top Bar End -->
            <!-- Maan Mid Bar Start -->
            @include('frontend.layouts._header')
            <!-- Maan Mid Bar End -->
            <!-- Maan menu Start -->
            @include('frontend.layouts._menu')
            <!-- Maan menu End -->
            @else
                @switch($headers->name_slug)
                    @case($headers->name_slug!='header_1')
                        @include('frontend.layouts.headers.'.$headers->name_slug)
                        @break
                    @default
                        <!-- Maan Top Bar Start -->
                        @include('frontend.layouts._topheader')
                        <!-- Maan Top Bar End -->
                        <!-- Maan Mid Bar Start -->
                        @include('frontend.layouts._header')
                        <!-- Maan Mid Bar End -->
                        <!-- Maan menu Start -->
                        @include('frontend.layouts._menu')
                        <!-- Maan menu End -->
                @endswitch
    @endempty


    <!-- Maan Manu Bar Start -->
    @isset($headers->name_slug)
        @if( $headers->name_slug == 'header_2')
            @include('frontend.layouts._menu')
        @endif

    @endisset
    <!-- Maan Manu Bar End -->
    <main>
        <!-- Maan Breaking News Start -->
    @if(Route::currentRouteName() !='signup'&& Route::currentRouteName() !='signin' && !Route::is('n.*','home','search'))
        @if (!empty($headers)&& $headers->name_slug !='header_7' && $headers->name_slug !='header_2')
                <section class="maan-breaking-news-section">
                    @include('frontend.layouts._breakingnews')
                </section>
        @endif

    @endif
    <!-- Maan Breaking News End -->

        <!-- Main Content Start -->
    @yield('main_content')
    <!-- Main Content End -->
    </main>
        @include('nahau.partials.footer')

</div>

<!-- jQuery -->
<script src="{{ asset('frontend/js/vendor/jquery-3.6.0.min.js') }} "></script>
<!-- Popper -->
<script src="{{ asset('frontend/js/vendor/popper.min.js') }} "></script>
<!-- Bootstrap -->
<script src="{{ asset('frontend/js/vendor/bootstrap.min.js') }} "></script>

@if($nxLite)
<script>window.Swiper=function(){return{on:function(){},destroy:function(){},update:function(){}}};(function($){['slick','counterUp','venobox','lazy','lazyLoad','waypoint'].forEach(function(n){$.fn[n]=function(){return this}});window.toastr={success:function(){},error:function(){},info:function(){},warning:function(){},options:{}}})(window.jQuery);</script>
@endif
<!-- swiper slider -->

@unless($nxLite)
<script src="{{ asset('frontend/js/swiper-bundle.min.js') }} "></script>
@endunless
<!-- Slick -->
@unless($nxLite)
<script src="{{ asset('frontend/js/vendor/slick.min.js') }} "></script>
@endunless
<!-- Counter Up -->
@unless($nxLite)
<script src="{{ asset('frontend/js/vendor/counterup.min.js') }} "></script>
@endunless
<!-- Waypoints -->
@unless($nxLite)
<script src="{{ asset('frontend/js/vendor/waypoints.min.js') }} "></script>
@endunless
<!-- Venobox -->
@unless($nxLite)
<script src="{{ asset('frontend/js/vendor/venobox.min.js') }} "></script>
@endunless
<!-- Index -->

<script src="{{ asset('frontend/js/index.js') }} "></script>

<script src="{{ asset('frontend/js/theme.js') }} "></script>
<!-- toastr -->
@unless($nxLite)
<script src="{{ asset('adminassets/plugins/toastr/toastr.min.js') }} "></script>
@endunless
{{--lazyloaded--}}
@unless($nxLite)
<script src="{{ asset('maan/js/jquery.lazy.min.js') }} "></script>
@endunless
@stack('scripts')


<script>
    $("#loginMessage").show().delay(5000).fadeOut('slow');
</script>
{{-- images use native loading="lazy"; the old $('img').lazyLoad() plugin is not installed --}}

    @include('frontend.layouts._auth_drawer')
    <script src="{{ asset('frontend/js/nahau-drawer.js') . '?v=' . @filemtime(public_path('frontend/js/nahau-drawer.js')) }}"></script>
    <script src="{{ asset('frontend/js/nahau-site.js') . '?v=' . @filemtime(public_path('frontend/js/nahau-site.js')) }}" defer></script>
    @include('frontend.layouts._auth_modal')
    @include('nahau.partials.assistant')

    <script>
    (function() {
        var splash = document.getElementById('nx-app-splash');
        if (!splash) return;
        // The welcome splash ONLY runs when is-pwa-launch class is present (PWA standalone open)
        if (!document.documentElement.classList.contains('is-pwa-launch')) {
            splash.style.display = 'none';
            return;
        }
        function hideSplash() {
            if (!splash || splash.classList.contains('is-hidden')) return;
            splash.classList.add('is-hidden');
            setTimeout(function() {
                splash.style.display = 'none';
                document.documentElement.classList.remove('is-pwa-launch');
            }, 350);
        }
        if (document.readyState === 'complete') {
            setTimeout(hideSplash, 800);
        } else {
            window.addEventListener('load', function() {
                setTimeout(hideSplash, 800);
            });
        }
        // Safety timeout so splash never stays indefinitely
        setTimeout(hideSplash, 2000);
    })();
    </script>
</body>

</html>


@extends('nahau.layout')
@php use App\Nahau\Stories; @endphp
@section('nx_title'){{ __('African stories. Told in our voices.') }}@endsection
@section('nx_desc'){{ __('Discover fiction, lived experiences, relationship stories, working lives, and remarkable people from across Africa.') }}@endsection
@section('nx_ld')
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@graph'=>[['@type'=>'Organization','name'=>'Nahau Africa','url'=>url('/'),'logo'=>media_url(settings()->logo)],['@type'=>'WebSite','name'=>'Nahau Africa','url'=>url('/'),'potentialAction'=>['@type'=>'SearchAction','target'=>nroute('search').'?q={search_term_string}','query-input'=>'required name=search_term_string']]]], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('nx')
<div class="nx-xs-band">
@if($slides->isNotEmpty())
<section class="nx-xs-band-in" id="nahau-carousel" data-nx-herocar data-interval="6500" role="region" aria-roledescription="carousel" aria-label="{{ __('Featured') }}">
    <div class="nx-xs-stage">
        @foreach($slides as $sl)
        @php $pal = ['dark' => '--pc:#232427;--fg:#fff;--fg2:rgba(255,255,255,.88);--bb:#fff;--bf:#232427;--sh:rgba(0,0,0,.35)', 'cream' => '--pc:#F7F3EB;--fg:#232427;--fg2:#4a4a4a;--bb:#232427;--bf:#fff;--sh:transparent', 'gray' => '--pc:#EDEDED;--fg:#232427;--fg2:#4a4a4a;--bb:#232427;--bf:#fff;--sh:transparent']; @endphp
        <article class="nx-xs{{ $loop->first ? ' is-active' : '' }}" data-kind="{{ $sl['kind'] }}" style="{{ $pal[$sl['color']] ?? $pal['dark'] }}" role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} / {{ $slides->count() }}" @if(! $loop->first) aria-hidden="true" @endif>
            <div class="nx-xs-panel"></div>
            <div class="nx-xs-photo">@if($sl['img'])<img loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async" src="{{ $sl['img'] }}" alt="{{ $sl['title'] }}">@endif</div>
            <div class="nx-xs-copy">
                <span class="nx-xs-kicker">{{ $sl['kicker'] }}</span>
                <h2>{{ $sl['title'] }}</h2>
                <p class="nx-xs-sum">{{ $sl['sum'] }}</p>
                <a class="nx-xs-btn" href="{{ $sl['url'] }}" @if(! $loop->first) tabindex="-1" @endif><span>{{ $sl['cta'] }}</span><i aria-hidden="true"></i></a>
            </div>
        </article>
        @endforeach
        <button type="button" class="nx-xs-arrow nx-xs-prev" aria-label="{{ __('Previous') }}"><i aria-hidden="true"></i></button>
        <button type="button" class="nx-xs-arrow nx-xs-next" aria-label="{{ __('Next') }}"><i aria-hidden="true"></i></button>
    </div>
</section>
@endif
</div>

<div class="nx-hero nx-hero--below">
    <div class="nx-wrap">
        <h1 class="nx-h1">{{ __('African stories. Told in our voices.') }}</h1>
        <p class="nx-lead">{{ __('Discover fiction, lived experiences, relationship stories, working lives, and remarkable people from across Africa.') }}</p>
        <div class="nx-actions">
            <a class="nx-btn" href="{{ nroute('fiction') }}">{{ __('Explore Stories') }}</a>
            <a class="nx-btn nx-btn--ghost" href="{{ nroute('write') }}">{{ __('Write for Us') }}</a>
        </div>
    </div>
</div>

@if($featured)
@php
    $fi = ($featured->series_cover ? media_url($featured->series_cover) : null) ?: nimage($featured);
    $featuredDek = \Illuminate\Support\Str::limit(
        trim(strip_tags((string) ($featured->series_description ?: ($featured->dek ?: ($featured->summary ?: $featured->description))))),
        220
    );
@endphp
<div class="nx-sec nx-sec--sm" style="padding-top:8px">
    <div class="nx-wrap">
        <article class="nx-featured nx-featured--new nx-s-{{ $featured->section }}">
            <div class="nx-featured-media-wrap" style="position:relative;display:block;overflow:visible">
                <div class="nx-media" style="position:relative;border-radius:14px;overflow:hidden">
                    @if($fi)
                        <img fetchpriority="high" decoding="async" src="{{ $fi }}" alt="{{ $featured->image_alt ?: Stories::title($featured) }}" width="900" height="620">
                    @else
                        <span>{{ nsection($featured->section,'name') }}</span>
                    @endif
                </div>
                <img class="nx-new-ribbon"
                     src="{{ asset('frontend/img/nahau/new-ribbon.png') }}?v=2"
                     alt="{{ __('New') }}"
                     width="112"
                     height="112"
                     loading="eager"
                     decoding="async"
                     aria-hidden="true"
                     style="position:absolute;top:-5px;left:-5px;width:clamp(88px,11vw,116px);height:auto;max-width:none;z-index:6;pointer-events:none;user-select:none;display:block;filter:drop-shadow(0 5px 12px rgba(15,23,42,.26))">
            </div>
            <div class="nx-featured-copy">
                <p class="nx-eyebrow nx-featured-eyebrow">{{ __('New Release') }} · {{ nsection($featured->section,'name') }}</p>
                <h2 class="nx-featured-title"><a class="nx-stretch" href="{{ Stories::url($featured) }}">{{ Stories::title($featured) }}</a></h2>
                <p class="nx-featured-desc">{{ $featuredDek }}</p>
                <p class="nx-meta nx-featured-meta">
                    <span class="nx-featured-author">{{ Stories::authorName($featured) }}</span>
                    <span>·</span>
                    <span>{{ nsection($featured->section,'name') }}</span>
                    <span>·</span>
                    <span>{{ $featured->language === 'sw' ? 'Kiswahili' : 'English' }}</span>
                </p>
            </div>
        </article>
    </div>
</div>
<style>
.nx-featured-media-wrap { position: relative !important; display: block; overflow: visible !important; }
.nx-featured-media-wrap .nx-new-ribbon {
    position: absolute !important;
    top: -5px !important;
    left: -5px !important;
    width: clamp(88px, 11vw, 116px) !important;
    height: auto !important;
    max-width: none !important;
    z-index: 6 !important;
    pointer-events: none !important;
    user-select: none;
    display: block !important;
    filter: drop-shadow(0 5px 12px rgba(15, 23, 42, .26));
}
.nx-featured-title {
    font-family: 'Playfair Display', 'Source Serif 4', Georgia, serif !important;
    font-weight: 700 !important;
    letter-spacing: -.015em;
}
.nx-featured-desc {
    font-family: 'Source Serif 4', 'Cormorant Garamond', Georgia, serif !important;
    font-size: clamp(18px, 1.8vw, 20.5px) !important;
    line-height: 1.74 !important;
    color: #374151 !important;
    font-weight: 400 !important;
    margin: 0 0 18px !important;
}
</style>
@endif

<div class="nx-sec nx-sections-sec">
    <div class="nx-wrap">
        <h2 class="nx-h2">{{ __('Explore our sections') }}</h2>
        <div class="nx-paper-grid">
            @foreach(nsections() as $k => $c)
            <div class="nx-paper-card nx-paper-card--{{ $k }}">
                <div class="nx-paper-stack">
                    {{-- Truly layered 3D paper stack (bottom sheet + mid sheet + front sheet) --}}
                    <div class="nx-paper-sheet nx-paper-sheet--bottom" aria-hidden="true"></div>
                    <div class="nx-paper-sheet nx-paper-sheet--mid" aria-hidden="true"></div>

                    {{-- Main front paper sheet (the clickable link) --}}
                    <a class="nx-paper-front" href="{{ nroute($k) }}" aria-label="{{ nsection($k,'name') }} - {{ nsection($k,'tagline') }}">
                        {{-- Delicate inner gold frame line --}}
                        <div class="nx-paper-gold-frame" aria-hidden="true"></div>

                        {{-- Faded traditional African geometric watermark pattern in corner --}}
                        <div class="nx-paper-watermark" aria-hidden="true">
                            <svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g stroke="#C5A059" stroke-width="1.3" fill="none" opacity="0.32">
                                    <!-- Concentric arches emanating from bottom-right corner -->
                                    <path d="M 120 15 C 62 15, 15 62, 15 120"/>
                                    <path d="M 120 32 C 71 32, 32 71, 32 120"/>
                                    <path d="M 120 48 C 80 48, 48 80, 48 120"/>
                                    <path d="M 120 65 C 90 65, 65 90, 65 120"/>
                                    <path d="M 120 82 C 99 82, 82 99, 82 120"/>
                                    <path d="M 120 98 C 108 98, 98 108, 98 120"/>
                                    <!-- Traditional chevron zigzag pattern along an arc -->
                                    <path d="M 120 40 L 112 48 L 104 38 L 96 48 L 88 38 L 80 48 L 72 38 L 64 48 L 56 38 L 48 48 L 40 120"/>
                                    <path d="M 120 58 L 114 65 L 106 56 L 98 65 L 90 56 L 82 65 L 74 56 L 66 65 L 58 120"/>
                                    <!-- Radiating geometric sunburst rays -->
                                    <path d="M 120 120 L 30 30"/>
                                    <path d="M 120 120 L 60 20"/>
                                    <path d="M 120 120 L 20 60"/>
                                    <circle cx="120" cy="120" r="14" stroke-width="1"/>
                                    <circle cx="120" cy="120" r="28" stroke-dasharray="2 3"/>
                                </g>
                            </svg>
                        </div>

                        {{-- Card Header: Title on left, matching section icon on right --}}
                        <div class="nx-paper-header">
                            <h3 class="nx-paper-title">{{ nsection($k,'name') }}</h3>
                            <div class="nx-paper-icon" aria-hidden="true">
                                @if($k === 'fiction')
                                    <!-- Open Book Icon -->
                                    <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M 16 8 C 12 5.5, 6 5.5, 3.5 6.5 C 3 6.7, 3 7.2, 3 7.7 L 3 23.5 C 3 24, 3.5 24.3, 4 24.1 C 6.5 23.2, 12 23.2, 16 25.5 C 20 23.2, 25.5 23.2, 28 24.1 C 28.5 24.3, 29 24, 29 23.5 L 29 7.7 C 29 7.2, 29 6.7, 28.5 6.5 C 26 5.5, 20 5.5, 16 8 Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M 16 8.5 L 16 25.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                        <path d="M 7 11.5 C 9.5 11, 12.5 11.5, 13.5 12" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
                                        <path d="M 7 15.5 C 9.5 15, 12.5 15.5, 13.5 16" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
                                        <path d="M 25 11.5 C 22.5 11, 19.5 11.5, 18.5 12" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
                                        <path d="M 25 15.5 C 22.5 15, 19.5 15.5, 18.5 16" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
                                    </svg>
                                @elseif($k === 'relationships')
                                    <!-- Linked Hearts Icon -->
                                    <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M 12.5 19.5 C 8.5 16, 3 12.5, 3 7.8 C 3 4.6, 5.5 2.5, 8.5 2.5 C 10.5 2.5, 12 3.5, 12.8 4.7 C 13.6 3.5, 15.1 2.5, 17.1 2.5 C 19 2.5, 20.5 3.5, 21.3 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M 19.5 27.5 C 15.5 24, 11 20.5, 11 15.8 C 11 14.5, 11.5 13.3, 12.3 12.3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M 15 10.5 C 16.5 10.5, 18 11.5, 18.8 12.7 C 19.6 11.5, 21.1 10.5, 23.1 10.5 C 26.1 10.5, 28.5 12.6, 28.5 15.8 C 28.5 20.5, 23.5 24, 19.5 27.5 Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                @elseif($k === 'jobs-careers')
                                    <!-- Briefcase Icon -->
                                    <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect x="4" y="9" width="24" height="17" rx="3.5" fill="none" stroke="currentColor" stroke-width="1.8"/>
                                        <path d="M 11 9 V 6 C 11 4.9, 11.9 4, 13 4 H 19 C 20.1 4, 21 4.9, 21 6 V 9" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                        <path d="M 4 15 H 28" fill="none" stroke="currentColor" stroke-width="1.5"/>
                                        <path d="M 14 13.5 H 18 V 17 H 14 Z" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/>
                                    </svg>
                                @elseif($k === 'african-heroes')
                                    <!-- Shield with Star Emblem Badge Icon -->
                                    <svg viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M 16 3.5 L 26.5 7 V 15 C 26.5 21.5, 21.8 26.8, 16 28.5 C 10.2 26.8, 5.5 21.5, 5.5 15 V 7 L 16 3.5 Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                                        <path d="M 16 10 L 17.5 13.5 L 21.2 13.8 L 18.4 16.2 L 19.3 19.8 L 16 17.8 L 12.7 19.8 L 13.6 16.2 L 10.8 13.8 L 14.5 13.5 Z" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/>
                                    </svg>
                                @endif
                            </div>
                        </div>

                        {{-- Subtitle / Tagline --}}
                        <p class="nx-paper-tagline">{{ nsection($k,'tagline') }}</p>

                        {{-- Description / Intro --}}
                        <p class="nx-paper-intro">{{ nsection($k,'intro') }}</p>
                    </a>

                    {{-- Realistic 3D metallic dark-red paperclip (OUTSIDE the <a> link!) --}}
                    <div class="nx-paper-clip" aria-hidden="true" onclick="event.stopPropagation(); event.preventDefault();">
                        <img class="nx-paper-clip-img" src="{{ asset('frontend/img/metallic-3d-clip.png') }}" alt="" width="30" height="72" loading="eager" draggable="false">
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

<div class="nx-sec nx-latest-sec">
    <div class="nx-wrap">
        <div class="nx-latest-head">
            <h2 class="nx-h2">{{ __('Latest stories') }}</h2>
        </div>
        @if($latest->isEmpty())
            <p class="nx-empty">{{ __('No stories match yet. Try another format or search term.') }}</p>
        @else
            <div class="nx-bento-grid" id="nxLatestGrid" data-nx-bento>
                @include('nahau.partials.latest_cards', ['stories' => $latest])
            </div>

            @if(!empty($hasMoreLatest))
                <div class="nx-more-wrap" id="nxMoreWrap">
                    <button type="button"
                            class="nx-more-btn"
                            id="nxLoadMoreBtn"
                            data-url="{{ route('api.latest.stories') }}"
                            data-offset="{{ $latest->count() }}"
                            data-limit="{{ $latestPageSize ?? 20 }}"
                            data-loading-text="{{ __('Loading…') }}"
                            data-no-spin>
                        <span class="nx-more-spin" aria-hidden="true"></span>
                        <span class="nx-more-label">{{ __('More') }}</span>
                    </button>
                </div>
            @endif
        @endif
    </div>
</div>

@if($series)
@php
    $pub = $chapters->count();
    $last = $chapters->last();
    $first = $chapters->first();
    $recent = fn($c) => \Illuminate\Support\Carbon::parse($c->date)->gt(now()->subDays(14));
@endphp
<div class="nx-sec nx-grey">
    <div class="nx-wrap nx-split">
        <div>
            <p class="nx-eyebrow">{{ __('Follow a series') }}</p>
            <h2 class="nx-h2" style="margin:10px 0 14px">{{ $series->titleFor() }}@if($series->title_sw && $series->title) <span class="nx-meta" style="display:block;font-family:Jost,sans-serif;font-weight:400;font-size:16px;margin-top:6px" lang="{{ nlocale()==='en'?'sw':'en' }}">{{ nlocale()==='en' ? $series->title_sw : $series->title }}</span>@endif</h2>
            <p class="nx-lead" style="margin-bottom:14px">{{ $series->description }}</p>
            @if($series->rhythm)<p class="nx-meta" style="margin-bottom:22px">{{ $series->rhythm }}</p>@endif
            <div style="display:flex;gap:12px;flex-wrap:wrap">
                @if($first)<a class="nx-btn" href="{{ nroute('chapter',['slug'=>$series->slug,'n'=>$first->chapter_no]) }}">{{ __('Start at Chapter 1') }}</a>@endif
                @if($last && $pub>1)<a class="nx-btn nx-btn--ghost" href="{{ nroute('chapter',['slug'=>$series->slug,'n'=>$last->chapter_no]) }}">{{ __('Latest') }}: {{ __('Chapter') }} {{ $last->chapter_no }}</a>@endif
            </div>
        </div>
        <ul class="nx-chapters">
            @foreach($chapters as $c)
            <li><a href="{{ nroute('chapter',['slug'=>$series->slug,'n'=>$c->chapter_no]) }}"><strong>{{ __('Chapter') }} {{ $c->chapter_no }}</strong> · {{ $c->title }}</a>
                @if($recent($c))<span class="nx-status nx-status--new">{{ __('New') }}</span>@else<span class="nx-status">{{ __('Published') }}</span>@endif</li>
            @endforeach
            @if($series->next_chapter_date && $series->next_chapter_date->isFuture())
            <li><span><strong>{{ __('Chapter') }} {{ ($last->chapter_no ?? 0) + 1 }}</strong></span><span class="nx-status nx-status--soon">{{ __('Coming soon') }} · {{ ndate($series->next_chapter_date) }}</span></li>
            @endif
        </ul>
    </div>
</div>
@endif

@if($voices->isNotEmpty())
<div class="nx-sec">
    <div class="nx-wrap">
        <div class="nx-car-head"><h2 class="nx-h2" style="margin:0">{{ __('Meet the voices') }}</h2></div>
        @php $mqReps = max(1, (int) ceil(8 / max(1, $voices->count()))); @endphp
        <div class="nx-marquee" style="--mq-dur:{{ max(24, $voices->count() * $mqReps * 5) }}s" role="region" aria-label="{{ __('Meet the voices') }}">
            <div class="nx-mq-track">
                @foreach([0, 1] as $mqCopy)
                <div class="nx-mq-group"@if($mqCopy) aria-hidden="true"@endif>
                    @for($r = 0; $r < $mqReps; $r++)
                    @foreach($voices as $a)
                    <div class="nx-mq-item"><div class="nx-person">
                <div class="nx-avatar">@if($a->photo && ($av = nimage($a->photo)))<img loading="lazy" decoding="async" src="{{ $av }}" alt="{{ $a->name }}" width="64" height="64" loading="lazy">@else<svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true" fill="currentColor"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5z"/></svg>@endif</div>
                <div><a class="nx-stretch"@if($mqCopy) tabindex="-1"@endif href="{{ nroute('author',['slug'=>$a->slug]) }}" style="font-weight:600;font-size:18px">{{ $a->name }}</a>
                    <div class="nx-meta">{{ trim($a->role.($a->city ? ' · '.$a->city : ''),' ·') }}</div>
                    <div class="nx-link" style="font-size:15px">{{ $a->story_count }} {{ trans_choice('{1} story|[2,*] stories', $a->story_count) }} →</div></div>
            </div></div>
                    @endforeach
                    @endfor
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endif

@include('nahau.partials.newsletter', ['uid' => 'home'])

@endsection

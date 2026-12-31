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
.nx-featured--new {
    align-items: start !important;
    gap: 44px !important;
}
.nx-featured--new .nx-featured-media-wrap {
    position: relative !important;
    display: block;
    overflow: visible !important;
}
.nx-featured--new .nx-media {
    aspect-ratio: 6 / 5 !important;
    min-height: 410px !important;
    max-height: 540px !important;
    border-radius: 14px !important;
    overflow: hidden !important;
    padding: 0 !important;
    background: #F3F4F6 !important;
}
.nx-featured--new .nx-media img {
    width: 100% !important;
    height: 100% !important;
    max-height: none !important;
    object-fit: cover !important;
    object-position: center 18% !important;
    display: block !important;
}
.nx-featured--new .nx-featured-copy {
    align-self: start !important;
    padding-top: 2px !important;
}
.nx-featured--new .nx-featured-eyebrow {
    margin-top: 0 !important;
}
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
@media (max-width: 860px) {
    .nx-featured--new {
        gap: 24px !important;
    }
    .nx-featured--new .nx-media {
        min-height: 290px !important;
        aspect-ratio: 4 / 3.3 !important;
    }
    .nx-featured--new .nx-featured-copy {
        padding-top: 0 !important;
    }
}
</style>
@endif

@php
    $exploreData = $exploreSections ?? \App\Nahau\SiteContent::exploreSections();
    $visibleExploreCards = collect($exploreData['cards'] ?? [])->filter(fn ($c) => !empty($c['visible']));
    $exploreVisibleByAdmin = \App\Nahau\SiteContent::isSectionVisible('explore_sections');
@endphp
@if($exploreVisibleByAdmin && !empty($exploreData['visible']) && $visibleExploreCards->isNotEmpty())
<div class="nx-sec nx-sections-sec" id="explore-sections">
    <div class="nx-wrap">
        <h2 class="nx-h2">{{ $exploreData['heading'] ?? __('Explore our sections') }}</h2>
        <div class="nx-paper-grid">
            @foreach($visibleExploreCards as $k => $secCard)
            <div class="nx-paper-card nx-paper-card--{{ $k }}">
                <div class="nx-paper-stack">
                    {{-- Truly layered 3D paper stack (bottom sheet + mid sheet + front sheet) --}}
                    <div class="nx-paper-sheet nx-paper-sheet--bottom" aria-hidden="true"></div>
                    <div class="nx-paper-sheet nx-paper-sheet--mid" aria-hidden="true"></div>

                    {{-- Main front paper sheet (the clickable link) --}}
                    <a class="nx-paper-front" href="{{ nroute($k) }}" aria-label="{{ $secCard['title'] }} - {{ $secCard['tagline'] }}">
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
                            <h3 class="nx-paper-title">{{ $secCard['title'] }}</h3>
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
                        <p class="nx-paper-tagline">{{ $secCard['tagline'] }}</p>

                        {{-- Description / Intro --}}
                        <p class="nx-paper-intro">{{ $secCard['intro'] }}</p>
                    </a>

                    {{-- Realistic 3D metallic dark-red paperclip (OUTSIDE the <a> link!) --}}
                    <div class="nx-paper-clip" aria-hidden="true" onclick="event.stopPropagation(); event.preventDefault();">
                        <img class="nx-paper-clip-img" src="{{ asset('frontend/img/metallic-3d-clip.png') }}" alt="" width="30" height="72" loading="lazy" decoding="async" draggable="false">
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif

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

@php
    $nscSlides = array_slice($newChaptersSlides ?? ($newChaptersSpotlight ? [$newChaptersSpotlight] : []), 0, 3);
    $nscCount = count($nscSlides);
    $nscSignedIn = auth('maanuser')->check() || auth('web')->check();
    $nscVisibleByAdmin = \App\Nahau\SiteContent::isSectionVisible('new_chapters');
@endphp
@if($nscVisibleByAdmin && $nscCount > 0)
<div class="nx-sec nx-grey" id="new-story-chapters">
    <div class="nx-wrap">
        <div class="nx-nsc-carousel"
             id="nxNscCarousel"
             data-nsc-carousel
             data-autoplay-ms="4500"
             role="region"
             aria-roledescription="carousel"
             aria-label="{{ __('New story Chapters') }}">
            <div class="nx-nsc-viewport">
                <div class="nx-nsc-track" data-nsc-track>
                    @foreach($nscSlides as $sIdx => $slide)
                        <div class="nx-nsc-slide {{ $sIdx === 0 ? 'is-active' : '' }}"
                             data-nsc-slide="{{ $sIdx }}"
                             role="group"
                             aria-roledescription="slide"
                             aria-label="{{ ($sIdx + 1) . ' / ' . $nscCount }}"
                             @if($sIdx !== 0) aria-hidden="true" @endif>
                            <div class="nx-nsc-wrap">
                                <div class="nx-nsc-left">
                                    <p class="nx-nsc-eyebrow">{{ __('New story Chapters') }}</p>
                                    <h2 class="nx-nsc-title">
                                        <a href="{{ $slide['story_url'] }}" @if($sIdx !== 0) tabindex="-1" @endif>{{ $slide['title'] }}</a>
                                    </h2>
                                    @if(!empty($slide['description']))
                                        <p class="nx-nsc-desc">{{ $slide['description'] }}</p>
                                    @endif
                                    <div class="nx-nsc-meta">
                                        <span>{{ $slide['author'] }}</span>
                                        <span>·</span>
                                        <span>{{ $slide['section'] }}</span>
                                    </div>
                                </div>

                                <div class="nx-nsc-right" role="list" aria-label="{{ $slide['title'] }}">
                                    @foreach($slide['chapters'] as $chIdx => $c)
                                        @php
                                            $chSlug = $c->slug ?: (\Illuminate\Support\Str::slug($c->title) . '-' . $c->id);
                                            $chNo = (int) ($c->chapter_no ?: ($chIdx + 1));
                                        @endphp
                                        <a href="{{ nroute('read', ['slug' => $chSlug]) }}"
                                           class="nx-nsc-card"
                                           data-no-spin
                                           data-nsc-card
                                           data-nsc-auth="{{ $nscSignedIn ? '1' : '0' }}"
                                           @if($sIdx !== 0) tabindex="-1" @endif
                                           role="listitem">
                                            <span class="nx-nsc-num">{{ __('Ch') }} {{ $chNo }}</span>
                                            <span class="nx-nsc-ch-info">
                                                <span class="nx-nsc-ch-title">{{ $c->title }}</span>
                                                <span class="nx-nsc-ch-sub">{{ __('Read Chapter') }} {{ $chNo }}</span>
                                            </span>
                                            <span class="nx-nsc-badge-new">
                                                <span class="nx-nsc-dot" aria-hidden="true"></span>
                                                <span>{{ __('NEW') }}</span>
                                            </span>
                                            <span class="nx-nsc-arrow" aria-hidden="true">→</span>
                                            <span class="nx-nsc-spin-overlay" aria-hidden="true"><span class="nx-nsc-spin"></span></span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @if($nscCount > 1)
                <div class="nx-nsc-dots" role="tablist" aria-label="{{ __('New story Chapters slides') }}">
                    @foreach($nscSlides as $dIdx => $dSlide)
                        <button type="button"
                                class="nx-nsc-dot-btn {{ $dIdx === 0 ? 'is-active' : '' }}"
                                data-nsc-dot="{{ $dIdx }}"
                                role="tab"
                                aria-selected="{{ $dIdx === 0 ? 'true' : 'false' }}"
                                aria-label="{{ __('Show slide') }} {{ $dIdx + 1 }}: {{ $dSlide['title'] }}"></button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
<style>
.nx-nsc-carousel {
    position: relative;
}
.nx-nsc-viewport {
    overflow: hidden;
    width: 100%;
    transition: height .35s ease;
}
.nx-nsc-track {
    display: flex;
    align-items: flex-start;
    width: 100%;
    transition: transform .62s cubic-bezier(.22, .8, .24, 1);
    will-change: transform;
}
.nx-nsc-slide {
    flex: 0 0 100%;
    width: 100%;
    min-width: 100%;
    box-sizing: border-box;
    opacity: .42;
    transition: opacity .52s ease;
}
.nx-nsc-slide.is-active {
    opacity: 1;
}
.nx-nsc-dots {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-top: 14px;
}
.nx-nsc-dot-btn {
    width: 9px;
    height: 9px;
    padding: 0;
    border: 0;
    border-radius: 999px;
    background: rgba(15, 23, 42, .22);
    cursor: pointer;
    transition: width .28s cubic-bezier(.22, .8, .24, 1), background-color .22s ease, transform .18s ease;
}
.nx-nsc-dot-btn:hover {
    background: rgba(230, 0, 0, .55);
}
.nx-nsc-dot-btn.is-active {
    width: 26px;
    background: #E60000;
}
.nx-nsc-dot-btn:focus-visible {
    outline: 2px solid #E60000;
    outline-offset: 3px;
}
@media (prefers-reduced-motion: reduce) {
    .nx-nsc-track, .nx-nsc-slide, .nx-nsc-dot-btn {
        transition: none !important;
    }
}
.nx-nsc-wrap {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.05fr);
    gap: 44px;
    align-items: start;
}
.nx-nsc-eyebrow {
    margin: 0 0 10px !important;
    color: #E60000 !important;
    font-family: 'DM Sans', 'Jost', sans-serif !important;
    font-size: 13px !important;
    font-weight: 800 !important;
    letter-spacing: .12em !important;
    text-transform: uppercase !important;
}
.nx-nsc-title {
    margin: 0 0 14px !important;
    font-family: 'Playfair Display', 'Source Serif 4', Georgia, serif !important;
    font-size: clamp(28px, 3.4vw, 40px) !important;
    font-weight: 700 !important;
    line-height: 1.15 !important;
    color: #0F172A !important;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.nx-nsc-title a {
    color: inherit !important;
    text-decoration: none !important;
    transition: color .2s ease;
}
.nx-nsc-title a:hover {
    color: #E60000 !important;
}
.nx-nsc-desc {
    margin: 0 0 16px !important;
    font-family: 'Source Serif 4', 'Cormorant Garamond', Georgia, serif !important;
    font-size: clamp(17px, 1.65vw, 19px) !important;
    line-height: 1.68 !important;
    color: #374151 !important;
    display: -webkit-box;
    -webkit-line-clamp: 4;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.nx-nsc-meta {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font: 600 13.5px/1.4 'DM Sans', 'Jost', sans-serif;
    color: #6B7280;
}
.nx-nsc-right {
    display: flex;
    flex-direction: column;
    gap: 14px;
    align-self: start;
    padding-top: 26px;
}
.nx-nsc-card {
    position: relative !important;
    overflow: hidden;
    display: flex !important;
    align-items: center;
    gap: 14px;
    padding: 16px 18px;
    border-radius: 16px;
    background: #ffffff;
    border: 1px solid rgba(15, 23, 42, .08);
    box-shadow: 0 4px 16px rgba(15, 23, 42, .05);
    text-decoration: none !important;
    color: #111827 !important;
    transition: transform .22s cubic-bezier(.16, 1, .3, 1), box-shadow .22s ease, border-color .22s ease;
}
.nx-nsc-spin-overlay {
    display: none;
    position: absolute;
    inset: 0;
    background: rgba(255, 255, 255, .62);
    align-items: center;
    justify-content: center;
    z-index: 6;
    pointer-events: none;
}
.nx-nsc-spin {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    border: 3px solid rgba(0, 0, 0, .18);
    border-top-color: #111827;
    animation: nxNscSpin .7s linear infinite;
}
@keyframes nxNscSpin { to { transform: rotate(360deg); } }
.nx-nsc-card.is-nsc-loading {
    pointer-events: none;
}
.nx-nsc-card.is-nsc-loading > *:not(.nx-nsc-spin-overlay) {
    opacity: .38 !important;
}
.nx-nsc-card.is-nsc-loading .nx-nsc-spin-overlay {
    display: flex !important;
}
.nx-nsc-card:hover {
    transform: translateY(-2px);
    border-color: rgba(230, 0, 0, .35);
    box-shadow: 0 12px 28px rgba(230, 0, 0, .10), 0 4px 12px rgba(15, 23, 42, .06);
}
.nx-nsc-num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 54px;
    height: 42px;
    padding: 0 10px;
    border-radius: 12px;
    background: #FEF2F2;
    color: #E60000;
    font: 800 13px/1 'DM Sans', 'Jost', sans-serif;
    letter-spacing: .02em;
    flex-shrink: 0;
}
.nx-nsc-ch-info {
    min-width: 0;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.nx-nsc-ch-title {
    font: 700 16px/1.3 'DM Sans', 'Jost', sans-serif;
    color: #0F172A;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.nx-nsc-ch-sub {
    font: 500 12.5px/1.3 'DM Sans', 'Jost', sans-serif;
    color: #6B7280;
}
.nx-nsc-badge-new {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 11px;
    border-radius: 9999px;
    background: linear-gradient(135deg, #FF1A1A 0%, #CC0000 100%);
    color: #ffffff !important;
    font: 800 10.5px/1 'DM Sans', 'Jost', sans-serif;
    letter-spacing: .1em;
    text-transform: uppercase;
    box-shadow: 0 4px 12px rgba(230, 0, 0, .28);
    flex-shrink: 0;
}
.nx-nsc-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #ffffff;
    box-shadow: 0 0 0 2px rgba(255, 255, 255, .35);
}
.nx-nsc-arrow {
    font-size: 16px;
    font-weight: 700;
    color: #9CA3AF;
    transition: transform .2s ease, color .2s ease;
    flex-shrink: 0;
}
.nx-nsc-card:hover .nx-nsc-arrow {
    transform: translateX(4px);
    color: #E60000;
}
@media (max-width: 860px) {
    .nx-nsc-wrap {
        grid-template-columns: minmax(0, 1fr);
        gap: 26px;
    }
    .nx-nsc-right {
        padding-top: 0;
    }
}
@media (max-width: 520px) {
    .nx-nsc-card {
        padding: 13px 14px;
        gap: 10px;
    }
    .nx-nsc-num {
        min-width: 46px;
        height: 36px;
        font-size: 12px;
    }
    .nx-nsc-ch-title {
        font-size: 14.5px;
    }
    .nx-nsc-arrow {
        display: none;
    }
}
</style>
<script>
(function () {
    // 1. Card click handler (Guest -> Right-Side Get Started Drawer; Signed-in -> Black Spinner Overlay)
    document.querySelectorAll('[data-nsc-card]').forEach(function (card) {
        card.addEventListener('click', function (e) {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
            if (card.getAttribute('data-nsc-auth') === '0') {
                e.preventDefault();
                var dest = card.getAttribute('href') || window.location.href;
                if (typeof window.openNahauDrawer === 'function') {
                    window.openNahauDrawer('login', dest);
                } else {
                    var gs = document.querySelector('[data-nahau-open="drawer"]');
                    if (gs) gs.click();
                }
                return;
            }
            card.classList.add('is-nsc-loading');
        });
    });

    function clearNscLoading() {
        document.querySelectorAll('[data-nsc-card].is-nsc-loading').forEach(function (c) {
            c.classList.remove('is-nsc-loading');
        });
    }
    function onVisibilityChange() {
        if (document.visibilityState === 'visible') clearNscLoading();
    }
    window.addEventListener('pageshow', clearNscLoading);
    document.addEventListener('visibilitychange', onVisibilityChange);

    // 2. Autoplay Carousel with Pagination Dots (NO arrows, pauses ONLY when hovering description, continuous loop)
    var root = document.querySelector('[data-nsc-carousel]');
    if (!root) return;
    var viewport = root.querySelector('.nx-nsc-viewport');
    var track = root.querySelector('[data-nsc-track]');
    var slides = Array.prototype.slice.call(root.querySelectorAll('[data-nsc-slide]'));
    var dots = Array.prototype.slice.call(root.querySelectorAll('[data-nsc-dot]'));
    var descEls = Array.prototype.slice.call(root.querySelectorAll('.nx-nsc-desc'));
    var total = slides.length;
    if (!track || total <= 1) return;

    var delayMs = Math.max(2000, parseInt(root.getAttribute('data-autoplay-ms') || '4500', 10) || 4500);
    var current = 0;
    var timerId = null;
    var isDescHovered = false;

    function syncHeight() {
        if (!viewport || !slides.length) return;
        // Lock uniform viewport height to the tallest slide so content below NEVER jumps between slides
        var maxH = 0;
        slides.forEach(function (sl) {
            if (sl.offsetHeight > maxH) maxH = sl.offsetHeight;
        });
        if (maxH > 0) viewport.style.height = maxH + 'px';
    }

    function goTo(index) {
        current = ((index % total) + total) % total;
        track.style.transform = 'translateX(-' + (current * 100) + '%)';
        slides.forEach(function (sl, i) {
            var active = i === current;
            sl.classList.toggle('is-active', active);
            if (active) {
                sl.removeAttribute('aria-hidden');
            } else {
                sl.setAttribute('aria-hidden', 'true');
            }
            sl.querySelectorAll('a, button').forEach(function (el) {
                if (active) el.removeAttribute('tabindex');
                else el.setAttribute('tabindex', '-1');
            });
        });
        dots.forEach(function (dot, i) {
            var active = i === current;
            dot.classList.toggle('is-active', active);
            dot.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        syncHeight();
    }

    function stopAutoplay() {
        if (timerId !== null) {
            clearInterval(timerId);
            timerId = null;
        }
    }

    function startAutoplay() {
        stopAutoplay();
        if (isDescHovered) return;
        timerId = setInterval(function () {
            if (!isDescHovered) goTo(current + 1);
        }, delayMs);
    }

    var onDescEnter = function () {
        isDescHovered = true;
        stopAutoplay();
    };
    var onDescLeave = function () {
        isDescHovered = false;
        startAutoplay();
    };
    descEls.forEach(function (el) {
        el.addEventListener('mouseenter', onDescEnter);
        el.addEventListener('mouseleave', onDescLeave);
    });

    var dotHandlers = [];
    dots.forEach(function (dot, idx) {
        var fn = function () {
            goTo(idx);
            startAutoplay();
        };
        dot.addEventListener('click', fn);
        dotHandlers.push({ el: dot, fn: fn });
    });

    window.addEventListener('resize', syncHeight);

    function cleanup() {
        stopAutoplay();
        descEls.forEach(function (el) {
            el.removeEventListener('mouseenter', onDescEnter);
            el.removeEventListener('mouseleave', onDescLeave);
        });
        dotHandlers.forEach(function (h) { h.el.removeEventListener('click', h.fn); });
        window.removeEventListener('resize', syncHeight);
        window.removeEventListener('pageshow', clearNscLoading);
        document.removeEventListener('visibilitychange', onVisibilityChange);
        window.removeEventListener('pagehide', cleanup);
        window.removeEventListener('beforeunload', cleanup);
    }

    window.addEventListener('pagehide', cleanup);
    window.addEventListener('beforeunload', cleanup);

    goTo(0);
    startAutoplay();
})();
</script>
@endif

@if($voices->isNotEmpty())
<div class="nx-sec">
    <div class="nx-wrap">
        <div class="nx-car-head"><h2 class="nx-h2" style="margin:0">{{ __('Meet the voices') }}</h2></div>
        @if($voices->count() <= 4)
            {{-- 1 to 4 voices: static left-aligned row (no marquee / no duplication) --}}
            <div class="nx-voices-static" role="region" aria-label="{{ __('Meet the voices') }}">
                @foreach($voices as $a)
                    <div class="nx-person">
                        <div class="nx-avatar">@if($a->photo && ($av = nimage($a->photo)))<img loading="lazy" decoding="async" src="{{ $av }}" alt="{{ $a->name }}" width="64" height="64">@else<svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true" fill="currentColor"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5z"/></svg>@endif</div>
                        <div>
                            <a class="nx-stretch" href="{{ nroute('author',['slug'=>$a->slug]) }}" style="font-weight:600;font-size:18px">{{ $a->name }}</a>
                            <div class="nx-meta">{{ trim($a->role.($a->city ? ' · '.$a->city : ''),' ·') }}</div>
                            <div class="nx-link" style="font-size:15px">{{ $a->story_count }} {{ trans_choice('{0} stories|{1} story|[2,*] stories', $a->story_count) }} →</div>
                        </div>
                    </div>
                @endforeach
            </div>
            <style>
                .nx-voices-static {
                    display: grid;
                    grid-template-columns: repeat(auto-fill, minmax(230px, 270px));
                    justify-content: start;
                    gap: 24px 32px;
                    margin-top: 24px;
                }
                @media (max-width: 640px) {
                    .nx-voices-static {
                        grid-template-columns: 1fr;
                        gap: 18px;
                    }
                }
            </style>
        @else
            {{-- 5 or more voices: smooth continuous right-to-left marquee --}}
            @php $mqReps = max(1, (int) ceil(8 / max(1, $voices->count()))); @endphp
            <div class="nx-marquee" style="--mq-dur:{{ max(24, $voices->count() * $mqReps * 5) }}s" role="region" aria-label="{{ __('Meet the voices') }}">
                <div class="nx-mq-track">
                    @foreach([0, 1] as $mqCopy)
                    <div class="nx-mq-group"@if($mqCopy) aria-hidden="true"@endif>
                        @for($r = 0; $r < $mqReps; $r++)
                        @foreach($voices as $a)
                        <div class="nx-mq-item"><div class="nx-person">
                    <div class="nx-avatar">@if($a->photo && ($av = nimage($a->photo)))<img loading="lazy" decoding="async" src="{{ $av }}" alt="{{ $a->name }}" width="64" height="64">@else<svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true" fill="currentColor"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5z"/></svg>@endif</div>
                    <div><a class="nx-stretch"@if($mqCopy) tabindex="-1"@endif href="{{ nroute('author',['slug'=>$a->slug]) }}" style="font-weight:600;font-size:18px">{{ $a->name }}</a>
                        <div class="nx-meta">{{ trim($a->role.($a->city ? ' · '.$a->city : ''),' ·') }}</div>
                        <div class="nx-link" style="font-size:15px">{{ $a->story_count }} {{ trans_choice('{0} stories|{1} story|[2,*] stories', $a->story_count) }} →</div></div>
                </div></div>
                        @endforeach
                        @endfor
                    </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endif

@include('nahau.partials.newsletter', ['uid' => 'home'])

@endsection

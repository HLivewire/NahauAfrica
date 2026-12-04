@php use App\Nahau\Stories; @endphp
@php
    $sec = $s->section;
    $cardTitle = $s->series_title ?: $s->title;
    $cardDek = Stories::dek($s);
    $authorName = Stories::authorName($s);
    $authorPhoto = $s->author_photo ? media_url($s->author_photo) : null;
    $authorSlug = $s->author_slug ?: \Illuminate\Support\Str::slug($authorName);
    $bookCover = $s->series_cover ? media_url($s->series_cover) : nimage($s);
    $bookUrl = Stories::url($s);
    $partsCount = null;
    if (!empty($s->series_id)) {
        $partsCount = \App\Models\NahauStoryMeta::where('series_id', $s->series_id)->count();
    }
    $formatText = $s->series_genre ?: Stories::format($s);
    $label = strtoupper(nsection($sec,'name').($formatText ? ' · '.$formatText : ''));
@endphp

@if($sec === 'fiction' || $sec === 'relationships' || $sec === 'african-heroes')
    @php
        $chapterIds = $s->series_id ? \App\Models\NahauStoryMeta::where('series_id', $s->series_id)->pluck('news_id')->toArray() : [$s->id];
        $stats = \App\Nahau\Engage::bookStats($chapterIds);
        $ratingCount = (int) ($stats['count'] ?? 0);
        $avgStars = $ratingCount > 0 ? (int) round($stats['avg'] ?? 0) : 0;
        $viewersCount = $s->series_id ? (int) \App\Models\News::whereIn('id', $chapterIds)->sum('viewers') : (int) ($s->viewers ?? 0);

        // Fetch up to 3 users who liked/favorited or read this story
        $likers = \App\Models\Maanuser::whereIn('id', function($q) use ($chapterIds) {
            $q->select('maanuser_id')->from('nahau_favorites')->whereIn('news_id', $chapterIds)->whereNotNull('maanuser_id');
        })->take(3)->get();
        $totalFavs = \App\Models\NahauFavorite::whereIn('news_id', $chapterIds)->count();

        if ($likers->count() < 3) {
            $existingIds = $likers->pluck('id')->toArray();
            $readUsers = \App\Models\Maanuser::whereIn('id', function($q) use ($chapterIds, $existingIds) {
                $q->select('maanuser_id')->from('nahau_reads')->whereIn('news_id', $chapterIds)->whereNotIn('maanuser_id', $existingIds)->whereNotNull('maanuser_id');
            })->take(3 - $likers->count())->get();
            $likers = $likers->concat($readUsers);
        }

        if ($likers->count() < 3) {
            $existingIds = $likers->pluck('id')->toArray();
            $extraUsers = \App\Models\Maanuser::whereNotIn('id', $existingIds)->whereNotNull('email')->take(3 - $likers->count())->get();
            $likers = $likers->concat($extraUsers);
        }

        $heroPortrait = null;
        if ($sec === 'african-heroes') {
            $heroRow = \App\Models\NahauHero::where('news_id', $s->id)->first();
            $heroPortrait = ($heroRow && $heroRow->portrait) ? media_url($heroRow->portrait) : $bookCover;
            $heroFormat = $formatText ? __($formatText) : __('Biography');
            $heroBadgeText = nsection('african-heroes', 'name') . ' · ' . $heroFormat;
        }
    @endphp

    @if($sec === 'african-heroes')
        {{-- African Heroes Card: Full-width Portrait on Top + Fiction-style Body & Likers Strip --}}
        <article class="nx-fiction-card nx-hero-card" onclick="if(!event.target.closest('a[href]:not(.nx-fc-card-link), button, .nx-fc-author-row a')){ if(window.nhTriggerCardLoading){ window.nhTriggerCardLoading(this, '{{ $bookUrl }}'); } else { window.location.href='{{ $bookUrl }}'; } }" style="cursor:pointer;position:relative">
            <a href="{{ $bookUrl }}" class="nx-fc-card-link" aria-label="{{ $cardTitle }}" style="position:absolute;inset:0;z-index:1;pointer-events:none"></a>

            {{-- Full-width Portrait Image on Top --}}
            <a href="{{ $bookUrl }}" class="nx-hc-portrait" title="{{ $cardTitle }}" style="position:relative;z-index:2">
                @if($heroPortrait)
                    <img src="{{ $heroPortrait }}" alt="{{ $s->image_alt ?: $cardTitle }}" loading="lazy" decoding="async">
                @else
                    <div class="nx-fc-cover-fallback nx-hc-portrait-fallback">
                        <span>{{ nsection('african-heroes', 'name') }}</span>
                        <b>{{ $cardTitle }}</b>
                        <span style="font-size:11px;color:#9ca3af">{{ $authorName }}</span>
                    </div>
                @endif
            </a>

            {{-- Body matching Fiction Card typography & elements --}}
            <div class="nx-hc-body" style="position:relative;z-index:2">
                {{-- African Heroes · Format (Biography / Interview / Photo story / Community hero / Historical essay) --}}
                <div class="nx-hc-eyebrow">{{ $heroBadgeText }}</div>

                {{-- Hero Story Title + More Dots --}}
                <div class="nx-fc-header">
                    <a href="{{ $bookUrl }}" class="nx-fc-title" @if(($s->language ?? 'en') !== nlocale()) hreflang="{{ $s->language }}" @endif>
                        {{ $cardTitle }}
                    </a>
                    <a href="{{ $bookUrl }}" class="nx-fc-dots" title="{{ __('More options') }}" aria-label="{{ __('More options') }}">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
                    </a>
                </div>

                {{-- Author Byline with Avatar Image --}}
                <div class="nx-fc-author-row" style="position:relative;z-index:3">
                    @if($authorPhoto)
                        <img src="{{ $authorPhoto }}" alt="{{ $authorName }}" class="nx-fc-author-avatar">
                    @else
                        <span class="nx-fc-author-avatar" style="display:flex;align-items:center;justify-content:center;background:#111827;color:#fff;font-size:10px;font-weight:700">
                            {{ strtoupper(substr($authorName, 0, 1)) }}
                        </span>
                    @endif
                    <a href="{{ nroute('author', ['slug' => $authorSlug]) }}" class="nx-fc-author-text">
                        {{ __('by') }} <strong>{{ $authorName }}</strong>
                    </a>
                </div>

                {{-- Stars & Real Viewers Count --}}
                <div class="nx-fc-rating-row">
                    <span class="nx-fc-stars" aria-label="{{ $ratingCount > 0 ? $avgStars.' stars' : 'No ratings yet' }}">
                        @for($i = 1; $i <= 5; $i++)
                            @if($ratingCount > 0 && $i <= $avgStars)
                                <span style="color:#F59E0B">★</span>
                            @else
                                <span style="color:#D1D5DB">☆</span>
                            @endif
                        @endfor
                    </span>
                    <span class="nx-fc-voters">
                        {{ number_format($viewersCount) }} {{ $viewersCount === 1 ? __('viewer') : __('viewers') }}
                    </span>
                </div>

                {{-- Short Description --}}
                <a href="{{ $bookUrl }}" style="text-decoration:none;color:inherit;display:block">
                    <p class="nx-fc-description">
                        {{ $cardDek }}
                    </p>
                </a>

                {{-- Bottom Readers / Likers Attraction Strip --}}
                <div class="nx-fc-footer" onclick="if(window.nhTriggerCardLoading){ window.nhTriggerCardLoading(this.closest('.nx-fiction-card'), '{{ $bookUrl }}'); } else { window.location.href='{{ $bookUrl }}'; }" style="cursor:pointer;position:relative;z-index:2">
                    <div class="nx-fc-likers">
                        @if($likers->isNotEmpty())
                            @foreach($likers as $liker)
                                @if($liker->photo)
                                    <img src="{{ media_url($liker->photo) }}" alt="{{ $liker->first_name }}" class="nx-fc-liker-img">
                                @else
                                    <span class="nx-fc-liker-img">
                                        {{ strtoupper(substr($liker->first_name ?: $liker->email, 0, 1)) }}
                                    </span>
                                @endif
                            @endforeach
                        @else
                            <span class="nx-fc-liker-img" style="background:#E60000;color:#fff">❤</span>
                        @endif
                    </div>

                    <div class="nx-fc-footer-text">
                        @if($likers->isNotEmpty())
                            @php
                                $firstLikerName = $likers->first()->first_name ?: $likers->first()->email;
                                $otherCount = max(2, $totalFavs > 1 ? $totalFavs - 1 : 2);
                            @endphp
                            {{ $firstLikerName }} {{ __('and') }} {{ $otherCount }} {{ trans_choice('{1} other friend|[2,*] other friends', $otherCount) }} {{ __('like this') }}
                        @elseif($viewersCount > 0)
                            {{ __('Read and loved by') }} {{ number_format($viewersCount) }} {{ trans_choice('{1} reader|[2,*] readers', $viewersCount) }}
                        @else
                            {{ __('Be the first reader to read and like this story') }}
                        @endif
                    </div>
                </div>
            </div>
        </article>
    @else
        {{-- Fiction & Relationships Card --}}
        <article class="nx-fiction-card" onclick="if(!event.target.closest('a[href]:not(.nx-fc-card-link), button, .nx-fc-author-row a')){ if(window.nhTriggerCardLoading){ window.nhTriggerCardLoading(this, '{{ $bookUrl }}'); } else { window.location.href='{{ $bookUrl }}'; } }" style="cursor:pointer;position:relative">
            <a href="{{ $bookUrl }}" class="nx-fc-card-link" aria-label="{{ $cardTitle }}" style="position:absolute;inset:0;z-index:1;pointer-events:none"></a>
            <div class="nx-fc-main" style="position:relative;z-index:2">
                {{-- Elevated Book Cover --}}
                <div class="nx-fc-cover-wrap">
                    <a href="{{ $bookUrl }}" class="nx-fc-cover" title="{{ $cardTitle }}">
                        @if($bookCover)
                            <img src="{{ $bookCover }}" alt="{{ $cardTitle }}" loading="lazy">
                        @else
                            <div class="nx-fc-cover-fallback">
                                <span>Nahau Africa</span>
                                <b>{{ $cardTitle }}</b>
                                <span style="font-size:9px;color:#9ca3af">{{ $authorName }}</span>
                            </div>
                        @endif
                    </a>
                </div>

                {{-- Book Information --}}
                <div class="nx-fc-content">
                    <div class="nx-fc-cat-badge nx-fc-cat-badge--{{ $sec }}">
                        {{ nsection($sec, 'name') }}@if($formatText) · {{ __($formatText) }}@endif
                    </div>
                    <div class="nx-fc-header">
                        <a href="{{ $bookUrl }}" class="nx-fc-title" @if(($s->language ?? 'en') !== nlocale()) hreflang="{{ $s->language }}" @endif>
                            {{ $cardTitle }}
                        </a>
                        <a href="{{ $bookUrl }}" class="nx-fc-dots" title="{{ __('More options') }}" aria-label="{{ __('More options') }}">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
                        </a>
                    </div>

                    {{-- Author Byline with Image --}}
                    <div class="nx-fc-author-row" style="position:relative;z-index:3">
                        @if($authorPhoto)
                            <img src="{{ $authorPhoto }}" alt="{{ $authorName }}" class="nx-fc-author-avatar">
                        @else
                            <span class="nx-fc-author-avatar" style="display:flex;align-items:center;justify-content:center;background:#111827;color:#fff;font-size:10px;font-weight:700">
                                {{ strtoupper(substr($authorName, 0, 1)) }}
                            </span>
                        @endif
                        <a href="{{ nroute('author', ['slug' => $authorSlug]) }}" class="nx-fc-author-text">
                            {{ __('by') }} <strong>{{ $authorName }}</strong>
                        </a>
                    </div>

                    {{-- Rating & Real Viewers Data (Real stars only, gray if unrated) --}}
                    <div class="nx-fc-rating-row">
                        <span class="nx-fc-stars" aria-label="{{ $ratingCount > 0 ? $avgStars.' stars' : 'No ratings yet' }}">
                            @for($i = 1; $i <= 5; $i++)
                                @if($ratingCount > 0 && $i <= $avgStars)
                                    <span style="color:#F59E0B">★</span>
                                @else
                                    <span style="color:#D1D5DB">☆</span>
                                @endif
                            @endfor
                        </span>
                        <span class="nx-fc-voters">
                            {{ number_format($viewersCount) }} {{ $viewersCount === 1 ? __('viewer') : __('viewers') }}
                        </span>
                    </div>

                    {{-- Book Description (Clickable direct to story) --}}
                    <a href="{{ $bookUrl }}" style="text-decoration:none;color:inherit;display:block">
                        <p class="nx-fc-description">
                            {{ $cardDek }}
                        </p>
                    </a>
                </div>
            </div>

            {{-- Bottom Readers / Likers Attraction Strip --}}
            <div class="nx-fc-footer" onclick="if(window.nhTriggerCardLoading){ window.nhTriggerCardLoading(this.closest('.nx-fiction-card'), '{{ $bookUrl }}'); } else { window.location.href='{{ $bookUrl }}'; }" style="cursor:pointer;position:relative;z-index:2">
                <div class="nx-fc-likers">
                    @if($likers->isNotEmpty())
                        @foreach($likers as $liker)
                            @if($liker->photo)
                                <img src="{{ media_url($liker->photo) }}" alt="{{ $liker->first_name }}" class="nx-fc-liker-img">
                            @else
                                <span class="nx-fc-liker-img">
                                    {{ strtoupper(substr($liker->first_name ?: $liker->email, 0, 1)) }}
                                </span>
                            @endif
                        @endforeach
                    @else
                        <span class="nx-fc-liker-img" style="background:#E60000;color:#fff">❤</span>
                    @endif
                </div>

                <div class="nx-fc-footer-text">
                    @if($likers->isNotEmpty())
                        @php
                            $firstLikerName = $likers->first()->first_name ?: $likers->first()->email;
                            $otherCount = max(2, $totalFavs > 1 ? $totalFavs - 1 : 2);
                        @endphp
                        {{ $firstLikerName }} {{ __('and') }} {{ $otherCount }} {{ trans_choice('{1} other friend|[2,*] other friends', $otherCount) }} {{ __('like this') }}
                    @elseif($viewersCount > 0)
                        {{ __('Read and loved by') }} {{ number_format($viewersCount) }} {{ trans_choice('{1} reader|[2,*] readers', $viewersCount) }}
                    @else
                        {{ __('Be the first reader to read and like this story') }}
                    @endif
                </div>
            </div>
        </article>
    @endif
@else
    {{-- Jobs / Working-Life standard card --}}
    <article class="nx-card nx-s-{{ $sec }}">
        @php $fav = in_array($s->id, nfav_ids(), true); @endphp
        <button type="button" class="nx-heart {{ $fav ? 'is-on' : '' }}" data-nx-fav="{{ $s->id }}" data-url="{{ route('nahau.favorite', $s->id) }}" aria-pressed="{{ $fav ? 'true' : 'false' }}" aria-label="{{ __('Save to favourites') }}" title="{{ __('Save to favourites') }}"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 2.7 4.5 6.4 4.5c2.1 0 3.7 1.1 5.6 3.2 1.9-2.1 3.5-3.2 5.6-3.2 3.7 0 5.5 3.9 4 7.3C19.5 16.4 12 21 12 21z"/></svg></button>
        <div class="nx-media">
            @if($bookCover)<img loading="lazy" decoding="async" src="{{ $bookCover }}" alt="{{ $s->image_alt ?: '' }}" width="640" height="400">@else<span>{{ nsection($sec,'name') }}</span>@endif
        </div>
        <p class="nx-eyebrow">{{ $label }}</p>
        <h3><a class="nx-stretch" href="{{ $bookUrl }}" @if(($s->language ?? 'en') !== nlocale()) hreflang="{{ $s->language }}" @endif>{{ $cardTitle }}</a></h3>
        <p style="color:#4A4A4A;font-size:16px">{{ $cardDek }}</p>
        <p class="nx-meta">
            {{ __('By') }} {{ $authorName }} · 
            @if($partsCount)
                {{ $partsCount }} {{ $partsCount === 1 ? __('part') : __('parts') }}
            @else
                {{ Stories::minutes($s) }} {{ __('min') }}
            @endif
            @if(($s->language ?? 'en') !== nlocale()) <span class="nx-lang" lang="en">{{ $s->language === 'sw' ? 'Kiswahili' : 'English' }}</span>@endif
        </p>
    </article>
@endif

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

        // Fetch up to 3 real authenticated users who actually VIEWED this story (from nahau_reads, no fake fallbacks)
        $hasViewerUserCol = \Illuminate\Support\Facades\Schema::hasColumn('nahau_reads', 'viewer_user_id');
        $viewerRows = \Illuminate\Support\Facades\DB::table('nahau_reads')
            ->whereIn('news_id', $chapterIds)
            ->where(function ($q) use ($hasViewerUserCol) {
                $q->whereNotNull('maanuser_id');
                if ($hasViewerUserCol) {
                    $q->orWhereNotNull('viewer_user_id');
                }
            })
            ->orderByDesc('id')
            ->limit(60)
            ->get(['maanuser_id', ...($hasViewerUserCol ? ['viewer_user_id'] : [])]);

        $readerIdsOrdered = [];
        $staffIdsOrdered = [];
        foreach ($viewerRows as $vr) {
            if (!empty($vr->maanuser_id) && !in_array((int) $vr->maanuser_id, $readerIdsOrdered, true)) {
                $readerIdsOrdered[] = (int) $vr->maanuser_id;
            }
            if ($hasViewerUserCol && !empty($vr->viewer_user_id) && !in_array((int) $vr->viewer_user_id, $staffIdsOrdered, true)) {
                $staffIdsOrdered[] = (int) $vr->viewer_user_id;
            }
        }

        $readersById = !empty($readerIdsOrdered)
            ? \App\Models\Maanuser::whereIn('id', array_slice($readerIdsOrdered, 0, 6))->get()->keyBy('id')
            : collect();
        $staffById = !empty($staffIdsOrdered)
            ? \App\Models\User::whereIn('id', array_slice($staffIdsOrdered, 0, 6))->get()->keyBy('id')
            : collect();

        $viewers = collect();
        $seenViewerEmails = [];
        foreach ($viewerRows as $vr) {
            if ($viewers->count() >= 3) {
                break;
            }
            if (!empty($vr->maanuser_id) && $readersById->has((int) $vr->maanuser_id)) {
                $u = $readersById->get((int) $vr->maanuser_id);
                $emailKey = strtolower(trim((string) ($u->email ?? 'm:' . $u->id)));
                if (isset($seenViewerEmails[$emailKey])) {
                    continue;
                }
                $seenViewerEmails[$emailKey] = true;
                $vName = trim((string) ($u->first_name ?: $u->email ?: 'Reader'));
                $viewers->push([
                    'name' => $vName,
                    'photo' => !empty($u->photo) ? media_url($u->photo) : null,
                    'initial' => strtoupper(mb_substr($vName, 0, 1)) ?: 'R',
                ]);
            } elseif ($hasViewerUserCol && !empty($vr->viewer_user_id) && $staffById->has((int) $vr->viewer_user_id)) {
                $u = $staffById->get((int) $vr->viewer_user_id);
                $emailKey = strtolower(trim((string) ($u->email ?? 'u:' . $u->id)));
                if (isset($seenViewerEmails[$emailKey])) {
                    continue;
                }
                $seenViewerEmails[$emailKey] = true;
                $vName = trim((string) ($u->first_name ?: $u->name ?: $u->email ?: 'Reader'));
                $viewers->push([
                    'name' => $vName,
                    'photo' => !empty($u->image) ? media_url($u->image) : null,
                    'initial' => strtoupper(mb_substr($vName, 0, 1)) ?: 'R',
                ]);
            }
        }
        $realNamedTotal = count($readerIdsOrdered) + count($staffIdsOrdered);
        $effectiveViewersTotal = max($viewersCount, $realNamedTotal, $viewers->count());
        $otherViewersCount = max(0, $effectiveViewersTotal - 1);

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

                {{-- Bottom Real Viewers Strip --}}
                <div class="nx-fc-footer" onclick="if(window.nhTriggerCardLoading){ window.nhTriggerCardLoading(this.closest('.nx-fiction-card'), '{{ $bookUrl }}'); } else { window.location.href='{{ $bookUrl }}'; }" style="cursor:pointer;position:relative;z-index:2">
                    <div class="nx-fc-likers">
                        @if($viewers->isNotEmpty())
                            @foreach($viewers as $viewer)
                                @if($viewer['photo'])
                                    <img src="{{ $viewer['photo'] }}" alt="{{ $viewer['name'] }}" class="nx-fc-liker-img">
                                @else
                                    <span class="nx-fc-liker-img">
                                        {{ $viewer['initial'] }}
                                    </span>
                                @endif
                            @endforeach
                        @else
                            <span class="nx-fc-liker-img" style="background:#111827;color:#fff" aria-hidden="true">
                                <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                            </span>
                        @endif
                    </div>

                    <div class="nx-fc-footer-text">
                        @if($viewers->isNotEmpty())
                            @php $firstViewerName = $viewers->first()['name']; @endphp
                            @if($otherViewersCount > 0)
                                {{ $firstViewerName }} {{ __('and') }} {{ number_format($otherViewersCount) }} {{ $otherViewersCount === 1 ? __('other reader') : __('other readers') }} {{ __('viewed this') }}
                            @else
                                {{ $firstViewerName }} {{ __('viewed this') }}
                            @endif
                        @elseif($viewersCount > 0)
                            {{ __('Viewed by') }} {{ number_format($viewersCount) }} {{ $viewersCount === 1 ? __('reader') : __('readers') }}
                        @else
                            {{ __('Be the first to view this story') }}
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

            {{-- Bottom Real Viewers Strip --}}
            <div class="nx-fc-footer" onclick="if(window.nhTriggerCardLoading){ window.nhTriggerCardLoading(this.closest('.nx-fiction-card'), '{{ $bookUrl }}'); } else { window.location.href='{{ $bookUrl }}'; }" style="cursor:pointer;position:relative;z-index:2">
                <div class="nx-fc-likers">
                    @if($viewers->isNotEmpty())
                        @foreach($viewers as $viewer)
                            @if($viewer['photo'])
                                <img src="{{ $viewer['photo'] }}" alt="{{ $viewer['name'] }}" class="nx-fc-liker-img">
                            @else
                                <span class="nx-fc-liker-img">
                                    {{ $viewer['initial'] }}
                                </span>
                            @endif
                        @endforeach
                    @else
                        <span class="nx-fc-liker-img" style="background:#111827;color:#fff" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                        </span>
                    @endif
                </div>

                <div class="nx-fc-footer-text">
                    @if($viewers->isNotEmpty())
                        @php $firstViewerName = $viewers->first()['name']; @endphp
                        @if($otherViewersCount > 0)
                            {{ $firstViewerName }} {{ __('and') }} {{ number_format($otherViewersCount) }} {{ $otherViewersCount === 1 ? __('other reader') : __('other readers') }} {{ __('viewed this') }}
                        @else
                            {{ $firstViewerName }} {{ __('viewed this') }}
                        @endif
                    @elseif($viewersCount > 0)
                        {{ __('Viewed by') }} {{ number_format($viewersCount) }} {{ $viewersCount === 1 ? __('reader') : __('readers') }}
                    @else
                        {{ __('Be the first to view this story') }}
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
            {{ __('By') }} {{ $authorName }}@if($partsCount) · {{ $partsCount }} {{ $partsCount === 1 ? __('part') : __('parts') }}@endif
            @if(($s->language ?? 'en') !== nlocale()) <span class="nx-lang" lang="en">{{ $s->language === 'sw' ? 'Kiswahili' : 'English' }}</span>@endif
        </p>
    </article>
@endif

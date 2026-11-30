@extends('nahau.layout')
@section('nx_title'){{ $series->titleFor() }}@endsection
@section('nx_desc'){{ \Illuminate\Support\Str::limit($series->description, 180) }}@endsection
@section('nx_class')nx-s-fiction @endsection
@section('nx')
@php
    use App\Nahau\Stories;
    $first = $chapters->first();
    $last = $chapters->last();
    $author = $series->author;
    $authorName = $author?->name ?? 'Nahau Africa';
    $authorSlug = $author?->slug ?? \Illuminate\Support\Str::slug($authorName);
    $authorAvatar = $author?->photo ? nimage($author->photo) : null;

    $lead = $series->cover ? media_url($series->cover) : ($first ? nimage($first) : null);
    $isLoggedIn = auth('maanuser')->check() || auth('web')->check();
    $readUrl = $first ? nroute('read', ['slug' => $first->slug]) : '#';

    // Continue where user left off ("alipoishia") if logged in
    if ($isLoggedIn && $chapters->count() > 0) {
        $lastReadId = auth('maanuser')->id();
        if ($lastReadId) {
            $lastRead = \Illuminate\Support\Facades\DB::table('nahau_reads')
                ->where('maanuser_id', $lastReadId)
                ->whereIn('news_id', $chapters->pluck('id'))
                ->orderByDesc('id')
                ->first();
            if ($lastRead) {
                $lastChapter = $chapters->firstWhere('id', $lastRead->news_id);
                if ($lastChapter) {
                    $readUrl = nroute('read', ['slug' => $lastChapter->slug]);
                }
            }
        }
    }

    // Stats
    $totalViews = (int) $chapters->sum('viewers');
    $displayViews = number_format($totalViews);

    $chapterIds = $chapters->pluck('id')->toArray();
    $totalFavs = !empty($chapterIds) ? \App\Models\NahauFavorite::whereIn('news_id', $chapterIds)->count() : 0;
    $displayStars = number_format($totalFavs);

    $totalParts = $chapters->count() > 0 ? $chapters->count() : 1;
    $partsLabel = $totalParts.' '.($totalParts === 1 ? __('part') : __('parts'));

    // Status: Ongoing vs Complete from author progression
    $progression = $series->progression ?: 'ongoing';
    $statusText = ($progression === 'completed') ? __('Complete') : __('Ongoing');

    // Total duration
    $totalMinutes = $chapters->sum(fn($c) => Stories::minutes($c)) ?: 45;
    if ($totalMinutes >= 60) {
        $hrs = floor($totalMinutes / 60);
        $mins = $totalMinutes % 60;
        $readDuration = $hrs . 'h' . ($mins > 0 ? ' ' . $mins . 'm' : '');
    } else {
        $readDuration = $totalMinutes . 'm';
    }

    $pubDateRaw = $series->published_at ?: ($first ? $first->date : $series->created_at);
    $formattedDate = \Illuminate\Support\Carbon::parse($pubDateRaw)->format('D, M j, Y');

    // Readership telemetry: have read vs stopped reading
    $seriesEngage = \App\Nahau\Engage::bookStats($chapterIds);

    // Genres & Categories
    $typeLabel = match($series->story_type) {
        'relationships' => 'Relationships',
        'african-heroes' => 'African Heroes',
        default => 'Fiction',
    };
    $genreParts = array_filter([$typeLabel, $series->genre, $series->genre_2, $series->genre_3]);
    $genreString = implode(' · ', $genreParts);
@endphp

<article class="nx-s-fiction nx-wt-page">
    <div class="nx-wt-container">
        {{-- Breadcrumb Navigation --}}
        <nav class="nx-crumbs" aria-label="Breadcrumb" style="margin-bottom:20px">
            <a href="{{ nroute('home') }}">{{ __('Home') }}</a> /
            <a href="{{ nroute('fiction') }}">{{ nsection('fiction','name') }}</a> /
            <span>{{ __('Series') }}</span>
        </nav>

        {{-- Hero: Cover on Left, Series Information on Right --}}
        <div class="nx-wt-hero">
            {{-- Left: Novel Cover --}}
            <div class="nx-wt-cover-wrap">
                <div class="nx-wt-cover">
                    @if($lead)
                        <img src="{{ $lead }}" alt="{{ __('Cover of').' '.$series->titleFor() }}" fetchpriority="high">
                    @else
                        <div class="nx-wt-cover-placeholder">
                            <span class="nx-wt-ph-brand">NAHAU AFRICA</span>
                            <div class="nx-wt-ph-title">{{ $series->titleFor() }}</div>
                            <span class="nx-wt-ph-author">{{ $authorName }}</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Right: Details (Title, Author, Stats, Start Reading Button) --}}
            <div class="nx-wt-info">
                {{-- Novel Title --}}
                <h1 class="nx-wt-title" style="margin-top:0">{{ $series->titleFor() }}</h1>

                {{-- Author Profile Link --}}
                <a href="{{ $author ? nroute('author', ['slug' => $author->slug]) : '#' }}" class="nx-wt-author">
                    <span class="nx-wt-avatar">
                        @if($authorAvatar)
                            <img src="{{ $authorAvatar }}" alt="{{ $authorName }}">
                        @else
                            <span class="nx-wt-avatar-initials">{{ strtoupper(substr($authorName, 0, 1)) }}</span>
                        @endif
                    </span>
                    <span class="nx-wt-author-name">{{ $authorSlug }}</span>
                </a>

                {{-- Telemetry / Stats: Views, Stars, Parts --}}
                <div class="nx-wt-stats">
                    {{-- Views --}}
                    <span class="nx-wt-stat" title="{{ __('Reads / Views') }}">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="12" cy="12" r="3" stroke-width="2"/>
                        </svg>
                        <span>{{ $displayViews }}</span>
                    </span>

                    {{-- Stars / Votes --}}
                    <span class="nx-wt-stat nx-wt-stat-star" title="{{ __('Stars / Votes') }}">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>{{ $displayStars }}</span>
                    </span>

                    {{-- Parts count --}}
                    <span class="nx-wt-stat" title="{{ __('Parts / Chapters') }}">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <polyline points="14 2 14 8 20 8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <line x1="16" y1="13" x2="8" y2="13" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <line x1="16" y1="17" x2="8" y2="17" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>{{ $partsLabel }}</span>
                    </span>
                </div>

                {{-- Action: Start Reading Pill Button (with white spinner) --}}
                <div class="nx-wt-actions">
                    <a href="{{ $readUrl }}" class="nx-wt-btn-start" id="nxStartSeriesBtn" data-nx-track="read_series_click" data-auth="{{ $isLoggedIn ? '1' : '0' }}" data-read-url="{{ $readUrl }}" data-login-url="{{ route('signin.page', ['return_to' => $readUrl]) }}" data-story-id="{{ $first?->id }}">
                        <span class="nx-wt-spinner" aria-hidden="true"></span>
                        <span class="nx-wt-btn-text">{{ __('Start reading') }}</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- Bottom Section: Tabs for Summary and Parts --}}
        <div class="nx-wt-tabs-wrap">
            <div class="nx-wt-tabs" role="tablist">
                <button type="button" class="nx-wt-tab active" id="tab-btn-summary" data-target="pane-summary" role="tab" aria-selected="true" aria-controls="pane-summary">
                    {{ __('Summary') }}
                </button>
                <button type="button" class="nx-wt-tab" id="tab-btn-parts" data-target="pane-parts" role="tab" aria-selected="false" aria-controls="pane-parts">
                    {{ __('Parts') }} ({{ $totalParts }})
                </button>
            </div>

            {{-- Tab 1: Summary Pane --}}
            <div class="nx-wt-pane active" id="pane-summary" role="tabpanel" aria-labelledby="tab-btn-summary">
                {{-- Status, Publication Date, Read Time with Open Book SVG Icon --}}
                <div class="nx-wt-meta-line">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="color:var(--pri, #e60000)">
                        <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                        <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                    </svg>
                    <span class="nx-wt-meta-status" style="font-weight:700">{{ $statusText }}</span>
                    <span class="nx-wt-meta-date">{{ $formattedDate }}</span>
                    <span class="nx-wt-meta-duration">· {{ $readDuration }}</span>
                </div>

                {{-- Readership Telemetry: have read, stopped reading --}}
                <div class="nx-wt-readership-line">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="color:#0ea5e9">
                        <path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span><strong>{{ $seriesEngage['read'] }}</strong> {{ __('have read') }}</span>
                    <span class="nx-wt-sep">·</span>
                    <span><strong>{{ $seriesEngage['stopped'] }}</strong> {{ __('stopped reading') }}</span>
                </div>

                {{-- Free / Pricing Info --}}
                <div class="nx-wt-meta-line">
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" style="color:#10b981">
                        <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span style="font-weight:700;color:#10b981">{{ __('Free Serial Novel') }}</span>
                    <span style="color:#6b7280">· {{ __('Read all chapters for free on Nahau Africa') }}</span>
                </div>

                {{-- Genre Information --}}
                @if($genreString)
                <div class="nx-wt-meta-line">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="16" x2="12" y2="12"/>
                        <line x1="12" y1="8" x2="12.01" y2="8"/>
                    </svg>
                    <span class="nx-wt-genres" style="font-weight:600">{{ $genreString }}</span>
                </div>
                @endif

                {{-- Synopsis / Description from author story details --}}
                <div class="nx-wt-desc">
                    <div id="nx-synopsis-text" style="font-size:16.5px;line-height:1.75;color:#374151">
                        <p>{!! nl2br(e($series->description)) !!}</p>
                        @if($series->rhythm)
                            <p style="font-size:15px;color:#f97316;font-family:'Jost',sans-serif;font-weight:600;display:flex;align-items:center;gap:6px">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                <span>{{ $series->rhythm }}</span>
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Tab 2: Parts Pane (All chapters of the novel) --}}
            <div class="nx-wt-pane" id="pane-parts" role="tabpanel" aria-labelledby="tab-btn-parts">
                <ul class="nx-wt-parts-list">
                    @forelse($chapters as $c)
                        <li class="nx-wt-part-item">
                            <a href="{{ nroute('read', ['slug' => $c->slug]) }}" class="nx-wt-part-link">
                                <span class="nx-wt-part-num">{{ $c->chapter_no }}</span>
                                <span>{{ $c->title }}</span>
                            </a>
                            <div class="nx-wt-part-meta">
                                <span>{{ ndate($c->date) }}</span>
                                <span>· {{ Stories::minutes($c) }} {{ __('min read') }}</span>
                            </div>
                        </li>
                    @empty
                        <li class="nx-wt-part-item" style="color:var(--mut)">{{ __('No chapters published yet.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</article>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const startBtn = document.getElementById('nxStartSeriesBtn');
    if (startBtn) {
        startBtn.addEventListener('click', function(e) {
            e.preventDefault();
            startBtn.classList.add('is-loading');

            const readUrl = startBtn.getAttribute('data-read-url') || startBtn.getAttribute('href');
            const isLoggedIn = startBtn.getAttribute('data-auth') === '1';
            const storyId = startBtn.getAttribute('data-story-id');

            if (storyId) {
                fetch('/engage/' + storyId + '/beat', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ p: 5 })
                }).catch(function() {});
            }

            if (isLoggedIn) {
                setTimeout(function() {
                    window.location.href = readUrl;
                }, 400);
            } else {
                const loginUrl = startBtn.getAttribute('data-login-url') || ('{{ route("signin.page") }}?return_to=' + encodeURIComponent(readUrl));
                fetch('/api/set-intended-read', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ return_to: readUrl })
                }).catch(function() {}).finally(function() {
                    setTimeout(function() {
                        window.location.href = loginUrl;
                    }, 400);
                });
            }
        });
    }

    // Tabs logic
    const tabs = document.querySelectorAll('.nx-wt-tab');
    const panes = document.querySelectorAll('.nx-wt-pane');

    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');

            tabs.forEach(t => {
                t.classList.remove('active');
                t.setAttribute('aria-selected', 'false');
            });
            panes.forEach(p => p.classList.remove('active'));

            this.classList.add('active');
            this.setAttribute('aria-selected', 'true');
            const targetPane = document.getElementById(targetId);
            if (targetPane) {
                targetPane.classList.add('active');
            }
        });
    });
});
</script>
@endsection

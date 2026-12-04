@php
    use App\Nahau\Stories;
    $hero = $hero ?? ($key === 'african-heroes' ? \App\Models\NahauHero::where('news_id', $story->id)->first() : null);

    // Resolve Series & Chapters
    $series = $story->series_id ? \App\Models\NahauSeries::find($story->series_id) : null;
    $chapters = $series ? Stories::query(empty($preview))->where('m.series_id', $series->id)->reorder('m.chapter_no')->get() : collect();
    $firstChapter = $chapters->first() ?: $story;
    $isLoggedIn = auth('maanuser')->check() || auth('web')->check();

    // 1. Cover Image: prioritize author's uploaded series cover from Story Details
    $seriesCover = ($series && $series->cover) ? media_url($series->cover) : null;
    $lead = $seriesCover ?: (($hero && $hero->portrait) ? media_url($hero->portrait) : nimage($story));

    // Book Title: prioritize series title for series so chapter title is not shown as the book title
    $displayTitle = ($hero && $hero->name) ? $hero->name : ($series && $series->title ? $series->title : $story->title);

    $url = Stories::url($story);
    $enc = rawurlencode($url);
    $titleEnc = rawurlencode($displayTitle);
    $author = $author ?: ($story->author_id ? \App\Models\NahauAuthor::find($story->author_id) : null);
    $authorName = $author?->name ?? Stories::authorName($story);
    $authorSlug = $author?->slug ?? \Illuminate\Support\Str::slug($authorName);
    $authorAvatar = $author?->photo ? nimage($author->photo) : null;

    // 2. Real Telemetry: Views & Stars
    $viewersCount = $series && $chapters->isNotEmpty() ? (int) $chapters->sum('viewers') : (int) ($story->viewers ?? 0);
    $displayViews = number_format($viewersCount);

    $favCount = $series && $chapters->isNotEmpty() 
        ? \App\Models\NahauFavorite::whereIn('news_id', $chapters->pluck('id'))->count() 
        : \App\Models\NahauFavorite::where('news_id', $story->id)->count();
    $displayStars = number_format($favCount);

    // Parts logic
    $totalParts = $chapters->count() > 0 ? $chapters->count() : 1;
    $showParts = ($totalParts > 1 || $series);
    $partsLabel = $totalParts.' '.($totalParts === 1 ? __('part') : __('parts'));

    // 3. Status and Progression: Ongoing vs Complete with true published date
    $progression = $series->progression ?? 'ongoing';
    $statusText = ($progression === 'completed') ? __('Complete') : __('Ongoing');

    $minutes = Stories::minutes($story);
    if ($minutes >= 60) {
        $hrs = floor($minutes / 60);
        $mins = $minutes % 60;
        $readDuration = $hrs . 'h' . ($mins > 0 ? ' ' . $mins . 'm' : '');
    } else {
        $readDuration = $minutes . 'm';
    }

    $pubDateRaw = ($series && $series->published_at) ? $series->published_at : $story->date;
    $formattedDate = \Illuminate\Support\Carbon::parse($pubDateRaw)->format('D, M j, Y');

    // Readership stats: have read vs stopped reading across series
    $chapterIds = $chapters->isNotEmpty() ? $chapters->pluck('id')->toArray() : [$story->id];
    $es = \App\Nahau\Engage::bookStats($chapterIds);

    // Reviews & ratings for this story
    $reviewTargetId = $firstChapter->id;
    $myReview = ($isLoggedIn && auth('maanuser')->id()) ? \App\Models\NahauReview::where('news_id', $reviewTargetId)->where('maanuser_id', auth('maanuser')->id())->first() : null;
    $avgRating = \App\Models\NahauReview::whereIn('news_id', $chapterIds)->where('hidden', 0)->avg('stars') ?: 0;
    $reviewsCount = \App\Models\NahauReview::whereIn('news_id', $chapterIds)->where('hidden', 0)->count();

    // 4. Story Category & Genres from author story details
    if ($key === 'african-heroes' && $hero) {
        $genreParts = array_filter([__('African Heroes'), $hero->country ?: null, $hero->known_for ?: null]);
    } elseif ($series) {
        $typeLabel = match($series->story_type) {
            'relationships' => 'Relationships',
            'african-heroes' => 'African Heroes',
            default => 'Fiction',
        };
        $genreParts = array_filter([$typeLabel, $series->genre, $series->genre_2, $series->genre_3]);
    } else {
        $genreParts = array_filter([nsection($key, 'name'), $story->format ? __($story->format) : null, $story->label ? __($story->label) : null]);
    }
    $genreString = implode(' · ', $genreParts);

    // 5. Description from author story details
    $storySynopsis = $hero ? ($hero->spotlight_summary ?: ($story->summary ?: $story->description)) 
                           : ($series && !empty($series->description) ? $series->description : ($story->summary ?: ($story->dek ?: $story->description)));

    // Resolve first chapter / resume reading URL
    $isLoggedIn = auth('maanuser')->check() || auth('web')->check();
    $firstChapter = $chapters->first() ?: $story;
    $readUrl = nroute('read', ['slug' => $firstChapter->slug]);
    if ($isLoggedIn && $series && $chapters->count() > 1) {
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
@endphp

<article class="nx-s-{{ $key }} nx-wt-page" data-nx-story data-section="{{ $key }}" data-lang="{{ $story->language }}">
    <div class="nx-wt-container">
        {{-- Breadcrumb Navigation --}}
        <nav class="nx-crumbs" aria-label="Breadcrumb" style="margin-bottom:20px">
            <a href="{{ nroute('home') }}">{{ __('Home') }}</a> /
            <a href="{{ nroute($key) }}">{{ nsection($key,'name') }}</a>
            @if($story->format) / <span>{{ __($story->format) }}</span>@endif
        </nav>

        {{-- Hero: Cover on Left, Story Information on Right --}}
        <div class="nx-wt-hero">
            {{-- Left: Book / Story Cover (Matches uploaded author cover) --}}
            <div class="nx-wt-cover-wrap">
                <div class="nx-wt-cover">
                    @if($lead)
                        <img src="{{ $lead }}" alt="{{ $story->image_alt ?: __('Cover of').' '.$displayTitle }}" fetchpriority="high">
                    @else
                        <div class="nx-wt-cover-placeholder">
                            <span class="nx-wt-ph-brand">NAHAU AFRICA</span>
                            <div class="nx-wt-ph-title">{{ $displayTitle }}</div>
                            <span class="nx-wt-ph-author">{{ $authorName }}</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Right: Details (Title, Author, Stats, Start Reading Button) --}}
            <div class="nx-wt-info">
                {{-- Book / Story Title (Book title, not chapter title) --}}
                <h1 class="nx-wt-title" style="margin-top:0">{{ $displayTitle }}</h1>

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

                {{-- Telemetry / Stats: Real Views, Real Stars, Parts --}}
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
                    @if($showParts)
                    <span class="nx-wt-stat" title="{{ __('Parts / Chapters') }}">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <polyline points="14 2 14 8 20 8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <line x1="16" y1="13" x2="8" y2="13" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <line x1="16" y1="17" x2="8" y2="17" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>{{ $partsLabel }}</span>
                    </span>
                    @endif
                </div>

                {{-- Action: Start Reading Pill Button (with white spinner) --}}
                <div class="nx-wt-actions">
                    <a href="{{ $readUrl }}" class="nx-wt-btn-start" id="nxStartReadingBtn" data-nx-track="read_book_click" data-auth="{{ $isLoggedIn ? '1' : '0' }}" data-read-url="{{ $readUrl }}" data-login-url="{{ route('signin.page', ['return_to' => $readUrl]) }}" data-story-id="{{ $firstChapter->id }}">
                        <span class="nx-wt-spinner" aria-hidden="true"></span>
                        <span class="nx-wt-btn-text">{{ __('Start reading') }}</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- Bottom Section: Summary & Parts Tabs --}}
        <div class="nx-wt-tabs-wrap">
            <div class="nx-wt-tabs" role="tablist">
                <button type="button" class="nx-wt-tab active" id="tab-btn-summary" data-target="pane-summary" role="tab" aria-selected="true" aria-controls="pane-summary">
                    {{ __('Summary') }}
                </button>
                @if($showParts)
                <button type="button" class="nx-wt-tab" id="tab-btn-parts" data-target="pane-parts" role="tab" aria-selected="false" aria-controls="pane-parts">
                    {{ __('Parts') }} ({{ $totalParts }})
                </button>
                @endif
            </div>

            {{-- Tab 1: Summary Pane --}}
            <div class="nx-wt-pane active" id="pane-summary" role="tabpanel" aria-labelledby="tab-btn-summary">
                {{-- Status, Publication Date, Read Time with Open Book SVG Icon (No Emojis, No Boxes) --}}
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
                    <span><strong>{{ $es['read'] }}</strong> {{ __('have read') }}</span>
                    <span class="nx-wt-sep">·</span>
                    <span><strong>{{ $es['stopped'] }}</strong> {{ __('stopped reading') }}</span>
                </div>

                {{-- Free / Pricing Info --}}
                <div class="nx-wt-meta-line">
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" style="color:#10b981">
                        <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span style="font-weight:700;color:#10b981">{{ __('Free Story') }}</span>
                    <span style="color:#6b7280">· {{ __('Read for free on Nahau Africa') }}</span>
                </div>

                {{-- Story Category & Genres from author story details --}}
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
                        {!! nl2br(e($storySynopsis)) !!}
                    </div>
                </div>

                {{-- Ratings & Reviews Block (Above Share) --}}
                <div class="nx-wt-rating-card" style="margin-top:32px;padding:22px;border:1px solid #e5e7eb;border-radius:12px;background:#ffffff;box-shadow:0 1px 3px rgba(0,0,0,0.03)">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;flex-wrap:wrap">
                        <div>
                            <h3 style="margin:0;font-size:18px;font-weight:700;color:#111827">{{ __('Ratings and reviews') }}</h3>
                            <div style="display:flex;align-items:center;gap:8px;margin-top:6px">
                                <span class="nx-star-row" style="font-size:18px;letter-spacing:2px">
                                    @if($reviewsCount > 0)
                                        <span style="color:#F59E0B">{{ str_repeat('★', (int) round($avgRating)) }}</span><span style="color:#D1D5DB">{{ str_repeat('☆', 5 - (int) round($avgRating)) }}</span>
                                    @else
                                        <span style="color:#D1D5DB">☆☆☆☆☆</span>
                                    @endif
                                </span>
                                <span style="font-weight:700;font-size:15px;color:#111827">{{ $reviewsCount > 0 ? number_format($avgRating, 1) : '–' }}</span>
                                <span style="font-size:13px;color:#6B7280">({{ $reviewsCount }} {{ $reviewsCount === 1 ? __('rating') : __('ratings') }})</span>
                            </div>
                        </div>
                    </div>

                    {{-- Ratings and reviews form: ALWAYS VISIBLE for both guests and authenticated readers --}}
                    <form method="post" action="{{ route('engage.review', $reviewTargetId) }}" id="nxReviewForm" data-logged-in="{{ $isLoggedIn ? '1' : '0' }}" style="margin-top:14px">
                        @csrf
                        <p style="margin:0 0 6px;font-size:14px;font-weight:600;color:#374151">{{ $myReview ? __('Your rating') : __('Tap to rate this story:') }}</p>
                        <div class="nx-star-picker" role="radiogroup" aria-label="{{ __('Your rating') }}">
                            @for($i=5;$i>=1;$i--)
                                <input type="radio" id="nx_star_{{ $i }}" name="stars" value="{{ $i }}" @checked(($myReview->stars ?? 0) === $i) required>
                                <label for="nx_star_{{ $i }}" title="{{ $i }} {{ __('stars') }}">★</label>
                            @endfor
                        </div>
                        <textarea name="body" id="nxReviewBody" maxlength="1000" placeholder="{{ __('Write a short review (optional)') }}" style="width:100%;min-height:76px;margin:10px 0;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-family:inherit;font-size:14px;box-sizing:border-box">{{ $myReview->body ?? '' }}</textarea>
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <button type="submit" id="nxReviewSubmitBtn" class="nx-btn nx-btn--sm" style="border-radius:9999px;background:#E60000;color:#fff;font-weight:700;padding:8px 22px;border:none;cursor:pointer">
                                {{ $myReview ? __('Update rating') : __('Submit rating') }}
                            </button>
                            @if(session('nx_flash'))
                                <span style="color:#16A34A;font-size:13px;font-weight:600">{{ session('nx_flash') }}</span>
                            @endif
                        </div>
                    </form>
                </div>

                {{-- Share --}}
                <div style="margin-top:28px">
                    @include('nahau.partials.share')
                </div>
            </div>

            {{-- Tab 2: Parts Pane (All chapters belonging to this book) --}}
            @if($showParts)
            <div class="nx-wt-pane" id="pane-parts" role="tabpanel" aria-labelledby="tab-btn-parts">
                <ul class="nx-wt-parts-list">
                    @foreach($chapters as $c)
                        @php $partReadUrl = nroute('read', ['slug' => $c->slug]); @endphp
                        <li class="nx-wt-part-item">
                            <a href="{{ $partReadUrl }}" class="nx-wt-part-link" data-auth="{{ $isLoggedIn ? '1' : '0' }}" data-part-url="{{ $partReadUrl }}" data-no-spin>
                                <span class="nx-wt-part-num">{{ $c->chapter_no }}</span>
                                <span>{{ $c->title }}</span>
                            </a>
                            <div class="nx-wt-part-meta">
                                <span>{{ ndate($c->date) }}</span>
                                <span>· {{ Stories::minutes($c) }} {{ __('min read') }}</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>

        {{-- Related Stories (if available) --}}
        @if(isset($related) && $related->isNotEmpty())
        <div style="margin-top:54px;border-top:1px solid #e5e7eb;padding-top:36px">
            <h2 class="nx-h2" style="font-size:24px;margin-bottom:20px">{{ __('You may also like') }}</h2>
            <div class="nx-grid nx-grid--3">
                @foreach($related as $s)
                    @include('nahau.partials.card')
                @endforeach
            </div>
        </div>
        @endif
    </div>
</article>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const startBtn = document.getElementById('nxStartReadingBtn');
    if (startBtn) {
        startBtn.addEventListener('click', function(e) {
            e.preventDefault();
            // Show white loading spinner immediately
            startBtn.classList.add('is-loading');

            const readUrl = startBtn.getAttribute('data-read-url') || startBtn.getAttribute('href');
            const isLoggedIn = startBtn.getAttribute('data-auth') === '1';
            const storyId = startBtn.getAttribute('data-story-id');

            // Send beat immediately to increment views & track reading session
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
                setTimeout(function() {
                    startBtn.classList.remove('is-loading');
                    if (typeof window.openNahauAuthModal === 'function') {
                        window.openNahauAuthModal('login', readUrl, true);
                    } else {
                        const loginUrl = startBtn.getAttribute('data-login-url') || ('{{ route("signin.page") }}?return_to=' + encodeURIComponent(readUrl));
                        window.location.href = loginUrl;
                    }
                }, 380);
            }
        });
    }

    // Parts list near summary: guests get smooth delayed auth popup (Sign in + Google + Create account with OTP)
    document.querySelectorAll('.nx-wt-part-link').forEach(function(partLink) {
        partLink.addEventListener('click', function(e) {
            const isLoggedIn = partLink.getAttribute('data-auth') === '1';
            if (isLoggedIn) return;
            e.preventDefault();
            const partUrl = partLink.getAttribute('data-part-url') || partLink.getAttribute('href');
            const item = partLink.closest('.nx-wt-part-item');
            if (item) item.style.opacity = '0.6';
            setTimeout(function() {
                if (item) item.style.opacity = '';
                if (typeof window.openNahauAuthModal === 'function') {
                    window.openNahauAuthModal('login', partUrl, true);
                } else {
                    window.location.href = '{{ route("signin.page") }}?return_to=' + encodeURIComponent(partUrl);
                }
            }, 350);
        });
    });

    // Interactive Review Form Logic
    const reviewForm = document.getElementById('nxReviewForm');
    if (reviewForm) {
        const isAuth = reviewForm.getAttribute('data-logged-in') === '1';

        // Auto-apply pending review after user authenticates and returns to this page
        const pendingStars = sessionStorage.getItem('nahau_pending_stars');
        const pendingBody = sessionStorage.getItem('nahau_pending_body');
        const pendingTarget = sessionStorage.getItem('nahau_pending_story_id');

        if (isAuth && pendingStars && pendingTarget === '{{ $reviewTargetId }}') {
            sessionStorage.removeItem('nahau_pending_stars');
            sessionStorage.removeItem('nahau_pending_body');
            sessionStorage.removeItem('nahau_pending_story_id');

            const starRadio = reviewForm.querySelector('input[name="stars"][value="' + pendingStars + '"]');
            if (starRadio) starRadio.checked = true;
            const bodyEl = document.getElementById('nxReviewBody');
            if (bodyEl && pendingBody) bodyEl.value = pendingBody;

            // Submit review automatically to save in database
            reviewForm.submit();
        }

        reviewForm.addEventListener('submit', function(e) {
            if (!isAuth) {
                e.preventDefault();
                const checkedStar = reviewForm.querySelector('input[name="stars"]:checked');
                const starsVal = checkedStar ? checkedStar.value : '5';
                const bodyVal = document.getElementById('nxReviewBody') ? document.getElementById('nxReviewBody').value : '';

                sessionStorage.setItem('nahau_pending_stars', starsVal);
                sessionStorage.setItem('nahau_pending_body', bodyVal);
                sessionStorage.setItem('nahau_pending_story_id', '{{ $reviewTargetId }}');

                if (typeof window.openNahauAuthModal === 'function') {
                    window.openNahauAuthModal('login', window.location.href);
                } else {
                    window.location.href = '{{ route("signin.page") }}?return_to=' + encodeURIComponent(window.location.href);
                }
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

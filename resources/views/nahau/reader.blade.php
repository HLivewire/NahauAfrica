@php
    $readerOg = \App\Nahau\Seo::forStory($story, $series ?? null, null, url()->current(), true);
@endphp
<!doctype html>
<html lang="{{ $story->language === 'sw' ? 'sw' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $readerOg['title'] }} — {{ __('Reading') }} — Nahau Africa</title>
    <meta name="robots" content="noindex,follow">
    @include('nahau.partials.og_meta', ['og' => $readerOg])
    <link rel="manifest" href="{{ asset('manifest.json') }}?v=7" crossorigin="use-credentials">
    <meta name="theme-color" content="#ffffff">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Nahau Africa">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('frontend/img/pwa/apple-touch-icon-180.png') }}?v=7">
    <link rel="icon" href="{{ asset('uploads/images/logo/broadcast_favicon.png') }}?v=7">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&family=Merriweather:ital,wght@0,400;0,700;1,400&family=Source+Serif+4:ital,opsz,wght@0,8..60,400;0,8..60,600;0,8..60,700;1,8..60,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Allura&family=Dancing+Script:wght@400;700&family=Great+Vibes&family=Lato:ital,wght@0,400;0,700;1,400;1,700&family=Lora:ital,wght@0,400;0,700;1,400;1,700&family=Montserrat:ital,wght@0,400;0,700;1,400;1,700&family=Nunito:ital,wght@0,400;0,700;1,400;1,700&family=Open+Sans:ital,wght@0,400;0,700;1,400;1,700&family=Pacifico&family=Playfair+Display:ital,wght@0,400;0,700;1,400;1,700&family=Poppins:ital,wght@0,400;0,700;1,400;1,700&family=Raleway:ital,wght@0,400;0,700;1,400;1,700&family=Roboto+Slab:wght@400;700&family=Roboto:ital,wght@0,400;0,700;1,400;1,700&display=swap" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="{{ asset('frontend/fontawesome/all.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/css/nahau-reader.css') . '?v=' . @filemtime(public_path('frontend/css/nahau-reader.css')) }}">
</head>
<body class="rd" data-theme="light">
<div class="rd-bg" aria-hidden="true"></div>
<div class="rd-progress" aria-hidden="true"><span></span></div>

@php
    use App\Nahau\Stories;
    use App\Models\NahauSeries;
    $authorName = Stories::authorName($story);
    $authorSlug = $author?->slug ?? ($story->author_slug ?: \Illuminate\Support\Str::slug($authorName));
    $authorAvatar = $author?->photo ? media_url($author->photo) : null;
    $storyUrl = Stories::url($story);
    $bookTitle = $series ? $series->titleFor() : $story->title;
    $bookDetailsUrl = $series ? nroute('series', ['slug' => $series->slug]) : $storyUrl;

    // Exact real stats from database without sample data fallbacks
    $viewersFormatted = ncount_format((int) ($story->viewers ?? 0));
    $votesFormatted = ncount_format((int) ($starsCount ?? ($votesCount ?? 0)));
    $commentsFormatted = ncount_format((int) ($commentsCount ?? 0));
@endphp

{{-- Top Header Bar: Clean Wattpad style (NO search, premium, browse, community) --}}
<header class="rd-topbar">
    <div class="rd-topbar-left">
        {{-- Logo --}}
        <a href="{{ nroute('home') }}" class="rd-logo" title="Nahau Africa">
            <img src="{{ asset('uploads/images/logo/broadcast_logo_footer.png') }}" alt="Nahau Africa">
        </a>

        @if($chapters->count() > 0)
            {{-- Clean Premium Chapters Dropdown right after the logo (works for Fiction, Relationships & African Heroes) --}}
            <div class="rd-novel-select" id="rd-chapters-trigger" tabindex="0" role="button" aria-haspopup="listbox" aria-expanded="false" title="{{ $bookTitle }}">
                <div class="rd-novel-meta">
                    <div class="rd-novel-title">
                        <span>{{ $bookTitle }}</span>
                        <svg class="rd-chevron" viewBox="0 0 20 20" width="16" height="16" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="rd-chapters-dropdown" id="rd-chapters-dropdown" role="listbox" aria-label="{{ __('Chapters') }}">
                <div class="rd-cd-list">
                    @foreach($chapters as $c)
                        @php $isCurrent = ($c->id === $story->id); @endphp
                        <a href="{{ nroute('read', ['slug' => $c->slug]) }}" class="rd-cd-item {{ $isCurrent ? 'active' : '' }}" role="option" aria-selected="{{ $isCurrent ? 'true' : 'false' }}">
                            <span class="rd-cd-num">{{ $c->chapter_no ?: $loop->iteration }}</span>
                            <span class="rd-cd-item-title">{{ $c->title }}</span>
                            @if($isCurrent)
                                <span class="rd-cd-current-dot" title="{{ __('Currently reading') }}">●</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Topbar Right Action Controls --}}
    <div class="rd-topbar-right">
        {{-- Reading Settings (Settings Cog Icon) --}}
        <button type="button" class="rd-tool-btn" data-rd-open aria-haspopup="dialog" aria-controls="rd-drawer" aria-expanded="false" title="{{ __('Reading settings') }}" aria-label="{{ __('Reading settings') }}">
            <i class="fas fa-cog" aria-hidden="true"></i>
        </button>

        {{-- Create Story Button: points directly to author's My Stories dashboard without re-login --}}
        <a href="{{ route('account.mine') }}" class="rd-action-btn rd-btn-create" title="{{ __('Create story') }}">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>{{ __('Create Story') }}</span>
        </a>

        {{-- User Profile / Sign In --}}
        @php
            $readerUser = auth('maanuser')->user();
            $staffUser = auth('web')->user();
            $authUser = $readerUser ?: $staffUser;
            $userPhoto = null;
            $userInitials = 'R';
            $userName = __('Reader');
            $userEmail = '';
            if ($authUser) {
                if ($staffUser && $staffUser->image) {
                    $userPhoto = media_url($staffUser->image);
                } elseif ($readerUser && isset($readerUser->photo) && $readerUser->photo) {
                    $userPhoto = media_url($readerUser->photo);
                }
                $userInitials = strtoupper(substr($authUser->first_name ?: $authUser->email, 0, 1));
                if (!empty($authUser->last_name)) {
                    $userInitials .= strtoupper(substr($authUser->last_name, 0, 1));
                }
                $userName = trim(($authUser->first_name ?? '') . ' ' . ($authUser->last_name ?? '')) ?: $authUser->email;
                $userEmail = $authUser->email;
            }
        @endphp

        @if($authUser)
            @php
                $isStaff = $authUser instanceof \App\Models\User;
                $hideProfileLink = ($isStaff && in_array(\App\Nahau\Panel::letter($authUser), ['A', 'E', 'S', 'T'], true))
                    || \App\Nahau\Reads::isIgnoredStaffViewer();
                $profileUrl = null;
                if (! $hideProfileLink) {
                    $authorRec = \App\Models\NahauAuthor::whereRaw('LOWER(email) = ?', [strtolower((string) $authUser->email)])->first();
                    $profileUrl = $authorRec ? nroute('author', ['slug' => $authorRec->slug]) : ($isStaff ? route('admin.panel.profile') : route('account.profile'));
                }
                $dashboardUrl = $isStaff ? \App\Nahau\Panel::homeRoute($authUser) : route('account.dashboard');
            @endphp
            <div class="rd-profile-wrap" id="rd-profile-wrap">
                <button type="button" class="rd-profile-btn" id="rd-profile-btn" aria-haspopup="true" aria-expanded="false" title="{{ $userName }}">
                    @if($userPhoto)
                        <img src="{{ $userPhoto }}" alt="{{ $userName }}">
                    @else
                        <span class="rd-profile-initials">{{ $userInitials }}</span>
                    @endif
                </button>
                <div class="rd-profile-dropdown" id="rd-profile-dropdown" role="menu">
                    <div class="rd-pd-head">
                        <div class="rd-pd-avatar">
                            @if($userPhoto)
                                <img src="{{ $userPhoto }}" alt="{{ $userName }}">
                            @else
                                <span>{{ $userInitials }}</span>
                            @endif
                        </div>
                        <div class="rd-pd-info">
                            <span class="rd-pd-name">{{ $userName }}</span>
                            <span class="rd-pd-email">{{ $userEmail }}</span>
                        </div>
                    </div>
                    <div class="rd-pd-divider"></div>
                    <div class="rd-pd-links">
                        @unless($hideProfileLink)
                            <a href="{{ $profileUrl }}" class="rd-pd-item" role="menuitem">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                <span>{{ __('Profile') }}</span>
                            </a>
                        @endunless
                        <a href="{{ $dashboardUrl }}" class="rd-pd-item" role="menuitem">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                            <span>{{ __('Dashboard') }}</span>
                        </a>
                        <div class="rd-pd-divider" style="margin:4px 0"></div>
                        <a href="{{ route('signout') }}" class="rd-pd-item rd-pd-logout" role="menuitem">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            <span>{{ __('Log Out') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        @else
            <a href="{{ route('signin.page', ['return_to' => url()->current()]) }}" class="rd-action-btn" style="border:none;background:none;padding:6px 12px;font-weight:600">
                {{ __('Sign In') }}
            </a>
        @endif
    </div>
</header>

{{-- Main Reading Canvas: Left Floating Sidebar + Center Reading Column --}}
<div class="rd-wrapper">
    {{-- Left Floating Author Card & Social Share Sidebar --}}
    <aside class="rd-aside">
        <div class="rd-aside-avatar">
            @if($authorAvatar)
                <img src="{{ $authorAvatar }}" alt="{{ $authorName }}">
            @else
                <span style="font-weight:700;font-size:22px;color:#374151;display:flex;align-items:center;justify-content:center;height:100%">
                    {{ strtoupper(substr($authorName, 0, 1)) }}
                </span>
            @endif
        </div>

        <a href="{{ $author ? nroute('author', ['slug' => $author->slug]) : '#' }}" class="rd-aside-author" style="margin-bottom:16px">
            {{ __('by') }} {{ $authorName }}
        </a>

        {{-- Premium FontAwesome Share Icons --}}
        <div class="rd-aside-shares">
            <a href="https://api.whatsapp.com/send?text={{ rawurlencode($story->title.' - '.url()->current()) }}" target="_blank" rel="noopener" class="rd-share-pill rd-share-wa" title="{{ __('Share to WhatsApp') }}" aria-label="{{ __('Share to WhatsApp') }}">
                <i class="fab fa-whatsapp" aria-hidden="true"></i>
            </a>
            <a href="https://twitter.com/intent/tweet?text={{ rawurlencode($story->title) }}&url={{ rawurlencode(url()->current()) }}" target="_blank" rel="noopener" class="rd-share-pill rd-share-x" title="{{ __('Share to X / Twitter') }}" aria-label="{{ __('Share to X / Twitter') }}">
                <i class="fab fa-twitter" aria-hidden="true"></i>
            </a>
            <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode(url()->current()) }}" target="_blank" rel="noopener" class="rd-share-pill rd-share-fb" title="{{ __('Share to Facebook') }}" aria-label="{{ __('Share to Facebook') }}">
                <i class="fab fa-facebook-f" aria-hidden="true"></i>
            </a>
            <button type="button" class="rd-share-pill rd-share-copy" id="btn-copy-link" title="{{ __('Copy link') }}" aria-label="{{ __('Copy link') }}">
                <i class="fas fa-link" aria-hidden="true"></i>
            </button>
        </div>
    </aside>

    {{-- Center Main Reading Column --}}
    @php
        $activeLangData = $availableLanguages[$activeLang] ?? reset($availableLanguages);
        $activeAudio = $publishedAudiosByLang[$activeLang] ?? null;
    @endphp
    <main class="rd-content">
        @if(!empty($isAdminPreview) && !empty($previewHiddenNotices))
            <div style="margin:0 auto 18px;max-width:740px;padding:12px 16px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:13.5px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
                <div>
                    <strong><i class="fas fa-eye-slash" aria-hidden="true"></i> Admin Preview:</strong>
                    {{ implode(' ', $previewHiddenNotices) }}
                </div>
                <a href="{{ route('admin.translations.index') }}" style="color:#b91c1c;font-weight:700;text-decoration:underline;white-space:nowrap">Manage in Admin &rarr;</a>
            </div>
        @endif
        {{-- Chapter Title --}}
        <h1 class="rd-chapter-title" id="rd-chapter-title">{{ $activeLangData['title'] ?? $story->title }}</h1>

        {{-- Exact Per-Chapter Telemetry Stats Line: Views & Comments (no star icon) --}}
        <div class="rd-stats-row">
            <span class="rd-stat-item" title="{{ __('Chapter views') }}">
                <svg viewBox="0 0 24 24"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" stroke-width="2"/></svg>
                <span>{{ $viewersFormatted }}</span>
            </span>

            <span class="rd-stat-item" title="{{ __('Chapter comments') }}">
                <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span id="rd-header-comments-count">{{ $commentsFormatted }}</span>
            </span>
        </div>

        {{-- Premium Synchronized Chapter Audio Player (directly beneath views / stars / comments) --}}
        <div class="rd-audio-wrap" id="rd-audio-wrap"{{ !$activeAudio ? ' hidden' : '' }}>
            <div class="rd-audio-bar">
                <button type="button" class="rd-au-play" id="rd-au-play" aria-label="{{ __('Play chapter audio') }}">
                    <i class="fas fa-play" id="rd-au-play-icon" aria-hidden="true"></i>
                </button>

                <div class="rd-au-center">
                    <div class="rd-au-top">
                        <span class="rd-au-badge">
                            <i class="fas fa-headphones" aria-hidden="true"></i>
                            <span id="rd-au-lang-label">{{ $activeAudio['label'] ?? '' }}</span> {{ __('Audio') }}
                        </span>
                        <span class="rd-au-hint">{{ __('Follows text as you listen') }}</span>
                        <div class="rd-au-tools">
                            <button type="button" class="rd-au-speed" id="rd-au-speed" title="{{ __('Playback speed') }}">1x</button>
                            <button type="button" class="rd-au-mute" id="rd-au-mute" title="{{ __('Mute / Unmute') }}" aria-label="{{ __('Mute / Unmute') }}">
                                <i class="fas fa-volume-up" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <div class="rd-au-track">
                        <span class="rd-au-time" id="rd-au-cur">0:00</span>
                        <input type="range" class="rd-au-scrub" id="rd-au-scrub" min="0" max="100" step="0.1" value="0" aria-label="{{ __('Audio progress') }}">
                        <span class="rd-au-time" id="rd-au-dur">0:00</span>
                    </div>
                </div>
                <audio id="rd-chapter-audio" preload="metadata" @if($activeAudio) src="{{ $activeAudio['url'] }}" @endif></audio>
            </div>
        </div>

        {{-- Story Body Content --}}
        <article class="rd-body" id="rd-body-text">
            {!! $activeLangData['html'] ?? '' !!}
        </article>

        {{-- Bottom Chapter Navigation: Previous Button + Next / Completed Story Button (with loading spinners) --}}
        <div class="rd-footer-cta">
            @if($prev)
                <a href="{{ nroute('read', ['slug' => $prev->slug]) }}" class="rd-btn-prev" data-rd-nav-btn>
                    <i class="fas fa-arrow-left" aria-hidden="true"></i>
                    <span>{{ __('Previous chapter') }}</span>
                    <span class="rd-nav-spin" aria-hidden="true"></span>
                </a>
            @endif
            @if($next)
                <a href="{{ nroute('read', ['slug' => $next->slug]) }}" class="rd-btn-continue" data-rd-nav-btn>
                    <span>{{ __('Next chapter') }}</span>
                    <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    <span class="rd-nav-spin" aria-hidden="true"></span>
                </a>
            @else
                <a href="{{ nroute('home') }}" class="rd-btn-continue" data-rd-nav-btn>
                    <span>{{ __('Completed this story · Explore more stories') }}</span>
                    <span class="rd-nav-spin" aria-hidden="true"></span>
                </a>
            @endif
        </div>

        {{-- Per-Chapter Threaded Comments Section --}}
        <section class="rd-comments" id="comments"
                 data-index-url="{{ route('nahau.comments.index', $story->id) }}"
                 data-store-url="{{ route('nahau.comments.store', $story->id) }}"
                 data-react-base="{{ url('/api/comments') }}"
                 data-csrf="{{ csrf_token() }}">
            <div class="rd-comments-card">
                <div class="rd-cm-head">
                    <h3 class="rd-cm-title">
                        {{ __('Comments') }} (<span id="rd-comments-heading-count">{{ $commentsFormatted }}</span>)
                    </h3>
                    <div class="rd-cm-sort" role="group" aria-label="{{ __('Sort comments') }}">
                        <button type="button" class="rd-cm-sort-btn" data-cm-sort="popular" aria-pressed="false">
                            <i class="fas fa-chart-line" aria-hidden="true"></i>
                            <span>{{ __('Popular') }}</span>
                        </button>
                        <button type="button" class="rd-cm-sort-btn is-active" data-cm-sort="newest" aria-pressed="true">
                            <i class="far fa-calendar-alt" aria-hidden="true"></i>
                            <span>{{ __('Newest') }}</span>
                        </button>
                    </div>
                </div>

                {{-- Modern Comment Composer --}}
                <form id="rd-comment-form" class="rd-cm-composer-row" action="{{ route('nahau.comments.store', $story->id) }}" method="POST">
                    @csrf
                    <div class="rd-cm-avatar rd-cm-avatar--me" aria-hidden="true">
                        @if($userPhoto)
                            <img src="{{ $userPhoto }}" alt="{{ $userName }}">
                        @else
                            <span>{{ $userInitials }}</span>
                        @endif
                    </div>
                    <div class="rd-cm-composer-box">
                        <textarea name="comment" id="rd-comment-input" class="rd-cm-textarea" rows="3" maxlength="2000" placeholder="{{ __('Write your comments here...') }}" required></textarea>
                        <button type="submit" class="rd-cm-send" id="rd-comment-send" title="{{ __('Post comment') }}" aria-label="{{ __('Post comment') }}">
                            <span class="rd-cm-send-icon"><i class="fas fa-paper-plane" aria-hidden="true"></i></span>
                            <span class="rd-cm-spinner" aria-hidden="true"></span>
                        </button>
                    </div>
                </form>

                {{-- Threaded Comments List (6 initial, +6 via More button) --}}
                <div class="rd-cm-list" id="rd-comment-list">
                    @if(empty($commentsPayload['comments']))
                        <p class="rd-cm-empty">{{ __('No comments yet. Be the first to share your thoughts!') }}</p>
                    @endif
                </div>

                {{-- Load More Button (shows when chapter has > 6 top-level comments) --}}
                <div class="rd-cm-more-wrap" id="rd-comments-more-wrap" @if(empty($commentsPayload['has_more'])) hidden @endif>
                    <button type="button" class="rd-cm-more-btn" id="rd-comments-more">
                        <span class="rd-cm-more-label">{{ __('More comments') }}</span>
                        <span class="rd-cm-spinner" aria-hidden="true"></span>
                    </button>
                </div>
            </div>
        </section>
        <script type="application/json" id="rd-comments-bootstrap">{!! json_encode($commentsPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>

        {{-- Recommendations Shelf ("You may also like") --}}
        @if($recommended->isNotEmpty())
        <section class="rd-recommendations">
            <h3>{{ __('You may also like') }}</h3>
            <div class="rd-recs-grid">
                @foreach($recommended as $rc)
                    @php
                        $recBookTitle = Stories::title($rc);
                        $recCover = $rc->series_cover ? media_url($rc->series_cover) : nimage($rc);
                        $recUrl = nroute('read', ['slug' => $rc->slug]);
                    @endphp
                    <a href="{{ $recUrl }}" class="rd-rec-card" title="{{ $recBookTitle }}">
                        <div class="rd-rec-cover">
                            @if($recCover)
                                <img src="{{ $recCover }}" alt="{{ $recBookTitle }}" loading="lazy">
                            @else
                                <div class="rd-rec-fallback">
                                    <svg class="rd-rec-fallback-icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                                    </svg>
                                    <div class="rd-rec-fallback-title">{{ $recBookTitle }}</div>
                                </div>
                            @endif
                        </div>
                        <div class="rd-rec-title">{{ $recBookTitle }}</div>
                        <div class="rd-rec-author">{{ Stories::authorName($rc) }}</div>
                    </a>
                @endforeach
            </div>
        </section>
        @endif
    </main>
</div>

{{-- Floating Mini Audio Control Dock (pause/resume anytime while scrolled down) --}}
<div class="rd-au-float" id="rd-au-float" aria-hidden="true">
    <button type="button" class="rd-au-float-play" id="rd-au-float-play" aria-label="{{ __('Play / Pause chapter audio') }}">
        <i class="fas fa-pause" id="rd-au-float-icon" aria-hidden="true"></i>
    </button>
    <div class="rd-au-float-mid">
        <span class="rd-au-float-time" id="rd-au-float-cur">0:00</span>
        <input type="range" class="rd-au-scrub" id="rd-au-float-scrub" min="0" max="100" step="0.1" value="0" aria-label="{{ __('Audio progress') }}">
        <span class="rd-au-float-time" id="rd-au-float-dur">0:00</span>
    </div>
    <button type="button" class="rd-au-float-jump" id="rd-au-float-jump" title="{{ __('Scroll to spoken word') }}">
        <i class="fas fa-crosshairs" aria-hidden="true"></i>
    </button>
</div>

{{-- Reading Settings Drawer --}}
<div class="rd-scrim" data-rd-close hidden></div>
<aside class="rd-drawer" id="rd-drawer" role="dialog" aria-modal="true" aria-labelledby="rd-set-h" aria-hidden="true" inert>
    <div class="rd-drawer-head">
        <h2 id="rd-set-h">{{ __('Reading settings') }}</h2>
        <button type="button" class="rd-x" data-rd-close aria-label="{{ __('Close') }}">
            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </button>
    </div>

    <div class="rd-set" id="rd-lang-set">
        <div class="rd-label">
            <span>{{ __('Language') }}</span>
            <output id="rd-lang-out">{{ $availableLanguages[$activeLang]['name'] ?? strtoupper($activeLang) }}</output>
        </div>
        <div class="rd-lang-grid" role="radiogroup" aria-label="{{ __('Reading language') }}">
            @foreach($availableLanguages as $lCode => $lInfo)
                <button type="button"
                        role="radio"
                        class="rd-lang-opt"
                        data-rd-lang="{{ $lCode }}"
                        aria-checked="{{ $lCode === $activeLang ? 'true' : 'false' }}">
                    <span>{{ $lInfo['name'] }}</span>
                    @if(!empty($publishedAudiosByLang[$lCode]))
                        <i class="fas fa-headphones" title="{{ __('Audio available') }}" aria-hidden="true"></i>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    <div class="rd-set">
        <div class="rd-label"><span>{{ __('Text size') }}</span><output id="rd-size-out">18.5 px</output></div>
        <div class="rd-size">
            <button type="button" data-rd-size="-1" aria-label="{{ __('Smaller text') }}"><span style="font-size:14px">A</span></button>
            <input type="range" id="rd-size" min="15" max="44" step="1" value="18" aria-label="{{ __('Text size') }}">
            <button type="button" data-rd-size="1" aria-label="{{ __('Larger text') }}"><span style="font-size:24px">A</span></button>
        </div>
    </div>

    <div class="rd-set">
        <div class="rd-label"><span>{{ __('Theme') }}</span></div>
        <div class="rd-themes" role="radiogroup" aria-label="{{ __('Theme') }}">
            <button type="button" role="radio" data-rd-theme="light" class="t-light"><i></i><span>{{ __('Light') }}</span></button>
            <button type="button" role="radio" data-rd-theme="sepia" class="t-sepia"><i></i><span>{{ __('Sepia') }}</span></button>
            <button type="button" role="radio" data-rd-theme="dark" class="t-dark"><i></i><span>{{ __('Dark') }}</span></button>
            <button type="button" role="radio" data-rd-theme="moon" class="t-moon" style="--img:url('{{ asset('uploads/images/nahau/theme_moon.jpg') }}')"><i></i><span>{{ __('Moon') }}</span></button>
            <button type="button" role="radio" data-rd-theme="stars" class="t-stars" style="--img:url('{{ asset('uploads/images/nahau/theme_stars.jpg') }}')"><i></i><span>{{ __('Stars') }}</span></button>
            <button type="button" role="radio" data-rd-theme="cliff" class="t-cliff" style="--img:url('{{ asset('uploads/images/nahau/theme_cliff.jpg') }}')"><i></i><span>{{ __('Cliff') }}</span></button>
        </div>
    </div>

    <div class="rd-set">
        <div class="rd-label"><span>{{ __('Font') }}</span></div>
        <div class="rd-seg" role="radiogroup" aria-label="{{ __('Font') }}">
            <button type="button" role="radio" data-rd-font="serif">{{ __('Serif') }}</button>
            <button type="button" role="radio" data-rd-font="sans">{{ __('Sans') }}</button>
        </div>
    </div>

    <div class="rd-set">
        <div class="rd-label"><span>{{ __('Line spacing') }}</span></div>
        <div class="rd-seg" role="radiogroup" aria-label="{{ __('Line spacing') }}">
            <button type="button" role="radio" data-rd-lh="1.55">{{ __('Tight') }}</button>
            <button type="button" role="radio" data-rd-lh="1.85">{{ __('Normal') }}</button>
            <button type="button" role="radio" data-rd-lh="2.1">{{ __('Loose') }}</button>
        </div>
    </div>

    <div class="rd-set">
        <div class="rd-label"><span>{{ __('Page width') }}</span></div>
        <div class="rd-seg" role="radiogroup" aria-label="{{ __('Page width') }}">
            <button type="button" role="radio" data-rd-width="narrow">{{ __('Narrow') }}</button>
            <button type="button" role="radio" data-rd-width="medium">{{ __('Medium') }}</button>
            <button type="button" role="radio" data-rd-width="wide">{{ __('Wide') }}</button>
        </div>
    </div>

    <div class="rd-set"><button type="button" class="rd-reset" data-rd-reset>{{ __('Reset to default') }}</button></div>
</aside>

<script src="{{ asset('frontend/js/nahau-reader.js') . '?v=' . @filemtime(public_path('frontend/js/nahau-reader.js')) }}" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Chapters Dropdown Toggle
    const trigger = document.getElementById('rd-chapters-trigger');
    const dropdown = document.getElementById('rd-chapters-dropdown');

    if (trigger && dropdown) {
        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            const isOpen = dropdown.classList.toggle('is-open');
            trigger.classList.toggle('is-open', isOpen);
            trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function(e) {
            if (!dropdown.contains(e.target) && !trigger.contains(e.target)) {
                dropdown.classList.remove('is-open');
                trigger.classList.remove('is-open');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // Profile Dropdown Toggle
    const profileBtn = document.getElementById('rd-profile-btn');
    const profileDropdown = document.getElementById('rd-profile-dropdown');
    if (profileBtn && profileDropdown) {
        profileBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            const isOpen = profileDropdown.classList.toggle('is-open');
            profileBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function(e) {
            if (!profileDropdown.contains(e.target) && !profileBtn.contains(e.target)) {
                profileDropdown.classList.remove('is-open');
                profileBtn.setAttribute('aria-expanded', 'false');
            }
        });

        const settingsItem = document.getElementById('rd-pd-open-settings');
        if (settingsItem) {
            settingsItem.addEventListener('click', function() {
                profileDropdown.classList.remove('is-open');
                profileBtn.setAttribute('aria-expanded', 'false');
                const drawerBtn = document.querySelector('[data-rd-open]');
                if (drawerBtn) drawerBtn.click();
            });
        }
    }

    // Chapter navigation buttons spinner (Previous chapter, Next chapter, Completed story)
    document.querySelectorAll('[data-rd-nav-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            btn.classList.add('is-loading');
        });
    });
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('[data-rd-nav-btn].is-loading').forEach(function (btn) {
            btn.classList.remove('is-loading');
        });
    });

    // Copy link button (FontAwesome link -> check feedback)
    const copyBtn = document.getElementById('btn-copy-link');
    if (copyBtn) {
        copyBtn.addEventListener('click', function() {
            const icon = copyBtn.querySelector('i');
            navigator.clipboard.writeText(window.location.href).then(() => {
                copyBtn.classList.add('is-copied');
                if (icon) icon.className = 'fas fa-check';
                setTimeout(() => {
                    copyBtn.classList.remove('is-copied');
                    if (icon) icon.className = 'fas fa-link';
                }, 2000);
            }).catch(() => {});
        });
    }

    // 6. Per-Chapter Threaded Comments Controller (Popular/Newest, Like/Dislike, Reply, See Replies, +6 More)
    (function initChapterComments() {
        const sec = document.getElementById('comments');
        const listEl = document.getElementById('rd-comment-list');
        const formEl = document.getElementById('rd-comment-form');
        const inputEl = document.getElementById('rd-comment-input');
        const sendBtn = document.getElementById('rd-comment-send');
        const moreWrap = document.getElementById('rd-comments-more-wrap');
        const moreBtn = document.getElementById('rd-comments-more');
        const headingCount = document.getElementById('rd-comments-heading-count');
        const headerCount = document.getElementById('rd-header-comments-count');
        const sortBtns = Array.from(document.querySelectorAll('[data-cm-sort]'));
        const bootEl = document.getElementById('rd-comments-bootstrap');
        if (!sec || !listEl || !bootEl) return;

        const indexUrl = sec.getAttribute('data-index-url');
        const storeUrl = sec.getAttribute('data-store-url');
        const reactBase = sec.getAttribute('data-react-base');
        const csrfToken = sec.getAttribute('data-csrf');
        const currentUserAvatar = @json($userPhoto);
        const currentUserInitial = @json($userInitials);

        const i18n = {
            empty: @json(__('No comments yet. Be the first to share your thoughts!')),
            reply: @json(__('Reply')),
            replyPlaceholder: @json(__('Write a reply...')),
            cancel: @json(__('Cancel')),
            seeOneReply: @json(__('See 1 Reply')),
            seeReplies: @json(__('See :count Replies')),
            hideReplies: @json(__('Hide replies')),
            more: @json(__('More comments')),
            postErr: @json(__('Could not post your comment. Please try again.'))
        };

        let state = {
            sort: 'newest',
            total_comments: 0,
            comments: [],
            next_offset: 0,
            has_more: false,
            expanded: new Set(),
            replyingTo: null
        };

        try {
            const initData = JSON.parse(bootEl.textContent || '{}');
            state.sort = initData.sort || 'newest';
            state.total_comments = Number(initData.total_comments || 0);
            state.comments = Array.isArray(initData.comments) ? initData.comments : [];
            state.next_offset = Number(initData.next_offset || state.comments.length);
            state.has_more = Boolean(initData.has_more);
        } catch (e) {}

        function fmtCount(n) {
            n = Number(n || 0);
            if (n >= 1000000) return (n / 1000000).toFixed(1).replace(/\.0$/, '') + 'M';
            if (n >= 1000) return (n / 1000).toFixed(1).replace(/\.0$/, '') + 'K';
            return String(n);
        }

        function esc(str) {
            return String(str == null ? '' : str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function syncCounts(total) {
            state.total_comments = Number(total || 0);
            const txt = fmtCount(state.total_comments);
            if (headingCount) headingCount.textContent = txt;
            if (headerCount) headerCount.textContent = txt;
        }

        function avatarHtml(photo, initial, name, small) {
            const cls = small ? 'rd-cm-avatar rd-cm-avatar--sm' : 'rd-cm-avatar';
            if (photo) {
                return '<div class="' + cls + '"><img src="' + esc(photo) + '" alt="' + esc(name) + '" loading="lazy"></div>';
            }
            return '<div class="' + cls + '"><span>' + esc(initial || 'R') + '</span></div>';
        }

        function reactionBarHtml(item, allowReply) {
            const liked = item.my_reaction === 'like';
            const disliked = item.my_reaction === 'dislike';
            const likeIcon = liked ? 'fas fa-thumbs-up' : 'far fa-thumbs-up';
            const dislikeIcon = disliked ? 'fas fa-thumbs-down' : 'far fa-thumbs-down';
            let html = '<div class="rd-cm-actions">';
            html += '<button type="button" class="rd-cm-act-btn rd-cm-like' + (liked ? ' is-active' : '') + '" data-cm-react="like" data-cm-id="' + item.id + '" aria-pressed="' + (liked ? 'true' : 'false') + '">'
                + '<i class="' + likeIcon + '" aria-hidden="true"></i>'
                + '<span class="rd-cm-act-count">' + Number(item.likes_count || 0) + '</span>'
                + '</button>';
            html += '<button type="button" class="rd-cm-act-btn rd-cm-dislike' + (disliked ? ' is-active' : '') + '" data-cm-react="dislike" data-cm-id="' + item.id + '" aria-pressed="' + (disliked ? 'true' : 'false') + '">'
                + '<i class="' + dislikeIcon + '" aria-hidden="true"></i>'
                + '<span class="rd-cm-act-count">' + Number(item.dislikes_count || 0) + '</span>'
                + '</button>';
            if (allowReply) {
                html += '<button type="button" class="rd-cm-act-btn rd-cm-reply-btn" data-cm-reply="' + item.id + '">'
                    + '<i class="far fa-comment-alt" aria-hidden="true"></i>'
                    + '<span>' + esc(i18n.reply) + '</span>'
                    + '</button>';
            }
            html += '</div>';
            return html;
        }

        function renderItem(c) {
            const replies = Array.isArray(c.replies) ? c.replies : [];
            const repliesCount = replies.length;
            const isExpanded = state.expanded.has(c.id);
            const isReplying = state.replyingTo === c.id;

            let html = '<article class="rd-cm-item" data-cm-item="' + c.id + '">';
            html += avatarHtml(c.avatar, c.initial, c.name, false);
            html += '<div class="rd-cm-main">';
            html += '<div class="rd-cm-meta"><span class="rd-cm-author">' + esc(c.name) + '</span><span class="rd-cm-date">' + esc(c.date_label) + '</span></div>';
            html += '<p class="rd-cm-text">' + esc(c.comment) + '</p>';
            html += reactionBarHtml(c, true);

            if (isReplying) {
                html += '<form class="rd-cm-reply-form" data-cm-reply-form="' + c.id + '">'
                    + avatarHtml(currentUserAvatar, currentUserInitial, 'You', true)
                    + '<div class="rd-cm-reply-box">'
                    + '<textarea class="rd-cm-reply-input" rows="2" maxlength="2000" placeholder="' + esc(i18n.replyPlaceholder) + '" required></textarea>'
                    + '<div class="rd-cm-reply-bar">'
                    + '<button type="button" class="rd-cm-reply-cancel" data-cm-reply-cancel>' + esc(i18n.cancel) + '</button>'
                    + '<button type="submit" class="rd-cm-send rd-cm-send--sm" aria-label="' + esc(i18n.reply) + '"><span class="rd-cm-send-icon"><i class="fas fa-paper-plane" aria-hidden="true"></i></span><span class="rd-cm-spinner" aria-hidden="true"></span></button>'
                    + '</div>'
                    + '</div>'
                    + '</form>';
            }

            if (repliesCount > 0) {
                const toggleLabel = isExpanded
                    ? i18n.hideReplies
                    : (repliesCount === 1 ? i18n.seeOneReply : i18n.seeReplies.replace(':count', String(repliesCount)));
                const caretCls = isExpanded ? 'fas fa-caret-up' : 'fas fa-caret-down';
                html += '<button type="button" class="rd-cm-replies-toggle" data-cm-toggle-replies="' + c.id + '" aria-expanded="' + (isExpanded ? 'true' : 'false') + '">'
                    + '<i class="' + caretCls + '" aria-hidden="true"></i>'
                    + '<span>' + esc(toggleLabel) + '</span>'
                    + '</button>';

                if (isExpanded) {
                    html += '<div class="rd-cm-replies">';
                    replies.forEach(function(rp) {
                        html += '<div class="rd-cm-reply-item" data-cm-item="' + rp.id + '">';
                        html += avatarHtml(rp.avatar, rp.initial, rp.name, true);
                        html += '<div class="rd-cm-main">';
                        html += '<div class="rd-cm-meta"><span class="rd-cm-author">' + esc(rp.name) + '</span><span class="rd-cm-date">' + esc(rp.date_label) + '</span></div>';
                        html += '<p class="rd-cm-text">' + esc(rp.comment) + '</p>';
                        html += reactionBarHtml(rp, false);
                        html += '</div></div>';
                    });
                    html += '</div>';
                }
            }

            html += '</div></article>';
            return html;
        }

        function render() {
            if (!state.comments.length) {
                listEl.innerHTML = '<p class="rd-cm-empty">' + esc(i18n.empty) + '</p>';
            } else {
                listEl.innerHTML = state.comments.map(renderItem).join('');
            }
            if (moreWrap) {
                moreWrap.hidden = !state.has_more;
            }
            sortBtns.forEach(function(btn) {
                const active = btn.getAttribute('data-cm-sort') === state.sort;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            syncCounts(state.total_comments);
        }

        function findCommentById(id) {
            id = Number(id);
            for (let i = 0; i < state.comments.length; i++) {
                if (state.comments[i].id === id) return state.comments[i];
                const reps = state.comments[i].replies || [];
                for (let j = 0; j < reps.length; j++) {
                    if (reps[j].id === id) return reps[j];
                }
            }
            return null;
        }

        async function fetchPage(sort, offset, append) {
            const url = indexUrl + '?sort=' + encodeURIComponent(sort) + '&offset=' + encodeURIComponent(offset) + '&limit=6';
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error('Load failed');
            const data = await res.json();
            state.sort = data.sort || sort;
            state.total_comments = Number(data.total_comments || 0);
            state.next_offset = Number(data.next_offset || 0);
            state.has_more = Boolean(data.has_more);
            if (append) {
                const seen = new Set(state.comments.map(c => c.id));
                (data.comments || []).forEach(c => { if (!seen.has(c.id)) state.comments.push(c); });
            } else {
                state.comments = Array.isArray(data.comments) ? data.comments : [];
            }
            render();
        }

        // Submit top-level comment
        if (formEl && inputEl && sendBtn) {
            inputEl.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                    e.preventDefault();
                    formEl.requestSubmit();
                }
            });
            formEl.addEventListener('submit', async function(e) {
                e.preventDefault();
                const text = (inputEl.value || '').trim();
                if (!text || sendBtn.disabled) return;
                sendBtn.disabled = true;
                sendBtn.classList.add('is-loading');
                try {
                    const res = await fetch(storeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ comment: text })
                    });
                    if (!res.ok) throw new Error('Post failed');
                    const data = await res.json();
                    if (data && data.comment) {
                        inputEl.value = '';
                        state.comments.unshift(data.comment);
                        state.next_offset += 1;
                        syncCounts(data.total_comments);
                        render();
                    }
                } catch (err) {
                    alert(i18n.postErr);
                } finally {
                    sendBtn.disabled = false;
                    sendBtn.classList.remove('is-loading');
                }
            });
        }

        // Sort toggle (Popular / Newest)
        sortBtns.forEach(function(btn) {
            btn.addEventListener('click', async function() {
                const targetSort = btn.getAttribute('data-cm-sort');
                if (!targetSort || targetSort === state.sort) return;
                state.sort = targetSort;
                render();
                try {
                    await fetchPage(targetSort, 0, false);
                } catch (err) {}
            });
        });

        // Load More (+6) button with spinner-only loading state
        if (moreBtn) {
            moreBtn.addEventListener('click', async function() {
                if (moreBtn.disabled) return;
                moreBtn.disabled = true;
                moreBtn.classList.add('is-loading');
                try {
                    await fetchPage(state.sort, state.next_offset, true);
                } catch (err) {
                } finally {
                    moreBtn.disabled = false;
                    moreBtn.classList.remove('is-loading');
                }
            });
        }

        // Delegated clicks: Like / Dislike, Reply toggle, Cancel reply, See Replies toggle
        listEl.addEventListener('click', async function(e) {
            const reactBtn = e.target.closest('[data-cm-react]');
            if (reactBtn) {
                const id = Number(reactBtn.getAttribute('data-cm-id'));
                const reaction = reactBtn.getAttribute('data-cm-react');
                if (!id || !reaction || reactBtn.disabled) return;
                reactBtn.disabled = true;
                try {
                    const res = await fetch(reactBase + '/' + id + '/react', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ reaction: reaction })
                    });
                    if (res.ok) {
                        const data = await res.json();
                        const item = findCommentById(id);
                        if (item) {
                            item.likes_count = Number(data.likes_count || 0);
                            item.dislikes_count = Number(data.dislikes_count || 0);
                            item.my_reaction = data.my_reaction || null;
                            render();
                        }
                    }
                } catch (err) {
                } finally {
                    reactBtn.disabled = false;
                }
                return;
            }

            const replyBtn = e.target.closest('[data-cm-reply]');
            if (replyBtn) {
                const id = Number(replyBtn.getAttribute('data-cm-reply'));
                state.replyingTo = (state.replyingTo === id) ? null : id;
                render();
                if (state.replyingTo) {
                    const ta = listEl.querySelector('[data-cm-reply-form="' + id + '"] textarea');
                    if (ta) ta.focus();
                }
                return;
            }

            if (e.target.closest('[data-cm-reply-cancel]')) {
                state.replyingTo = null;
                render();
                return;
            }

            const toggleBtn = e.target.closest('[data-cm-toggle-replies]');
            if (toggleBtn) {
                const id = Number(toggleBtn.getAttribute('data-cm-toggle-replies'));
                if (state.expanded.has(id)) {
                    state.expanded.delete(id);
                } else {
                    state.expanded.add(id);
                }
                render();
            }
        });

        // Delegated submit for inline reply forms
        listEl.addEventListener('submit', async function(e) {
            const rForm = e.target.closest('[data-cm-reply-form]');
            if (!rForm) return;
            e.preventDefault();
            const parentId = Number(rForm.getAttribute('data-cm-reply-form'));
            const ta = rForm.querySelector('textarea');
            const submitBtn = rForm.querySelector('button[type="submit"]');
            const text = (ta ? ta.value : '').trim();
            if (!text || !parentId || (submitBtn && submitBtn.disabled)) return;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('is-loading');
            }
            try {
                const res = await fetch(storeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ comment: text, parent_id: parentId })
                });
                if (!res.ok) throw new Error('Reply failed');
                const data = await res.json();
                if (data && data.comment) {
                    const parent = state.comments.find(c => c.id === parentId);
                    if (parent) {
                        if (!Array.isArray(parent.replies)) parent.replies = [];
                        parent.replies.push(data.comment);
                        parent.replies_count = parent.replies.length;
                    }
                    state.expanded.add(parentId);
                    state.replyingTo = null;
                    syncCounts(data.total_comments);
                    render();
                }
            } catch (err) {
                alert(i18n.postErr);
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('is-loading');
                }
            }
        });

        render();
    })();

    // 6b. Reading Language Switcher & Synchronized Chapter Audio Player (faded-red word highlight)
    (function initLanguageAndAudio() {
        const langs = @json($availableLanguages);
        const audios = @json($publishedAudiosByLang);
        let activeLang = @json($activeLang);

        const titleEl = document.getElementById('rd-chapter-title');
        const bodyEl = document.getElementById('rd-body-text');
        const langOut = document.getElementById('rd-lang-out');
        const langBtns = Array.from(document.querySelectorAll('[data-rd-lang]'));

        const audioWrap = document.getElementById('rd-audio-wrap');
        const audioEl = document.getElementById('rd-chapter-audio');
        const playBtn = document.getElementById('rd-au-play');
        const playIcon = document.getElementById('rd-au-play-icon');
        const langLbl = document.getElementById('rd-au-lang-label');
        const scrubEl = document.getElementById('rd-au-scrub');
        const curEl = document.getElementById('rd-au-cur');
        const durEl = document.getElementById('rd-au-dur');
        const speedBtn = document.getElementById('rd-au-speed');
        const muteBtn = document.getElementById('rd-au-mute');

        const floatDock = document.getElementById('rd-au-float');
        const floatPlayBtn = document.getElementById('rd-au-float-play');
        const floatPlayIcon = document.getElementById('rd-au-float-icon');
        const floatCurEl = document.getElementById('rd-au-float-cur');
        const floatDurEl = document.getElementById('rd-au-float-dur');
        const floatScrubEl = document.getElementById('rd-au-float-scrub');
        const floatJumpBtn = document.getElementById('rd-au-float-jump');

        const speeds = [1, 1.15, 1.3, 1.5, 0.85];
        let speedIdx = 0;
        let cues = [];
        let wordSpans = [];
        let cueToSpan = [];
        let activeWordIdx = -1;
        let rafId = null;
        let userScrollHoldUntil = 0;
        let lastAutoScrollAt = 0;

        function markUserScrolling() {
            userScrollHoldUntil = Date.now() + 5500;
        }
        window.addEventListener('wheel', markUserScrolling, { passive: true });
        window.addEventListener('touchstart', markUserScrolling, { passive: true });
        window.addEventListener('touchmove', markUserScrolling, { passive: true });
        window.addEventListener('keydown', function (e) {
            if (['ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' '].includes(e.key)) {
                markUserScrolling();
            }
        }, { passive: true });

        function updateFloatDockVisibility() {
            if (!floatDock || !audioWrap || !audioEl) return;
            const hasAudio = !audioWrap.hidden && Boolean(audioEl.src);
            const isPlayingOrMid = !audioEl.paused || (audioEl.currentTime > 0 && audioEl.currentTime < (audioEl.duration || 1) - 0.5);
            const barRect = audioWrap.getBoundingClientRect();
            const show = hasAudio && isPlayingOrMid && barRect.bottom < 72;
            floatDock.classList.toggle('is-visible', show);
            floatDock.setAttribute('aria-hidden', show ? 'false' : 'true');
        }
        window.addEventListener('scroll', updateFloatDockVisibility, { passive: true });

        function normWord(s) {
            return String(s || '').toLowerCase().replace(/^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$/gu, '');
        }

        function buildCueToSpanMap() {
            cueToSpan = [];
            if (!cues.length || !wordSpans.length) return;
            if (cues.length === wordSpans.length) {
                for (let i = 0; i < cues.length; i++) cueToSpan[i] = i;
                return;
            }
            // Monotonic token-anchored alignment so DOM word spans ALWAYS stay locked to spoken cue words
            let sIdx = 0;
            for (let cIdx = 0; cIdx < cues.length; cIdx++) {
                const cw = normWord(cues[cIdx].w);
                let matched = -1;
                if (cw) {
                    const lookAhead = Math.min(wordSpans.length - 1, sIdx + 8);
                    for (let j = sIdx; j <= lookAhead; j++) {
                        if (normWord(wordSpans[j].textContent) === cw) {
                            matched = j;
                            break;
                        }
                    }
                }
                if (matched >= 0) {
                    cueToSpan[cIdx] = matched;
                    sIdx = Math.min(wordSpans.length - 1, matched + 1);
                } else {
                    const est = Math.min(wordSpans.length - 1, Math.max(sIdx, Math.round(cIdx * (wordSpans.length - 1) / Math.max(1, cues.length - 1))));
                    cueToSpan[cIdx] = est;
                }
            }
        }

        function fmtTime(sec) {
            sec = Math.max(0, Math.floor(sec || 0));
            const m = Math.floor(sec / 60);
            const s = sec % 60;
            return m + ':' + (s < 10 ? '0' : '') + s;
        }

        function setPlayIcons(playing) {
            const cls = playing ? 'fas fa-pause' : 'fas fa-play';
            if (playIcon) playIcon.className = cls;
            if (floatPlayIcon) floatPlayIcon.className = cls;
        }

        function stopAudio() {
            if (audioEl && !audioEl.paused) audioEl.pause();
            if (rafId) { cancelAnimationFrame(rafId); rafId = null; }
            setPlayIcons(false);
            clearHighlight();
            updateFloatDockVisibility();
        }

        function clearHighlight() {
            if (activeWordIdx >= 0 && wordSpans[activeWordIdx]) {
                wordSpans[activeWordIdx].classList.remove('rd-w-active');
            }
            activeWordIdx = -1;
        }

        // Wrap text nodes inside #rd-body-text into ordered <span class="rd-w"> word spans matching cues 1:1
        function wrapBodyWords() {
            wordSpans = [];
            if (!bodyEl) return;
            // Walk only text nodes not inside script/style/figcaption/svg
            const textNodes = [];
            const walker = document.createTreeWalker(bodyEl, NodeFilter.SHOW_TEXT, {
                acceptNode(node) {
                    if (!node.nodeValue || !node.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
                    const p = node.parentElement;
                    if (!p) return NodeFilter.FILTER_REJECT;
                    if (p.closest('script,style,noscript,svg,figcaption,.rd-w')) return NodeFilter.FILTER_REJECT;
                    return NodeFilter.FILTER_ACCEPT;
                }
            });
            let n;
            while ((n = walker.nextNode())) textNodes.push(n);

            let wi = 0;
            textNodes.forEach(node => {
                const tokens = node.nodeValue.split(/(\s+)/);
                const frag = document.createDocumentFragment();
                tokens.forEach(tok => {
                    if (!tok) return;
                    if (/^\s+$/.test(tok)) {
                        frag.appendChild(document.createTextNode(tok));
                    } else {
                        const sp = document.createElement('span');
                        sp.className = 'rd-w';
                        sp.dataset.wi = String(wi);
                        sp.textContent = tok;
                        const capturedIdx = wi;
                        sp.addEventListener('click', function () {
                            if (!audioEl || !audioEl.src || !cues.length) return;
                            const cue = cues[Math.min(capturedIdx, cues.length - 1)];
                            if (cue) {
                                const dur = audioEl.duration || 0;
                                const cueTotal = Number(cues[cues.length - 1].e || 0);
                                const invScale = (dur > 0 && cueTotal > 0) ? (dur / cueTotal) : 1;
                                audioEl.currentTime = Math.max(0, Number(cue.s || 0) * invScale);
                                if (audioEl.paused) audioEl.play().catch(() => {});
                                syncFrame();
                            }
                        });
                        wordSpans.push(sp);
                        frag.appendChild(sp);
                        wi++;
                    }
                });
                node.parentNode.replaceChild(frag, node);
            });
            buildCueToSpanMap();
        }

        function findCueIndex(scaledT) {
            if (!cues.length) return -1;
            let lo = 0, hi = cues.length - 1, ans = 0;
            while (lo <= hi) {
                const mid = (lo + hi) >> 1;
                if (scaledT < cues[mid].s) {
                    hi = mid - 1;
                } else {
                    ans = mid;
                    lo = mid + 1;
                }
            }
            return ans;
        }

        function syncFrame() {
            if (!audioEl) return;
            const t = audioEl.currentTime || 0;
            const dur = (audioEl.duration && isFinite(audioEl.duration)) ? audioEl.duration : (cues.length ? Number(cues[cues.length - 1].e || 0) : 0);
            const curTxt = fmtTime(t);
            const durTxt = fmtTime(dur);
            if (curEl) curEl.textContent = curTxt;
            if (floatCurEl) floatCurEl.textContent = curTxt;
            if (dur > 0) {
                const pct = Math.min(100, Math.max(0, (t / dur) * 100));
                if (scrubEl) {
                    scrubEl.max = dur;
                    scrubEl.value = t;
                    scrubEl.style.setProperty('--au-pct', pct + '%');
                }
                if (floatScrubEl) {
                    floatScrubEl.max = dur;
                    floatScrubEl.value = t;
                    floatScrubEl.style.setProperty('--au-pct', pct + '%');
                }
                if (durEl) durEl.textContent = durTxt;
                if (floatDurEl) floatDurEl.textContent = durTxt;
            }

            if (cues.length && wordSpans.length) {
                const cueTotal = Number(cues[cues.length - 1].e || 0);
                const scale = (dur > 0 && cueTotal > 0) ? (cueTotal / dur) : 1;
                // Calibrated playback-rate lag compensation keeps highlight dead-on with speaker
                const rate = audioEl.playbackRate || 1;
                const effectiveT = Math.max(0, (t - (0.06 * rate)) * scale);
                const idx = findCueIndex(effectiveT);
                const spanIdx = (cueToSpan.length && cueToSpan[idx] !== undefined)
                    ? cueToSpan[idx]
                    : Math.min(wordSpans.length - 1, Math.max(0, Math.round(idx * (wordSpans.length - 1) / Math.max(1, cues.length - 1))));

                if (spanIdx !== activeWordIdx) {
                    if (activeWordIdx >= 0 && wordSpans[activeWordIdx]) {
                        wordSpans[activeWordIdx].classList.remove('rd-w-active');
                    }
                    activeWordIdx = spanIdx;
                    const el = wordSpans[activeWordIdx];
                    if (el) {
                        el.classList.add('rd-w-active');
                        // ONLY gently scroll down if user is NOT manually scrolling AND word went past bottom edge
                        const nowMs = Date.now();
                        if (nowMs > userScrollHoldUntil && (nowMs - lastAutoScrollAt) > 900) {
                            const rect = el.getBoundingClientRect();
                            if (rect.bottom > window.innerHeight - 105 && rect.top > 120) {
                                lastAutoScrollAt = nowMs;
                                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                        }
                    }
                }
            }

            updateFloatDockVisibility();

            if (!audioEl.paused) {
                rafId = requestAnimationFrame(syncFrame);
            }
        }

        function setupAudioForLang(langCode) {
            stopAudio();
            const au = audios[langCode] || null;
            if (!audioWrap || !audioEl) return;

            if (!au) {
                cues = [];
                audioWrap.hidden = true;
                audioEl.removeAttribute('src');
                bodyEl.classList.remove('has-sync-audio');
                return;
            }

            cues = Array.isArray(au.cues) ? au.cues : [];
            audioWrap.hidden = false;
            if (langLbl) langLbl.textContent = au.label || langCode.toUpperCase();
            if (curEl) curEl.textContent = '0:00';
            if (durEl) durEl.textContent = fmtTime(au.duration);
            if (scrubEl) {
                scrubEl.value = 0;
                scrubEl.max = au.duration || 100;
                scrubEl.style.setProperty('--au-pct', '0%');
            }
            audioEl.src = au.url;
            audioEl.playbackRate = speeds[speedIdx];
            audioEl.load();
            bodyEl.classList.add('has-sync-audio');
            wrapBodyWords();
        }

        function applyLanguage(langCode, updateHistory) {
            const info = langs[langCode];
            if (!info) return;
            activeLang = langCode;
            if (titleEl) titleEl.textContent = info.title || '';
            if (bodyEl) bodyEl.innerHTML = info.html || '';
            document.documentElement.lang = langCode === 'sw' ? 'sw' : langCode;
            if (langOut) langOut.textContent = info.name || langCode.toUpperCase();
            langBtns.forEach(b => b.setAttribute('aria-checked', b.getAttribute('data-rd-lang') === langCode ? 'true' : 'false'));
            setupAudioForLang(langCode);

            if (updateHistory && window.history && window.history.replaceState) {
                try {
                    const u = new URL(window.location.href);
                    u.searchParams.set('lang', langCode);
                    window.history.replaceState({}, '', u.toString());
                } catch (e) {}
            }
        }

        langBtns.forEach(btn => {
            btn.addEventListener('click', function () {
                const target = btn.getAttribute('data-rd-lang');
                if (target && target !== activeLang) {
                    applyLanguage(target, true);
                }
            });
        });

        function togglePlayPause() {
            if (!audioEl || !audioEl.src) return;
            if (audioEl.paused) {
                audioEl.play().catch(() => {});
            } else {
                audioEl.pause();
            }
        }

        if (playBtn && audioEl) {
            playBtn.addEventListener('click', togglePlayPause);
            if (floatPlayBtn) floatPlayBtn.addEventListener('click', togglePlayPause);
            if (floatJumpBtn) {
                floatJumpBtn.addEventListener('click', function () {
                    userScrollHoldUntil = 0;
                    if (activeWordIdx >= 0 && wordSpans[activeWordIdx]) {
                        wordSpans[activeWordIdx].scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });
            }
            const audioReported = {};
            function reportAudioEvent(evType) {
                try {
                    const key = activeLang + ':' + evType;
                    if (audioReported[key]) return;
                    audioReported[key] = true;
                    const au = audios[activeLang] || {};
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    fetch('{{ route('engage.audio', ['news' => $story->id]) }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: JSON.stringify({
                            event: evType,
                            lang: activeLang,
                            audio_id: au.id || null,
                            listened: Math.round(audioEl.currentTime || 0),
                            duration: Math.round((audioEl.duration && isFinite(audioEl.duration)) ? audioEl.duration : (au.duration || 0)),
                        }),
                        keepalive: true,
                    }).catch(() => {});
                } catch (e) {}
            }

            audioEl.addEventListener('play', function () {
                setPlayIcons(true);
                updateFloatDockVisibility();
                reportAudioEvent('play');
                rafId = requestAnimationFrame(syncFrame);
            });
            audioEl.addEventListener('timeupdate', function () {
                const dur = audioEl.duration || 0;
                if (dur > 0 && (audioEl.currentTime / dur) >= 0.85) {
                    reportAudioEvent('complete');
                }
            });
            audioEl.addEventListener('pause', function () {
                setPlayIcons(false);
                if (rafId) { cancelAnimationFrame(rafId); rafId = null; }
                updateFloatDockVisibility();
            });
            audioEl.addEventListener('ended', function () {
                setPlayIcons(false);
                if (rafId) { cancelAnimationFrame(rafId); rafId = null; }
                reportAudioEvent('complete');
                clearHighlight();
                updateFloatDockVisibility();
            });
            audioEl.addEventListener('loadedmetadata', function () {
                const durTxt = fmtTime(audioEl.duration);
                if (durEl) durEl.textContent = durTxt;
                if (floatDurEl) floatDurEl.textContent = durTxt;
                if (scrubEl && audioEl.duration) scrubEl.max = audioEl.duration;
                if (floatScrubEl && audioEl.duration) floatScrubEl.max = audioEl.duration;
            });
        }

        if (scrubEl && audioEl) {
            scrubEl.addEventListener('input', function () {
                audioEl.currentTime = Number(scrubEl.value || 0);
                syncFrame();
            });
        }
        if (floatScrubEl && audioEl) {
            floatScrubEl.addEventListener('input', function () {
                audioEl.currentTime = Number(floatScrubEl.value || 0);
                syncFrame();
            });
        }

        if (speedBtn && audioEl) {
            speedBtn.addEventListener('click', function () {
                speedIdx = (speedIdx + 1) % speeds.length;
                audioEl.playbackRate = speeds[speedIdx];
                speedBtn.textContent = speeds[speedIdx] + 'x';
            });
        }

        if (muteBtn && audioEl) {
            muteBtn.addEventListener('click', function () {
                audioEl.muted = !audioEl.muted;
                const ic = muteBtn.querySelector('i');
                if (ic) ic.className = audioEl.muted ? 'fas fa-volume-mute' : 'fas fa-volume-up';
            });
        }

        // Initial audio setup for the active language
        setupAudioForLang(activeLang);
    })();

    // 7. Reading Progress Tracker, Auto-Resume ("pale pale alipoishia") & Reliable Exit Heartbeat
    const savedResumePct = {{ (int) ($resumeProgress ?? 0) }};
    let lastSentPct = savedResumePct;
    let beatTimer = null;
    const beatUrl = "{{ route('engage.beat', $story->id) }}";
    const csrfTok = '{{ csrf_token() }}';

    function currentScrollPct() {
        const docHeight = document.documentElement.scrollHeight - window.innerHeight;
        if (docHeight <= 0) return 10;
        return Math.max(1, Math.min(100, Math.round((window.scrollY / docHeight) * 100)));
    }

    function sendBeat(p, useBeacon) {
        p = Math.max(1, Math.min(100, Math.round(p)));
        if (!useBeacon && p === lastSentPct) return;
        lastSentPct = p;
        if (useBeacon && navigator.sendBeacon) {
            try {
                const fd = new FormData();
                fd.append('_token', csrfTok);
                fd.append('p', String(p));
                navigator.sendBeacon(beatUrl, fd);
                return;
            } catch (e) {}
        }
        fetch(beatUrl, {
            method: 'POST',
            keepalive: !!useBeacon,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfTok
            },
            body: JSON.stringify({ p: p })
        }).catch(function() {});
    }

    // Resume exact scroll spot where reader stopped (e.g., clicked "Continue" from Read Later)
    if (savedResumePct > 5 && savedResumePct < 95) {
        window.addEventListener('load', function() {
            setTimeout(function() {
                const docHeight = document.documentElement.scrollHeight - window.innerHeight;
                if (docHeight > 120) {
                    const targetY = Math.round((savedResumePct / 100) * docHeight);
                    window.scrollTo({ top: targetY, behavior: 'smooth' });
                    const pill = document.createElement('div');
                    pill.textContent = '{{ __("Resumed where you left off") }} (' + savedResumePct + '%)';
                    pill.setAttribute('role', 'status');
                    pill.style.cssText = 'position:fixed;bottom:24px;left:50%;transform:translateX(-50%);background:#111827;color:#fff;padding:10px 18px;border-radius:999px;font-size:13px;font-weight:600;box-shadow:0 8px 24px rgba(0,0,0,0.22);z-index:9999;transition:opacity 0.4s ease;pointer-events:none;';
                    document.body.appendChild(pill);
                    setTimeout(function() { pill.style.opacity = '0'; setTimeout(function() { pill.remove(); }, 450); }, 3200);
                }
            }, 220);
        });
    } else if (savedResumePct === 0) {
        // Initial beat on first read so story is immediately tracked as in-progress
        sendBeat(5, false);
    }

    window.addEventListener('scroll', function() {
        if (beatTimer) clearTimeout(beatTimer);
        beatTimer = setTimeout(function() {
            sendBeat(currentScrollPct(), false);
        }, 800);
    }, { passive: true });

    // Save exact position when user closes tab, switches app on phone, or navigates back
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'hidden') {
            sendBeat(currentScrollPct(), true);
        }
    });
    window.addEventListener('pagehide', function() {
        sendBeat(currentScrollPct(), true);
    });
});
</script>
</body>
</html>

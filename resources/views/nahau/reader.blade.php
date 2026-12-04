<!doctype html>
<html lang="{{ $story->language === 'sw' ? 'sw' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $story->title }} — {{ __('Reading') }} — Nahau Africa</title>
    <meta name="robots" content="noindex">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#ffffff">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Nahau Africa">
    <link rel="apple-touch-icon" href="{{ asset('frontend/img/pwa/icon-192.png') }}">
    <link rel="icon" href="{{ asset('frontend/img/pwa/icon-192.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&family=Source+Serif+4:ital,opsz,wght@0,8..60,400;0,8..60,600;0,8..60,700;1,8..60,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('frontend/css/nahau-reader.css') . '?v=' . @filemtime(public_path('frontend/css/nahau-reader.css')) }}">
</head>
<body class="rd" data-theme="light">
<div class="rd-bg" aria-hidden="true"></div>
<div class="rd-progress" aria-hidden="true"><span></span></div>

@php
    use App\Nahau\Stories;
    use App\Models\NahauSeries;
    $authorName = $author?->name ?? Stories::authorName($story);
    $authorSlug = $author?->slug ?? \Illuminate\Support\Str::slug($authorName);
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
            <img src="{{ asset('adminassets/img/nahau/nahau-brand-logo.png') }}" alt="Nahau Africa">
        </a>

        @if(!$isHero && ($series || $chapters->count() > 1))
            {{-- Chapters Dropdown Selector for stories / novels (omitted for African Heroes) --}}
            <div class="rd-novel-select" id="rd-chapters-trigger" tabindex="0" role="button" aria-haspopup="listbox" aria-expanded="false" title="{{ $bookTitle }}">
                <div class="rd-novel-meta">
                    <div class="rd-novel-title">
                        <span>{{ $bookTitle }}</span>
                        <svg class="rd-chevron" viewBox="0 0 20 20" width="16" height="16" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <div class="rd-novel-author">{{ __('by') }} {{ $authorName }}</div>
                </div>
            </div>

            {{-- Dropdown Menu: Book Name at top, chapters below --}}
            <div class="rd-chapters-dropdown" id="rd-chapters-dropdown" role="listbox" aria-label="{{ $bookTitle }}">
                <div class="rd-cd-header">
                    <span class="rd-cd-book-name" title="{{ $bookTitle }}">{{ $bookTitle }}</span>
                    <a href="{{ $bookDetailsUrl }}" class="rd-cd-booklink">{{ __('Book details') }} →</a>
                </div>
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
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="3"></circle>
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
            </svg>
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
        @endphp

        @if($authUser)
            @php
                $userPhoto = null;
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
                $isStaff = $authUser instanceof \App\Models\User;
                $authorRec = \App\Models\NahauAuthor::where('email', $authUser->email)->first();
                $profileUrl = $authorRec ? nroute('author', ['slug' => $authorRec->slug]) : route('account.profile');
                $dashboardUrl = route('account.dashboard');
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
                        <a href="{{ $profileUrl }}" class="rd-pd-item" role="menuitem">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <span>{{ __('Profile') }}</span>
                        </a>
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

        <a href="{{ $author ? nroute('author', ['slug' => $author->slug]) : '#' }}" class="rd-aside-author">
            {{ __('by') }} {{ $authorName }}
        </a>

        @if($author)
            <button type="button" class="rd-aside-follow {{ $isFollowing ? 'is-following' : '' }}" id="btn-rd-follow" data-url="{{ route('account.follows.toggle', $author->id) }}" data-csrf="{{ csrf_token() }}">
                <span id="txt-rd-follow">{{ $isFollowing ? __('Following') : __('+ Follow') }}</span>
            </button>
        @endif

        {{-- Share Icons --}}
        <div class="rd-aside-shares">
            <a href="https://api.whatsapp.com/send?text={{ rawurlencode($story->title.' - '.url()->current()) }}" target="_blank" rel="noopener" class="rd-share-pill" title="{{ __('Share to WhatsApp') }}">
                <svg viewBox="0 0 24 24"><path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2z"/></svg>
            </a>
            <a href="https://twitter.com/intent/tweet?text={{ rawurlencode($story->title) }}&url={{ rawurlencode(url()->current()) }}" target="_blank" rel="noopener" class="rd-share-pill" title="{{ __('Share to X') }}">
                <svg viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
            </a>
            <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode(url()->current()) }}" target="_blank" rel="noopener" class="rd-share-pill" title="{{ __('Share to Facebook') }}">
                <svg viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
            </a>
            <button type="button" class="rd-share-pill" id="btn-copy-link" title="{{ __('Copy link') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
            </button>
        </div>
    </aside>

    {{-- Center Main Reading Column --}}
    <main class="rd-content">
        {{-- Chapter Title --}}
        <h1 class="rd-chapter-title">{{ $story->title }}</h1>

        {{-- Telemetry Stats Line: Views, Votes, Comments --}}
        <div class="rd-stats-row">
            <span class="rd-stat-item" title="{{ __('Reads / Views') }}">
                <svg viewBox="0 0 24 24"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" stroke-width="2"/></svg>
                <span>{{ $viewersFormatted }}</span>
            </span>

            <span class="rd-stat-item" title="{{ __('Stars') }}">
                <svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span>{{ $votesFormatted }}</span>
            </span>

            <span class="rd-stat-item" title="{{ __('Comments') }}">
                <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span>{{ $commentsFormatted }}</span>
            </span>
        </div>

        {{-- Story Body Content --}}
        <article class="rd-body" id="rd-body-text">
            {!! nclean($story->description) !!}
        </article>

        {{-- Bottom Action: Continue to Next Part --}}
        <div class="rd-footer-cta">
            @if($next)
                <a href="{{ nroute('read', ['slug' => $next->slug]) }}" class="rd-btn-continue">
                    {{ __('Continue to next part') }} →
                </a>
            @else
                <a href="{{ $bookDetailsUrl }}" class="rd-btn-continue">
                    {{ __('Completed this story · Back to book') }}
                </a>
            @endif
        </div>

        {{-- Bottom Actions Row: Create Story & Shares (Vote button removed) --}}
        <div class="rd-footer-actions">
            <div class="rd-fa-left">
                <a href="{{ route('account.mine') }}" class="rd-action-btn rd-btn-create" title="{{ __('Create story') }}">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span>{{ __('Create Story') }}</span>
                </a>
            </div>
            <div class="rd-fa-right">
                <a href="https://api.whatsapp.com/send?text={{ rawurlencode($story->title.' - '.url()->current()) }}" target="_blank" rel="noopener" class="rd-share-pill" title="WhatsApp">
                    <svg viewBox="0 0 24 24"><path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2z"/></svg>
                </a>
                <a href="https://twitter.com/intent/tweet?text={{ rawurlencode($story->title) }}&url={{ rawurlencode(url()->current()) }}" target="_blank" rel="noopener" class="rd-share-pill" title="X">
                    <svg viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                </a>
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode(url()->current()) }}" target="_blank" rel="noopener" class="rd-share-pill" title="Facebook">
                    <svg viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                </a>
            </div>
        </div>

        {{-- Comments Section --}}
        <section class="rd-comments" id="comments">
            <h3>{{ __('Comments') }} ({{ $commentsCount }})</h3>

            {{-- Comment form --}}
            <form action="{{ route('news.comment', $story->id) }}" method="POST" class="rd-comment-form">
                @csrf
                @if(!auth('maanuser')->check())
                    <input type="hidden" name="name" value="Reader">
                    <input type="hidden" name="email" value="reader@nahau.africa">
                @else
                    <input type="hidden" name="name" value="{{ auth('maanuser')->user()->first_name }}">
                    <input type="hidden" name="email" value="{{ auth('maanuser')->user()->email }}">
                @endif
                <input type="text" name="comment" class="rd-comment-input" placeholder="{{ __('Write a comment...') }}" required autocomplete="off">
                <button type="submit" class="rd-comment-send" title="{{ __('Post comment') }}">
                    <svg viewBox="0 0 24 24"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                </button>
            </form>

            {{-- Comments list --}}
            <div class="rd-comment-list">
                @forelse($comments as $c)
                    <div class="rd-comment-item">
                        <div class="rd-comment-avatar">
                            {{ strtoupper(substr($c->name ?: 'U', 0, 1)) }}
                        </div>
                        <div class="rd-comment-body">
                            <div class="rd-comment-meta">
                                <span class="rd-comment-author">{{ $c->name }}</span>
                                <span class="rd-comment-time">{{ $c->created_at ? $c->created_at->diffForHumans() : __('recently') }}</span>
                            </div>
                            <p class="rd-comment-text">{{ $c->comment }}</p>
                        </div>
                    </div>
                @empty
                    <p style="color:var(--rd-muted);font-size:14.5px;padding:12px 0">{{ __('No comments yet. Be the first to share your thoughts!') }}</p>
                @endforelse
            </div>
        </section>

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

{{-- Reading Settings Drawer --}}
<div class="rd-scrim" data-rd-close hidden></div>
<aside class="rd-drawer" id="rd-drawer" role="dialog" aria-modal="true" aria-labelledby="rd-set-h" aria-hidden="true" inert>
    <div class="rd-drawer-head">
        <h2 id="rd-set-h">{{ __('Reading settings') }}</h2>
        <button type="button" class="rd-x" data-rd-close aria-label="{{ __('Close') }}">
            <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </button>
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

    // 2. Follow author toggle
    const followBtn = document.getElementById('btn-rd-follow');
    const followTxt = document.getElementById('txt-rd-follow');
    if (followBtn) {
        followBtn.addEventListener('click', function() {
            const url = this.getAttribute('data-url');
            fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(r => r.json())
            .then(d => {
                if (d.following) {
                    followBtn.classList.add('is-following');
                    if (followTxt) followTxt.textContent = '{{ __("Following") }}';
                } else {
                    followBtn.classList.remove('is-following');
                    if (followTxt) followTxt.textContent = '{{ __("+ Follow") }}';
                }
            })
            .catch(() => {});
        });
    }

    // 5. Copy link button
    const copyBtn = document.getElementById('btn-copy-link');
    if (copyBtn) {
        copyBtn.addEventListener('click', function() {
            navigator.clipboard.writeText(window.location.href).then(() => {
                copyBtn.style.color = '#10b981';
                setTimeout(() => { copyBtn.style.color = ''; }, 2000);
            });
        });
    }

    // 6. Add paragraph comment badges (Wattpad style)
    const paragraphs = document.querySelectorAll('#rd-body-text p');
    paragraphs.forEach((p, idx) => {
        const badge = document.createElement('span');
        badge.className = 'rd-p-comment';
        badge.innerHTML = '<svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg> ' + (idx + 1);
        badge.title = '{{ __("View paragraph comments") }}';
        badge.addEventListener('click', function(e) {
            e.stopPropagation();
            const commentsSec = document.getElementById('comments');
            if (commentsSec) commentsSec.scrollIntoView({ behavior: 'smooth' });
        });
        p.appendChild(badge);
    });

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

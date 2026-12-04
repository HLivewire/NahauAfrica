@extends('nahau.layout')
@section('nx_title'){{ $author->name . ' (@' . $author->slug . ')' }}@endsection
@section('nx_desc'){{ \Illuminate\Support\Str::limit($author->bio ?: __('Author profile and stories on Nahau Africa.'), 180) }}@endsection
@section('nx_image'){{ $author->photo ? media_url($author->photo) : media_url(settings()->logo) }}@endsection
@section('nx_ld')
<script type="application/ld+json">{!! json_encode(array_filter(['@context'=>'https://schema.org','@type'=>'Person','name'=>$author->name,'jobTitle'=>$author->role,'url'=>$author->website]), JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('nx')
@php
    use App\Nahau\Stories;
    $authorPhoto = $author->photo ? media_url($author->photo) : null;
    $authorBanner = $author->cover ? media_url($author->cover) : asset('frontend/img/about/01.jpg');
    $storiesCount = $stories->count();
    $displayFollowers = ncount_format($followersCount);
    $joinedDate = $author->created_at ? $author->created_at->format('F d, Y') : 'January 27, 2020';
    $isAuthorOwner = (auth('maanuser')->check() && auth('maanuser')->user()->email === $author->email) ||
                     (auth('web')->check() && auth('web')->user()->email === $author->email);
@endphp

<div class="nx-author-page">
    {{-- Top Background Hero Banner --}}
    <div class="nx-author-banner" style="background: linear-gradient(rgba(15, 23, 42, 0.72), rgba(15, 23, 42, 0.88)), url('{{ $authorBanner }}') center/cover no-repeat, #1e293b;">
        <div class="nx-author-banner-content">
            {{-- Circular Avatar --}}
            <div class="nx-author-avatar-circle">
                @if($authorPhoto)
                    <img src="{{ $authorPhoto }}" alt="{{ $author->name }}">
                @else
                    <span>{{ strtoupper(substr($author->name, 0, 1)) }}</span>
                @endif
            </div>

            {{-- Display Name --}}
            <h1 class="nx-author-banner-name">{{ $author->name }}</h1>

            {{-- Nickname / Handle --}}
            <div class="nx-author-banner-handle">{{ '@' . $author->slug }}</div>

            {{-- Stats: Works, Reading Lists, Followers --}}
            <div class="nx-author-banner-stats">
                <div class="nx-author-bstat-item">
                    <strong>{{ $storiesCount }}</strong>
                    <span>{{ trans_choice('{1} Work|[2,*] Works', $storiesCount) }}</span>
                </div>
                <div class="nx-author-bstat-item">
                    <strong>{{ $seriesCount > 0 ? $seriesCount : 1 }}</strong>
                    <span>{{ __('Reading Lists') }}</span>
                </div>
                <div class="nx-author-bstat-item">
                    <strong id="stat-followers-count">{{ $displayFollowers }}</strong>
                    <span>{{ __('Followers') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Sub-Navigation Bar: Only "About Me" and "+ Follow" button (no conversations, no following, no dotted button) --}}
    <div class="nx-author-subnav">
        <div class="nx-author-subnav-wrap">
            <div class="nx-author-tabs" role="tablist">
                <a href="#about" class="nx-author-tab active" role="tab" aria-selected="true">{{ __('About Me') }}</a>
            </div>

            <div class="nx-author-actions">
                @if($isAuthorOwner)
                    <a href="{{ route('account.profile') }}" class="nx-btn-edit-profile" title="{{ __('Edit your profile') }}">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 20h9"></path>
                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                        </svg>
                        <span>{{ __('Edit Profile') }}</span>
                    </a>
                @elseif(auth('maanuser')->check())
                    <button type="button" id="btn-author-follow" class="nx-btn-follow {{ $isFollowing ? 'is-following' : '' }}" data-url="{{ route('account.follows.toggle', $author->id) }}" data-csrf="{{ csrf_token() }}">
                        <span id="txt-author-follow">{{ $isFollowing ? __('✓ Following') : __('+ Follow') }}</span>
                    </button>
                @else
                    <a href="{{ route('signin.page') }}" class="nx-btn-follow">
                        <span>{{ __('+ Follow') }}</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Main Profile Grid: Left Sidebar & Right Stories --}}
    <div class="nx-author-grid" id="about">
        {{-- Left Sidebar: About & Metadata --}}
        <aside class="nx-author-sidebar">
            @if($author->role)
            <div class="nx-author-meta-item">
                <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true">
                    <path d="M12 20h9M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>{{ $author->role }}</span>
            </div>
            @endif

            @if($author->country || $author->city)
            <div class="nx-author-meta-item">
                <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="12" cy="10" r="3" stroke-width="2"/>
                </svg>
                <span>{{ $author->country ?: $author->city }}</span>
            </div>
            @endif

            <div class="nx-author-meta-item">
                <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <line x1="16" y1="2" x2="16" y2="6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <line x1="8" y1="2" x2="8" y2="6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <line x1="3" y1="10" x2="21" y2="10" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>{{ __('Joined') }} {{ $joinedDate }}</span>
            </div>

            <div class="nx-author-bio-title">{{ __('About Me') }}</div>
            <p class="nx-author-bio-text">
                {{ $author->bio ?: __('Author sharing captivating African fiction, cultural narratives, and lived experiences on Nahau Africa.') }}
            </p>

            @if($author->website)
            <div style="margin-top:12px">
                <a href="{{ $author->website }}" target="_blank" rel="noopener nofollow" class="nx-link" style="font-size:14px">
                    {{ __('Website') }} ↗
                </a>
            </div>
            @endif

            {{-- Following Section: Full List of All Followed Users on Profile --}}
            <div class="nx-author-following-preview" style="margin-top:24px;padding-top:16px;border-top:1px solid rgba(0,0,0,0.08)">
                <div class="nx-author-following-title" style="font-size:13px;font-weight:700;color:var(--mut, #6B7280);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:12px">
                    {{ __('Following') }} ({{ $followingCount ?? 0 }})
                </div>

                @if(!empty($following) && $following->isNotEmpty())
                    <div style="display:flex;flex-direction:column;gap:10px" id="nxAuthorFollowingList">
                        @foreach($following as $idx => $flw)
                            @php
                                $targetAuthor = $flw->author;
                                $flwUser = $targetAuthor ? \App\Models\Maanuser::where('email', $targetAuthor->email)->first() : null;
                                $flwPhoto = ($targetAuthor && $targetAuthor->photo) ? media_url($targetAuthor->photo) : (($flwUser && $flwUser->photo) ? media_url($flwUser->photo) : null);
                                $flwName = $targetAuthor?->name ?: ($flwUser ? trim($flwUser->first_name . ' ' . $flwUser->last_name) : 'Author');
                                $flwUrl = $targetAuthor ? nroute('author', ['slug' => $targetAuthor->slug]) : '#';
                            @endphp
                            <a href="{{ $flwUrl }}" class="nx-flw-item {{ $idx >= 6 ? 'nx-flw-extra' : '' }}" style="{{ $idx >= 6 ? 'display:none;' : 'display:flex;' }}align-items:center;gap:10px;text-decoration:none;color:inherit;padding:6px 8px;border-radius:10px;transition:background 0.15s ease" onmouseover="this.style.background='rgba(0,0,0,0.04)'" onmouseout="this.style.background='transparent'">
                                <span style="width:36px;height:36px;border-radius:50%;overflow:hidden;flex-shrink:0;background:#111827;color:#fff;display:grid;place-items:center;font-size:13px;font-weight:700">
                                    @if($flwPhoto)
                                        <img src="{{ $flwPhoto }}" alt="{{ $flwName }}" style="width:100%;height:100%;object-fit:cover;display:block">
                                    @else
                                        {{ strtoupper(mb_substr($flwName, 0, 1)) }}
                                    @endif
                                </span>
                                <span style="min-width:0;flex:1">
                                    <strong style="display:block;font-size:13.5px;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $flwName }}</strong>
                                    @if($targetAuthor && $targetAuthor->slug)
                                        <small style="display:block;font-size:11.5px;color:#6B7280">{{ '@' . $targetAuthor->slug }}</small>
                                    @endif
                                </span>
                            </a>
                        @endforeach
                    </div>
                    @if($followingCount > 6)
                        <button type="button" onclick="document.querySelectorAll('#nxAuthorFollowingList .nx-flw-extra').forEach(function(e){e.style.display='flex'});this.remove();" style="margin-top:10px;border:1px solid #E5E7EB;background:#fff;color:#111827;border-radius:999px;padding:6px 14px;font-size:12.5px;font-weight:700;cursor:pointer">
                            {{ __('Show all') }} ({{ $followingCount }})
                        </button>
                    @endif
                @else
                    <p style="font-size:13px;color:var(--mut, #9CA3AF);margin:0">
                        {{ __('Not following anyone yet.') }}
                    </p>
                @endif
            </div>

            {{-- Followers Section: 4 Overlapping Avatar Circles + "and X others" --}}
            @if(isset($followers) && $followers->isNotEmpty())
            <div class="nx-author-following-preview" style="margin-top:18px;padding-top:14px;border-top:1px dashed rgba(0,0,0,0.08)">
                <div class="nx-author-following-title" style="font-size:13px;font-weight:700;color:var(--mut, #6B7280);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:12px">
                    {{ __('Followers') }} ({{ $followersCount }})
                </div>
                <div style="display:flex;align-items:center;flex-wrap:wrap;gap:10px">
                    <div class="nx-stacked-avatars" style="display:flex;align-items:center">
                        @foreach($followers->take(4) as $idx => $flw)
                            @php
                                $flwUser = $flw->maanuser;
                                $flwPhoto = ($flwUser && $flwUser->photo) ? media_url($flwUser->photo) : null;
                                $flwName = $flwUser ? $flwUser->first_name . ' ' . $flwUser->last_name : 'Reader';
                            @endphp
                            <div title="{{ $flwName }}" style="display:inline-block;width:38px;height:38px;border-radius:50%;border:2.5px solid #ffffff;margin-left:{{ $idx > 0 ? '-12px' : '0' }};position:relative;z-index:{{ 5 - $idx }};box-shadow:0 2px 6px rgba(0,0,0,0.18);overflow:hidden;background:#e5e7eb">
                                @if($flwPhoto)
                                    <img src="{{ $flwPhoto }}" alt="{{ $flwName }}" style="width:100%;height:100%;object-fit:cover;display:block">
                                @else
                                    <div style="width:100%;height:100%;display:grid;place-items:center;font-size:13px;font-weight:800;color:#374151;background:#f3f4f6">{{ strtoupper(substr($flwName, 0, 1)) }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    @if($followersCount > 4)
                        <span style="font-size:13.5px;font-weight:700;color:var(--fg, #111827)">
                            {{ __('and') }} {{ $followersCount - 4 }} {{ __('others') }}
                        </span>
                    @endif
                </div>
            </div>
            @endif
        </aside>

        {{-- Right Column: Stories by Author (Initially 3 stories) --}}
        <main class="nx-author-stories-col">
            <div class="nx-author-stories-header">
                <h2>{{ __('Stories by') }} {{ $author->name }}</h2>
                <span>{{ $storiesCount }} {{ trans_choice('{1} Published Story|[2,*] Published Stories', $storiesCount) }}</span>
            </div>

            <div class="nx-author-story-list" id="author-stories-container">
                @forelse($stories as $idx => $s)
                    @php
                        $cover = nimage($s);
                        $storyTitle = $s->series_title ?: $s->title;
                        $sViews = $s->series_id 
                            ? (int) \App\Models\News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')->where('m.series_id', $s->series_id)->sum('viewers')
                            : (int) ($s->viewers ?? 0);
                        $sFavs = $s->series_id
                            ? \App\Models\NahauFavorite::join('nahau_story_meta as m', 'm.news_id', '=', 'nahau_favorites.news_id')->where('m.series_id', $s->series_id)->count()
                            : \App\Models\NahauFavorite::where('news_id', $s->id)->count();
                        $sParts = $s->series_id
                            ? \App\Models\NahauStoryMeta::where('series_id', $s->series_id)->count()
                            : 1;
                        $partsLabel = $sParts . ' ' . ($sParts === 1 ? __('part') : __('parts'));
                        $sDesc = $s->series_description ?: Stories::dek($s);
                        $sStoryUrl = Stories::url($s);
                        $isExtra = ($idx >= 3);
                    @endphp
                    <article class="nx-author-story-card {{ $isExtra ? 'nx-story-extra' : '' }}" @if($isExtra) style="display:none;" @endif>
                        {{-- Book Cover --}}
                        <div class="nx-author-sc-cover">
                            @if($cover)
                                <img src="{{ $cover }}" alt="{{ $storyTitle }}" loading="lazy">
                            @else
                                <div class="nx-author-sc-cover-ph">
                                    {{ strtoupper(substr($storyTitle, 0, 1)) }}
                                </div>
                            @endif
                        </div>

                        {{-- Story Info --}}
                        <div class="nx-author-sc-info">
                            <h3 class="nx-author-sc-title">
                                <a href="{{ $sStoryUrl }}">{{ $storyTitle }}</a>
                            </h3>

                            <div class="nx-author-sc-stats">
                                <span class="nx-author-sc-stat" title="{{ __('Reads / Views') }}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" stroke-width="2"/></svg>
                                    <span>{{ ncount_format($sViews) }}</span>
                                </span>
                                <span class="nx-author-sc-stat" title="{{ __('Stars / Votes') }}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    <span>{{ ncount_format($sFavs) }}</span>
                                </span>
                                <span class="nx-author-sc-stat" title="{{ __('Parts / Chapters') }}">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><polyline points="14 2 14 8 20 8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><line x1="16" y1="13" x2="8" y2="13" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><line x1="16" y1="17" x2="8" y2="17" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    <span>{{ $partsLabel }}</span>
                                </span>
                            </div>

                            <p class="nx-author-sc-desc">
                                {{ $sDesc }}
                            </p>
                        </div>
                    </article>
                @empty
                    <p class="nx-empty" style="padding:30px;background:#fff;border-radius:12px;border:1px solid #e5e7eb">
                        {{ __('No published stories yet by this author.') }}
                    </p>
                @endforelse
            </div>

            {{-- Load More Stories Button (Shows more stories if > 3) --}}
            @if($storiesCount > 3)
            <div class="nx-author-more-wrap">
                <button type="button" id="btn-load-more-stories" class="nx-author-btn-more">
                    {{ __('More stories') }} ↓
                </button>
            </div>
            @endif
        </main>
    </div>

    {{-- Bottom Section: People following (Title without count, 5 initially with More button) --}}
    <section class="nx-author-followers-sec" id="following-sec">
        <h3>{{ __('People following') }} {{ $author->name }}</h3>
        <div class="nx-author-followers-grid" id="author-followers-container">
            @forelse($followers as $fIdx => $flw)
                @php
                    $u = $flw->maanuser;
                    $flwName = $u ? trim($u->first_name . ' ' . $u->last_name) : 'Reader';
                    $flwHandle = $u ? strtolower($u->first_name . $u->id) : 'reader';
                    $initial = strtoupper(substr($flwName, 0, 1));
                    $flwPhoto = ($u && $u->photo) ? media_url($u->photo) : null;
                    $isFlwExtra = ($fIdx >= 5);
                @endphp
                <div class="nx-author-follower-card {{ $isFlwExtra ? 'nx-flw-extra' : '' }}" @if($isFlwExtra) style="display:none;" @endif>
                    <div class="nx-author-flw-avatar" style="overflow:hidden">
                        @if($flwPhoto)
                            <img src="{{ $flwPhoto }}" alt="{{ $flwName }}" style="width:100%;height:100%;object-fit:cover;border-radius:50%">
                        @else
                            {{ $initial }}
                        @endif
                    </div>
                    <div class="nx-author-flw-name" title="{{ $flwName }}">{{ $flwName }}</div>
                    <div class="nx-author-flw-handle">&#64;{{ $flwHandle }}</div>
                    <span class="nx-author-flw-badge">{{ __('Follower') }}</span>
                </div>
            @empty
                <p class="nx-empty" style="grid-column:1/-1;background:#fff;padding:24px;border-radius:12px;border:1px solid #e5e7eb">
                    {{ __('Be the first to follow this author!') }}
                </p>
            @endforelse
        </div>

        {{-- More Followers Button (Shows another 5 followers if > 5) --}}
        @if($followers->count() > 5)
        <div class="nx-author-more-wrap" style="margin-top:24px;text-align:center">
            <button type="button" id="btn-load-more-followers" class="nx-author-btn-more">
                {{ __('More followers (show 5 more)') }} ↓
            </button>
        </div>
        @endif
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Follow / Unfollow AJAX toggle
    const followBtn = document.getElementById('btn-author-follow');
    const followTxt = document.getElementById('txt-author-follow');
    const statFollowers = document.getElementById('stat-followers-count');

    if (followBtn) {
        followBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const url = this.getAttribute('data-url');
            const token = this.getAttribute('data-csrf');

            followBtn.disabled = true;

            fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.following) {
                    followBtn.classList.add('is-following');
                    followTxt.textContent = '{{ __("✓ Following") }}';
                } else {
                    followBtn.classList.remove('is-following');
                    followTxt.textContent = '{{ __("+ Follow") }}';
                }
                if (statFollowers && data.count !== undefined) {
                    statFollowers.textContent = data.count >= 1000 ? (data.count / 1000).toFixed(1) + 'K' : data.count;
                }
                followBtn.disabled = false;
            })
            .catch(() => {
                followBtn.disabled = false;
            });
        });
    }

    // 2. Load More Stories (Reveals 3 or remaining)
    const moreStoriesBtn = document.getElementById('btn-load-more-stories');
    if (moreStoriesBtn) {
        moreStoriesBtn.addEventListener('click', function() {
            const hiddenStories = document.querySelectorAll('.nx-story-extra[style*="display:none"]');
            let count = 0;

            hiddenStories.forEach(card => {
                if (count < 3) {
                    card.style.display = 'flex';
                    count++;
                }
            });

            const remaining = document.querySelectorAll('.nx-story-extra[style*="display:none"]');
            if (remaining.length === 0) {
                moreStoriesBtn.style.display = 'none';
            }
        });
    }

    // 3. Load More Followers (Reveals 5 more followers)
    const moreFollowersBtn = document.getElementById('btn-load-more-followers');
    if (moreFollowersBtn) {
        moreFollowersBtn.addEventListener('click', function() {
            const hiddenFollowers = document.querySelectorAll('.nx-flw-extra[style*="display:none"]');
            let count = 0;

            hiddenFollowers.forEach(card => {
                if (count < 5) {
                    card.style.display = 'flex';
                    count++;
                }
            });

            const remaining = document.querySelectorAll('.nx-flw-extra[style*="display:none"]');
            if (remaining.length === 0) {
                moreFollowersBtn.style.display = 'none';
            }
        });
    }
});
</script>
@endsection

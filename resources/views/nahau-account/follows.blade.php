@extends('nahau-account.layout')
@section('title', 'Following & Followers')
@section('content')
@php use App\Nahau\Icons; @endphp

<div class="ph rise">
    <div>
        <h2>Authors & Community</h2>
        <p>Explore profiles and new releases from writers you follow, see who follows you, or discover fresh voices across Africa.</p>
    </div>
</div>

{{-- Section 1: Authors I'm Following --}}
<div class="card rise" style="margin-bottom:28px;border-radius:14px">
    <div class="sechd">
        <div>
            <h4>Authors You Follow ({{ $followingAuthors->count() }})</h4>
            <p class="sub-t">You'll receive instant alerts whenever these authors publish new chapters or stories.</p>
        </div>
        <div class="sp"></div>
    </div>

    @if($followingAuthors->isEmpty())
        <div class="empty" style="padding:40px 16px;text-align:center">
            <div style="width:54px;height:54px;border-radius:50%;background:#F3F4F6;color:#6B7280;display:grid;place-items:center;margin:0 auto 12px">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
            <h4 style="font-size:16px;margin:0 0 6px 0;color:var(--fg, #111827)">You are not following any authors yet</h4>
            <p style="font-size:13.5px;color:var(--mut);margin:0 auto;max-width:440px">
                Discover inspiring voices below and follow them to stay updated with their creative works!
            </p>
        </div>
    @else
        <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(300px, 1fr));gap:16px;margin-top:10px">
            @foreach($followingAuthors as $a)
                @php
                    $aPhoto = $a->photo ? media_url($a->photo) : null;
                    $aUrl = nroute('author', ['slug' => $a->slug]);
                    $aInitial = strtoupper(mb_substr($a->name, 0, 1));
                @endphp
                <div style="border:1.5px solid var(--border-col, #E5E7EB);border-radius:12px;padding:16px;background:var(--card-bg, #fff);display:flex;flex-direction:column;gap:12px">
                    <div style="display:flex;align-items:center;gap:12px">
                        <div style="width:50px;height:50px;border-radius:50%;overflow:hidden;flex-shrink:0;background:linear-gradient(135deg, #111827, #374151);display:grid;place-items:center;color:#fff;font-weight:800;font-size:18px">
                            @if($aPhoto)
                                <img src="{{ $aPhoto }}" alt="{{ $a->name }}" style="width:100%;height:100%;object-fit:cover">
                            @else
                                {{ $aInitial }}
                            @endif
                        </div>
                        <div style="min-width:0;flex:1">
                            <b style="font-size:15px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--fg, #111827)">{{ $a->name }}</b>
                            <span style="font-size:12px;color:var(--mut)">{{ '@' . $a->slug }} · {{ $a->city ?: 'Nahau Africa' }}</span>
                        </div>
                    </div>

                    <div style="display:flex;gap:16px;font-size:12.5px;color:var(--mut);padding:8px 12px;background:var(--hov, #F9FAFB);border-radius:8px">
                        <span style="display:flex;align-items:center;gap:6px">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                            <b>{{ $a->stories_count }}</b> Stories
                        </span>
                        <span style="display:flex;align-items:center;gap:6px">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                            <b>{{ $a->followers_count }}</b> Followers
                        </span>
                    </div>

                    <div style="display:flex;gap:8px;margin-top:auto;padding-top:8px">
                        <a href="{{ $aUrl }}" target="_blank" class="btn sm" style="flex:1;background:var(--pri);color:#fff;display:inline-flex;align-items:center;justify-content:center;gap:6px;border-radius:9999px">
                            <span>View Profile ↗</span>
                        </a>
                        <form method="post" action="{{ route('account.follows.toggle', $a->id) }}">
                            @csrf
                            <button class="btn sm sec" type="submit" style="border-radius:9999px" title="Unfollow this author">
                                Following ✓
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- Section 2: People Following You (With Instant Follow Back) --}}
<div class="card rise" style="margin-bottom:28px;border-radius:14px">
    <div class="sechd">
        <div>
            <h4>People Following You ({{ $myFollowers->count() }})</h4>
            <p class="sub-t">Readers and fellow authors who subscribed to your story updates.</p>
        </div>
        <div class="sp"></div>
    </div>

    @if($myFollowers->isEmpty())
        <div class="empty" style="padding:36px 16px;text-align:center">
            <div style="width:50px;height:50px;border-radius:50%;background:#F3F4F6;color:#6B7280;display:grid;place-items:center;margin:0 auto 10px">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
            <h4 style="font-size:15px;margin:0 0 4px 0;color:var(--fg, #111827)">No followers yet</h4>
            <p style="font-size:13px;color:var(--mut);margin:0 auto;max-width:400px">
                Publish engaging chapters to attract an active following of readers across Africa!
            </p>
        </div>
    @else
        <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(290px, 1fr));gap:16px;margin-top:10px">
            @foreach($myFollowers as $flw)
                @php
                    $fUser = $flw->user;
                    $fAuthor = $flw->author;
                    $fPhoto = ($fUser && $fUser->photo) ? media_url($fUser->photo) : (($fAuthor && $fAuthor->photo) ? media_url($fAuthor->photo) : null);
                    $fName = trim(($fUser->first_name ?? '') . ' ' . ($fUser->last_name ?? '')) ?: ($fAuthor->name ?? $fUser->email);
                    $fInitial = strtoupper(mb_substr($fName, 0, 1));
                    $fUrl = $fAuthor ? nroute('author', ['slug' => $fAuthor->slug]) : '#';
                @endphp
                <div style="border:1.5px solid var(--border-col, #E5E7EB);border-radius:12px;padding:16px;background:var(--card-bg, #fff);display:flex;flex-direction:column;gap:12px">
                    <div style="display:flex;align-items:center;gap:12px">
                        <div style="width:48px;height:48px;border-radius:50%;overflow:hidden;flex-shrink:0;background:linear-gradient(135deg, #374151, #111827);display:grid;place-items:center;color:#fff;font-weight:800;font-size:17px">
                            @if($fPhoto)
                                <img src="{{ $fPhoto }}" alt="{{ $fName }}" style="width:100%;height:100%;object-fit:cover">
                            @else
                                {{ $fInitial }}
                            @endif
                        </div>
                        <div style="min-width:0;flex:1">
                            <b style="font-size:14.5px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--fg, #111827)">{{ $fName }}</b>
                            <span style="font-size:12px;color:var(--mut)">{{ '@' . ($fAuthor->slug ?? \Illuminate\Support\Str::slug($fName)) }} · Followed {{ $flw->created_at?->diffForHumans() }}</span>
                        </div>
                    </div>

                    <div style="display:flex;gap:8px;margin-top:auto;padding-top:6px">
                        @if($fAuthor && $fAuthor->slug)
                            <a href="{{ $fUrl }}" target="_blank" class="btn sm sec" style="flex:1;border-radius:9999px;text-align:center">
                                View Profile
                            </a>
                        @endif
                        <form method="post" action="{{ route('account.follows.toggle', $fAuthor->id) }}">
                            @csrf
                            @if($flw->is_following_back)
                                <button class="btn sm sec" type="submit" style="border-radius:9999px;padding:6px 16px" title="Unfollow this user">
                                    Following ✓
                                </button>
                            @else
                                <button class="btn sm" type="submit" style="background:#111827;color:#fff;border-radius:9999px;padding:6px 18px;font-weight:700" title="Follow back this user">
                                    + Follow Back
                                </button>
                            @endif
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- Section 3: Discover Genuine Registered Users to Follow (10 at a time + Load More) --}}
@if($discoverAuthors->isNotEmpty())
<div class="card rise" style="border-radius:14px">
    <div class="sechd">
        <div>
            <h4>Discover People to Follow ({{ $discoverAuthors->count() }})</h4>
            <p class="sub-t">Connect with real creators and readers registered on Nahau Africa.</p>
        </div>
        <div class="sp"></div>
    </div>

    <div id="daContainer" style="display:grid;grid-template-columns:repeat(auto-fill, minmax(290px, 1fr));gap:16px;margin-top:10px">
        @foreach($discoverAuthors as $idx => $da)
            @php
                $daPhoto = $da->photo ? media_url($da->photo) : null;
                $daUrl = nroute('author', ['slug' => $da->slug]);
                $daInitial = strtoupper(mb_substr($da->name, 0, 1));
                $isExtra = ($idx >= 10);
            @endphp
            <div class="da-user-card {{ $isExtra ? 'da-extra-card' : '' }}" style="{{ $isExtra ? 'display:none;' : '' }}border:1.5px solid var(--border-col, #E5E7EB);border-radius:12px;padding:16px;background:var(--card-bg, #fff);display:flex;flex-direction:column;gap:12px">
                <div style="display:flex;align-items:center;gap:12px">
                    <div style="width:46px;height:46px;border-radius:50%;overflow:hidden;flex-shrink:0;background:linear-gradient(135deg, #4B5563, #1F2937);display:grid;place-items:center;color:#fff;font-weight:800;font-size:17px">
                        @if($daPhoto)
                            <img src="{{ $daPhoto }}" alt="{{ $da->name }}" style="width:100%;height:100%;object-fit:cover">
                        @else
                            {{ $daInitial }}
                        @endif
                    </div>
                    <div style="min-width:0;flex:1">
                        <b style="font-size:14.5px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--fg, #111827)">{{ $da->name }}</b>
                        <span style="font-size:12px;color:var(--mut)">{{ '@' . $da->slug }} · {{ $da->city ?: 'Nahau Africa' }}</span>
                    </div>
                </div>

                <div style="display:flex;gap:16px;font-size:12.5px;color:var(--mut);padding:8px 12px;background:var(--hov, #F9FAFB);border-radius:8px">
                    <span style="display:flex;align-items:center;gap:6px">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                        <b>{{ $da->stories_count }}</b> Stories
                    </span>
                    <span style="display:flex;align-items:center;gap:6px">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                        <b>{{ $da->followers_count }}</b> Followers
                    </span>
                </div>

                <div style="display:flex;gap:8px;margin-top:auto;padding-top:8px">
                    <a href="{{ $daUrl }}" target="_blank" class="btn sm sec" style="flex:1;border-radius:9999px;text-align:center">
                        View
                    </a>
                    <form method="post" action="{{ route('account.follows.toggle', $da->id) }}">
                        @csrf
                        <button class="btn sm" type="submit" style="background:#111827;color:#fff;border-radius:9999px;padding:7px 18px;font-weight:700" title="Follow this user">
                            + Follow
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    @if($discoverAuthors->count() > 10)
        <div style="text-align:center;margin-top:24px;padding-top:16px;border-top:1px solid var(--border-col, #E5E7EB)">
            <button type="button" id="btnLoadMoreDiscover" class="btn sm" style="background:#111827;color:#fff;border-radius:9999px;padding:10px 28px;font-weight:700;display:inline-flex;align-items:center;gap:8px">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Show More ({{ $discoverAuthors->count() - 10 }} remaining)</span>
            </button>
        </div>
    @endif
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function() {
    var loadMoreBtn = document.getElementById('btnLoadMoreDiscover');
    if (!loadMoreBtn) return;

    loadMoreBtn.addEventListener('click', function() {
        var hiddenCards = Array.from(document.querySelectorAll('.da-extra-card[style*="display:none"], .da-extra-card[style*="display: none"]'));
        var batch = hiddenCards.slice(0, 10);
        batch.forEach(function(card) {
            card.style.display = 'flex';
        });

        var remaining = hiddenCards.length - batch.length;
        if (remaining > 0) {
            loadMoreBtn.querySelector('span').textContent = 'Show More (' + remaining + ' remaining)';
        } else {
            loadMoreBtn.parentElement.style.display = 'none';
        }
    });
});
</script>
@endsection

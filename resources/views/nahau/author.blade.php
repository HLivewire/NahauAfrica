@extends('nahau.layout')
@section('nx_title'){{ ($displayName ?? $author->name) . ' · Nahau Africa' }}@endsection
@section('nx_desc'){{ \Illuminate\Support\Str::limit($author->bio ?: __('Profile and published stories on Nahau Africa.'), 180) }}@endsection
@section('nx_image'){{ !empty($displayPhoto) ? media_url($displayPhoto) : ($author->photo ? media_url($author->photo) : media_url(settings()->logo)) }}@endsection
@section('nx_ld')
<script type="application/ld+json">{!! json_encode(array_filter(['@context'=>'https://schema.org','@type'=>'Person','name'=>$displayName ?? $author->name,'jobTitle'=>!empty($isOfficialAuthor) ? 'Author' : null,'url'=>$author->website]), JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('nx')
@php
    $profileName = $displayName ?? $author->name;
    $profileEmail = $displayEmail ?? $author->email;
    $authorPhoto = !empty($displayPhoto) ? media_url($displayPhoto) : ($author->photo ? media_url($author->photo) : null);
    $authorBanner = !empty($displayBanner) ? media_url($displayBanner) : ($author->cover ? media_url($author->cover) : asset('frontend/img/about/01.jpg'));
    $storiesCount = $stories->count();
    $joinedDate = $author->created_at ? $author->created_at->format('F d, Y') : '';
    $isAuthorOwner = (auth('maanuser')->check() && strcasecmp((string) auth('maanuser')->user()->email, (string) $profileEmail) === 0) ||
                     (auth('web')->check() && strcasecmp((string) auth('web')->user()->email, (string) $profileEmail) === 0);
    $showAuthorRole = !empty($isOfficialAuthor);
@endphp

<div class="nx-author-page">
    {{-- Top Background Hero Banner --}}
    <div class="nx-author-banner" style="background: linear-gradient(rgba(15, 23, 42, 0.68), rgba(15, 23, 42, 0.88)), url('{{ $authorBanner }}') center/cover no-repeat, #1e293b;">
        <div class="nx-author-banner-content">
            {{-- Circular Front Profile Avatar --}}
            <div class="nx-author-avatar-circle">
                @if($authorPhoto)
                    <img src="{{ $authorPhoto }}" alt="{{ $profileName }}">
                @else
                    <span>{{ strtoupper(mb_substr($profileName, 0, 1)) }}</span>
                @endif
            </div>

            {{-- First & Last Name --}}
            <h1 class="nx-author-banner-name">{{ $profileName }}</h1>

            {{-- Role badge shown ONLY for Contributors (Authors) officially added by Superadmin --}}
            @if($showAuthorRole)
                <div style="margin:6px 0 8px">
                    <span class="nx-author-official-pill">
                        <i class="fas fa-pen-nib" aria-hidden="true"></i>
                        <span>{{ __('Author') }}</span>
                    </span>
                </div>
            @endif

            {{-- Real Email Address --}}
            @if($profileEmail)
                <div class="nx-author-banner-email">
                    <i class="far fa-envelope" aria-hidden="true"></i>
                    <span>{{ $profileEmail }}</span>
                </div>
            @endif

            {{-- Works Count Only --}}
            <div class="nx-author-banner-stats">
                <div class="nx-author-bstat-item">
                    <strong>{{ $storiesCount }}</strong>
                    <span>{{ trans_choice('{1} Work|[2,*] Works', $storiesCount) }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Sub-Navigation Bar --}}
    <div class="nx-author-subnav">
        <div class="nx-author-subnav-wrap">
            <div class="nx-author-tabs" role="tablist">
                <a href="#works" class="nx-author-tab active" role="tab" aria-selected="true">{{ __('Published Works') }} ({{ $storiesCount }})</a>
            </div>

            @if($isAuthorOwner)
                <div class="nx-author-actions">
                    <a href="{{ auth('web')->check() ? route('admin.panel.profile') : route('account.profile') }}" class="nx-btn-edit-profile" id="nxEditProfileBtn" data-no-spin title="{{ __('Edit your profile') }}" onclick="this.classList.add('is-loading')">
                        <i class="fas fa-edit" aria-hidden="true"></i>
                        <span>{{ __('Edit Profile') }}</span>
                        <span class="nx-edit-prof-spin" aria-hidden="true"></span>
                    </a>
                </div>
            @endif
        </div>
    </div>

    {{-- Main Profile Grid: Left About Sidebar & Right Published Works Using Standard Story Cards --}}
    <div class="nx-author-grid" id="works">
        <aside class="nx-author-sidebar">
            @if($showAuthorRole)
                <div class="nx-author-meta-item">
                    <i class="fas fa-feather-alt" style="color:#E60000;width:16px;text-align:center" aria-hidden="true"></i>
                    <span><strong>{{ __('Author') }}</strong> · {{ __('Verified Contributor') }}</span>
                </div>
            @endif

            @if($profileEmail)
                <div class="nx-author-meta-item">
                    <i class="far fa-envelope" style="width:16px;text-align:center" aria-hidden="true"></i>
                    <span style="word-break:break-all">{{ $profileEmail }}</span>
                </div>
            @endif

            @if($author->country || $author->city)
                <div class="nx-author-meta-item">
                    <i class="fas fa-map-marker-alt" style="width:16px;text-align:center" aria-hidden="true"></i>
                    <span>{{ $author->country ?: $author->city }}</span>
                </div>
            @endif

            @if($joinedDate)
                <div class="nx-author-meta-item">
                    <i class="far fa-calendar-alt" style="width:16px;text-align:center" aria-hidden="true"></i>
                    <span>{{ __('Joined') }} {{ $joinedDate }}</span>
                </div>
            @endif

            <div class="nx-author-bio-title">{{ __('About') }}</div>
            <p class="nx-author-bio-text">
                {{ $author->bio ?: __('Storyteller sharing original African fiction, real-life experiences, and memorable voices on Nahau Africa.') }}
            </p>

            @if($author->website)
                <div style="margin-top:12px">
                    <a href="{{ $author->website }}" target="_blank" rel="noopener nofollow" class="nx-link" style="font-size:14px">
                        {{ __('Website') }} ↗
                    </a>
                </div>
            @endif
        </aside>

        <main class="nx-author-stories-col">
            <div class="nx-author-stories-header">
                <h2>{{ __('Published Works by') }} {{ $profileName }}</h2>
                <span>{{ $storiesCount }} {{ trans_choice('{1} Verified Story|[2,*] Verified Stories', $storiesCount) }}</span>
            </div>

            @if($stories->isNotEmpty())
                <div class="nx-author-cards-grid" id="author-stories-container">
                    @foreach($stories as $s)
                        @include('nahau.partials.card', ['s' => $s])
                    @endforeach
                </div>
            @else
                <div class="nx-empty" style="padding:36px 24px;background:#fff;border-radius:14px;border:1px solid #e5e7eb;text-align:center;color:#6B7280">
                    {{ __('No verified stories published yet.') }}
                </div>
            @endif
        </main>
    </div>
</div>

<style>
.nx-author-official-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 14px;
    border-radius: 999px;
    background: rgba(230, 0, 0, 0.92);
    color: #fff;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: .04em;
    text-transform: uppercase;
    box-shadow: 0 4px 12px rgba(230, 0, 0, 0.28);
}
.nx-author-banner-email {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    margin-top: 4px;
    color: rgba(255, 255, 255, 0.88);
    font-size: 14px;
    font-weight: 600;
    word-break: break-all;
}
.nx-author-cards-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}
.nx-btn-edit-profile {
    position: relative !important;
}
.nx-btn-edit-profile .nx-edit-prof-spin {
    display: none;
    width: 18px !important;
    height: 18px !important;
    border-radius: 50% !important;
    border: 2.5px solid rgba(17, 24, 39, 0.20) !important;
    border-top-color: #E60000 !important;
    animation: nxEpSpin .7s linear infinite !important;
    position: absolute !important;
    left: 50% !important;
    top: 50% !important;
    margin: -9px 0 0 -9px !important;
    pointer-events: none;
    z-index: 3;
}
.nx-btn-edit-profile.is-loading {
    pointer-events: none !important;
    opacity: .92 !important;
}
.nx-btn-edit-profile.is-loading > *:not(.nx-edit-prof-spin) {
    visibility: hidden !important;
    opacity: 0 !important;
}
.nx-btn-edit-profile.is-loading .nx-edit-prof-spin {
    display: block !important;
    opacity: 1 !important;
    visibility: visible !important;
}
@keyframes nxEpSpin { to { transform: rotate(360deg); } }
@media (max-width: 760px) {
    .nx-author-cards-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
<script>
window.addEventListener('pageshow', function () {
    var b = document.getElementById('nxEditProfileBtn');
    if (b) b.classList.remove('is-loading');
});
</script>
@endsection

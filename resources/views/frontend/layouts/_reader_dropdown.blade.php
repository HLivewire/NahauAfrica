@php
    $ru = auth('web')->user() ?: auth('maanuser')->user() ?: auth()->user();
    if ($ru) {
        $ruPhoto = null;
        if ($ru instanceof \App\Models\User && $ru->image) {
            $ruPhoto = media_url($ru->image);
        } elseif (isset($ru->photo) && $ru->photo) {
            $ruPhoto = media_url($ru->photo);
        }
        $rInitials = strtoupper(mb_substr($ru->first_name ?: $ru->email, 0, 1) . mb_substr($ru->last_name ?? '', 0, 1)) ?: 'M';
        $rFullName = trim(($ru->first_name ?? '') . ' ' . ($ru->last_name ?? '')) ?: $ru->email;
        $isStaff = $ru instanceof \App\Models\User;
        $hideProfileLink = ($isStaff && in_array(\App\Nahau\Panel::letter($ru), ['A', 'E', 'S', 'T'], true))
            || \App\Nahau\Reads::isIgnoredStaffViewer();

        // Find or link public profile (/profile/{slug}) only when Profile link is shown
        $profileUrl = null;
        if (! $hideProfileLink) {
            $author = \App\Models\NahauAuthor::whereRaw('LOWER(email) = ?', [strtolower((string) $ru->email)])->first();
            $profileUrl = $author
                ? nroute('author', ['slug' => $author->slug])
                : ($isStaff ? route('admin.panel.profile') : route('account.profile'));
        }
        $dashboardUrl = $isStaff ? \App\Nahau\Panel::homeRoute($ru) : route('account.dashboard');
    }
@endphp

@if($ru)
<div class="nh-reader-profile-wrap" data-nh-reader-wrap>
    <!-- Top-Right Author Profile Trigger: Medium Image, Full Name, and Down Chevron (Strictly No "Administrator") -->
    <button type="button" class="nh-reader-avatar-btn" data-nh-reader-btn aria-expanded="false" aria-haspopup="true" title="{{ $rFullName }}">
        <div class="nh-reader-avatar-media">
            @if(!empty($ruPhoto))
                <img src="{{ $ruPhoto }}" alt="{{ $rFullName }}" class="nh-reader-avatar-img">
            @else
                <span class="nh-reader-avatar-circle">{{ $rInitials }}</span>
            @endif
        </div>
        <span class="nh-reader-avatar-name">{{ $rFullName }}</span>
        <svg class="nh-reader-avatar-arrow" viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="6 9 12 15 18 9"></polyline>
        </svg>
    </button>

    <!-- Interactive Floating Reader Dropdown: Name, Email, Profile, Dashboard, Log Out ONLY -->
    <div class="nh-reader-dropdown" data-nh-reader-dropdown role="menu" aria-label="{{ __('User Profile') }}">
        <!-- Header Profile Card -->
        <div class="nh-rd-header">
            <div class="nh-rd-avatar">
                @if(!empty($ruPhoto))
                    <img src="{{ $ruPhoto }}" alt="{{ $rFullName }}">
                @else
                    {{ $rInitials }}
                @endif
            </div>
            <div class="nh-rd-userinfo">
                <b class="nh-rd-name">{{ $rFullName }}</b>
                <span class="nh-rd-email">{{ $ru->email }}</span>
            </div>
        </div>

        <div class="nh-rd-divider"></div>

        <!-- Links: Profile (hidden for Administrator, Editor-in-Chief, Section Editor), Dashboard, Log Out -->
        <div class="nh-rd-links">
            @unless($hideProfileLink)
                <a href="{{ $profileUrl }}" class="nh-rd-link" role="menuitem">
                    <span class="nh-rd-link-icon nh-rd-icon--profile">
                        <i class="fas fa-user-circle" aria-hidden="true"></i>
                    </span>
                    <span class="nh-rd-link-text">{{ __('Profile') }}</span>
                </a>
            @endunless
            <a href="{{ $dashboardUrl }}" class="nh-rd-link" role="menuitem">
                <span class="nh-rd-link-icon nh-rd-icon--dashboard">
                    <i class="fas fa-chart-line" aria-hidden="true"></i>
                </span>
                <span class="nh-rd-link-text">{{ __('Dashboard') }}</span>
            </a>
        </div>

        <div class="nh-rd-divider"></div>

        <!-- Logout with premium icon & loading spinner -->
        <div class="nh-rd-footer">
            <a href="{{ route('signout') }}" class="nh-rd-link nh-rd-link--logout" id="nhReaderLogoutLink" role="menuitem" data-busy="{{ __('Signing out…') }}" data-no-spin>
                <span class="nh-rd-link-icon nh-rd-icon--logout">
                    <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                </span>
                <span class="nh-rd-link-text">{{ __('Log Out') }}</span>
                <span class="nh-rd-spinner" aria-hidden="true"></span>
            </a>
        </div>
    </div>
</div>

<style>
/* Reader Top-Right Avatar & Dropdown Styles */
.nh-reader-profile-wrap {
    position: relative;
    display: inline-flex;
    align-items: center;
    font-family: 'DM Sans', system-ui, -apple-system, sans-serif;
}

/* Header Trigger Button */
.nh-reader-avatar-btn {
    all: unset;
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 3px 10px 3px 3px;
    border-radius: 9999px;
    cursor: pointer;
    background: transparent;
    transition: background-color 0.2s ease, transform 0.15s ease;
    user-select: none;
}
.nh-reader-avatar-btn:hover {
    background: rgba(0, 0, 0, 0.04);
}
.nh-reader-avatar-btn[aria-expanded="true"] {
    background: rgba(0, 0, 0, 0.06);
}

/* Medium Avatar: 40px diameter */
.nh-reader-avatar-media {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    overflow: hidden;
    flex-shrink: 0;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
    border: 1.5px solid #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #1f2937;
}
.nh-reader-avatar-img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
    display: block;
}
.nh-reader-avatar-circle {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: #111827;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: 700;
    letter-spacing: .02em;
}

/* Full Name in Header Trigger */
.nh-reader-avatar-name {
    font-family: 'DM Sans', system-ui, -apple-system, sans-serif;
    font-size: 14.5px;
    font-weight: 700;
    color: #111827;
    white-space: nowrap;
    max-width: 150px;
    overflow: hidden;
    text-overflow: ellipsis;
    line-height: 1.2;
}

/* Down Chevron Icon */
.nh-reader-avatar-arrow {
    color: #6B7280;
    flex-shrink: 0;
    transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), color 0.2s ease;
}
.nh-reader-avatar-btn:hover .nh-reader-avatar-arrow,
.nh-reader-avatar-btn[aria-expanded="true"] .nh-reader-avatar-arrow {
    color: #111827;
}
.nh-reader-avatar-btn[aria-expanded="true"] .nh-reader-avatar-arrow {
    transform: rotate(180deg);
}

/* Floating Dropdown Card with Smooth Cubic-Bezier Transition */
.nh-reader-dropdown {
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    width: 250px;
    background: #ffffff;
    color: #111827;
    border: 1px solid #E5E7EB;
    border-radius: 14px;
    box-shadow: 0 16px 40px rgba(15, 23, 42, 0.12), 0 2px 6px rgba(0, 0, 0, 0.04);
    z-index: 99999;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    text-align: left;
    padding: 8px 0;
    opacity: 0;
    visibility: hidden;
    transform: translateY(-8px) scale(0.96);
    pointer-events: none;
    transition: opacity 0.22s cubic-bezier(0.16, 1, 0.3, 1), transform 0.22s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.22s;
    transform-origin: top right;
}
.nh-reader-dropdown.is-open {
    opacity: 1;
    visibility: visible;
    transform: translateY(0) scale(1);
    pointer-events: auto;
}

/* Header User Details */
.nh-rd-header {
    padding: 10px 16px 12px;
    background: #F9FAFB;
    border-bottom: 1px solid #E5E7EB;
    display: flex;
    align-items: center;
    gap: 12px;
}
.nh-rd-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #111827;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: 700;
    overflow: hidden;
    flex-shrink: 0;
}
.nh-rd-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}
.nh-rd-userinfo {
    display: flex;
    flex-direction: column;
    min-width: 0;
    flex: 1;
}
.nh-rd-name {
    font-size: 14.5px;
    font-weight: 700;
    color: #111827;
    line-height: 1.25;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.nh-rd-email {
    font-size: 12px;
    color: #6B7280;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-top: 2px;
}

.nh-rd-divider {
    height: 1px;
    background: #F3F4F6;
    margin: 4px 0;
}

.nh-rd-links {
    display: flex;
    flex-direction: column;
}
.nh-rd-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 16px;
    font-size: 14px;
    font-weight: 600;
    color: #374151;
    text-decoration: none !important;
    transition: background 0.15s ease, color 0.15s ease;
}
.nh-rd-link:hover {
    background: #F3F4F6;
    color: #111827;
}
.nh-rd-link-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 7px;
    background: #F3F4F6;
    color: #4B5563;
    flex-shrink: 0;
    font-size: 14px;
    transition: all 0.2s ease;
}
.nh-rd-icon--profile {
    background: #EEF2FF;
    color: #4F46E5;
}
.nh-rd-icon--dashboard {
    background: #ECFDF5;
    color: #059669;
}
.nh-rd-icon--logout {
    background: #FEF2F2;
    color: #DC2626;
}

.nh-rd-link:hover .nh-rd-icon--profile {
    background: #4F46E5;
    color: #ffffff;
}
.nh-rd-link:hover .nh-rd-icon--dashboard {
    background: #059669;
    color: #ffffff;
}
.nh-rd-link:hover .nh-rd-icon--logout {
    background: #DC2626;
    color: #ffffff;
}

.nh-rd-footer {
    padding: 2px 0 0;
}
.nh-rd-link--logout,
.nh-rd-link--logout:visited,
.nh-rd-link--logout:active,
.nh-rd-link--logout:focus {
    color: #DC2626 !important;
    background: transparent;
    position: relative;
}
.nh-rd-link--logout .nh-rd-link-text {
    color: #DC2626 !important;
    opacity: 1 !important;
}
.nh-rd-link--logout .nh-rd-icon--logout {
    background: #FEF2F2 !important;
    color: #DC2626 !important;
    opacity: 1 !important;
}
.nh-rd-link--logout .nh-rd-icon--logout i {
    color: #DC2626 !important;
}
.nh-rd-link--logout:hover {
    background: #FEF2F2 !important;
    color: #B91C1C !important;
}
.nh-rd-link--logout:hover .nh-rd-link-text {
    color: #B91C1C !important;
}
.nh-rd-link--logout:hover .nh-rd-icon--logout {
    background: #DC2626 !important;
    color: #ffffff !important;
}
.nh-rd-link--logout:hover .nh-rd-icon--logout i {
    color: #ffffff !important;
}
.nh-rd-link--logout.is-loading {
    background: #FEF2F2 !important;
    opacity: 0.78 !important;
    pointer-events: none !important;
}
.nh-rd-link--logout.is-loading > * {
    opacity: 1 !important;
}
.nh-rd-link--logout.is-loading .nh-rd-icon--logout {
    background: #FEE2E2 !important;
    color: #DC2626 !important;
}
.nh-rd-link--logout.is-loading .nh-rd-icon--logout i,
.nh-rd-link--logout.is-loading .nh-rd-link-text {
    color: #DC2626 !important;
}

/* Logout spinner inside the link */
.nh-rd-spinner {
    display: none;
    width: 15px;
    height: 15px;
    border: 2px solid rgba(220, 38, 38, 0.28);
    border-top-color: #DC2626;
    border-radius: 50%;
    animation: nh-rd-spin 0.65s linear infinite;
    margin-left: auto;
    flex-shrink: 0;
}
.nh-rd-link--logout.is-loading .nh-rd-spinner {
    display: inline-block !important;
}
@keyframes nh-rd-spin {
    to { transform: rotate(360deg); }
}

@media (max-width: 991px) {
    .nh-reader-avatar-name {
        display: none;
    }
}
</style>

<script>
(function() {
    if (window._nhReaderDropdownInit) return;
    window._nhReaderDropdownInit = true;

    function closeAll() {
        document.querySelectorAll('[data-nh-reader-dropdown].is-open').forEach(function(dd) {
            dd.classList.remove('is-open');
        });
        document.querySelectorAll('[data-nh-reader-btn]').forEach(function(btn) {
            btn.setAttribute('aria-expanded', 'false');
        });
    }

    document.addEventListener('click', function(e) {
        var btn = e.target.closest('[data-nh-reader-btn]');
        if (btn) {
            e.preventDefault();
            e.stopPropagation();
            var wrap = btn.closest('[data-nh-reader-wrap]');
            var dd = wrap ? wrap.querySelector('[data-nh-reader-dropdown]') : null;
            if (!dd) return;
            var isOpen = dd.classList.contains('is-open');
            closeAll();
            if (!isOpen) {
                dd.classList.add('is-open');
                btn.setAttribute('aria-expanded', 'true');
            }
            return;
        }

        if (!e.target.closest('[data-nh-reader-wrap]')) {
            closeAll();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAll();
        }
    });

    // Logout spinner and dimmed opacity screen overlay (matches Dashboard logout)
    document.addEventListener('click', function(e) {
        var logout = e.target.closest('#nhReaderLogoutLink');
        if (logout) {
            logout.classList.add('is-loading');
            var busyText = logout.getAttribute('data-busy') || 'Signing out…';
            var textEl = logout.querySelector('.nh-rd-link-text');
            if (textEl) textEl.textContent = busyText;
            var o = document.querySelector('.nx-busy') || document.body.appendChild(Object.assign(document.createElement('div'), { className: 'nx-busy', innerHTML: '<i></i><span></span>' }));
            o.setAttribute('role', 'status');
            o.querySelector('span').textContent = busyText;
            o.classList.add('on');
        }
    });
})();
</script>
@endif

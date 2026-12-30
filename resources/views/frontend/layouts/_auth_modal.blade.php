{{-- Center-Screen Authentication Modal (Sign In, Google OAuth, & Registration in the same form) --}}
@once
<div class="nh-auth-modal-overlay" id="nhAuthModalOverlay" style="display:none;" aria-hidden="true">
    <div class="nh-auth-modal-box" id="nhAuthModalBox" role="dialog" aria-modal="true" aria-labelledby="nhAuthModalTitle">
        {{-- Close button --}}
        <button type="button" class="nh-auth-modal-close" onclick="closeNahauAuthModal()" aria-label="{{ __('Close') }}">&times;</button>

        {{-- Brand Logo --}}
        <div style="text-align:center;margin-bottom:16px">
            <img src="{{ asset('uploads/images/logo/broadcast_logo_footer.png') }}" alt="{{ config('app.name') }}" style="height:38px;max-width:180px;object-fit:contain">
        </div>

        {{-- ============================================================= --}}
        {{-- PANE 1: SIGN IN                                               --}}
        {{-- ============================================================= --}}
        <div class="nh-auth-modal-pane is-active" id="nhPaneLogin">
            <div style="text-align:center;margin-bottom:20px">
                <h3 id="nhAuthModalTitle" style="font-size:21px;font-weight:700;color:#111827;margin:0 0 6px">{{ __('Welcome back') }}</h3>
                <p style="font-size:13.5px;color:#6B7280;margin:0">{{ __('Sign in to rate stories and track your reading') }}</p>
            </div>

            {{-- Continue with Google --}}
            <a href="{{ route('auth.google', ['return_to' => request('return_to') ?: (session('url.intended') ?: url()->current())]) }}" class="nh-auth-google-btn nx-light" data-nh-google-link data-nx-spin>
                <svg viewBox="0 0 48 48" width="20" height="20" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.6l6.7-6.7C35.6 2.4 30.2 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.8 6.1C12.3 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4.1 7.1-10.1 7.1-17.5z"/><path fill="#FBBC05" d="M10.4 28.7A14.5 14.5 0 0 1 9.5 24c0-1.6.3-3.2.8-4.7l-7.8-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.8l7.8-6.1z"/><path fill="#34A853" d="M24 48c6.2 0 11.6-2 15.4-5.6l-7.5-5.8c-2 1.4-4.7 2.3-7.9 2.3-6.3 0-11.7-4.1-13.6-9.8l-7.8 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
                <span>{{ __('Continue with Google') }}</span>
            </a>

            <div class="nh-auth-divider">
                <span>{{ __('or with email') }}</span>
            </div>

            <div class="nahau-lockout-box" id="nhModalLockoutBox" role="alert" aria-live="polite" hidden>
                <div class="nahau-liquid-stage" aria-hidden="true">
                    <div class="nahau-liquid-fill" id="nhModalLockoutLiquid" style="height:3%">
                        <svg class="nahau-wave-layer nahau-wave-back" viewBox="0 0 240 24" preserveAspectRatio="none">
                            <path d="M0,12 C30,2 60,22 90,12 C120,2 150,22 180,12 C210,2 225,18 240,12 L240,24 L0,24 Z"/>
                        </svg>
                        <svg class="nahau-wave-layer nahau-wave-front" viewBox="0 0 240 24" preserveAspectRatio="none">
                            <path d="M0,14 C35,24 65,4 100,14 C135,24 165,4 200,14 C220,20 232,12 240,14 L240,24 L0,24 Z"/>
                        </svg>
                    </div>
                </div>
                <div class="nahau-lockout-content">
                    <div class="nahau-lockout-hd">
                        <span class="nahau-lockout-ic" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </span>
                        <div class="nahau-lockout-title">
                            <strong>{{ __('Account Temporarily Locked') }}</strong>
                            <span id="nhModalLockoutEmail"></span>
                        </div>
                        <span class="nahau-lockout-clock" id="nhModalLockoutClock">05:00</span>
                    </div>
                </div>
            </div>

            <form action="{{ route('signin') }}" method="POST" id="nhModalFormLogin" class="nh-auth-form">
                @csrf
                <input type="hidden" name="return_to" id="nhModalLoginReturnTo" value="{{ request('return_to') ?: session('url.intended') }}">

                <div class="nh-auth-field">
                    <label for="nhModalEmail">{{ __('Email') }}</label>
                    <input type="email" id="nhModalEmail" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="username">
                </div>

                <div class="nh-auth-field">
                    <label for="nhModalPass">{{ __('Password') }}</label>
                    <div class="nh-auth-pass-wrap">
                        <input type="password" id="nhModalPass" name="password" placeholder="{{ __('Your password') }}" required autocomplete="current-password">
                        <button type="button" class="nh-auth-eye-btn" onclick="toggleAuthPassVisibility('nhModalPass', this)" aria-label="{{ __('Show password') }}">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="nh-auth-submit-btn">
                    <span>{{ __('Sign In') }}</span>
                </button>
            </form>

            <div class="nh-auth-footer-links">
                <span>{{ __("Don't have an account?") }}</span>
                <button type="button" onclick="switchNahauAuthTab('register')" class="nh-auth-switch-btn">{{ __('Create account') }}</button>
            </div>
        </div>

        {{-- ============================================================= --}}
        {{-- PANE 2: CREATE ACCOUNT (REGISTER)                             --}}
        {{-- ============================================================= --}}
        <div class="nh-auth-modal-pane" id="nhPaneRegister">
            <div style="text-align:center;margin-bottom:20px">
                <h3 style="font-size:21px;font-weight:700;color:#111827;margin:0 0 6px">{{ __('Create your Account') }}</h3>
                <p style="font-size:13.5px;color:#6B7280;margin:0">{{ __('It only takes a minute to get started') }}</p>
            </div>

            {{-- Continue with Google --}}
            <a href="{{ route('auth.google', ['return_to' => request('return_to') ?: (session('url.intended') ?: url()->current())]) }}" class="nh-auth-google-btn nx-light" data-nh-google-link data-nx-spin>
                <svg viewBox="0 0 48 48" width="20" height="20" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.6l6.7-6.7C35.6 2.4 30.2 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.8 6.1C12.3 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4.1 7.1-10.1 7.1-17.5z"/><path fill="#FBBC05" d="M10.4 28.7A14.5 14.5 0 0 1 9.5 24c0-1.6.3-3.2.8-4.7l-7.8-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.8l7.8-6.1z"/><path fill="#34A853" d="M24 48c6.2 0 11.6-2 15.4-5.6l-7.5-5.8c-2 1.4-4.7 2.3-7.9 2.3-6.3 0-11.7-4.1-13.6-9.8l-7.8 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
                <span>{{ __('Sign up with Google') }}</span>
            </a>

            <div class="nh-auth-divider">
                <span>{{ __('or with email') }}</span>
            </div>

            <form action="{{ route('signup') }}" method="POST" id="nhModalFormRegister" class="nh-auth-form">
                @csrf
                <input type="hidden" name="nahau_drawer" value="1">
                <input type="hidden" name="return_to" id="nhModalRegReturnTo" value="{{ request('return_to') ?: session('url.intended') }}">

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                    <div class="nh-auth-field">
                        <label for="nhModalRegFirst">{{ __('First Name') }}</label>
                        <input type="text" id="nhModalRegFirst" name="first_name" value="{{ old('first_name') }}" required autocomplete="given-name">
                    </div>
                    <div class="nh-auth-field">
                        <label for="nhModalRegLast">{{ __('Last Name') }}</label>
                        <input type="text" id="nhModalRegLast" name="last_name" value="{{ old('last_name') }}" required autocomplete="family-name">
                    </div>
                </div>

                <div class="nh-auth-field">
                    <label for="nhModalRegEmail">{{ __('Email') }}</label>
                    <input type="email" id="nhModalRegEmail" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="username">
                </div>

                <div class="nh-auth-field">
                    <label for="nhModalRegPass">{{ __('Password') }}</label>
                    <div class="nh-auth-pass-wrap">
                        <input type="password" id="nhModalRegPass" name="password" placeholder="{{ __('Create password') }}" required autocomplete="new-password">
                        <button type="button" class="nh-auth-eye-btn" onclick="toggleAuthPassVisibility('nhModalRegPass', this)" aria-label="{{ __('Show password') }}">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <div class="nh-auth-field">
                    <label for="nhModalRegPassConf">{{ __('Confirm Password') }}</label>
                    <div class="nh-auth-pass-wrap">
                        <input type="password" id="nhModalRegPassConf" name="password_confirmation" placeholder="{{ __('Confirm password') }}" required autocomplete="new-password">
                        <button type="button" class="nh-auth-eye-btn" onclick="toggleAuthPassVisibility('nhModalRegPassConf', this)" aria-label="{{ __('Show password') }}">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="nh-auth-submit-btn">
                    <span>{{ __('Create Account') }}</span>
                </button>
            </form>

            <div class="nh-auth-footer-links">
                <span>{{ __('Already have an account?') }}</span>
                <button type="button" onclick="switchNahauAuthTab('login')" class="nh-auth-switch-btn">{{ __('Sign in') }}</button>
            </div>
        </div>
    </div>
</div>

<style>
/* Centered Auth Modal Styles */
.nh-auth-modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 100000;
    background: rgba(15, 23, 42, 0.65);
    backdrop-filter: blur(4px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    animation: nhModalFade .2s ease-out;
}
.nh-auth-modal-box {
    background: #ffffff;
    width: 100%;
    max-width: 440px;
    border-radius: 18px;
    padding: 32px 30px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    position: relative;
    max-height: 90vh;
    overflow-y: auto;
    animation: nhModalPop .22s cubic-bezier(0.16, 1, 0.3, 1);
    font-family: 'DM Sans', 'Jost', system-ui, -apple-system, sans-serif;
}
@keyframes nhModalFade {
    from { opacity: 0; }
    to { opacity: 1; }
}
@keyframes nhModalPop {
    from { opacity: 0; transform: scale(0.94) translateY(8px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}

.nh-auth-modal-close {
    position: absolute;
    top: 16px;
    right: 18px;
    background: #F3F4F6;
    border: none;
    font-size: 22px;
    line-height: 1;
    color: #6B7280;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    display: grid;
    place-items: center;
    transition: all .15s ease;
}
.nh-auth-modal-close:hover {
    background: #E5E7EB;
    color: #111827;
}

.nh-auth-modal-pane {
    display: none;
}
.nh-auth-modal-pane.is-active {
    display: block;
}

.nh-auth-google-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    width: 100%;
    padding: 10px 18px;
    border: 1.5px solid #E5E7EB;
    border-radius: 10px;
    background: #ffffff;
    color: #374151;
    font-size: 14.5px;
    font-weight: 600;
    text-decoration: none;
    transition: all .2s ease;
}
.nh-auth-google-btn:hover {
    background: #F9FAFB;
    border-color: #D1D5DB;
    color: #111827;
}
.nh-auth-google-btn.is-loading {
    position: relative !important;
    pointer-events: none;
    opacity: .92;
    color: transparent !important;
}
.nh-auth-google-btn.is-loading > *:not(.nx-spin) {
    visibility: hidden !important;
    opacity: 0 !important;
}
.nh-auth-google-btn.is-loading .nx-spin {
    display: inline-block !important;
    opacity: 1 !important;
    visibility: visible !important;
    position: absolute !important;
    left: 50% !important;
    top: 50% !important;
    width: 20px !important;
    height: 20px !important;
    margin: -10px 0 0 -10px !important;
    border: 2.5px solid rgba(17, 24, 39, .22) !important;
    border-top-color: #111827 !important;
    border-radius: 50% !important;
    z-index: 10 !important;
}

.nh-auth-divider {
    display: flex;
    align-items: center;
    margin: 18px 0;
    color: #9CA3AF;
    font-size: 12.5px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.nh-auth-divider::before,
.nh-auth-divider::after {
    content: '';
    flex: 1;
    border-bottom: 1px solid #E5E7EB;
}
.nh-auth-divider span {
    padding: 0 12px;
}

.nh-auth-form {
    display: grid;
    gap: 14px;
}
.nh-auth-field {
    display: flex;
    flex-direction: column;
    gap: 5px;
    text-align: left;
}
.nh-auth-field label {
    font-size: 13px;
    font-weight: 700;
    color: #374151;
}
.nh-auth-field input {
    width: 100%;
    padding: 10px 14px;
    border: 1.5px solid #D1D5DB;
    border-radius: 8px;
    font-size: 14.5px;
    color: #111827;
    background: #ffffff;
    box-sizing: border-box;
    transition: border-color .15s ease, box-shadow .15s ease;
}
.nh-auth-field input:focus {
    outline: none;
    border-color: #E60000;
    box-shadow: 0 0 0 3px rgba(230, 0, 0, 0.12);
}

.nh-auth-pass-wrap {
    position: relative;
    display: flex;
    align-items: center;
}
.nh-auth-pass-wrap input {
    padding-right: 42px;
}
.nh-auth-eye-btn {
    position: absolute;
    right: 10px;
    background: none;
    border: none;
    color: #9CA3AF;
    cursor: pointer;
    padding: 4px;
    display: grid;
    place-items: center;
}
.nh-auth-eye-btn:hover {
    color: #4B5563;
}

.nh-auth-submit-btn {
    width: 100%;
    padding: 11px 20px;
    background: #E60000;
    color: #ffffff;
    border: none;
    border-radius: 9999px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    margin-top: 6px;
    transition: background .2s ease, transform .1s ease;
}
.nh-auth-submit-btn:hover {
    background: #cc0000;
}

.nh-auth-footer-links {
    text-align: center;
    margin-top: 18px;
    font-size: 13.5px;
    color: #6B7280;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}
.nh-auth-switch-btn {
    background: none;
    border: none;
    padding: 0;
    color: #E60000;
    font-weight: 700;
    font-size: 13.5px;
    cursor: pointer;
    text-decoration: underline;
}
.nh-auth-switch-btn:hover {
    color: #b30000;
}
</style>

<script>
window.openNahauAuthModal = function(tab, returnTo) {
    const overlay = document.getElementById('nhAuthModalOverlay');
    if (!overlay) return;
    switchNahauAuthTab(tab || 'login');
    if (returnTo) {
        const loginRet = document.getElementById('nhModalLoginReturnTo');
        const regRet = document.getElementById('nhModalRegReturnTo');
        if (loginRet) loginRet.value = returnTo;
        if (regRet) regRet.value = returnTo;
        const gBase = @json(route('auth.google'));
        overlay.querySelectorAll('[data-nh-google-link]').forEach(function (a) {
            a.setAttribute('href', gBase + '?return_to=' + encodeURIComponent(returnTo));
        });
    }
    overlay.style.display = 'flex';
    document.body.style.overflow = 'hidden';
};

window.closeNahauAuthModal = function() {
    const overlay = document.getElementById('nhAuthModalOverlay');
    if (overlay) {
        overlay.style.display = 'none';
        document.body.style.overflow = '';
    }
};

window.switchNahauAuthTab = function(tab) {
    const paneLogin = document.getElementById('nhPaneLogin');
    const paneReg = document.getElementById('nhPaneRegister');
    if (!paneLogin || !paneReg) return;
    if (tab === 'register') {
        paneLogin.classList.remove('is-active');
        paneReg.classList.add('is-active');
    } else {
        paneReg.classList.remove('is-active');
        paneLogin.classList.add('is-active');
    }
};

window.toggleAuthPassVisibility = function(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        btn.style.color = '#E60000';
    } else {
        input.type = 'password';
        btn.style.color = '#9CA3AF';
    }
};

document.addEventListener('DOMContentLoaded', function() {
    const overlay = document.getElementById('nhAuthModalOverlay');
    if (overlay) {
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) {
                closeNahauAuthModal();
            }
        });
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeNahauAuthModal();
        }
    });
});
</script>
@endonce

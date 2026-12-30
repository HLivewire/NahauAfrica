{{-- Right-side drawer: sign in / create account / verify email OTP / forgot password (opened by "Get Started") --}}
@once
@php
    $nahauStart = session('nahau_panel') ?: (old('nahau_form') ?: null);
    $nahauLockout = session('nahau_lockout');
    $nahauHasLockout = is_array($nahauLockout) && ! empty($nahauLockout['locked']) && ! empty($nahauLockout['locked_until_ms']);
    if ($nahauHasLockout && ! $nahauStart) {
        $nahauStart = 'login';
    }
    $nahauMsgType = session('type');
    $nahauAlert = (! $nahauHasLockout && session()->has('message') && in_array($nahauMsgType, ['warning', 'danger'], true)) ? session('message') : null;
    $nahauNotice = session('nahau_notice');
    $nahauVerifyEmail = session('nahau_verify_email') ?: old('email');
    $regErr = old('nahau_drawer') ? $errors : null;
    $verifyErr = ($nahauStart === 'verify' && $errors->has('code')) ? $errors->first('code') : null;
    $fgErr = old('nahau_form') === 'forgot' ? $errors : null;
    $initRemSec = $nahauHasLockout ? max(0, (int) ($nahauLockout['remaining_seconds'] ?? 300)) : 0;
    $initMMSS = sprintf('%02d:%02d', intdiv($initRemSec, 60), $initRemSec % 60);
    $eyeBtn = '<button type="button" class="nahau-eye" data-nahau-eye aria-label="'.e(__('Show password')).'" data-show="'.e(__('Show password')).'" data-hide="'.e(__('Hide password')).'" aria-pressed="false">'
        .'<svg class="eye-on" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3.2"/></svg>'
        .'<svg class="eye-off" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.9 5.7A9.7 9.7 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-3.2 4M6.1 7.4A15.6 15.6 0 0 0 2.5 12S6 18.5 12 18.5a9.6 9.6 0 0 0 4-.9"/><path d="M9.9 9.9a3.2 3.2 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg>'
        .'</button>';
@endphp
<div class="nahau-overlay" id="nahauOverlay" aria-hidden="true"></div>
<aside class="nahau-drawer" id="nahauDrawer" role="dialog" aria-modal="true" aria-label="{{ __('Account') }}" aria-hidden="true" @if($nahauStart) data-nahau-start="{{ $nahauStart }}" @elseif($nahauAlert || $nahauNotice || $nahauHasLockout) data-nahau-start="login" @endif>
    <button type="button" class="nahau-drawer-close" data-nahau-close="drawer" aria-label="{{ __('Close') }}">&times;</button>
    <div class="nahau-drawer-body">
        <a class="nahau-d-logo" href="{{ URL('/') }}"><img src="{{ asset('uploads/images/logo/broadcast_logo_footer.png') }}" alt="{{ config('app.name') }}"></a>

        {{-- LOGIN --}}
        <section class="nahau-panel is-active" data-panel="login">
            <h3 class="nahau-d-item" style="--i:1">{{ __('Welcome back') }}</h3>
            <p class="nahau-sub nahau-d-item" style="--i:2">{{ __('Sign in to continue') }}</p>
            @php
                $initFillPct = $nahauHasLockout ? min(100, max(3, round(((300 - $initRemSec) / 300) * 100, 1))) : 3;
            @endphp
            <div class="nahau-lockout-box" id="nahauLockoutBox" role="alert" aria-live="polite" @unless($nahauHasLockout) hidden @endunless>
                <div class="nahau-liquid-stage" aria-hidden="true">
                    <div class="nahau-liquid-fill" id="nahauLockoutLiquid" style="height:{{ $initFillPct }}%">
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
                            <span id="nahauLockoutEmail">{{ $nahauHasLockout ? ($nahauLockout['email'] ?? '') : '' }}</span>
                        </div>
                        <span class="nahau-lockout-clock" id="nahauLockoutClock">{{ $nahauHasLockout ? $initMMSS : '05:00' }}</span>
                    </div>
                </div>
            </div>
            @if ($nahauAlert)<div class="nahau-d-alert" id="nahauLoginAlert" role="alert">{{ $nahauAlert }}</div>@endif
            <div class="nahau-d-ok" id="nahauLoginNotice" role="status" @unless($nahauNotice && in_array($nahauStart, ['login', null], true)) hidden @endunless>{{ ($nahauNotice && in_array($nahauStart, ['login', null], true)) ? $nahauNotice : '' }}</div>
            <form action="{{ route('signin') }}" method="POST" class="nahau-form" id="nahauLoginForm" data-lockout-url="{{ route('auth.lockout.status') }}">
                @csrf
                <input type="hidden" name="return_to" value="{{ request('return_to') ?: session('url.intended') }}">
                <label class="nahau-d-item" style="--i:3" for="nahauEmail">{{ __('Email') }}</label>
                <input class="nahau-d-item" style="--i:3" type="email" id="nahauEmail" name="email" value="{{ old('email', $nahauHasLockout ? ($nahauLockout['email'] ?? '') : '') }}" placeholder="you@example.com" required autocomplete="username" autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="next" @if($nahauHasLockout) disabled @endif>
                <label class="nahau-d-item" style="--i:4" for="nahauPass">{{ __('Password') }}</label>
                <div class="nahau-pass nahau-d-item" style="--i:4">
                    <input type="password" id="nahauPass" name="password" placeholder="{{ __('Your password') }}" required autocomplete="current-password" enterkeyhint="go" @if($nahauHasLockout) disabled @endif>
                    {!! $eyeBtn !!}
                </div>
                <button type="submit" class="nahau-login-btn nahau-d-item" id="nahauLoginSubmitBtn" style="--i:5" @if($nahauHasLockout) disabled @endif><span class="nahau-spin" aria-hidden="true"></span><span class="nahau-btn-t">{{ __('Login') }}</span></button>
            </form>
            <div class="nahau-or nahau-d-item" style="--i:9"><span>{{ __('or') }}</span></div>
            <a class="nahau-google nahau-d-item nx-light" style="--i:9" data-no-spin href="{{ route('auth.google', ['return_to' => request('return_to') ?: (session('url.intended') ?: url()->current())]) }}"><span class="nahau-g-black-spin" aria-hidden="true"></span><svg viewBox="0 0 48 48" width="20" height="20" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.6l6.7-6.7C35.6 2.4 30.2 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.8 6.1C12.3 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4.1 7.1-10.1 7.1-17.5z"/><path fill="#FBBC05" d="M10.4 28.7A14.5 14.5 0 0 1 9.5 24c0-1.6.3-3.2.8-4.7l-7.8-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.8l7.8-6.1z"/><path fill="#34A853" d="M24 48c6.2 0 11.6-2 15.4-5.6l-7.5-5.8c-2 1.4-4.7 2.3-7.9 2.3-6.3 0-11.7-4.1-13.6-9.8l-7.8 6.1C6.5 42.6 14.6 48 24 48z"/></svg><span>{{ __('Continue with Google') }}</span></a>
            <div class="nahau-links nahau-d-item" style="--i:6">
                <a href="#" data-nahau-panel="forgot">{{ __('Forgot password?') }}</a>
                <a href="#" data-nahau-panel="register">{{ __('Create new account') }}</a>
            </div>
        </section>

        {{-- REGISTER (First Name, Last Name, Email, Password + Eye, Confirm Password + Eye) --}}
        <section class="nahau-panel" data-panel="register">
            <h3 class="nahau-d-item" style="--i:1">{{ __('Create your Account') }}</h3>
            <p class="nahau-sub nahau-d-item" style="--i:2">{{ __('It only takes a minute') }}</p>
            <div class="nahau-d-alert" id="nahauRegAlert" role="alert" hidden></div>
            <form action="{{ route('signup') }}" method="POST" class="nahau-form" id="nahauRegisterForm" data-nahau-ajax-register>
                @csrf
                <input type="hidden" name="nahau_drawer" value="1">
                <div class="nahau-row nahau-d-item" style="--i:3">
                    <div>
                        <label for="nrFirst">{{ __('First Name') }}</label>
                        <input type="text" id="nrFirst" name="first_name" value="{{ old('first_name') }}" placeholder="{{ __('First name') }}" required autocomplete="given-name" enterkeyhint="next">
                        <small class="nahau-err" data-field-err="first_name">@if($regErr && $regErr->has('first_name')){{ $regErr->first('first_name') }}@endif</small>
                    </div>
                    <div>
                        <label for="nrLast">{{ __('Last Name') }}</label>
                        <input type="text" id="nrLast" name="last_name" value="{{ old('last_name') }}" placeholder="{{ __('Last name') }}" required autocomplete="family-name" enterkeyhint="next">
                        <small class="nahau-err" data-field-err="last_name">@if($regErr && $regErr->has('last_name')){{ $regErr->first('last_name') }}@endif</small>
                    </div>
                </div>
                <div class="nahau-d-item" style="--i:4">
                    <label for="nrEmail">{{ __('Email') }}</label>
                    <input type="email" id="nrEmail" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="email" autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="next">
                    <small class="nahau-err" data-field-err="email">@if($regErr && $regErr->has('email')){{ $regErr->first('email') }}@endif</small>
                </div>
                <div class="nahau-d-item" style="--i:5">
                    <label for="nrPass">{{ __('Password') }}</label>
                    <div class="nahau-pass">
                        <input type="password" id="nrPass" name="password" minlength="6" placeholder="{{ __('At least 6 characters') }}" required autocomplete="new-password" enterkeyhint="next">
                        {!! $eyeBtn !!}
                    </div>
                    <small class="nahau-err" data-field-err="password">@if($regErr && $regErr->has('password')){{ $regErr->first('password') }}@endif</small>
                </div>
                <div class="nahau-d-item" style="--i:6">
                    <label for="nrPass2">{{ __('Confirm Password') }}</label>
                    <div class="nahau-pass">
                        <input type="password" id="nrPass2" name="password_confirmation" minlength="6" placeholder="{{ __('Re-type your password') }}" required autocomplete="new-password" enterkeyhint="done">
                        {!! $eyeBtn !!}
                    </div>
                    <small class="nahau-err" data-field-err="password_confirmation">@if($regErr && $regErr->has('password_confirmation')){{ $regErr->first('password_confirmation') }}@endif</small>
                </div>
                <button type="submit" class="nahau-login-btn nahau-d-item" id="nahauRegBtn" style="--i:7">
                    <span class="nahau-spin" aria-hidden="true"></span>
                    <span class="nahau-btn-t">{{ __('Create account') }}</span>
                </button>
            </form>
            <div class="nahau-or nahau-d-item" style="--i:9"><span>{{ __('or') }}</span></div>
            <a class="nahau-google nahau-d-item nx-light" style="--i:9" data-no-spin href="{{ route('auth.google', ['return_to' => request('return_to') ?: (session('url.intended') ?: url()->current())]) }}"><span class="nahau-g-black-spin" aria-hidden="true"></span><svg viewBox="0 0 48 48" width="20" height="20" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.6l6.7-6.7C35.6 2.4 30.2 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.8 6.1C12.3 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4.1 7.1-10.1 7.1-17.5z"/><path fill="#FBBC05" d="M10.4 28.7A14.5 14.5 0 0 1 9.5 24c0-1.6.3-3.2.8-4.7l-7.8-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.8l7.8-6.1z"/><path fill="#34A853" d="M24 48c6.2 0 11.6-2 15.4-5.6l-7.5-5.8c-2 1.4-4.7 2.3-7.9 2.3-6.3 0-11.7-4.1-13.6-9.8l-7.8 6.1C6.5 42.6 14.6 48 24 48z"/></svg><span>{{ __('Continue with Google') }}</span></a>
            <div class="nahau-links nahau-d-item" style="--i:10;justify-content:center">
                <a href="#" data-nahau-panel="login">{{ __('Log in') }}</a>
            </div>
        </section>

        {{-- VERIFY EMAIL (6-Digit OTP) --}}
        <section class="nahau-panel" data-panel="verify">
            <div class="nahau-verify-badge nahau-d-item" style="--i:1" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
            </div>
            <h3 class="nahau-d-item" style="--i:2">{{ __('Verify your email') }}</h3>
            <p class="nahau-sub nahau-d-item" style="--i:3">
                {{ __('Enter the 6-digit verification code sent to') }}
                <strong id="nahauVerifyEmailText">{{ $nahauVerifyEmail }}</strong>
            </p>
            <div class="nahau-d-alert" id="nahauVerifyAlert" role="alert" @unless($verifyErr) hidden @endunless>{{ $verifyErr ?: '' }}</div>
            <div class="nahau-d-ok" id="nahauVerifyOk" role="status" @unless($nahauNotice && $nahauStart === 'verify') hidden @endunless>{{ ($nahauNotice && $nahauStart === 'verify') ? $nahauNotice : '' }}</div>

            <form action="{{ route('signup.verify') }}" method="POST" class="nahau-form" id="nahauVerifyForm" data-nahau-ajax-verify data-resend-url="{{ route('signup.resend') }}">
                @csrf
                <input type="hidden" name="email" id="nahauVerifyEmailInput" value="{{ $nahauVerifyEmail }}">
                <input type="hidden" name="code" id="nahauVerifyCodeHidden" value="">

                <div class="nahau-d-item" style="--i:4">
                    <label for="nahauOtp1">{{ __('Verification Code') }}</label>
                    <div class="nahau-otp-group" role="group" aria-label="{{ __('6-digit verification code') }}">
                        <input type="text" id="nahauOtp1" class="nahau-otp-digit" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="next" aria-label="{{ __('Digit 1 of 6') }}" required>
                        <input type="text" id="nahauOtp2" class="nahau-otp-digit" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="next" aria-label="{{ __('Digit 2 of 6') }}" required>
                        <input type="text" id="nahauOtp3" class="nahau-otp-digit" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="next" aria-label="{{ __('Digit 3 of 6') }}" required>
                        <input type="text" id="nahauOtp4" class="nahau-otp-digit" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="next" aria-label="{{ __('Digit 4 of 6') }}" required>
                        <input type="text" id="nahauOtp5" class="nahau-otp-digit" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="next" aria-label="{{ __('Digit 5 of 6') }}" required>
                        <input type="text" id="nahauOtp6" class="nahau-otp-digit" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="done" aria-label="{{ __('Digit 6 of 6') }}" required>
                    </div>
                    <p class="nahau-otp-hint">{{ __('Code expires in 10 minutes. Check your inbox or spam folder.') }}</p>
                </div>

                <button type="submit" class="nahau-login-btn nahau-d-item" id="nahauVerifyBtn" style="--i:5">
                    <span class="nahau-spin" aria-hidden="true"></span>
                    <span class="nahau-btn-t">{{ __('Verify') }}</span>
                </button>
            </form>

            <div class="nahau-verify-actions nahau-d-item" style="--i:6">
                <button type="button" class="nahau-resend-btn" id="nahauResendBtn" data-label="{{ __('Resend code') }}" data-wait="{{ __('Resend code in') }}">
                    {{ __('Resend code') }}
                </button>
                <a href="#" data-nahau-panel="register">{{ __('Change email') }}</a>
            </div>
        </section>

        {{-- FORGOT PASSWORD --}}
        <section class="nahau-panel" data-panel="forgot">
            <h3 class="nahau-d-item" style="--i:1">{{ __('Forgot password?') }}</h3>
            <p class="nahau-sub nahau-d-item" style="--i:2">{{ __("Enter your email and we'll send you a reset link.") }}</p>
            @if ($nahauNotice && $nahauStart === 'forgot')<div class="nahau-d-ok" role="status">{{ $nahauNotice }}</div>@endif
            <form action="{{ route('password.email') }}" method="POST" class="nahau-form" id="nahauForgotForm">
                @csrf
                <input type="hidden" name="nahau_form" value="forgot">
                <input type="hidden" name="return_to" id="nahauForgotReturnTo" value="{{ request('return_to') ?: session('url.intended') }}">
                <label class="nahau-d-item" style="--i:3" for="nfEmail">{{ __('Email') }}</label>
                <input class="nahau-d-item" style="--i:3" type="email" id="nfEmail" name="email" placeholder="you@example.com" value="{{ old('email') }}" required autocomplete="email" autocapitalize="off" autocorrect="off" spellcheck="false">
                @if($fgErr && $fgErr->has('email'))<small class="nahau-err">{{ $fgErr->first('email') }}</small>@endif
                <button type="submit" class="nahau-login-btn nahau-d-item" style="--i:4"><span class="nahau-spin" aria-hidden="true"></span><span class="nahau-btn-t">{{ __('Send reset link') }}</span></button>
            </form>
            <div class="nahau-links nahau-d-item" style="--i:5">
                <a href="#" data-nahau-panel="login">&larr; {{ __('Back to sign in') }}</a>
            </div>
        </section>
    </div>
</aside>
<style>
.nahau-drawer a.nahau-google.is-loading .nx-spin {
    border-color: rgba(0, 0, 0, .20) !important;
    border-top-color: #111827 !important;
}
.nahau-lockout-box {
    position: relative;
    overflow: hidden;
    background: linear-gradient(180deg, #fffafa 0%, #fff5f5 100%);
    border: 1.5px solid rgba(220, 38, 38, .28);
    border-radius: 14px;
    padding: 18px 15px;
    min-height: 78px;
    margin-bottom: 16px;
    color: #7f1d1d;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .9), 0 6px 20px rgba(220, 38, 38, .08);
    display: flex;
    align-items: center;
}
.nahau-lockout-box[hidden] { display: none !important; }
.nahau-liquid-stage {
    position: absolute;
    inset: 0;
    overflow: hidden;
    pointer-events: none;
    z-index: 1;
}
.nahau-liquid-fill {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 3%;
    background: linear-gradient(180deg, rgba(239, 68, 68, .26) 0%, rgba(220, 38, 38, .40) 100%);
    transition: height .85s linear;
    will-change: height;
}
.nahau-wave-layer {
    position: absolute;
    left: 0;
    width: 200%;
    height: 18px;
    top: -15px;
    display: block;
    pointer-events: none;
}
.nahau-wave-back {
    fill: rgba(248, 113, 113, .30);
    animation: nahauWaveSlideRev 6.4s linear infinite;
    top: -16px;
}
.nahau-wave-front {
    fill: rgba(220, 38, 38, .32);
    animation: nahauWaveSlide 3.8s linear infinite;
    top: -13px;
}
.nahau-lockout-box.is-wave-stopped .nahau-wave-layer {
    animation-play-state: paused !important;
}
@keyframes nahauWaveSlide {
    0% { transform: translateX(0); }
    100% { transform: translateX(-50%); }
}
@keyframes nahauWaveSlideRev {
    0% { transform: translateX(-50%); }
    100% { transform: translateX(0); }
}
.nahau-lockout-content {
    position: relative;
    z-index: 3;
    width: 100%;
}
.nahau-lockout-hd {
    display: flex;
    align-items: center;
    gap: 10px;
}
.nahau-lockout-ic {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    background: rgba(255, 255, 255, .86);
    backdrop-filter: blur(4px);
    color: #dc2626;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: none;
    box-shadow: 0 2px 8px rgba(220, 38, 38, .12);
}
.nahau-lockout-title {
    flex: 1;
    min-width: 0;
    line-height: 1.3;
    background: rgba(255, 255, 255, .62);
    backdrop-filter: blur(4px);
    padding: 4px 8px;
    border-radius: 8px;
}
.nahau-lockout-title strong {
    display: block;
    font-size: 13px;
    font-weight: 800;
    color: #7f1d1d;
}
.nahau-lockout-title span {
    display: block;
    font-size: 11.5px;
    font-weight: 600;
    color: #991b1b;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.nahau-lockout-clock {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-variant-numeric: tabular-nums;
    font-size: 17px;
    font-weight: 800;
    letter-spacing: .04em;
    background: #dc2626;
    color: #ffffff;
    padding: 6px 11px;
    border-radius: 9px;
    flex: none;
    box-shadow: 0 4px 12px rgba(220, 38, 38, .32);
}
.nahau-form input:disabled,
.nahau-login-btn:disabled {
    opacity: .55 !important;
    cursor: not-allowed !important;
}
</style>
<script>
(function initNahauLoginLockout() {
    if (window.__nhLockoutInit) return;
    window.__nhLockoutInit = true;

    var STORAGE_KEY = 'nahau_login_lockouts_v1';
    var LOCKOUT_SECONDS = 300;
    var STATUS_URL = @json(route('auth.lockout.status'));
    var SERVER_FLASH = @json($nahauHasLockout ? $nahauLockout : null);

    var clockOffsetMs = 0; // serverNowMs - Date.now()
    if (SERVER_FLASH && SERVER_FLASH.server_now_ms) {
        clockOffsetMs = Number(SERVER_FLASH.server_now_ms) - Date.now();
    }

    function nowServerMs() {
        return Date.now() + clockOffsetMs;
    }

    function normEmail(v) {
        return String(v || '').trim().toLowerCase();
    }

    function readMap() {
        try {
            var raw = localStorage.getItem(STORAGE_KEY);
            var obj = raw ? JSON.parse(raw) : {};
            if (!obj || typeof obj !== 'object') return {};
            var now = nowServerMs();
            var cleaned = {};
            Object.keys(obj).forEach(function (k) {
                if (Number(obj[k]) > now) cleaned[k] = Number(obj[k]);
            });
            return cleaned;
        } catch (e) {
            return {};
        }
    }

    function writeMap(map) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(map));
        } catch (e) {}
    }

    function setLock(email, lockedUntilMs) {
        var k = normEmail(email);
        if (!k) return;
        var map = readMap();
        if (lockedUntilMs && Number(lockedUntilMs) > nowServerMs()) {
            map[k] = Number(lockedUntilMs);
        } else {
            delete map[k];
        }
        writeMap(map);
    }

    function getLock(email) {
        var k = normEmail(email);
        if (!k) return null;
        var map = readMap();
        return map[k] && map[k] > nowServerMs() ? map[k] : null;
    }

    function fmtMMSS(totalSeconds) {
        var s = Math.max(0, Math.ceil(totalSeconds));
        var m = Math.floor(s / 60);
        var rem = s % 60;
        return (m < 10 ? '0' : '') + m + ':' + (rem < 10 ? '0' : '') + rem;
    }

    // Store server-flashed lockout immediately so refresh/new-tab/reopen never loses it
    if (SERVER_FLASH && SERVER_FLASH.locked && SERVER_FLASH.email && SERVER_FLASH.locked_until_ms) {
        setLock(SERVER_FLASH.email, SERVER_FLASH.locked_until_ms);
    }

    function bindForm(cfg) {
        var form = document.getElementById(cfg.formId);
        var emailInp = document.getElementById(cfg.emailId);
        var passInp = document.getElementById(cfg.passId);
        var submitBtn = cfg.submitId ? document.getElementById(cfg.submitId) : (form ? form.querySelector('button[type="submit"]') : null);
        var box = document.getElementById(cfg.boxId);
        var clockEl = document.getElementById(cfg.clockId);
        var emailLbl = document.getElementById(cfg.emailLblId);
        var liquidEl = document.getElementById(cfg.liquidId);
        var noticeEl = cfg.noticeId ? document.getElementById(cfg.noticeId) : null;
        var alertEl = cfg.alertId ? document.getElementById(cfg.alertId) : null;

        if (!form || !emailInp || !box || !clockEl) return;

        var activeEmail = null;
        var activeUntilMs = null;
        var tickTimer = null;
        var fetchDebounce = null;
        var lastFetchedEmail = '';

        function stopTimer() {
            if (tickTimer) {
                clearInterval(tickTimer);
                tickTimer = null;
            }
        }

        function unlockForm(showReadyNotice) {
            stopTimer();
            activeEmail = null;
            activeUntilMs = null;
            box.classList.add('is-wave-stopped');
            box.hidden = true;
            if (emailInp) emailInp.disabled = false;
            if (passInp) passInp.disabled = false;
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.classList.remove('is-loading');
            }
            if (showReadyNotice && noticeEl) {
                noticeEl.textContent = @json(__('You may now try signing in again.'));
                noticeEl.hidden = false;
            }
        }

        function renderTick() {
            if (!activeUntilMs || !activeEmail) {
                unlockForm(false);
                return;
            }
            var remMs = activeUntilMs - nowServerMs();
            if (remMs <= 0) {
                clockEl.textContent = '00:00';
                if (liquidEl) liquidEl.style.height = '100%';
                box.classList.add('is-wave-stopped');
                setLock(activeEmail, null);
                unlockForm(true);
                return;
            }
            var remSec = Math.ceil(remMs / 1000);
            clockEl.textContent = fmtMMSS(remSec);
            if (liquidEl) {
                // Smooth bottom-to-top liquid fill: ~3% at 05:00 rising steadily to 100% at 00:00
                var elapsedMs = Math.max(0, (LOCKOUT_SECONDS * 1000) - remMs);
                var fillPct = Math.min(100, Math.max(3, (elapsedMs / (LOCKOUT_SECONDS * 1000)) * 100));
                liquidEl.style.height = fillPct.toFixed(2) + '%';
            }
        }

        function applyLock(email, untilMs) {
            var k = normEmail(email);
            if (!k || !untilMs || untilMs <= nowServerMs()) {
                if (activeEmail === k) unlockForm(false);
                return;
            }
            activeEmail = k;
            activeUntilMs = Number(untilMs);
            if (emailLbl) emailLbl.textContent = k;
            if (alertEl) alertEl.style.display = 'none';
            if (noticeEl) noticeEl.hidden = true;
            box.classList.remove('is-wave-stopped');
            box.hidden = false;
            if (emailInp) emailInp.disabled = true;
            if (passInp) passInp.disabled = true;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.remove('is-loading');
            }
            renderTick();
            stopTimer();
            tickTimer = setInterval(renderTick, 250);
        }

        function syncWithServer(email) {
            var k = normEmail(email);
            if (!k || k.indexOf('@') === -1) return;
            lastFetchedEmail = k;
            fetch(STATUS_URL + '?email=' + encodeURIComponent(k), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data) return;
                if (data.server_now_ms) {
                    clockOffsetMs = Number(data.server_now_ms) - Date.now();
                }
                if (data.locked && data.locked_until_ms) {
                    setLock(k, data.locked_until_ms);
                    // Only lock UI if the email input still matches this account (or is blank during restore)
                    var cur = normEmail(emailInp.value);
                    if (cur === '' || cur === k) {
                        if (cur === '') emailInp.value = k;
                        applyLock(k, data.locked_until_ms);
                    }
                } else {
                    setLock(k, null);
                    if (normEmail(emailInp.value) === k || activeEmail === k) {
                        unlockForm(false);
                    }
                }
            })
            .catch(function () {});
        }

        function evaluateCurrentEmail(forceFetch) {
            var cur = normEmail(emailInp.value);
            if (!cur) {
                unlockForm(false);
                return;
            }
            var localUntil = getLock(cur);
            if (localUntil) {
                applyLock(cur, localUntil);
            } else {
                // Immediately unlock for any other user (User B / User C)
                unlockForm(false);
            }
            if (forceFetch || (cur.indexOf('@') !== -1 && cur !== lastFetchedEmail)) {
                syncWithServer(cur);
            }
        }

        emailInp.addEventListener('input', function () {
            var cur = normEmail(emailInp.value);
            var localUntil = getLock(cur);
            if (localUntil) {
                applyLock(cur, localUntil);
            } else if (activeEmail && activeEmail !== cur) {
                unlockForm(false);
            }
            clearTimeout(fetchDebounce);
            fetchDebounce = setTimeout(function () {
                if (cur && cur.indexOf('@') !== -1) syncWithServer(cur);
            }, 300);
        });

        emailInp.addEventListener('blur', function () {
            evaluateCurrentEmail(true);
        });

        form.addEventListener('submit', function (e) {
            var cur = normEmail(emailInp.value);
            var until = getLock(cur);
            if (until && until > nowServerMs()) {
                e.preventDefault();
                applyLock(cur, until);
            }
        });

        // Cross-tab & resume-from-background sync
        window.addEventListener('storage', function (ev) {
            if (ev.key === STORAGE_KEY) evaluateCurrentEmail(false);
        });
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                if (activeEmail) syncWithServer(activeEmail);
                else if (normEmail(emailInp.value)) evaluateCurrentEmail(true);
            }
        });

        // Initial hydration on load (refresh / close-reopen / new tab)
        var initialEmail = normEmail(emailInp.value);
        if (!initialEmail) {
            var map = readMap();
            var keys = Object.keys(map);
            if (keys.length === 1) {
                initialEmail = keys[0];
                emailInp.value = initialEmail;
            }
        }
        if (initialEmail) {
            var localUntil = getLock(initialEmail);
            if (localUntil) applyLock(initialEmail, localUntil);
            syncWithServer(initialEmail);
        }
    }

    function bootAll() {
        bindForm({
            formId: 'nahauLoginForm',
            emailId: 'nahauEmail',
            passId: 'nahauPass',
            submitId: 'nahauLoginSubmitBtn',
            boxId: 'nahauLockoutBox',
            clockId: 'nahauLockoutClock',
            emailLblId: 'nahauLockoutEmail',
            liquidId: 'nahauLockoutLiquid',
            noticeId: 'nahauLoginNotice',
            alertId: 'nahauLoginAlert'
        });
        bindForm({
            formId: 'nhModalFormLogin',
            emailId: 'nhModalEmail',
            passId: 'nhModalPass',
            boxId: 'nhModalLockoutBox',
            clockId: 'nhModalLockoutClock',
            emailLblId: 'nhModalLockoutEmail',
            liquidId: 'nhModalLockoutLiquid'
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootAll);
    } else {
        bootAll();
    }
})();
</script>
@endonce

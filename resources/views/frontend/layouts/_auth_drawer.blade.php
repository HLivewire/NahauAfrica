{{-- Right-side drawer: sign in / create account / verify email OTP / forgot password (opened by "Get Started") --}}
@once
@php
    $nahauStart = session('nahau_panel') ?: (old('nahau_form') ?: null);
    $nahauMsgType = session('type');
    $nahauAlert = session()->has('message') && in_array($nahauMsgType, ['warning', 'danger'], true) ? session('message') : null;
    $nahauNotice = session('nahau_notice');
    $nahauVerifyEmail = session('nahau_verify_email') ?: old('email');
    $regErr = old('nahau_drawer') ? $errors : null;
    $verifyErr = ($nahauStart === 'verify' && $errors->has('code')) ? $errors->first('code') : null;
    $fgErr = old('nahau_form') === 'forgot' ? $errors : null;
    $eyeBtn = '<button type="button" class="nahau-eye" data-nahau-eye aria-label="'.e(__('Show password')).'" data-show="'.e(__('Show password')).'" data-hide="'.e(__('Hide password')).'" aria-pressed="false">'
        .'<svg class="eye-on" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3.2"/></svg>'
        .'<svg class="eye-off" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.9 5.7A9.7 9.7 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-3.2 4M6.1 7.4A15.6 15.6 0 0 0 2.5 12S6 18.5 12 18.5a9.6 9.6 0 0 0 4-.9"/><path d="M9.9 9.9a3.2 3.2 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg>'
        .'</button>';
@endphp
<div class="nahau-overlay" id="nahauOverlay" aria-hidden="true"></div>
<aside class="nahau-drawer" id="nahauDrawer" role="dialog" aria-modal="true" aria-label="{{ __('Account') }}" aria-hidden="true" @if($nahauStart) data-nahau-start="{{ $nahauStart }}" @elseif($nahauAlert || $nahauNotice) data-nahau-start="login" @endif>
    <button type="button" class="nahau-drawer-close" data-nahau-close="drawer" aria-label="{{ __('Close') }}">&times;</button>
    <div class="nahau-drawer-body">
        <a class="nahau-d-logo" href="{{ URL('/') }}"><img src="{{ asset('uploads/images/logo/broadcast_logo_footer.png') }}" alt="{{ config('app.name') }}"></a>

        {{-- LOGIN --}}
        <section class="nahau-panel is-active" data-panel="login">
            <h3 class="nahau-d-item" style="--i:1">{{ __('Welcome back') }}</h3>
            <p class="nahau-sub nahau-d-item" style="--i:2">{{ __('Sign in to continue') }}</p>
            @if ($nahauAlert)<div class="nahau-d-alert" role="alert">{{ $nahauAlert }}</div>@endif
            <div class="nahau-d-ok" id="nahauLoginNotice" role="status" @unless($nahauNotice && in_array($nahauStart, ['login', null], true)) hidden @endunless>{{ ($nahauNotice && in_array($nahauStart, ['login', null], true)) ? $nahauNotice : '' }}</div>
            <form action="{{ route('signin') }}" method="POST" class="nahau-form" id="nahauLoginForm">
                @csrf
                <input type="hidden" name="return_to" value="{{ request('return_to') ?: session('url.intended') }}">
                <label class="nahau-d-item" style="--i:3" for="nahauEmail">{{ __('Email') }}</label>
                <input class="nahau-d-item" style="--i:3" type="email" id="nahauEmail" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="username" autocapitalize="off" autocorrect="off" spellcheck="false" enterkeyhint="next">
                <label class="nahau-d-item" style="--i:4" for="nahauPass">{{ __('Password') }}</label>
                <div class="nahau-pass nahau-d-item" style="--i:4">
                    <input type="password" id="nahauPass" name="password" placeholder="{{ __('Your password') }}" required autocomplete="current-password" enterkeyhint="go">
                    {!! $eyeBtn !!}
                </div>
                <button type="submit" class="nahau-login-btn nahau-d-item" style="--i:5"><span class="nahau-spin" aria-hidden="true"></span><span class="nahau-btn-t">{{ __('Login') }}</span></button>
            </form>
            <div class="nahau-or nahau-d-item" style="--i:9"><span>{{ __('or') }}</span></div>
            <a class="nahau-google nahau-d-item" style="--i:9" data-no-spin href="{{ route('auth.google', ['return_to' => request('return_to') ?: (session('url.intended') ?: url()->current())]) }}" onclick="this.classList.add('is-loading')"><span class="nahau-g-spin" aria-hidden="true"></span><svg viewBox="0 0 48 48" width="20" height="20" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.6l6.7-6.7C35.6 2.4 30.2 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.8 6.1C12.3 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4.1 7.1-10.1 7.1-17.5z"/><path fill="#FBBC05" d="M10.4 28.7A14.5 14.5 0 0 1 9.5 24c0-1.6.3-3.2.8-4.7l-7.8-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.8l7.8-6.1z"/><path fill="#34A853" d="M24 48c6.2 0 11.6-2 15.4-5.6l-7.5-5.8c-2 1.4-4.7 2.3-7.9 2.3-6.3 0-11.7-4.1-13.6-9.8l-7.8 6.1C6.5 42.6 14.6 48 24 48z"/></svg><span>{{ __('Continue with Google') }}</span></a>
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
            <a class="nahau-google nahau-d-item" style="--i:9" data-no-spin href="{{ route('auth.google', ['return_to' => request('return_to') ?: (session('url.intended') ?: url()->current())]) }}" onclick="this.classList.add('is-loading')"><span class="nahau-g-spin" aria-hidden="true"></span><svg viewBox="0 0 48 48" width="20" height="20" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.6l6.7-6.7C35.6 2.4 30.2 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.8 6.1C12.3 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.5 5.8c4.4-4.1 7.1-10.1 7.1-17.5z"/><path fill="#FBBC05" d="M10.4 28.7A14.5 14.5 0 0 1 9.5 24c0-1.6.3-3.2.8-4.7l-7.8-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.8l7.8-6.1z"/><path fill="#34A853" d="M24 48c6.2 0 11.6-2 15.4-5.6l-7.5-5.8c-2 1.4-4.7 2.3-7.9 2.3-6.3 0-11.7-4.1-13.6-9.8l-7.8 6.1C6.5 42.6 14.6 48 24 48z"/></svg><span>{{ __('Continue with Google') }}</span></a>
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
.nahau-drawer a.nahau-google { position: relative !important; }
.nahau-drawer a.nahau-google .nahau-g-spin {
    display: none;
    position: absolute !important;
    left: 50% !important;
    top: 50% !important;
    width: 21px !important;
    height: 21px !important;
    margin: -10.5px 0 0 -10.5px !important;
    border: 2.6px solid rgba(17, 24, 39, .18) !important;
    border-top-color: #E60000 !important;
    border-radius: 50% !important;
    animation: nahauGSpinInline .7s linear infinite !important;
    pointer-events: none;
    z-index: 3;
}
.nahau-drawer a.nahau-google.is-loading > *:not(.nahau-g-spin) {
    opacity: 0 !important;
    visibility: hidden !important;
}
.nahau-drawer a.nahau-google.is-loading .nahau-g-spin {
    display: block !important;
    opacity: 1 !important;
    visibility: visible !important;
}
@keyframes nahauGSpinInline { to { transform: rotate(360deg); } }
</style>
@endonce

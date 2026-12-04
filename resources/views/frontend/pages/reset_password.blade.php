<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ __('Reset your password') }} — Nahau Africa</title>
    <link rel="icon" type="image/png" href="{{ settings()->favicon ? media_url(settings()->favicon) : asset('adminassets/img/nahau/nahau-brand-logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            background: #FAF9F6;
            color: #111827;
            font-family: 'DM Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .nh-rp-shell {
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 16px;
        }
        .nh-rp-card {
            width: 100%;
            max-width: 440px;
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 18px;
            padding: 34px 30px 32px;
            box-shadow: 0 14px 40px rgba(15, 23, 42, 0.07), 0 2px 8px rgba(15, 23, 42, 0.03);
        }
        .nh-rp-brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 8px;
            padding-bottom: 22px;
            margin-bottom: 24px;
            border-bottom: 1px solid #F3F4F6;
        }
        .nh-rp-brand img {
            height: 44px;
            width: auto;
            max-width: 190px;
            object-fit: contain;
            display: block;
        }
        .nh-rp-brand-name {
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #6B7280;
        }
        .nh-rp-title {
            margin: 0 0 6px;
            font-size: 23px;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #0F0F0F;
        }
        .nh-rp-sub {
            margin: 0 0 22px;
            font-size: 14.5px;
            line-height: 1.5;
            color: #6B7280;
        }
        .nh-rp-field {
            margin-bottom: 15px;
        }
        .nh-rp-field label {
            display: block;
            margin: 0 0 6px;
            font-size: 13.5px;
            font-weight: 600;
            color: #1F2937;
        }
        .nh-rp-field input {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            border: 1.5px solid #D1D5DB;
            border-radius: 10px;
            background: #FFFFFF;
            color: #111827;
            font-family: inherit;
            font-size: 15px;
            outline: none;
            transition: border-color 0.16s ease, box-shadow 0.16s ease;
        }
        .nh-rp-field input:focus {
            border-color: #E60000;
            box-shadow: 0 0 0 3px rgba(230, 0, 0, 0.12);
        }
        .nh-rp-pass {
            position: relative;
            display: flex;
            align-items: center;
        }
        .nh-rp-pass input {
            padding-right: 48px;
        }
        .nh-rp-eye {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 38px;
            height: 38px;
            border: 0;
            background: transparent;
            color: #6B7280;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0;
            transition: color 0.15s ease, background 0.15s ease;
        }
        .nh-rp-eye:hover {
            color: #111827;
            background: #F3F4F6;
        }
        .nh-rp-eye svg {
            width: 20px;
            height: 20px;
            fill: none !important;
            stroke: currentColor !important;
            stroke-width: 1.8 !important;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .nh-rp-eye .eye-off { display: none; }
        .nh-rp-eye.is-on .eye-on { display: none; }
        .nh-rp-eye.is-on .eye-off { display: block; }
        .nh-rp-err {
            display: block;
            margin-top: 6px;
            font-size: 13px;
            font-weight: 500;
            color: #DC2626;
        }
        .nh-rp-btn {
            margin-top: 10px;
            width: 100%;
            height: 50px;
            border: 0;
            border-radius: 10px;
            background: #E60000;
            color: #FFFFFF;
            font-family: inherit;
            font-size: 15.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: background 0.16s ease, opacity 0.16s ease, transform 0.14s ease;
        }
        .nh-rp-btn:hover:not(:disabled) {
            background: #C80000;
        }
        .nh-rp-btn:active:not(:disabled) {
            transform: scale(0.99);
        }
        .nh-rp-btn.is-loading,
        .nh-rp-btn:disabled {
            opacity: 0.78;
            cursor: progress;
        }
        .nh-rp-spin {
            display: none;
            width: 18px;
            height: 18px;
            border: 2.5px solid rgba(255, 255, 255, 0.35);
            border-top-color: #FFFFFF;
            border-radius: 50%;
            animation: nhRpSpin 0.65s linear infinite;
            flex-shrink: 0;
        }
        .nh-rp-btn.is-loading .nh-rp-spin {
            display: inline-block;
        }
        .nh-rp-busy {
            position: fixed;
            inset: 0;
            z-index: 99999;
            display: none;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 14px;
            background: rgba(15, 23, 42, 0.52);
            color: #FFFFFF;
            font-weight: 600;
            font-size: 16px;
            backdrop-filter: blur(2.5px);
            -webkit-backdrop-filter: blur(2.5px);
        }
        .nh-rp-busy.on { display: flex; }
        .nh-rp-busy i {
            display: block;
            width: 40px;
            height: 40px;
            border: 4px solid rgba(255, 255, 255, 0.30);
            border-top-color: #FFFFFF;
            border-radius: 50%;
            animation: nhRpSpin 0.7s linear infinite;
        }
        @keyframes nhRpSpin { to { transform: rotate(360deg); } }
        @media (max-width: 480px) {
            .nh-rp-card {
                padding: 26px 20px 26px;
                border-radius: 14px;
            }
            .nh-rp-title { font-size: 21px; }
        }
    </style>
</head>
<body>
@php
    $logoUrl = settings()->logo ? media_url(settings()->logo) : asset('adminassets/img/nahau/nahau-brand-logo.png');
    $eyeBtn = '<button type="button" class="nh-rp-eye" data-rp-eye aria-label="'.e(__('Show password')).'" data-show="'.e(__('Show password')).'" data-hide="'.e(__('Hide password')).'" aria-pressed="false">'
        .'<svg class="eye-on" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3.2"/></svg>'
        .'<svg class="eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="M9.9 5.7A9.7 9.7 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-3.2 4M6.1 7.4A15.6 15.6 0 0 0 2.5 12S6 18.5 12 18.5a9.6 9.6 0 0 0 4-.9"/><path d="M9.9 9.9a3.2 3.2 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg>'
        .'</button>';
@endphp
<main class="nh-rp-shell">
    <div class="nh-rp-card">
        <div class="nh-rp-brand">
            <img src="{{ $logoUrl }}" alt="Nahau Africa">
            <span class="nh-rp-brand-name">Nahau Africa</span>
        </div>

        <h1 class="nh-rp-title">{{ __('Reset your password') }}</h1>
        <p class="nh-rp-sub">{{ __('Enter your new password below and save to continue.') }}</p>

        <form id="nhResetForm" method="POST" action="{{ route('password.update') }}" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="return_to" value="{{ old('return_to', $returnTo ?? '') }}">

            <div class="nh-rp-field">
                <label for="rpEmail">{{ __('Email') }}</label>
                <input id="rpEmail" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" autocapitalize="off" autocorrect="off" spellcheck="false">
                @error('email')<small class="nh-rp-err" role="alert">{{ $message }}</small>@enderror
            </div>

            <div class="nh-rp-field">
                <label for="rpPass">{{ __('New password') }}</label>
                <div class="nh-rp-pass">
                    <input id="rpPass" type="password" name="password" minlength="6" placeholder="{{ __('Enter new password') }}" required autocomplete="new-password">
                    {!! $eyeBtn !!}
                </div>
                @error('password')<small class="nh-rp-err" role="alert">{{ $message }}</small>@enderror
            </div>

            <div class="nh-rp-field">
                <label for="rpPass2">{{ __('Confirm password') }}</label>
                <div class="nh-rp-pass">
                    <input id="rpPass2" type="password" name="password_confirmation" minlength="6" placeholder="{{ __('Re-type new password') }}" required autocomplete="new-password">
                    {!! $eyeBtn !!}
                </div>
                <small class="nh-rp-err" id="rpMatchErr" role="alert" hidden></small>
            </div>

            <button class="nh-rp-btn" id="nhResetSaveBtn" type="submit">
                <span class="nh-rp-spin" aria-hidden="true"></span>
                <span>{{ __('Save') }}</span>
            </button>
        </form>
    </div>
</main>

<div class="nh-rp-busy" id="nhRpBusy" role="status" aria-live="polite">
    <i></i>
    <span>{{ __('Saving password…') }}</span>
</div>

<script>
(function () {
    document.querySelectorAll('[data-rp-eye]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var wrap = btn.closest('.nh-rp-pass');
            var inp = wrap ? wrap.querySelector('input') : null;
            if (!inp) return;
            var show = inp.type === 'password';
            inp.type = show ? 'text' : 'password';
            btn.classList.toggle('is-on', show);
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? (btn.getAttribute('data-hide') || 'Hide password') : (btn.getAttribute('data-show') || 'Show password'));
        });
    });

    var form = document.getElementById('nhResetForm');
    var btn = document.getElementById('nhResetSaveBtn');
    var busy = document.getElementById('nhRpBusy');
    var matchErr = document.getElementById('rpMatchErr');

    if (form && btn) {
        form.addEventListener('submit', function (e) {
            var email = document.getElementById('rpEmail');
            var p1 = document.getElementById('rpPass');
            var p2 = document.getElementById('rpPass2');
            if (matchErr) { matchErr.hidden = true; matchErr.textContent = ''; }

            if (!form.checkValidity()) {
                e.preventDefault();
                form.reportValidity();
                return;
            }
            if (p1 && p2 && p1.value !== p2.value) {
                e.preventDefault();
                if (matchErr) {
                    matchErr.textContent = '{{ __("Passwords do not match.") }}';
                    matchErr.hidden = false;
                }
                p2.focus();
                return;
            }
            btn.classList.add('is-loading');
            btn.setAttribute('aria-busy', 'true');
            btn.disabled = true;
            if (busy) busy.classList.add('on');
        });
    }
})();
</script>
</body>
</html>

<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'sw' ? 'sw' : 'en' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Password Change Required — Nahau Africa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --bg: #f4f6fb;
            --card: #ffffff;
            --ink: #0f172a;
            --muted: #64748b;
            --line: #e2e8f0;
            --accent: #d91c24;
            --accent-dark: #b4131a;
            --ok: #16a34a;
            --warn-bg: #fff7ed;
            --warn-border: #fed7aa;
            --warn-ink: #9a3412;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: radial-gradient(circle at top right, rgba(217, 28, 36, .08), transparent 45%),
                        radial-gradient(circle at bottom left, rgba(15, 23, 42, .06), transparent 50%),
                        var(--bg);
            color: var(--ink);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        .pw-card {
            width: 100%;
            max-width: 480px;
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, .08);
            overflow: hidden;
        }
        .pw-top {
            padding: 26px 28px 20px;
            border-bottom: 1px solid var(--line);
            background: linear-gradient(180deg, #ffffff 0%, #fafbff 100%);
        }
        .pw-brand {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
        }
        .pw-brand img {
            height: 36px;
            width: auto;
            object-fit: contain;
        }
        .pw-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 999px;
            background: #fef2f2;
            color: var(--accent);
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: .02em;
        }
        .pw-top h1 {
            margin: 0 0 8px;
            font-size: 21px;
            font-weight: 800;
            letter-spacing: -.02em;
        }
        .pw-top p {
            margin: 0;
            font-size: 13.5px;
            line-height: 1.55;
            color: var(--muted);
        }
        .pw-body {
            padding: 24px 28px 26px;
        }
        .pw-notice {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            border-radius: 12px;
            background: var(--warn-bg);
            border: 1px solid var(--warn-border);
            color: var(--warn-ink);
            font-size: 12.8px;
            line-height: 1.5;
            margin-bottom: 18px;
        }
        .pw-errors {
            padding: 12px 14px;
            border-radius: 12px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-size: 13px;
            margin-bottom: 18px;
        }
        .pw-errors ul {
            margin: 4px 0 0;
            padding-left: 18px;
        }
        .pw-field {
            margin-bottom: 16px;
        }
        .pw-field label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 6px;
            color: var(--ink);
        }
        .pw-input-wrap {
            position: relative;
        }
        .pw-input-wrap input {
            width: 100%;
            height: 44px;
            padding: 0 42px 0 14px;
            border-radius: 10px;
            border: 1.5px solid var(--line);
            font-size: 14px;
            font-family: inherit;
            color: var(--ink);
            background: #fff;
            transition: border-color .15s, box-shadow .15s;
        }
        .pw-input-wrap input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(217, 28, 36, .12);
        }
        .pw-eye {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            width: 30px;
            height: 30px;
            border: 0;
            background: transparent;
            color: var(--muted);
            cursor: pointer;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .pw-eye:hover { color: var(--ink); background: #f1f5f9; }
        .pw-rules {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px 12px;
            margin: 10px 0 18px;
            padding: 12px 14px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid var(--line);
            font-size: 12px;
            color: var(--muted);
        }
        .pw-rule {
            display: flex;
            align-items: center;
            gap: 7px;
            transition: color .15s;
        }
        .pw-rule.met {
            color: var(--ok);
            font-weight: 600;
        }
        .pw-submit {
            width: 100%;
            height: 46px;
            border: 0;
            border-radius: 11px;
            background: var(--accent);
            color: #fff;
            font-size: 14.5px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background .15s, transform .1s;
        }
        .pw-submit:hover { background: var(--accent-dark); }
        .pw-submit:disabled { opacity: .75; cursor: wait; }
        .pw-spin {
            display: none;
            width: 18px;
            height: 18px;
            border: 2.5px solid rgba(255,255,255,.35);
            border-top-color: #fff;
            border-radius: 50%;
            animation: pwspin .7s linear infinite;
        }
        .pw-submit.is-loading .pw-btn-text { display: none; }
        .pw-submit.is-loading .pw-spin { display: inline-block; }
        @keyframes pwspin { to { transform: rotate(360deg); } }
        .pw-foot {
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12.5px;
            color: var(--muted);
        }
        .pw-foot a {
            color: var(--ink);
            font-weight: 600;
            text-decoration: none;
        }
        .pw-foot a:hover { color: var(--accent); }
        @media (max-width: 480px) {
            .pw-top, .pw-body { padding-left: 20px; padding-right: 20px; }
            .pw-rules { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    @php
        $policyLabel = $maxAgeMinutes >= 1440
            ? round($maxAgeMinutes / 1440) . ' days'
            : ($maxAgeMinutes === 1 ? '1 minute' : $maxAgeMinutes . ' minutes');
    @endphp
    <div class="pw-card">
        <div class="pw-top">
            <div class="pw-brand">
                <img src="{{ asset('adminassets/img/nahau/logo-light.png') }}" alt="Nahau Africa">
                <span class="pw-badge"><i class="fas fa-shield-halved"></i> Security Policy</span>
            </div>
            <h1>Update Your Administrator Password</h1>
            <p>To keep Nahau Africa's administration secure, administrator passwords must be rotated every <strong>{{ $policyLabel }}</strong>. Access to admin pages is paused until you set a new password.</p>
        </div>

        <div class="pw-body">
            <div class="pw-notice">
                <i class="fas fa-clock" style="margin-top:2px"></i>
                <div>
                    Signed in as <strong>{{ trim(($user->first_name ?? '').' '.($user->last_name ?? '')) ?: $user->email }}</strong>.<br>
                    Last password change: <strong>{{ $lastChanged ? $lastChanged->diffForHumans() : 'Never recorded' }}</strong>.
                </div>
            </div>

            @if($errors->any())
                <div class="pw-errors" role="alert">
                    <strong>Please fix the following:</strong>
                    <ul>
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.password.expired.save') }}" id="pw-expired-form">
                @csrf

                <div class="pw-field">
                    <label for="current_password">Current Password</label>
                    <div class="pw-input-wrap">
                        <input type="password" id="current_password" name="current_password" required autocomplete="current-password" placeholder="Enter your current password">
                        <button type="button" class="pw-eye" data-toggle-pw="current_password" aria-label="Toggle visibility"><i class="far fa-eye"></i></button>
                    </div>
                </div>

                <div class="pw-field">
                    <label for="password">New Password</label>
                    <div class="pw-input-wrap">
                        <input type="password" id="password" name="password" required autocomplete="new-password" placeholder="Create a strong new password">
                        <button type="button" class="pw-eye" data-toggle-pw="password" aria-label="Toggle visibility"><i class="far fa-eye"></i></button>
                    </div>
                </div>

                <div class="pw-field">
                    <label for="password_confirmation">Confirm New Password</label>
                    <div class="pw-input-wrap">
                        <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" placeholder="Re-enter your new password">
                        <button type="button" class="pw-eye" data-toggle-pw="password_confirmation" aria-label="Toggle visibility"><i class="far fa-eye"></i></button>
                    </div>
                </div>

                <div class="pw-rules" id="pw-rules">
                    <div class="pw-rule" data-rule="len"><i class="fas fa-circle-check"></i> At least 8 characters</div>
                    <div class="pw-rule" data-rule="case"><i class="fas fa-circle-check"></i> Upper &amp; lowercase</div>
                    <div class="pw-rule" data-rule="num"><i class="fas fa-circle-check"></i> At least 1 number</div>
                    <div class="pw-rule" data-rule="sym"><i class="fas fa-circle-check"></i> At least 1 symbol</div>
                </div>

                <button type="submit" class="pw-submit" id="pw-submit-btn">
                    <span class="pw-btn-text"><i class="fas fa-key"></i> Update Password &amp; Continue</span>
                    <span class="pw-spin" aria-hidden="true"></span>
                </button>
            </form>

            <div class="pw-foot">
                <span>Protected by Nahau Security</span>
                <a href="{{ route('logout') }}"><i class="fas fa-right-from-bracket"></i> Sign out</a>
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const inp = document.getElementById(btn.getAttribute('data-toggle-pw'));
                if (!inp) return;
                const isPw = inp.type === 'password';
                inp.type = isPw ? 'text' : 'password';
                const ic = btn.querySelector('i');
                if (ic) ic.className = isPw ? 'far fa-eye-slash' : 'far fa-eye';
            });
        });

        const pwInput = document.getElementById('password');
        const rules = {
            len: v => v.length >= 8,
            case: v => /[a-z]/.test(v) && /[A-Z]/.test(v),
            num: v => /\d/.test(v),
            sym: v => /[^A-Za-z0-9]/.test(v)
        };
        if (pwInput) {
            pwInput.addEventListener('input', function () {
                const v = pwInput.value || '';
                Object.keys(rules).forEach(function (k) {
                    const el = document.querySelector('[data-rule="' + k + '"]');
                    if (el) el.classList.toggle('met', rules[k](v));
                });
            });
        }

        const form = document.getElementById('pw-expired-form');
        const btn = document.getElementById('pw-submit-btn');
        if (form && btn) {
            form.addEventListener('submit', function () {
                btn.classList.add('is-loading');
                btn.disabled = true;
            });
        }
    </script>
</body>
</html>

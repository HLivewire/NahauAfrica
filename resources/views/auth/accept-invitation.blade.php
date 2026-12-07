<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Create Your Password · Nahau Africa</title>
    <link rel="icon" type="image/png" href="{{ asset('adminassets/img/nahau/favicon-180.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@500;600;700;800&family=Nunito+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --pri: #C80000;
            --pri-hover: #A00000;
            --bg: #F8F9FA;
            --card-bg: #FFFFFF;
            --text-main: #111827;
            --text-mut: #6B7280;
            --border: #E5E7EB;
            --focus-ring: rgba(200, 0, 0, 0.22);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 0;
            background-color: var(--bg);
            font-family: 'Nunito Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 24px 16px;
        }
        .inv-box {
            width: 100%;
            max-width: 460px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.06);
            overflow: hidden;
            animation: rise 0.24s cubic-bezier(.4, 0, .2, 1);
        }
        @keyframes rise {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        /* Header: Clean White Background with Official Logo */
        .inv-head {
            background: #FFFFFF;
            padding: 30px 24px 22px;
            text-align: center;
            border-bottom: 1px solid #F3F4F6;
        }
        .inv-logo-img {
            height: 44px;
            width: auto;
            display: inline-block;
            vertical-align: middle;
        }
        .inv-body {
            padding: 28px 26px 26px;
        }
        .inv-welcome {
            font-size: 20px;
            font-weight: 800;
            margin: 0 0 6px;
            color: var(--text-main);
        }
        .inv-desc {
            font-size: 13.5px;
            color: var(--text-mut);
            line-height: 1.5;
            margin: 0 0 18px;
        }
        /* Clean Role Box (No Red Left Border, Real SVG Icon) */
        .role-box {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #F9FAFB;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 22px;
        }
        .role-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: #FEE2E2;
            color: var(--pri);
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }
        .role-info {
            line-height: 1.35;
        }
        .role-label {
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--text-mut);
        }
        .role-title {
            font-size: 14.5px;
            font-weight: 800;
            color: var(--text-main);
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #374151;
            margin-bottom: 6px;
        }
        /* Input with Eye Icon */
        .pw-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .form-input {
            width: 100%;
            height: 44px;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 10px 42px 10px 14px;
            font-size: 14px;
            font-family: inherit;
            color: var(--text-main);
            background: #ffffff;
            transition: border-color .15s, box-shadow .15s;
        }
        .form-input:focus {
            outline: none;
            border-color: var(--pri);
            box-shadow: 0 0 0 3px var(--focus-ring);
        }
        .form-input[readonly] {
            background: #F3F4F6;
            color: #6B7280;
            padding-right: 14px;
            cursor: not-allowed;
        }
        /* Toggle Eye Button */
        .eye-btn {
            all: unset;
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            width: 28px;
            height: 28px;
            display: grid;
            place-items: center;
            cursor: pointer;
            color: #9CA3AF;
            border-radius: 4px;
            transition: color .15s;
        }
        .eye-btn:hover {
            color: #111827;
        }
        .err {
            display: block;
            font-size: 12px;
            color: #DC2626;
            font-weight: 600;
            margin-top: 4px;
        }
        /* Clean Password Checklist */
        .pw-checklist {
            list-style: none;
            padding: 0;
            margin: 8px 0 16px;
            font-size: 12px;
            color: var(--text-mut);
        }
        .pw-checklist li {
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: color .15s;
        }
        .pw-checklist li.valid {
            color: #16A34A;
            font-weight: 700;
        }
        .btn-submit {
            all: unset;
            width: 100%;
            height: 46px;
            border-radius: 8px;
            background: linear-gradient(135deg, #C80000 0%, #E60000 100%);
            color: #ffffff;
            font-size: 14.5px;
            font-weight: 700;
            text-align: center;
            cursor: pointer;
            transition: opacity .15s, transform .1s;
            margin-top: 6px;
            box-shadow: 0 4px 12px rgba(200, 0, 0, 0.22);
            box-sizing: border-box;
            display: block;
        }
        .btn-submit:hover {
            opacity: 0.94;
        }
        .btn-submit:active {
            transform: scale(0.99);
        }
        .inv-footer {
            text-align: center;
            margin-top: 18px;
            font-size: 12px;
            color: var(--text-mut);
        }
        .inv-footer a {
            color: var(--pri);
            text-decoration: none;
            font-weight: 700;
        }
        .inv-busy {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(2px);
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 12px;
            color: #FFFFFF;
            font-size: 14.5px;
            font-weight: 700;
        }
        .inv-busy.on {
            display: flex;
        }
        .inv-spin {
            width: 34px;
            height: 34px;
            border: 3.5px solid rgba(255, 255, 255, 0.3);
            border-top-color: #FFFFFF;
            border-radius: 50%;
            animation: invSpin 0.7s linear infinite;
        }
        @keyframes invSpin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="inv-box">
        <!-- Header (White background + Official Logo) -->
        <div class="inv-head">
            <img src="{{ asset('uploads/images/logo/broadcast_logo_footer.png') }}" alt="Nahau Africa" class="inv-logo-img">
        </div>

        <div class="inv-body">
            <h2 class="inv-welcome">Welcome, {{ $user->first_name ?: 'there' }}!</h2>
            <p class="inv-desc">
                Please create a secure password to activate your account and access your dashboard.
            </p>

            <!-- Role Card (Clean Border, Real SVG Icon) -->
            <div class="role-box">
                <div class="role-icon">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </div>
                <div class="role-info">
                    <div class="role-label">Assigned Role</div>
                    <div class="role-title">{{ $roleName }}</div>
                </div>
            </div>

            <form method="POST" action="{{ route('invitation.accept.store', $token) }}" id="invForm">
                @csrf

                <!-- Email (Readonly) -->
                <div class="form-group">
                    <label class="form-label" for="inpEmail">Email Address</label>
                    <input id="inpEmail" type="email" class="form-input" value="{{ $user->email }}" readonly>
                </div>

                <!-- New Password with Eye Icon -->
                <div class="form-group">
                    <label class="form-label" for="inpPw">New Password</label>
                    <div class="pw-wrap">
                        <input id="inpPw" type="password" name="password" class="form-input" placeholder="Enter new strong password" required autofocus minlength="10">
                        <button type="button" class="eye-btn" data-target="inpPw" title="Show or hide password" aria-label="Toggle password visibility">
                            <svg class="eye-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <span class="err">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Confirm Password with Eye Icon -->
                <div class="form-group">
                    <label class="form-label" for="inpPwc">Confirm Password</label>
                    <div class="pw-wrap">
                        <input id="inpPwc" type="password" name="password_confirmation" class="form-input" placeholder="Confirm your password" required minlength="10">
                        <button type="button" class="eye-btn" data-target="inpPwc" title="Show or hide password" aria-label="Toggle password visibility">
                            <svg class="eye-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11-8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                    @error('password_confirmation')
                        <span class="err">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Live Checklist in English -->
                <ul class="pw-checklist">
                    <li id="chkLen">○ At least 10 characters</li>
                    <li id="chkNum">○ At least 1 number (0-9)</li>
                    <li id="chkMatch">○ Passwords match</li>
                </ul>

                <button type="submit" class="btn-submit" id="btnSubmit">
                    Save &amp; Continue to Sign In
                </button>
            </form>
        </div>
    </div>

    <div class="inv-busy" id="invBusy" role="status" aria-live="polite">
        <div class="inv-spin"></div>
        <span>Saving password…</span>
    </div>

    <div class="inv-footer">
        &copy; {{ date('Y') }} Nahau Africa · <a href="{{ url('/') }}">Return to Home</a>
    </div>

    <script>
    (function() {
        var pw = document.getElementById('inpPw');
        var pwc = document.getElementById('inpPwc');
        var chkLen = document.getElementById('chkLen');
        var chkNum = document.getElementById('chkNum');
        var chkMatch = document.getElementById('chkMatch');

        function validate() {
            var v = pw.value || '';
            var vc = pwc.value || '';

            var hasLen = v.length >= 10;
            var hasNum = /\d/.test(v);
            var isMatch = v.length > 0 && v === vc;

            chkLen.className = hasLen ? 'valid' : '';
            chkLen.innerHTML = (hasLen ? '✓ ' : '○ ') + 'At least 10 characters';

            chkNum.className = hasNum ? 'valid' : '';
            chkNum.innerHTML = (hasNum ? '✓ ' : '○ ') + 'At least 1 number (0-9)';

            chkMatch.className = isMatch ? 'valid' : '';
            chkMatch.innerHTML = (isMatch ? '✓ ' : '○ ') + 'Passwords match';
        }

        pw.addEventListener('input', validate);
        pwc.addEventListener('input', validate);

        // Eye Toggle for Show/Hide Password
        var eyeSvg = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
        var eyeOffSvg = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

        document.querySelectorAll('.eye-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                var targetId = this.getAttribute('data-target');
                var inp = document.getElementById(targetId);
                if (!inp) return;

                if (inp.type === 'password') {
                    inp.type = 'text';
                    this.innerHTML = eyeOffSvg;
                    this.title = 'Hide password';
                } else {
                    inp.type = 'password';
                    this.innerHTML = eyeSvg;
                    this.title = 'Show password';
                }
            });
        });
        var invForm = document.getElementById('invForm');
        var invBusy = document.getElementById('invBusy');
        var btnSubmit = document.getElementById('btnSubmit');
        if (invForm) {
            invForm.addEventListener('submit', function() {
                if (btnSubmit) btnSubmit.disabled = true;
                if (invBusy) invBusy.classList.add('on');
            });
        }
    })();
    </script>
</body>
</html>

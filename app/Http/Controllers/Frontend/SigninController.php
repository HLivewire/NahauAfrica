<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\PendingRegistration;
use App\Nahau\LoginThrottle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class SigninController extends Controller
{
    /**
     * Authoritative per-account lockout status for real-time countdown persistence
     * across refreshes, reopened browsers, and multiple tabs.
     */
    public function lockoutStatus(Request $request)
    {
        $email = LoginThrottle::normalize((string) $request->query('email', ''));

        return response()->json(LoginThrottle::status($email));
    }

    public function maanSigninLogin(Request $request)
    {
        $email = LoginThrottle::normalize((string) $request->input('email'));
        $password = (string) $request->input('password');
        $returnUrl = $this->resolveReturnUrl($request);

        // 0. Check if this account has been blocked by an Administrator
        if (\App\Nahau\AccountBlocker::isEmailBlocked($email)) {
            \App\Nahau\Audit::log('login_blocked', null, 'Blocked password sign-in attempt: ' . $email, null, 'web');

            return redirect()->back()
                ->withInput(['email' => $email])
                ->with('nahau_panel', 'login')
                ->with('message', __('Your account has been blocked by an administrator. Please contact support.'))
                ->with('type', 'danger');
        }

        // 1. Per-account lockout check (ONLY affects this specific email; never blocks other users)
        $lockStatus = LoginThrottle::status($email);
        if ($lockStatus['locked']) {
            \App\Nahau\Audit::log('login_locked', null, 'Blocked login during 5m lockout: ' . $email, null, 'web');

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('This account is temporarily locked due to 3 consecutive failed login attempts.'),
                    'lockout' => $lockStatus,
                ], 429);
            }

            return redirect()->back()
                ->withInput(['email' => $email])
                ->with('nahau_panel', 'login')
                ->with('nahau_lockout', $lockStatus);
        }

        // Staff (admin / super admin / editors / authors / writers) sign in first and go straight to their role dashboard.
        $staff = \App\Models\User::where('email', $email)->first();
        if ($staff && (int) $staff->is_active !== 0 && \Illuminate\Support\Facades\Hash::check($password, $staff->password)) {
            LoginThrottle::clear($email);
            Auth::guard('web')->login($staff);
            $request->session()->regenerate();
            $request->session()->put('nahau_last_activity', time());
            $returnPath = $returnUrl ? rtrim((string) parse_url($returnUrl, PHP_URL_PATH), '/') : '';
            if ($returnUrl && ! in_array($returnPath, ['', '/', '/en', '/sw'], true)) {
                return redirect($returnUrl);
            }
            return redirect()->intended(\App\Nahau\Panel::homeRoute($staff));
        }

        $credentials = ['email' => $email, 'password' => $password];

        if (Auth::guard('maanuser')->attempt($credentials)) {
            LoginThrottle::clear($email);
            $request->session()->regenerate();
            $request->session()->put('nahau_last_activity', time());
            Session::flash('message', 'Welcome back to Nahau Africa!');
            return redirect($returnUrl ?: route('home'));
        }

        // If the user started registering but hasn't verified their 6-digit email OTP yet, guide them back to Verify.
        if ($email !== '' && PendingRegistration::where('email', $email)->exists()) {
            $request->session()->put('nahau_verify_email', $email);
            return redirect()->back()
                ->withInput(['email' => $email])
                ->with('nahau_panel', 'verify')
                ->with('nahau_verify_email', $email)
                ->withErrors(['code' => __('Please verify your email address using the 6-digit code sent to your inbox before signing in.')]);
        }

        \App\Nahau\Audit::log('login_failed', null, 'Kuingia kumeshindwa: ' . $email, null, 'web');

        // 2. Record failed attempt strictly for THIS user account only
        $failure = LoginThrottle::recordFailure($email);
        if ($failure['locked']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('Too many failed login attempts. This account is temporarily locked for 5 minutes.'),
                    'lockout' => $failure,
                ], 429);
            }

            return redirect()->back()
                ->withInput(['email' => $email])
                ->with('nahau_panel', 'login')
                ->with('nahau_lockout', $failure);
        }

        $this->setError(__('Invalid email or password.'));

        return redirect()->back()
            ->withInput(['email' => $email])
            ->with('nahau_panel', 'login')
            ->with('nahau_login_attempts', $failure);
    }

    public function maanSignout()
    {
        // Reader sign out: leave both guards and drop the whole session, so the menu really shows signed-out.
        \Illuminate\Support\Facades\Auth::guard('maanuser')->logout();
        \Illuminate\Support\Facades\Auth::guard('web')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect('/')->with('message', 'Umetoka kwa usalama. Karibu tena!')->with('type', 'success');
    }

    private function resolveReturnUrl(Request $request): ?string
    {
        $expiredReturn = session()->pull('nahau_expired_return');
        $intended = session()->pull('url.intended');
        $formReturn = trim((string) $request->input('return_to', ''));
        $formReturnPath = $formReturn !== '' ? rtrim((string) parse_url($formReturn, PHP_URL_PATH), '/') : '';

        // Session-expired intended URL takes highest priority; if form return_to is just '/', prefer url.intended
        $candidates = [];
        if ($expiredReturn) {
            $candidates[] = $expiredReturn;
        }
        if ($formReturn !== '' && ! in_array($formReturnPath, ['', '/', '/en', '/sw'], true)) {
            $candidates[] = $formReturn;
        }
        if ($intended) {
            $candidates[] = $intended;
        }
        if ($formReturn !== '') {
            $candidates[] = $formReturn;
        }
        $candidates[] = url()->previous();

        $allowedHosts = array_filter([
            strtolower($request->getHost()),
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
        ]);

        foreach ($candidates as $raw) {
            $url = trim((string) $raw);
            if ($url === '') {
                continue;
            }
            $path = $url;
            $query = '';
            $frag = '';
            if (! str_starts_with($url, '/')) {
                $parsed = parse_url($url);
                if (! is_array($parsed) || empty($parsed['host']) || ! in_array(strtolower($parsed['host']), $allowedHosts, true)) {
                    continue;
                }
                $path = $parsed['path'] ?? '/';
                $query = isset($parsed['query']) ? ('?' . $parsed['query']) : '';
                $frag = isset($parsed['fragment']) ? ('#' . $parsed['fragment']) : '';
            } elseif (str_starts_with($url, '//')) {
                continue;
            }

            $cleanPath = '/' . ltrim((string) parse_url($path, PHP_URL_PATH), '/');
            if (preg_match('#^/(signin|signup|login|logout|signout|forgot-password|reset-password|auth/google)(/|$)#i', $cleanPath)) {
                continue;
            }

            return str_starts_with($url, '/') ? $url : ($path . $query . $frag);
        }

        return null;
    }
}

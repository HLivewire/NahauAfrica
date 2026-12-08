<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\PendingRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class SigninController extends Controller
{
    public function maanSigninLogin(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email')));
        $password = (string) $request->input('password');
        $returnUrl = $this->resolveReturnUrl($request);

        // Staff (admin / super admin / editors / authors / writers) sign in first and go straight to their role dashboard.
        $staff = \App\Models\User::where('email', $email)->first();
        if ($staff && (int) $staff->is_active !== 0 && \Illuminate\Support\Facades\Hash::check($password, $staff->password)) {
            Auth::guard('web')->login($staff);
            $request->session()->regenerate();
            $returnPath = $returnUrl ? rtrim((string) parse_url($returnUrl, PHP_URL_PATH), '/') : '';
            if ($returnUrl && ! in_array($returnPath, ['', '/', '/en', '/sw'], true)) {
                return redirect($returnUrl);
            }
            return redirect()->intended(\App\Nahau\Panel::homeRoute($staff));
        }

        $credentials = ['email' => $email, 'password' => $password];

        if (Auth::guard('maanuser')->attempt($credentials)) {
            $request->session()->regenerate();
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
        $this->setError('Invalid Email or Password !');
        return redirect()->back()->withInput(['email' => $email])->with('nahau_panel', 'login');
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
        $candidates = [
            $request->input('return_to'),
            session()->pull('url.intended'),
            url()->previous(),
        ];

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

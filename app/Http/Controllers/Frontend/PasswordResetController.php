<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

/**
 * Forgot / reset password for frontend readers (guard "maanuser").
 */
class PasswordResetController extends Controller
{
    /** Drawer form: email a reset link. Always answers the same way so emails can't be probed. */
    public function sendLink(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $request->validate(['email' => 'required|email']);

        $returnTo = $this->sanitizeReturnUrl($request->input('return_to') ?: session('url.intended'), $request);
        if ($returnTo) {
            $request->session()->put('nahau_reset_return_to', $returnTo);
        }

        try {
            Password::broker('maanusers')->sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()
            ->with('nahau_panel', 'forgot')
            ->with('nahau_notice', __('If that email is registered, a password reset link has been sent to your email.'));
    }

    public function form(Request $request, string $token)
    {
        $returnTo = $this->sanitizeReturnUrl($request->query('return_to') ?: session('nahau_reset_return_to'), $request);

        return view('frontend.pages.reset_password', [
            'token' => $token,
            'email' => $request->query('email'),
            'returnTo' => $returnTo,
        ]);
    }

    public function reset(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:6|confirmed',
        ]);

        $status = Password::broker('maanusers')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill(['password' => Hash::make($password)])->save();
                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            $returnTo = $this->sanitizeReturnUrl($request->input('return_to') ?: session('nahau_reset_return_to'), $request);
            $request->session()->forget('nahau_reset_return_to');

            if ($returnTo) {
                $request->session()->put('url.intended', $returnTo);
            }

            $target = $returnTo ?: route('home');

            return redirect($target)
                ->with('nahau_panel', 'login')
                ->withInput(['email' => $request->input('email')])
                ->with('nahau_notice', __('Password updated! Enter your new password to sign in.'));
        }

        return back()->withInput($request->only('email', 'return_to'))->withErrors(['email' => __($status)]);
    }

    /**
     * Prevent open-redirect attacks: only allow relative paths or URLs matching the app host.
     */
    private function sanitizeReturnUrl(?string $url, Request $request): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        // Reject reset-password/auth URLs so we don't loop back to the reset page
        if (str_contains($url, '/reset-password') || str_contains($url, '/forgot-password')) {
            return null;
        }
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }
        $parsed = parse_url($url);
        if (! is_array($parsed) || empty($parsed['host'])) {
            return null;
        }
        $allowedHosts = array_filter([
            $request->getHost(),
            parse_url((string) config('app.url'), PHP_URL_HOST),
        ]);
        if (in_array(strtolower($parsed['host']), array_map('strtolower', $allowedHosts), true)) {
            $path = ($parsed['path'] ?? '/');
            $query = isset($parsed['query']) ? ('?' . $parsed['query']) : '';
            $frag = isset($parsed['fragment']) ? ('#' . $parsed['fragment']) : '';
            return $path . $query . $frag;
        }
        return null;
    }
}

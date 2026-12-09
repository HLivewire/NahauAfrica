<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Maanuser;
use App\Models\NahauAuthor;
use App\Models\User;
use App\Nahau\Panel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/**
 * Unified "Continue with Google" for Nahau Africa:
 * - Signs in active staff users (Administrator, Editor-in-Chief, Section Editor, Translator, Contributor) into their dashboard
 * - Signs in or creates verified reader accounts (guard: maanuser) and returns them to their intended story/page
 */
class GoogleLoginController extends Controller
{
    protected function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    protected function driver()
    {
        $redirect = config('services.google.redirect') ?: route('auth.google.callback');
        config(['services.google.redirect' => $redirect]);

        return Socialite::driver('google')->redirectUrl($redirect);
    }

    public function redirect()
    {
        if (! $this->configured()) {
            return redirect()->route('home')->with('nahau_panel', 'login')
                ->with(['message' => __('Google sign-in is not configured yet. Please add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET or sign in with email and password.'), 'type' => 'warning']);
        }

        $returnTo = trim((string) (request()->query('return_to') ?: url()->previous()));
        if ($returnTo !== '' && ! preg_match('#/(signin|signup|login|logout|reset-password|forgot-password|auth/google)#i', $returnTo)) {
            $host = parse_url($returnTo, PHP_URL_HOST);
            if (str_starts_with($returnTo, '/') || ($host && strtolower($host) === strtolower(request()->getHost()))) {
                request()->session()->put('url.intended', $returnTo);
            }
        }

        return $this->driver()->redirect();
    }

    public function callback()
    {
        if (! $this->configured() || request()->has('error')) {
            return redirect()->route('home')->with('nahau_panel', 'login');
        }

        try {
            $g = $this->driver()->user();
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('home')->with('nahau_panel', 'login')
                ->with(['message' => __('Google sign-in failed. Please try again.'), 'type' => 'warning']);
        }

        $email = strtolower(trim((string) $g->getEmail()));
        $verified = data_get($g->user, 'email_verified', data_get($g->user, 'verified_email', true));
        if ($email === '' || ! $verified) {
            return redirect()->route('home')->with('nahau_panel', 'login')
                ->with(['message' => __('Your Google email could not be verified.'), 'type' => 'warning']);
        }

        // 1. If this email belongs to an active Staff user (Admin / EIC / Section Editor / Translator / Contributor), log into staff guard
        $staff = User::whereRaw('LOWER(email) = ?', [$email])->where('is_active', '!=', 0)->first();
        if ($staff) {
            Auth::guard('web')->login($staff, true);
            request()->session()->regenerate();

            return redirect()->intended(Panel::homeRoute($staff));
        }

        // 2. Otherwise log in or create a verified Reader account (maanuser guard)
        $fullName = trim((string) $g->getName());
        $given = trim((string) (data_get($g->user, 'given_name') ?: Str::before($fullName, ' ') ?: 'Reader'));
        $family = trim((string) (data_get($g->user, 'family_name') ?: (str_contains($fullName, ' ') ? Str::after($fullName, ' ') : '')));
        $avatar = trim((string) ($g->getAvatar() ?: ''));

        $user = Maanuser::whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            $user = Maanuser::create([
                'first_name' => $given,
                'last_name' => $family,
                'email' => $email,
                'photo' => $avatar !== '' ? $avatar : null,
                'email_verified_at' => now(),
            ]);
        } else {
            $dirty = false;
            if (! $user->email_verified_at) {
                $user->email_verified_at = now();
                $dirty = true;
            }
            if (! $user->photo && $avatar !== '') {
                $user->photo = $avatar;
                $dirty = true;
            }
            if ($dirty) {
                $user->save();
            }
        }

        // Keep any linked author profile name in sync
        $author = NahauAuthor::whereRaw('LOWER(email) = ?', [$email])->first();
        if ($author && ! $author->photo && $user->photo) {
            $author->photo = $user->photo;
            $author->save();
        }

        Auth::guard('maanuser')->login($user, true);
        request()->session()->regenerate();

        return redirect()->intended(route('home'));
    }
}

<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Maanuser;
use App\Models\NahauAuthor;
use App\Models\Provider;
use App\Models\User;
use App\Nahau\Panel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

/**
 * Unified "Continue with Google" for Nahau Africa:
 * - Signs in active staff users (Administrator, Editor-in-Chief, Section Editor, Translator, Contributor) into their dashboard
 * - Signs in or creates verified reader accounts (guard: maanuser), links `providers`, and returns them to their intended story/page
 */
class GoogleLoginController extends Controller
{
    protected function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    protected function resolveRedirectUrl(): string
    {
        $configured = trim((string) config('services.google.redirect', ''));

        return $configured !== '' ? $configured : route('auth.google.callback');
    }

    protected function driver()
    {
        $redirect = $this->resolveRedirectUrl();
        config(['services.google.redirect' => $redirect]);

        return Socialite::driver('google')->redirectUrl($redirect);
    }

    public function redirect()
    {
        if (! $this->configured()) {
            return redirect()->route('home')->with('nahau_panel', 'login')
                ->with(['message' => __('Google sign-in is not configured yet. Please add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET or sign in with email and password.'), 'type' => 'warning']);
        }

        $returnTo = trim((string) (request()->query('return_to') ?: session('url.intended') ?: url()->previous()));
        if ($returnTo !== '' && ! preg_match('#/(signin|signup|login|logout|reset-password|forgot-password|auth/google)#i', $returnTo)) {
            $host = parse_url($returnTo, PHP_URL_HOST);
            if (str_starts_with($returnTo, '/') || ($host && strtolower($host) === strtolower(request()->getHost()))) {
                request()->session()->put('url.intended', $returnTo);
            }
        }

        return $this->driver()
            ->scopes(['openid', 'profile', 'email'])
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function callback()
    {
        if (! $this->configured() || request()->has('error')) {
            return redirect()->route('home')->with('nahau_panel', 'login');
        }

        try {
            $g = $this->driver()->user();
        } catch (InvalidStateException $e) {
            // Resilient fallback for mobile Safari / PWA / reverse-proxy cookie partitioning
            try {
                $g = $this->driver()->stateless()->user();
            } catch (\Throwable $e2) {
                report($e2);

                return redirect()->route('home')->with('nahau_panel', 'login')
                    ->with(['message' => __('Google sign-in could not complete. Please try again.'), 'type' => 'warning']);
            }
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

        // Reject blocked contributors / accounts immediately even when authenticating via Google OAuth
        if (\App\Nahau\AccountBlocker::isEmailBlocked($email)) {
            \App\Nahau\Audit::log('login_blocked_google', null, 'Blocked Google sign-in attempt: ' . $email, null, 'web');

            return redirect()->route('home')->with('nahau_panel', 'login')
                ->with(['message' => __('Your account has been blocked by an administrator. Please contact support.'), 'type' => 'danger']);
        }

        // 1. If this email belongs to an active Staff user with an assigned role (Admin / EIC / Section Editor / Translator / Contributor),
        //    log into staff guard (clearing any stale reader session) and redirect directly to their exact role dashboard.
        $staff = User::whereRaw('LOWER(email) = ?', [$email])->where('is_active', '!=', 0)->first();
        if ($staff && ($staff->roles()->exists() || in_array((string) $staff->user_type, ['1', '2', '3', '4', '5'], true))) {
            if ($g->getId() && Schema::hasTable('providers')) {
                try {
                    $rawStaffAvatar = trim((string) ($g->getAvatar() ?: ''));
                    Provider::updateOrCreate(
                        ['provider' => 'google', 'provider_id' => (string) $g->getId()],
                        ['user_id' => $staff->id, 'avatar' => ($rawStaffAvatar !== '' && strlen($rawStaffAvatar) <= 255) ? $rawStaffAvatar : null]
                    );
                } catch (\Throwable $e) {
                    // Non-blocking
                }
            }

            $expiredReturn = request()->session()->pull('nahau_expired_return');
            Auth::guard('maanuser')->logout();
            Auth::guard('web')->login($staff, true);
            request()->session()->regenerate();
            request()->session()->put('nahau_last_activity', time());
            session()->forget('url.intended');

            return redirect()->to($expiredReturn ?: Panel::homeRoute($staff));
        }

        // 2. Otherwise log in or create a verified Reader account (maanuser guard)
        $fullName = trim((string) $g->getName());
        $given = trim((string) (data_get($g->user, 'given_name') ?: Str::before($fullName, ' ') ?: 'Reader'));
        $family = trim((string) (data_get($g->user, 'family_name') ?: (str_contains($fullName, ' ') ? Str::after($fullName, ' ') : '')));
        $rawAvatar = trim((string) ($g->getAvatar() ?: ''));
        $safeAvatar = ($rawAvatar !== '' && strlen($rawAvatar) <= 255) ? $rawAvatar : null;

        $user = Maanuser::whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            $user = Maanuser::create([
                'first_name' => Str::limit($given, 100, ''),
                'last_name' => Str::limit($family, 100, ''),
                'email' => $email,
                'photo' => $safeAvatar,
                'email_verified_at' => now(),
                'lang' => function_exists('nlocale') ? (nlocale() ?: 'en') : 'en',
            ]);
        } else {
            $dirty = false;
            if (! $user->email_verified_at) {
                $user->email_verified_at = now();
                $dirty = true;
            }
            if (! $user->photo && $safeAvatar) {
                $user->photo = $safeAvatar;
                $dirty = true;
            }
            if (! $user->first_name && $given !== '') {
                $user->first_name = Str::limit($given, 100, '');
                $dirty = true;
            }
            if ($dirty) {
                $user->save();
            }
        }

        // Keep any linked author profile photo in sync
        $author = NahauAuthor::whereRaw('LOWER(email) = ?', [$email])->first();
        if ($author && ! $author->photo && $user->photo) {
            $author->photo = $user->photo;
            $author->save();
        }

        $expiredReturn = request()->session()->pull('nahau_expired_return');
        Auth::guard('web')->logout();
        Auth::guard('maanuser')->login($user, Schema::hasColumn('maanusers', 'remember_token'));
        request()->session()->regenerate();
        request()->session()->put('nahau_last_activity', time());
        session()->forget('url.intended');

        // Restore exact page if returning from an inactivity timeout; otherwise land on Homepage first
        return $expiredReturn ? redirect()->to($expiredReturn) : redirect()->route('home');
    }
}

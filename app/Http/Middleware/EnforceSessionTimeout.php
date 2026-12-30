<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Automatic Session Timeout & Session Restoration:
 * - Expires authenticated sessions (both staff `web` and reader `maanuser`) after
 *   config('nahau.session_idle_timeout_minutes', 30) minutes of inactivity.
 * - Preserves the exact URL the user was trying to access so they return there
 *   automatically after signing back in.
 * - Keeps actively interacting users signed in by refreshing the activity timestamp.
 */
class EnforceSessionTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        $staffSignedIn = Auth::guard('web')->check();
        $readerSignedIn = Auth::guard('maanuser')->check();

        if (! $staffSignedIn && ! $readerSignedIn) {
            return $next($request);
        }

        $timeoutMinutes = max(1, (int) config('nahau.session_idle_timeout_minutes', 30));
        $timeoutSeconds = $timeoutMinutes * 60;
        $now = time();
        $lastActivity = $request->session()->get('nahau_last_activity');

        if ($lastActivity !== null && ($now - (int) $lastActivity) >= $timeoutSeconds) {
            // Capture the exact URL the user was trying to access before invalidating the session
            $intended = null;
            if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
                $candidate = $request->fullUrl();
                if (! preg_match('#/(signin|signup|login|logout|signout|forgot-password|reset-password|auth/google)(/|\?|$)#i', $request->getPathInfo())) {
                    $intended = $candidate;
                }
            } else {
                $referer = trim((string) $request->headers->get('referer', ''));
                if ($referer !== '' && ! preg_match('#/(signin|signup|login|logout|signout|forgot-password|reset-password|auth/google)(/|\?|$)#i', (string) parse_url($referer, PHP_URL_PATH))) {
                    $intended = $referer;
                }
            }

            Auth::guard('web')->logout();
            Auth::guard('maanuser')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($intended) {
                $request->session()->put('url.intended', $intended);
                $request->session()->put('nahau_expired_return', $intended);
            }

            $msg = __('Your session expired after :mins minutes of inactivity. Please sign in again to continue.', ['mins' => $timeoutMinutes]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => $msg,
                    'session_expired' => true,
                    'redirect' => route('login'),
                ], 401);
            }

            return redirect()->route('login')
                ->with('message', $msg)
                ->with('type', 'warning')
                ->with('nahau_session_expired', true);
        }

        // User is active — refresh activity timestamp so active users are never logged out
        $request->session()->put('nahau_last_activity', $now);

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Nahau\Panel;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mandatory Password Rotation for Administrators:
 * - Tracks `password_changed_at` on `users`.
 * - If an Administrator's password is older than config('nahau.admin_password_max_age_minutes')
 *   (5 minutes for testing; change ADMIN_PASSWORD_MAX_AGE_MINUTES=43200 for 30 days),
 *   blocks all protected admin pages and redirects to the mandatory password change screen.
 */
class RequireAdminPasswordChange
{
    private const ALLOWED_ROUTES = [
        'admin.password.expired',
        'admin.password.expired.save',
        'logout',
        'signout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        if (! $user || ! Panel::isAdmin($user)) {
            return $next($request);
        }

        $routeName = (string) optional($request->route())->getName();
        if (in_array($routeName, self::ALLOWED_ROUTES, true)) {
            return $next($request);
        }

        $maxAgeMinutes = (int) config('nahau.admin_password_max_age_minutes', 5);
        if ($maxAgeMinutes <= 0 || ! Schema::hasColumn('users', 'password_changed_at')) {
            return $next($request);
        }

        $lastChanged = $user->password_changed_at ?: $user->created_at;
        $isExpired = ! $lastChanged || $lastChanged->lte(now()->subMinutes($maxAgeMinutes));

        if ($isExpired) {
            if (($request->isMethod('GET') || $request->isMethod('HEAD')) && ! $request->expectsJson() && ! $request->ajax()) {
                $request->session()->put('nahau_pw_intended', $request->fullUrl());
            }

            $msg = __('For security, your administrator password must be updated before continuing.');

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => $msg,
                    'password_expired' => true,
                    'redirect' => route('admin.password.expired'),
                ], 423);
            }

            return redirect()->route('admin.password.expired');
        }

        return $next($request);
    }
}

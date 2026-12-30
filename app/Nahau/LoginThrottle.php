<?php

namespace App\Nahau;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Independent per-account login attempt limiting & lockout manager.
 * - Tracks consecutive failed login attempts strictly per normalized user email.
 * - Locks ONLY the affected account for 5 minutes (300s) after 3 consecutive failed attempts.
 * - Never affects any other user account, even on the same IP/browser.
 * - Persists authoritative server-side `locked_until` timestamps across refreshes, tabs, and sessions.
 */
class LoginThrottle
{
    public const MAX_ATTEMPTS = 3;
    public const LOCKOUT_SECONDS = 300; // 5 minutes

    public static function normalize(?string $email): string
    {
        return strtolower(trim((string) $email));
    }

    /**
     * Inspect current lockout status for a specific user account.
     * Automatically resets expired lockouts so the user can sign in cleanly once 00:00 is reached.
     */
    public static function status(?string $email): array
    {
        $key = self::normalize($email);
        $now = now();
        $empty = [
            'email' => $key,
            'locked' => false,
            'attempts' => 0,
            'remaining_attempts' => self::MAX_ATTEMPTS,
            'remaining_seconds' => 0,
            'locked_until_ts' => null,
            'locked_until_ms' => null,
            'server_now_ms' => $now->timestamp * 1000,
        ];

        if ($key === '' || ! Schema::hasTable('nahau_login_lockouts')) {
            return $empty;
        }

        $row = DB::table('nahau_login_lockouts')->where('email', $key)->first();
        if (! $row) {
            return $empty;
        }

        if ($row->locked_until) {
            $lockedUntil = Carbon::parse($row->locked_until);
            if ($lockedUntil->gt($now)) {
                $rem = max(1, (int) $now->diffInSeconds($lockedUntil, false));

                return [
                    'email' => $key,
                    'locked' => true,
                    'attempts' => (int) $row->attempts,
                    'remaining_attempts' => 0,
                    'remaining_seconds' => $rem,
                    'locked_until_ts' => $lockedUntil->timestamp,
                    'locked_until_ms' => $lockedUntil->timestamp * 1000,
                    'server_now_ms' => $now->timestamp * 1000,
                ];
            }

            // Lockout expired — automatically clear so user can immediately try again
            DB::table('nahau_login_lockouts')->where('email', $key)->update([
                'attempts' => 0,
                'locked_until' => null,
                'updated_at' => $now,
            ]);

            return $empty;
        }

        $attempts = (int) $row->attempts;

        return [
            'email' => $key,
            'locked' => false,
            'attempts' => $attempts,
            'remaining_attempts' => max(0, self::MAX_ATTEMPTS - $attempts),
            'remaining_seconds' => 0,
            'locked_until_ts' => null,
            'locked_until_ms' => null,
            'server_now_ms' => $now->timestamp * 1000,
        ];
    }

    /**
     * Record a failed login attempt for ONLY this user account.
     * On the 3rd consecutive failure, sets `locked_until = now() + 5 minutes`.
     * Never extends or restarts an already active lockout timer.
     */
    public static function recordFailure(?string $email): array
    {
        $key = self::normalize($email);
        $now = now();

        if ($key === '' || ! Schema::hasTable('nahau_login_lockouts')) {
            return self::status($email);
        }

        // If already actively locked, return exact remaining time without extending/restarting
        $current = self::status($key);
        if ($current['locked']) {
            return $current;
        }

        $nextAttempts = $current['attempts'] + 1;
        $isNowLocked = $nextAttempts >= self::MAX_ATTEMPTS;
        $lockedUntil = $isNowLocked ? $now->copy()->addSeconds(self::LOCKOUT_SECONDS) : null;

        DB::table('nahau_login_lockouts')->updateOrInsert(
            ['email' => $key],
            [
                'attempts' => $nextAttempts,
                'locked_until' => $lockedUntil,
                'last_attempt_at' => $now,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        return [
            'email' => $key,
            'locked' => $isNowLocked,
            'attempts' => $nextAttempts,
            'remaining_attempts' => max(0, self::MAX_ATTEMPTS - $nextAttempts),
            'remaining_seconds' => $isNowLocked ? self::LOCKOUT_SECONDS : 0,
            'locked_until_ts' => $lockedUntil ? $lockedUntil->timestamp : null,
            'locked_until_ms' => $lockedUntil ? ($lockedUntil->timestamp * 1000) : null,
            'server_now_ms' => $now->timestamp * 1000,
        ];
    }

    /**
     * Clear failed attempt counter and lockout timestamp upon successful authentication.
     */
    public static function clear(?string $email): void
    {
        $key = self::normalize($email);
        if ($key === '' || ! Schema::hasTable('nahau_login_lockouts')) {
            return;
        }

        DB::table('nahau_login_lockouts')->where('email', $key)->delete();
    }
}

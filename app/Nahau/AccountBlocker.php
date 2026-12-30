<?php

namespace App\Nahau;

use App\Models\Maanuser;
use App\Models\NahauAuthor;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Centralized contributor/account blocking service.
 * Enforced consistently across password login (/signin, /login) AND Google OAuth callback.
 */
class AccountBlocker
{
    public static function isEmailBlocked(?string $email): bool
    {
        $e = strtolower(trim((string) $email));
        if ($e === '') {
            return false;
        }

        if (Schema::hasTable('nahau_authors') && Schema::hasColumn('nahau_authors', 'is_blocked')) {
            if (NahauAuthor::whereRaw('LOWER(email) = ?', [$e])->where('is_blocked', true)->exists()) {
                return true;
            }
        }

        if (Schema::hasTable('users')) {
            if (User::whereRaw('LOWER(email) = ?', [$e])->where('is_active', 0)->exists()) {
                return true;
            }
        }

        if (Schema::hasTable('maanusers') && Schema::hasColumn('maanusers', 'is_blocked')) {
            if (Maanuser::whereRaw('LOWER(email) = ?', [$e])->where('is_blocked', true)->exists()) {
                return true;
            }
        }

        return false;
    }

    public static function setContributorBlocked(NahauAuthor $author, bool $blocked): void
    {
        if (Schema::hasColumn('nahau_authors', 'is_blocked')) {
            $author->forceFill([
                'is_blocked' => $blocked,
                'blocked_at' => $blocked ? now() : null,
            ])->save();
        }

        $email = strtolower(trim((string) $author->email));
        if ($email !== '') {
            $userIds = User::whereRaw('LOWER(email) = ?', [$email])->pluck('id')->all();
            if ($author->user_id && ! in_array((int) $author->user_id, $userIds, true)) {
                $userIds[] = (int) $author->user_id;
            }
            if (! empty($userIds)) {
                User::whereIn('id', $userIds)->update(['is_active' => $blocked ? 0 : 1]);
                if ($blocked && Schema::hasTable('sessions')) {
                    DB::table('sessions')->whereIn('user_id', $userIds)->delete();
                }
            }
            if (Schema::hasTable('maanusers') && Schema::hasColumn('maanusers', 'is_blocked')) {
                Maanuser::whereRaw('LOWER(email) = ?', [$email])->update(['is_blocked' => $blocked]);
            }
        }
    }
}

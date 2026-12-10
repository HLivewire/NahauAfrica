<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('nahau_authors')) {
            return;
        }

        foreach (DB::table('nahau_authors')->get() as $author) {
            $liveName = '';
            $email = strtolower(trim((string) ($author->email ?? '')));

            if (! empty($author->user_id) && Schema::hasTable('users')) {
                $u = DB::table('users')->where('id', $author->user_id)->first(['first_name', 'last_name']);
                if ($u) {
                    $liveName = trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
                }
            }

            if ($liveName === '' && $email !== '' && Schema::hasTable('maanusers')) {
                $mu = DB::table('maanusers')->whereRaw('LOWER(email) = ?', [$email])->first(['first_name', 'last_name']);
                if ($mu) {
                    $liveName = trim(($mu->first_name ?? '') . ' ' . ($mu->last_name ?? ''));
                }
            }

            if ($liveName === '' && $email !== '' && Schema::hasTable('users')) {
                $u2 = DB::table('users')->whereRaw('LOWER(email) = ?', [$email])->first(['first_name', 'last_name']);
                if ($u2) {
                    $liveName = trim(($u2->first_name ?? '') . ' ' . ($u2->last_name ?? ''));
                }
            }

            if ($liveName !== '' && $liveName !== (string) $author->name) {
                DB::table('nahau_authors')->where('id', $author->id)->update(['name' => $liveName]);
            }
        }
    }

    public function down(): void
    {
        // Non-destructive data sync
    }
};

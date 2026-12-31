<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Remove stories created by Administrators (super-admin / admin) and any carousel slides
 * pointing to them, because Administrators do not create stories.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('news')) {
            return;
        }

        // Identify all Administrator / Super-Admin users
        $adminIds = collect();
        if (Schema::hasTable('roles') && Schema::hasTable('users_roles')) {
            $adminIds = DB::table('users_roles')
                ->join('roles', 'roles.id', '=', 'users_roles.role_id')
                ->whereIn('roles.slug', ['super-admin', 'admin'])
                ->pluck('users_roles.user_id');
        }

        $adminUsers = DB::table('users')
            ->where(function ($q) use ($adminIds) {
                if ($adminIds->isNotEmpty()) {
                    $q->whereIn('id', $adminIds->all());
                }
                if (Schema::hasColumn('users', 'user_type')) {
                    $q->orWhere('user_type', '>=', 3);
                }
            })
            ->select('id', 'email')
            ->get();

        $adminUserIds = $adminUsers->pluck('id')->map(fn ($v) => (int) $v)->unique()->values()->all();
        $adminEmails = $adminUsers->pluck('email')
            ->filter()
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->unique()
            ->values()
            ->all();

        if (empty($adminUserIds) && empty($adminEmails)) {
            return;
        }

        // Find NahauAuthor rows that belong to Administrator users
        $adminAuthorIds = [];
        if (Schema::hasTable('nahau_authors')) {
            $adminAuthorIds = DB::table('nahau_authors')
                ->where(function ($q) use ($adminUserIds, $adminEmails) {
                    if (! empty($adminUserIds) && Schema::hasColumn('nahau_authors', 'user_id')) {
                        $q->whereIn('user_id', $adminUserIds);
                    }
                    if (! empty($adminEmails)) {
                        $q->orWhereIn(DB::raw('LOWER(email)'), $adminEmails);
                    }
                })
                ->pluck('id')
                ->map(fn ($v) => (int) $v)
                ->unique()
                ->values()
                ->all();
        }

        // Find all stories/chapters created by Administrators (either via news.user_id or author_id)
        // Preserve legacy contributor-less "A boy From Butiama" if it has no admin author record attached.
        $protectedSeriesIds = Schema::hasTable('nahau_series')
            ? DB::table('nahau_series')
                ->whereRaw('LOWER(title) = ?', ['a boy from butiama'])
                ->where(function ($q) use ($adminAuthorIds) {
                    $q->whereNull('author_id');
                    if (! empty($adminAuthorIds)) {
                        $q->orWhereNotIn('author_id', $adminAuthorIds);
                    }
                })
                ->pluck('id')
                ->map(fn ($v) => (int) $v)
                ->all()
            : [];

        $protectedNewsIds = (! empty($protectedSeriesIds) && Schema::hasTable('nahau_story_meta'))
            ? DB::table('nahau_story_meta')
                ->whereIn('series_id', $protectedSeriesIds)
                ->pluck('news_id')
                ->map(fn ($v) => (int) $v)
                ->all()
            : [];

        $newsIdsFromUser = ! empty($adminUserIds)
            ? DB::table('news')->whereIn('user_id', $adminUserIds)->pluck('id')->map(fn ($v) => (int) $v)->all()
            : [];

        $newsIdsFromAuthor = (! empty($adminAuthorIds) && Schema::hasTable('nahau_story_meta'))
            ? DB::table('nahau_story_meta')->whereIn('author_id', $adminAuthorIds)->pluck('news_id')->map(fn ($v) => (int) $v)->all()
            : [];

        $storyNewsIds = array_values(array_diff(
            array_unique(array_merge($newsIdsFromUser, $newsIdsFromAuthor)),
            $protectedNewsIds
        ));

        // Also find series created by admin authors
        $affectedSeriesIds = [];
        if (Schema::hasTable('nahau_story_meta') && ! empty($storyNewsIds)) {
            $affectedSeriesIds = DB::table('nahau_story_meta')
                ->whereIn('news_id', $storyNewsIds)
                ->whereNotNull('series_id')
                ->pluck('series_id')
                ->map(fn ($v) => (int) $v)
                ->unique()
                ->values()
                ->all();
        }
        if (Schema::hasTable('nahau_series') && ! empty($adminAuthorIds)) {
            $adminSeriesIds = DB::table('nahau_series')
                ->whereIn('author_id', $adminAuthorIds)
                ->pluck('id')
                ->map(fn ($v) => (int) $v)
                ->all();
            $affectedSeriesIds = array_values(array_unique(array_merge($affectedSeriesIds, $adminSeriesIds)));

            if (! empty($adminSeriesIds) && Schema::hasTable('nahau_story_meta')) {
                $moreNewsIds = DB::table('nahau_story_meta')
                    ->whereIn('series_id', $adminSeriesIds)
                    ->pluck('news_id')
                    ->map(fn ($v) => (int) $v)
                    ->all();
                $storyNewsIds = array_values(array_unique(array_merge($storyNewsIds, $moreNewsIds)));
            }
        }

        if (empty($storyNewsIds) && empty($affectedSeriesIds)) {
            return;
        }

        // 1. Remove heroes & carousel slides pointing to those stories/heroes
        $heroIds = [];
        if (Schema::hasTable('nahau_heroes') && ! empty($storyNewsIds) && Schema::hasColumn('nahau_heroes', 'news_id')) {
            $heroIds = DB::table('nahau_heroes')->whereIn('news_id', $storyNewsIds)->pluck('id')->map(fn ($v) => (int) $v)->all();
        }

        if (Schema::hasTable('nahau_carousel')) {
            DB::table('nahau_carousel')
                ->where(function ($q) use ($storyNewsIds, $heroIds) {
                    if (! empty($storyNewsIds)) {
                        $q->whereIn('news_id', $storyNewsIds);
                    }
                    if (! empty($heroIds)) {
                        $q->orWhereIn('hero_id', $heroIds);
                    }
                })
                ->delete();
        }

        if (! empty($heroIds) && Schema::hasTable('nahau_heroes')) {
            DB::table('nahau_heroes')->whereIn('id', $heroIds)->delete();
        }

        // 2. Clean dependent tables
        if (! empty($storyNewsIds)) {
            foreach ([
                'nahau_reads' => 'news_id',
                'nahau_reviews' => 'news_id',
                'nahau_chapter_translations' => 'news_id',
                'nahau_chapter_audios' => 'news_id',
                'nahau_chapter_comments' => 'news_id',
                'nahau_editorial_alerts' => 'news_id',
                'nahau_story_meta' => 'news_id',
            ] as $tbl => $col) {
                if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, $col)) {
                    DB::table($tbl)->whereIn($col, $storyNewsIds)->delete();
                }
            }

            DB::table('news')->whereIn('id', $storyNewsIds)->delete();
        }

        // 3. Remove orphaned series whose chapters were deleted
        if (! empty($affectedSeriesIds) && Schema::hasTable('nahau_series')) {
            foreach ($affectedSeriesIds as $sid) {
                $remaining = Schema::hasTable('nahau_story_meta')
                    ? DB::table('nahau_story_meta')->where('series_id', $sid)->count()
                    : 0;
                if ($remaining === 0) {
                    DB::table('nahau_series')->where('id', $sid)->delete();
                }
            }
        }
    }

    public function down(): void
    {
        // One-way data cleanup migration.
    }
};

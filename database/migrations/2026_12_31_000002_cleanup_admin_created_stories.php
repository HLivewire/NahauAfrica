<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Surgically remove ONLY the 2 Super-Admin created stories ("Wangari Maathai" and
 * "Barack Hussein Obama II") and any carousel slides pointing to them.
 *
 * All other stories (The Surgeon's Redemption, Modern Marriage, Kwame Nkrumah,
 * A boy From Butiama, and all contributor works) are strictly untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('news') || ! Schema::hasTable('nahau_story_meta')) {
            return;
        }

        $targetTitles = [
            'wangari maathai',
            'barack hussein obama ii',
        ];

        $targetSeriesIds = Schema::hasTable('nahau_series')
            ? DB::table('nahau_series')
                ->whereIn(DB::raw('LOWER(TRIM(title))'), $targetTitles)
                ->pluck('id')
                ->map(fn ($v) => (int) $v)
                ->all()
            : [];

        $newsFromSeries = ! empty($targetSeriesIds)
            ? DB::table('nahau_story_meta')
                ->whereIn('series_id', $targetSeriesIds)
                ->pluck('news_id')
                ->map(fn ($v) => (int) $v)
                ->all()
            : [];

        $newsFromTitle = DB::table('news')
            ->whereIn(DB::raw('LOWER(TRIM(title))'), $targetTitles)
            ->pluck('id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $storyNewsIds = array_values(array_unique(array_merge($newsFromSeries, $newsFromTitle)));

        $heroIds = Schema::hasTable('nahau_heroes')
            ? DB::table('nahau_heroes')
                ->where(function ($q) use ($targetTitles, $storyNewsIds) {
                    $q->whereIn(DB::raw('LOWER(TRIM(name))'), $targetTitles);
                    if (! empty($storyNewsIds) && Schema::hasColumn('nahau_heroes', 'news_id')) {
                        $q->orWhereIn('news_id', $storyNewsIds);
                    }
                })
                ->pluck('id')
                ->map(fn ($v) => (int) $v)
                ->all()
            : [];

        if (Schema::hasTable('nahau_carousel')) {
            DB::table('nahau_carousel')
                ->where(function ($q) use ($storyNewsIds, $heroIds, $targetTitles) {
                    if (! empty($storyNewsIds)) {
                        $q->orWhereIn('news_id', $storyNewsIds);
                    }
                    if (! empty($heroIds)) {
                        $q->orWhereIn('hero_id', $heroIds);
                    }
                    if (Schema::hasColumn('nahau_carousel', 'headline')) {
                        $q->orWhereIn(DB::raw('LOWER(TRIM(headline))'), $targetTitles);
                    }
                })
                ->delete();
        }

        if (! empty($heroIds) && Schema::hasTable('nahau_heroes')) {
            DB::table('nahau_heroes')->whereIn('id', $heroIds)->delete();
        }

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

        if (! empty($targetSeriesIds) && Schema::hasTable('nahau_series')) {
            DB::table('nahau_series')->whereIn('id', $targetSeriesIds)->delete();
        }
    }

    public function down(): void
    {
        // One-way cleanup of the two specified Super-Admin stories.
    }
};

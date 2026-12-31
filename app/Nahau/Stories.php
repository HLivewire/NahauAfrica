<?php

namespace App\Nahau;

use App\Models\News;
use App\Models\NahauStoryMeta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Stories are rows of the existing `news` table that sit in one of the four
 * Nahau sections (news categories), plus extra fields in nahau_story_meta.
 */
class Stories
{
    public static function query(bool $publishedOnly = true)
    {
        return News::query()
            ->join('newssubcategories', 'news.subcategory_id', '=', 'newssubcategories.id')
            ->join('newscategories', 'newssubcategories.category_id', '=', 'newscategories.id')
            ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->leftJoin('nahau_authors as a', 'a.id', '=', 'm.author_id')
            ->leftJoin('users as au', 'au.id', '=', 'a.user_id')
            ->leftJoin('users as u', 'u.id', '=', 'news.reporter_id')
            ->leftJoin('users as creator', 'creator.id', '=', 'news.user_id')
            ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
            ->when($publishedOnly, fn ($q) => $q->where('news.status', 1)->whereRaw('COALESCE(m.visible, 1) = 1'))
            ->whereIn('newscategories.slug', array_keys(config('nahau.sections')))
            ->select([
                'news.id', 'news.title', 'news.summary', 'news.description', 'news.image', 'news.date', 'news.tags',
                'news.viewers', 'news.meta_description', 'news.updated_at',
                'newscategories.slug as section',
                'm.slug', 'm.format', 'm.label', 'm.language', 'm.dek', 'm.reading_minutes', 'm.author_id',
                'm.series_id', 'm.chapter_no', 'm.translation_of', 'm.featured', 'm.visible', 'm.image_alt', 'm.image_caption',
                'm.image_credit', 'm.price', 'm.sponsored_by', 'm.corrections', 'm.related_1', 'm.related_2', 'm.related_3',
                'a.name as author_name', 'a.slug as author_slug', 'a.photo as author_photo', 'a.email as author_email', 'a.user_id as author_user_id',
                'ser.title as series_title',
                'ser.cover as series_cover',
                'ser.description as series_description',
                'ser.progression as series_progression',
                'ser.published_at as series_published_at',
                'ser.genre as series_genre',
                'ser.genre_2 as series_genre_2',
                'ser.genre_3 as series_genre_3',
                'ser.story_type as series_story_type',
                DB::raw("COALESCE(
                    NULLIF(TRIM(CONCAT(COALESCE(au.first_name,''),' ',COALESCE(au.last_name,''))), ''),
                    (SELECT NULLIF(TRIM(CONCAT(COALESCE(mu.first_name,''),' ',COALESCE(mu.last_name,''))), '') FROM maanusers mu WHERE LOWER(mu.email) = LOWER(a.email) LIMIT 1),
                    (SELECT NULLIF(TRIM(CONCAT(COALESCE(u2.first_name,''),' ',COALESCE(u2.last_name,''))), '') FROM users u2 WHERE LOWER(u2.email) = LOWER(a.email) LIMIT 1),
                    NULLIF(a.name, ''),
                    NULLIF(TRIM(CONCAT(COALESCE(creator.first_name,''),' ',COALESCE(creator.last_name,''))), ''),
                    NULLIF(TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))), '')
                ) as live_author_name"),
                DB::raw("CONCAT(u.first_name,' ',u.last_name) as reporter_name"),
            ])
            ->orderByDesc('news.date')->orderByDesc('news.id');
    }

    public static function inSection(string $section)
    {
        return static::query()->where('newscategories.slug', $section);
    }

    /**
     * Catalog listings for Home, Sections, and Search.
     * Ensures each book / series appears ONCE in listings (single canonical published chapter per series),
     * never separated into duplicate chapter cards.
     */
    public static function inCatalog(?string $section = null)
    {
        $q = static::query();
        if ($section) {
            $q->where('newscategories.slug', $section);
        }

        return $q->where(function ($w) {
            $w->whereNull('m.series_id')
              ->orWhereRaw('news.id = (SELECT m2.news_id FROM nahau_story_meta m2 JOIN news n2 ON n2.id = m2.news_id WHERE m2.series_id = m.series_id AND n2.status = 1 AND COALESCE(m2.visible, 1) = 1 ORDER BY COALESCE(m2.chapter_no, 9999) ASC, m2.news_id ASC LIMIT 1)');
        });
    }

    public static function find(string $section, string $slug)
    {
        return static::inSection($section)->where('m.slug', $slug)->first();
    }

    public static function url($s, ?string $locale = null): string
    {
        $locale = $locale ?: nlocale();

        return route('n.'.$locale.'.story', [
            'section' => nsection($s->section, 'slug', $locale),
            'slug' => $s->slug ?: Str::slug($s->title).'-'.$s->id,
        ]);
    }

    public static function title($s): string
    {
        return $s->series_title ?: $s->title;
    }

    public static function authorName($s): string
    {
        $live = trim((string) ($s->live_author_name ?? ''));
        if ($live !== '' && strcasecmp($live, 'Super Admin') !== 0) {
            return $live;
        }
        $name = trim((string) ($s->author_name ?? ''));
        if ($name !== '' && strcasecmp($name, 'Super Admin') !== 0) {
            return $name;
        }
        $rep = trim((string) ($s->reporter_name ?? ''));
        if ($rep !== '' && strcasecmp($rep, 'Super Admin') !== 0) {
            return $rep;
        }

        return $live ?: ($name ?: 'Nahau Africa');
    }

    public static function dek($s): string
    {
        return Str::limit($s->series_description ?: ($s->dek ?: ($s->summary ?: strip_tags((string) $s->description))), 140);
    }

    public static function minutes($s): int
    {
        return $s->reading_minutes ?: nreading($s->description);
    }

    public static function format($s): string
    {
        return $s->format ?: '';
    }

    /** Unique, stable slug for a news row. */
    public static function makeSlug(string $title, ?int $ignoreNewsId = null): string
    {
        $base = Str::slug(Str::limit($title, 80, '')) ?: 'story';
        $slug = $base;
        $i = 2;
        while (NahauStoryMeta::where('slug', $slug)->when($ignoreNewsId, fn ($q) => $q->where('news_id', '!=', $ignoreNewsId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /** Make sure a news row has a meta row (used by the model observer). */
    public static function ensureMeta(News $news): NahauStoryMeta
    {
        $meta = NahauStoryMeta::firstOrNew(['news_id' => $news->id]);
        if (! $meta->exists) {
            $meta->slug = static::makeSlug($news->title, $news->id);
            $meta->language = 'en';
            $meta->reading_minutes = nreading($news->description);
            $meta->save();
        } elseif (! $meta->slug) {
            $meta->slug = static::makeSlug($news->title, $news->id);
            $meta->save();
        }

        return $meta;
    }

    /**
     * Batch-preload card stats (parts count, ratings, unified unique viewers excluding staff,
     * recent viewer avatars, and African Heroes portrait) in a handful of flat queries instead
     * of firing 12–18 N+1 queries per story card.
     */
    public static function hydrateCardStats(iterable $stories): void
    {
        $list = [];
        foreach ($stories as $s) {
            if (is_object($s) && isset($s->id)) {
                $list[] = $s;
            }
        }
        if (empty($list)) {
            return;
        }

        $seriesIds = [];
        $heroNewsIds = [];
        foreach ($list as $s) {
            if (! empty($s->series_id)) {
                $seriesIds[(int) $s->series_id] = true;
            }
            if (($s->section ?? '') === 'african-heroes') {
                $heroNewsIds[(int) $s->id] = true;
            }
        }
        $seriesIds = array_keys($seriesIds);
        $heroNewsIds = array_keys($heroNewsIds);

        // 1. Batch series -> chapter news IDs
        $chaptersBySeries = [];
        if (! empty($seriesIds) && SchemaCache::hasTable('nahau_story_meta')) {
            $metaRows = DB::table('nahau_story_meta')
                ->whereIn('series_id', $seriesIds)
                ->get(['series_id', 'news_id']);
            foreach ($metaRows as $mr) {
                $sid = (int) $mr->series_id;
                $nid = (int) $mr->news_id;
                if ($nid > 0) {
                    $chaptersBySeries[$sid][] = $nid;
                }
            }
        }

        $storyChapters = [];
        $allNewsIds = [];
        foreach ($list as $idx => $s) {
            $sid = ! empty($s->series_id) ? (int) $s->series_id : null;
            $cids = ($sid && ! empty($chaptersBySeries[$sid])) ? $chaptersBySeries[$sid] : [(int) $s->id];
            if (! in_array((int) $s->id, $cids, true)) {
                $cids[] = (int) $s->id;
            }
            $cids = array_values(array_unique(array_map('intval', $cids)));
            $storyChapters[$idx] = $cids;
            foreach ($cids as $cid) {
                $allNewsIds[$cid] = true;
            }
        }
        $allNewsIds = array_keys($allNewsIds);

        // 2. Batch news.viewers sum inputs
        $viewersByNewsId = ! empty($allNewsIds)
            ? DB::table('news')->whereIn('id', $allNewsIds)->pluck('viewers', 'id')->all()
            : [];

        // 3. Batch review ratings
        $reviewsByNewsId = [];
        if (! empty($allNewsIds) && SchemaCache::hasTable('nahau_reviews')) {
            $revRows = DB::table('nahau_reviews')
                ->whereIn('news_id', $allNewsIds)
                ->where('hidden', false)
                ->groupBy('news_id')
                ->selectRaw('news_id, COUNT(*) as cnt, COALESCE(SUM(stars), 0) as sum_stars')
                ->get();
            foreach ($revRows as $rr) {
                $reviewsByNewsId[(int) $rr->news_id] = [
                    'cnt' => (int) $rr->cnt,
                    'sum' => (float) $rr->sum_stars,
                ];
            }
        }

        // 4. Batch nahau_reads (unified unique viewers + recent non-staff viewer avatars)
        $readsByNewsId = [];
        $hasViewerUserCol = SchemaCache::hasColumn('nahau_reads', 'viewer_user_id');
        $ignored = Reads::ignoredStaffLookup();
        $ignoredUserSet = array_flip($ignored['user_ids']);
        $ignoredMaanSet = array_flip($ignored['maanuser_ids']);

        if (! empty($allNewsIds) && SchemaCache::hasTable('nahau_reads')) {
            $cols = ['id', 'news_id', 'maanuser_id', 'visitor'];
            if ($hasViewerUserCol) {
                $cols[] = 'viewer_user_id';
            }
            $readRows = DB::table('nahau_reads')
                ->whereIn('news_id', $allNewsIds)
                ->orderByDesc('id')
                ->get($cols);
            foreach ($readRows as $rr) {
                $readsByNewsId[(int) $rr->news_id][] = $rr;
            }
        }

        // Collect viewer user IDs needed across all cards (capped per card)
        $neededMaanIds = [];
        $neededStaffIds = [];
        $perCardCandidateRows = [];
        $perCardViewersCount = [];

        foreach ($list as $idx => $s) {
            $cids = $storyChapters[$idx];
            $sumNewsViewers = 0;
            $rawReads = 0;
            $ignoredRows = 0;
            $validRawReads = 0;
            $distinctKeys = [];
            $candidateRows = [];

            foreach ($cids as $cid) {
                $sumNewsViewers += (int) ($viewersByNewsId[$cid] ?? 0);
                foreach ($readsByNewsId[$cid] ?? [] as $rr) {
                    $rawReads++;
                    $mId = ! empty($rr->maanuser_id) ? (int) $rr->maanuser_id : null;
                    $uId = ($hasViewerUserCol && ! empty($rr->viewer_user_id)) ? (int) $rr->viewer_user_id : null;

                    if (($uId !== null && isset($ignoredUserSet[$uId])) || ($mId !== null && isset($ignoredMaanSet[$mId]))) {
                        $ignoredRows++;
                        continue;
                    }

                    $validRawReads++;
                    if ($mId !== null) {
                        $distinctKeys['m:' . $mId] = true;
                        if (count($candidateRows) < 24) {
                            $candidateRows[] = $rr;
                            $neededMaanIds[$mId] = true;
                        }
                    } elseif ($uId !== null) {
                        $distinctKeys['u:' . $uId] = true;
                        if (count($candidateRows) < 24) {
                            $candidateRows[] = $rr;
                            $neededStaffIds[$uId] = true;
                        }
                    } else {
                        $distinctKeys['v:' . (string) ($rr->visitor ?? '')] = true;
                    }
                }
            }

            if ($rawReads === 0) {
                $perCardViewersCount[$idx] = $sumNewsViewers;
            } else {
                $distinctCount = count($distinctKeys);
                $duplicates = max(0, $validRawReads - $distinctCount);
                $perCardViewersCount[$idx] = max($distinctCount, max(0, $sumNewsViewers - $duplicates - $ignoredRows));
            }

            // Sort candidate rows newest-first across chapters of the series
            if (count($candidateRows) > 1) {
                usort($candidateRows, static fn ($a, $b) => ((int) $b->id) <=> ((int) $a->id));
            }
            $perCardCandidateRows[$idx] = $candidateRows;
        }

        // 5. Batch load Maanusers & non-ignored Users for viewer avatars
        $readersById = ! empty($neededMaanIds)
            ? \App\Models\Maanuser::whereIn('id', array_keys($neededMaanIds))->get(['id', 'first_name', 'email', 'photo'])->keyBy('id')
            : collect();
        $staffById = ! empty($neededStaffIds)
            ? \App\Models\User::whereIn('id', array_keys($neededStaffIds))->get(['id', 'first_name', 'name', 'email', 'image'])->keyBy('id')
            : collect();

        // 6. Batch load African Heroes portraits
        $heroPortraitsByNewsId = ! empty($heroNewsIds) && SchemaCache::hasTable('nahau_heroes')
            ? DB::table('nahau_heroes')->whereIn('news_id', $heroNewsIds)->pluck('portrait', 'news_id')->all()
            : [];

        // Attach precomputed stats onto every story object
        foreach ($list as $idx => $s) {
            $cids = $storyChapters[$idx];
            $ratingCount = 0;
            $ratingSum = 0.0;
            foreach ($cids as $cid) {
                if (isset($reviewsByNewsId[$cid])) {
                    $ratingCount += $reviewsByNewsId[$cid]['cnt'];
                    $ratingSum += $reviewsByNewsId[$cid]['sum'];
                }
            }
            $avgStars = $ratingCount > 0 ? (int) round($ratingSum / $ratingCount) : 0;

            $viewers = collect();
            $seenEmails = [];
            foreach ($perCardCandidateRows[$idx] as $vr) {
                if ($viewers->count() >= 3) {
                    break;
                }
                if (! empty($vr->maanuser_id) && $readersById->has((int) $vr->maanuser_id)) {
                    $u = $readersById->get((int) $vr->maanuser_id);
                    $emailKey = strtolower(trim((string) ($u->email ?? 'm:' . $u->id)));
                    if (isset($seenEmails[$emailKey])) {
                        continue;
                    }
                    $seenEmails[$emailKey] = true;
                    $vName = trim((string) ($u->first_name ?: $u->email ?: 'Reader'));
                    $viewers->push([
                        'name' => $vName,
                        'photo' => ! empty($u->photo) ? media_url($u->photo) : null,
                        'initial' => strtoupper(mb_substr($vName, 0, 1)) ?: 'R',
                    ]);
                } elseif ($hasViewerUserCol && ! empty($vr->viewer_user_id) && $staffById->has((int) $vr->viewer_user_id)) {
                    $u = $staffById->get((int) $vr->viewer_user_id);
                    $emailKey = strtolower(trim((string) ($u->email ?? 'u:' . $u->id)));
                    if (isset($seenEmails[$emailKey])) {
                        continue;
                    }
                    $seenEmails[$emailKey] = true;
                    $vName = trim((string) ($u->first_name ?: $u->name ?: $u->email ?: 'Reader'));
                    $viewers->push([
                        'name' => $vName,
                        'photo' => ! empty($u->image) ? media_url($u->image) : null,
                        'initial' => strtoupper(mb_substr($vName, 0, 1)) ?: 'R',
                    ]);
                }
            }

            $s->_card_stats = [
                'parts_count' => ! empty($s->series_id) ? count($cids) : null,
                'rating_count' => $ratingCount,
                'avg_stars' => $avgStars,
                'viewers_count' => (int) ($perCardViewersCount[$idx] ?? 0),
                'viewers' => $viewers,
                'hero_portrait' => $heroPortraitsByNewsId[(int) $s->id] ?? null,
            ];
        }
    }
}

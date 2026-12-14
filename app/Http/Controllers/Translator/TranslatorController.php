<?php

namespace App\Http\Controllers\Translator;

use App\Http\Controllers\Controller;
use App\Models\NahauChapterAudio;
use App\Models\NahauChapterTranslation;
use App\Models\NahauLanguage;
use App\Models\NahauStoryMeta;
use App\Models\NahauTranslatorAlert;
use App\Models\News;
use App\Nahau\Audit;
use App\Nahau\ChapterAudioGenerator;
use App\Nahau\ChapterImagePreserver;
use App\Nahau\Stories;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Dedicated Translator workspace (/translator/*):
 * - Translation progress & dynamic language coverage graphs (default Swahili + English, plus custom added languages)
 * - My Stories -> All Stories worklist (Fiction, Relationships, African Heroes)
 * - Per-chapter responsive side-by-side translation editor (draft / publish)
 * - Per-chapter AI/TTS audio generator (parallel fast batches), custom audio upload,
 *   "Link & Sync Audio with Chapter Text" word-highlight alignment, live test & publish.
 */
class TranslatorController extends Controller
{
    public const SECTIONS = [
        'fiction' => 'Fiction',
        'relationships' => 'Relationships',
        'african-heroes' => 'African Heroes',
    ];

    /** Build deduplicated book/story catalog across Fiction, Relationships, and African Heroes. */
    protected function storyCatalog(): Collection
    {
        $langMap = NahauLanguage::allMap();

        $rows = DB::table('news')
            ->join('newssubcategories as sc', 'sc.id', '=', 'news.subcategory_id')
            ->join('newscategories as c', 'c.id', '=', 'sc.category_id')
            ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
            ->leftJoin('nahau_authors as a', 'a.id', '=', 'm.author_id')
            ->where('news.status', 1)
            ->where(function ($w) {
                $w->whereNull('m.visible')->orWhere('m.visible', 1);
            })
            ->whereIn('c.slug', array_keys(self::SECTIONS))
            ->whereNull('m.translation_of')
            ->select(
                'news.id',
                'news.title',
                'news.summary',
                'news.image',
                'news.date',
                'news.created_at',
                'c.slug as section',
                'm.slug as meta_slug',
                'm.language as meta_language',
                'm.series_id',
                'm.chapter_no',
                'm.published_at as meta_published_at',
                'ser.title as series_title',
                'ser.cover as series_cover',
                'ser.language as series_language',
                'ser.published_at as series_published_at',
                'a.name as author_name'
            )
            ->orderByDesc('news.id')
            ->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $allChapterIds = $rows->pluck('id')->map(fn ($id) => (int) $id)->all();

        $translationsByChapter = Schema::hasTable('nahau_chapter_translations')
            ? NahauChapterTranslation::whereIn('news_id', $allChapterIds)
                ->where(function ($q) {
                    $q->whereNull('admin_hidden')->orWhere('admin_hidden', false);
                })
                ->get()
                ->groupBy('news_id')
            : collect();

        $audiosByChapter = Schema::hasTable('nahau_chapter_audios')
            ? NahauChapterAudio::whereIn('news_id', $allChapterIds)
                ->where(function ($q) {
                    $q->whereNull('admin_hidden')->orWhere('admin_hidden', false);
                })
                ->get()
                ->groupBy('news_id')
            : collect();

        $legacyByOriginal = DB::table('nahau_story_meta as tm')
            ->join('news as tn', 'tn.id', '=', 'tm.news_id')
            ->whereIn('tm.translation_of', $allChapterIds)
            ->where('tn.status', 1)
            ->get(['tm.translation_of', 'tm.language'])
            ->groupBy('translation_of');

        $grouped = [];
        foreach ($rows as $row) {
            $groupKey = $row->series_id ? ('series:' . $row->series_id) : ('news:' . $row->id);
            if (! isset($grouped[$groupKey])) {
                $origLang = strtolower((string) ($row->series_language ?: $row->meta_language ?: 'en'));
                if (! isset($langMap[$origLang])) {
                    $origLang = 'en';
                }
                $cover = $row->series_cover ? media_url($row->series_cover) : nimage($row);
                $grouped[$groupKey] = [
                    'group_key' => $groupKey,
                    'book_id' => (int) $row->id,
                    'series_id' => $row->series_id ? (int) $row->series_id : null,
                    'title' => $row->series_title ?: $row->title,
                    'section' => $row->section,
                    'section_name' => self::SECTIONS[$row->section] ?? ucfirst($row->section),
                    'author_name' => $row->author_name ?: 'Nahau Africa',
                    'cover' => $cover,
                    'orig_lang' => $origLang,
                    'date' => $row->date,
                    'chapters' => [],
                    'published_langs' => [],
                    'draft_langs' => [],
                    'published_audio_langs' => [],
                    'draft_audio_langs' => [],
                ];
            }

            $cid = (int) $row->id;
            $cTrans = $translationsByChapter->get($cid, collect());
            $cAudios = $audiosByChapter->get($cid, collect());
            $cLegacy = $legacyByOriginal->get($cid, collect());

            $pubLangs = [];
            $drfLangs = [];
            foreach ($cTrans as $t) {
                if ($t->status === 'published') {
                    $pubLangs[$t->language] = true;
                    $grouped[$groupKey]['published_langs'][$t->language] = true;
                } else {
                    $drfLangs[$t->language] = true;
                    $grouped[$groupKey]['draft_langs'][$t->language] = true;
                }
            }
            foreach ($cLegacy as $lt) {
                $lcode = strtolower((string) ($lt->language ?: 'sw'));
                $pubLangs[$lcode] = true;
                $grouped[$groupKey]['published_langs'][$lcode] = true;
            }

            $pubAudioLangs = [];
            foreach ($cAudios as $au) {
                if ($au->status === 'published') {
                    $pubAudioLangs[$au->language] = true;
                    $grouped[$groupKey]['published_audio_langs'][$au->language] = true;
                } else {
                    $grouped[$groupKey]['draft_audio_langs'][$au->language] = true;
                }
            }

            $grouped[$groupKey]['chapters'][] = [
                'id' => $cid,
                'chapter_no' => (int) ($row->chapter_no ?: 1),
                'title' => $row->title,
                'slug' => $row->meta_slug,
                'language' => strtolower((string) ($row->meta_language ?: $grouped[$groupKey]['orig_lang'])),
                'published_langs' => array_keys($pubLangs),
                'draft_langs' => array_keys($drfLangs),
                'published_audio_langs' => array_keys($pubAudioLangs),
            ];
        }

        return collect($grouped)->map(function (array $book) {
            usort($book['chapters'], fn ($a, $b) => ($a['chapter_no'] <=> $b['chapter_no']) ?: ($a['id'] <=> $b['id']));
            if (! empty($book['chapters'])) {
                $book['book_id'] = $book['chapters'][0]['id'];
            }
            $book['chapters_count'] = count($book['chapters']);
            $book['published_langs'] = array_values(array_filter(
                array_keys($book['published_langs']),
                fn ($lc) => strtolower((string) $lc) !== $book['orig_lang']
            ));
            $book['draft_langs'] = array_values(array_diff(array_keys($book['draft_langs']), $book['published_langs'], [$book['orig_lang']]));
            $book['published_audio_langs'] = array_values(array_keys($book['published_audio_langs']));
            $book['draft_audio_langs'] = array_values(array_diff(array_keys($book['draft_audio_langs']), $book['published_audio_langs']));
            $book['has_translation'] = ! empty($book['published_langs']);
            $book['has_audio'] = ! empty($book['published_audio_langs']);

            return $book;
        })->values();
    }

    /** GET /translator — Translator Dashboard with 100% live DB metrics, graphs & language management. */
    public function dashboard()
    {
        $u = auth()->user();
        $catalog = $this->storyCatalog();
        $langMap = NahauLanguage::allMap();

        $liveChapterIds = $catalog->flatMap(fn ($b) => collect($b['chapters'])->pluck('id'))->map(fn ($id) => (int) $id)->unique()->values()->all();

        $totalStories = $catalog->count();
        $translatedStories = $catalog->where('has_translation', true)->count();
        $untranslatedStories = max(0, $totalStories - $translatedStories);
        $completionPct = $totalStories > 0 ? (int) round(($translatedStories / $totalStories) * 100) : 0;

        $publishedTranslationsCount = (! empty($liveChapterIds) && Schema::hasTable('nahau_chapter_translations'))
            ? NahauChapterTranslation::whereIn('news_id', $liveChapterIds)
                ->where('status', 'published')
                ->where(fn ($q) => $q->whereNull('admin_hidden')->orWhere('admin_hidden', false))
                ->count()
            : 0;
        $draftTranslationsCount = (! empty($liveChapterIds) && Schema::hasTable('nahau_chapter_translations'))
            ? NahauChapterTranslation::whereIn('news_id', $liveChapterIds)
                ->where('status', 'draft')
                ->count()
            : 0;
        $publishedAudiosCount = (! empty($liveChapterIds) && Schema::hasTable('nahau_chapter_audios'))
            ? NahauChapterAudio::whereIn('news_id', $liveChapterIds)
                ->where('status', 'published')
                ->where(fn ($q) => $q->whereNull('admin_hidden')->orWhere('admin_hidden', false))
                ->count()
            : 0;
        $draftAudiosCount = (! empty($liveChapterIds) && Schema::hasTable('nahau_chapter_audios'))
            ? NahauChapterAudio::whereIn('news_id', $liveChapterIds)
                ->where('status', 'draft')
                ->count()
            : 0;

        $sectionLabels = [];
        $sectionTranslated = [];
        $sectionUntranslated = [];
        foreach (self::SECTIONS as $secKey => $secLabel) {
            $sub = $catalog->where('section', $secKey);
            $tr = $sub->where('has_translation', true)->count();
            $un = max(0, $sub->count() - $tr);
            $sectionLabels[] = $secLabel;
            $sectionTranslated[] = $tr;
            $sectionUntranslated[] = $un;
        }

        // 100% Live Language List & Graph Data (Original + Translated + Awaiting == Total Live Stories)
        $languageRows = [];
        $langChartRows = [];
        foreach ($langMap as $code => $meta) {
            $origCount = $catalog->where('orig_lang', $code)->count();
            $pubChapCount = (! empty($liveChapterIds) && Schema::hasTable('nahau_chapter_translations'))
                ? NahauChapterTranslation::whereIn('news_id', $liveChapterIds)
                    ->where('language', $code)
                    ->where('status', 'published')
                    ->where(fn ($q) => $q->whereNull('admin_hidden')->orWhere('admin_hidden', false))
                    ->count()
                : 0;
            $draftChapCount = (! empty($liveChapterIds) && Schema::hasTable('nahau_chapter_translations'))
                ? NahauChapterTranslation::whereIn('news_id', $liveChapterIds)
                    ->where('language', $code)
                    ->where('status', 'draft')
                    ->count()
                : 0;
            $audioCount = (! empty($liveChapterIds) && Schema::hasTable('nahau_chapter_audios'))
                ? NahauChapterAudio::whereIn('news_id', $liveChapterIds)
                    ->where('language', $code)
                    ->where('status', 'published')
                    ->where(fn ($q) => $q->whereNull('admin_hidden')->orWhere('admin_hidden', false))
                    ->count()
                : 0;
            $translatedBooksCount = $catalog->filter(fn ($b) => $b['orig_lang'] !== $code && in_array($code, $b['published_langs'], true))->count();
            $needsTranslationCount = $catalog->filter(fn ($b) => $b['orig_lang'] !== $code && ! in_array($code, $b['published_langs'], true))->count();
            $availableInLang = $catalog->filter(fn ($b) => $b['orig_lang'] === $code || in_array($code, $b['published_langs'], true))->count();

            $languageRows[] = [
                'code' => $code,
                'name' => $meta['name'],
                'native' => $meta['native'],
                'audio_supported' => (bool) $meta['audio'],
                'is_default' => (bool) ($meta['is_default'] ?? false),
                'original_stories' => $origCount,
                'translated_stories' => $translatedBooksCount,
                'needs_translation' => $needsTranslationCount,
                'published_chapters' => $pubChapCount,
                'draft_chapters' => $draftChapCount,
                'published_audios' => $audioCount,
            ];
            $langChartRows[] = [$meta['name'] . ' (' . strtoupper($code) . ')', $availableInLang];
        }

        $statusDonut = [
            ['Translated', $translatedStories],
            ['Not Translated', $untranslatedStories],
        ];

        $recentTranslations = Schema::hasTable('nahau_chapter_translations')
            ? NahauChapterTranslation::with('chapter')
                ->latest('updated_at')
                ->take(6)
                ->get()
            : collect();

        $availablePresets = array_values(array_filter(
            NahauLanguage::PRESETS,
            fn ($p) => ! isset($langMap[$p['code']])
        ));

        return view('translator.dashboard', compact(
            'u',
            'totalStories',
            'translatedStories',
            'untranslatedStories',
            'completionPct',
            'publishedTranslationsCount',
            'draftTranslationsCount',
            'publishedAudiosCount',
            'draftAudiosCount',
            'sectionLabels',
            'sectionTranslated',
            'sectionUntranslated',
            'statusDonut',
            'languageRows',
            'langChartRows',
            'recentTranslations',
            'availablePresets'
        ));
    }

    /** POST /translator/languages — Add a new translation language tracked across dashboard graphs & reader. */
    public function storeLanguage(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:80',
            'native_name' => 'nullable|string|max:80',
            'code' => ['required', 'string', 'min:2', 'max:10', 'regex:/^[a-zA-Z]{2,5}(-[a-zA-Z]{2,4})?$/'],
            'audio_supported' => 'nullable|boolean',
        ], [
            'code.regex' => 'Language code must be 2–5 letters (e.g. fr, ar, pt, zu, am).',
        ]);

        $code = strtolower(trim($data['code']));
        if (NahauLanguage::where('code', $code)->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'This language (' . strtoupper($code) . ') is already in your translation list.',
            ], 422);
        }

        $lang = NahauLanguage::create([
            'code' => $code,
            'name' => trim($data['name']),
            'native_name' => trim((string) ($data['native_name'] ?: $data['name'])),
            'tts_code' => $code,
            'audio_supported' => $r->boolean('audio_supported', true),
            'is_default' => false,
            'created_by' => auth()->id(),
        ]);

        Audit::log('language_added', $lang, 'Added translation language: ' . $lang->name . ' (' . strtoupper($lang->code) . ')');

        return response()->json([
            'ok' => true,
            'message' => $lang->name . ' (' . strtoupper($lang->code) . ') added! It is now tracked in your dashboard graph and ready for translating.',
            'language' => [
                'code' => $lang->code,
                'name' => $lang->name,
                'native' => $lang->native_name,
                'audio' => (bool) $lang->audio_supported,
            ],
        ], 201);
    }

    /** DELETE /translator/languages/{code} — Remove a custom added language (default Swahili/English protected). */
    public function destroyLanguage(string $code)
    {
        $code = strtolower(trim($code));
        $lang = NahauLanguage::where('code', $code)->firstOrFail();

        if ($lang->is_default || in_array($lang->code, ['sw', 'en'], true)) {
            return response()->json([
                'ok' => false,
                'message' => 'Kiswahili and English are default languages and cannot be removed.',
            ], 422);
        }

        $usedCount = NahauChapterTranslation::where('language', $code)->count()
            + NahauChapterAudio::where('language', $code)->count();
        if ($usedCount > 0) {
            return response()->json([
                'ok' => false,
                'message' => "Cannot remove {$lang->name} because it already has {$usedCount} saved translation/audio item(s).",
            ], 422);
        }

        $name = $lang->name;
        $lang->delete();
        Audit::log('language_removed', null, "Removed custom translation language: {$name} (" . strtoupper($code) . ')');

        return response()->json([
            'ok' => true,
            'message' => "{$name} removed from language list.",
        ]);
    }

    /** GET /translator/stories — My Stories -> All Stories worklist. */
    public function storiesIndex(Request $r)
    {
        $catalog = $this->storyCatalog();
        $langMap = NahauLanguage::allMap();
        $q = trim((string) $r->query('q', ''));
        $section = (string) $r->query('section', 'all');
        $status = (string) $r->query('status', 'all');
        $langFilter = strtolower(trim((string) $r->query('lang', '')));

        $filtered = $catalog->filter(function (array $book) use ($q, $section, $status, $langFilter, $langMap) {
            if ($section !== 'all' && $section !== '' && $book['section'] !== $section) {
                return false;
            }
            if ($status === 'translated' && ! $book['has_translation']) {
                return false;
            }
            if ($status === 'untranslated' && $book['has_translation']) {
                return false;
            }
            if ($langFilter !== '' && isset($langMap[$langFilter])) {
                if ($book['orig_lang'] === $langFilter) {
                    return false;
                }
            }
            if ($q !== '') {
                $hay = mb_strtolower($book['title'] . ' ' . $book['author_name'] . ' ' . $book['section_name']);
                if (! str_contains($hay, mb_strtolower($q))) {
                    return false;
                }
            }

            return true;
        })->values();

        $perPage = 12;
        $page = max(1, (int) $r->query('page', 1));
        $paginatedStories = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => $r->url(), 'query' => $r->query()]
        );

        return view('translator.stories', [
            'stories' => $paginatedStories,
            'totalAll' => $catalog->count(),
            'translatedAll' => $catalog->where('has_translation', true)->count(),
            'untranslatedAll' => $catalog->where('has_translation', false)->count(),
            'sections' => self::SECTIONS,
            'languages' => $langMap,
            'filters' => [
                'q' => $q,
                'section' => $section,
                'status' => $status,
                'lang' => $langFilter,
            ],
        ]);
    }

    /**
     * Format exact release date/time + exact days elapsed label for translator notifications.
     */
    public static function formatReleaseTiming($timestamp): array
    {
        if (empty($timestamp)) {
            return [
                'exact_datetime' => 'Published',
                'days_elapsed' => 0,
                'days_label' => 'Today',
                'relative' => 'Just now',
            ];
        }

        try {
            $dt = \Illuminate\Support\Carbon::parse($timestamp);
        } catch (\Throwable $e) {
            return [
                'exact_datetime' => (string) $timestamp,
                'days_elapsed' => 0,
                'days_label' => 'Today',
                'relative' => 'Recently',
            ];
        }

        $now = now();
        $days = (int) $dt->copy()->startOfDay()->diffInDays($now->copy()->startOfDay(), false);
        if ($days <= 0) {
            $hours = max(0, (int) $dt->diffInHours($now));
            $mins = max(1, (int) $dt->diffInMinutes($now));
            $daysLabel = $hours >= 1
                ? ('Today · ' . $hours . ' ' . ($hours === 1 ? 'hr' : 'hrs') . ' ago')
                : ('Today · ' . $mins . ' ' . ($mins === 1 ? 'min' : 'mins') . ' ago');
        } elseif ($days === 1) {
            $daysLabel = '1 day ago';
        } else {
            $daysLabel = $days . ' days ago';
        }

        return [
            'exact_datetime' => $dt->format('M j, Y · H:i'),
            'days_elapsed' => max(0, $days),
            'days_label' => $daysLabel,
            'relative' => $dt->diffForHumans(),
        ];
    }

    /**
     * Newly published & visible stories (Fiction, Relationships, African Heroes)
     * that this translator has not yet viewed or cleared.
     */
    public static function unreadNotificationsForUser(int $userId): Collection
    {
        $seenIds = Schema::hasTable('nahau_translator_notifications_seen')
            ? DB::table('nahau_translator_notifications_seen')
                ->where('user_id', $userId)
                ->pluck('news_id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];
        $seenLookup = array_flip($seenIds);

        $rows = DB::table('news')
            ->join('newssubcategories as sc', 'sc.id', '=', 'news.subcategory_id')
            ->join('newscategories as c', 'c.id', '=', 'sc.category_id')
            ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
            ->leftJoin('nahau_authors as a', 'a.id', '=', 'm.author_id')
            ->where('news.status', 1)
            ->where(function ($w) {
                $w->whereNull('m.visible')->orWhere('m.visible', 1);
            })
            ->whereIn('c.slug', array_keys(self::SECTIONS))
            ->whereNull('m.translation_of')
            ->select(
                'news.id',
                'news.title',
                'news.image',
                'news.date',
                'news.created_at',
                'news.updated_at',
                'c.slug as section',
                'm.language as meta_language',
                'm.series_id',
                'm.chapter_no',
                'm.published_at as meta_published_at',
                'ser.title as series_title',
                'ser.cover as series_cover',
                'ser.language as series_language',
                'ser.published_at as series_published_at',
                'a.name as author_name'
            )
            ->orderByDesc('news.id')
            ->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        // Group by book (series_id or news.id) so a multi-chapter story creates one clean notification
        $books = [];
        foreach ($rows as $r) {
            $gKey = $r->series_id ? ('series:' . $r->series_id) : ('news:' . $r->id);
            $releaseAt = $r->meta_published_at ?: ($r->series_published_at ?: ($r->created_at ?: ($r->updated_at ?: $r->date)));

            if (! isset($books[$gKey])) {
                $timing = self::formatReleaseTiming($releaseAt);
                $books[$gKey] = [
                    'book_id' => (int) $r->id,
                    'chapter_ids' => [],
                    'title' => $r->series_title ?: $r->title,
                    'section' => $r->section,
                    'section_name' => self::SECTIONS[$r->section] ?? ucfirst($r->section),
                    'author_name' => $r->author_name ?: 'Nahau Africa',
                    'cover' => $r->series_cover ? media_url($r->series_cover) : nimage($r),
                    'orig_lang' => strtolower((string) ($r->series_language ?: $r->meta_language ?: 'en')),
                    'date' => $releaseAt,
                    'exact_datetime' => $timing['exact_datetime'],
                    'days_elapsed' => $timing['days_elapsed'],
                    'days_label' => $timing['days_label'],
                    'chapters_count' => 0,
                ];
            } else {
                if ($releaseAt && (! $books[$gKey]['date'] || strtotime((string) $releaseAt) > strtotime((string) $books[$gKey]['date']))) {
                    $timing = self::formatReleaseTiming($releaseAt);
                    $books[$gKey]['date'] = $releaseAt;
                    $books[$gKey]['exact_datetime'] = $timing['exact_datetime'];
                    $books[$gKey]['days_elapsed'] = $timing['days_elapsed'];
                    $books[$gKey]['days_label'] = $timing['days_label'];
                }
            }
            $books[$gKey]['chapter_ids'][] = (int) $r->id;
            $books[$gKey]['chapters_count']++;
            if ((int) ($r->chapter_no ?: 1) === 1) {
                $books[$gKey]['book_id'] = (int) $r->id;
            }
        }

        $allChapterIds = $rows->pluck('id')->map(fn ($id) => (int) $id)->all();
        $translatedChapterIds = Schema::hasTable('nahau_chapter_translations')
            ? NahauChapterTranslation::whereIn('news_id', $allChapterIds)
                ->where('status', 'published')
                ->pluck('news_id')
                ->map(fn ($id) => (int) $id)
                ->flip()
                ->all()
            : [];

        $unread = collect();
        foreach ($books as $b) {
            // Skip if any chapter in this book was already cleared/viewed by this translator or already published in another language
            $alreadySeen = false;
            $alreadyTranslated = false;
            foreach ($b['chapter_ids'] as $cid) {
                if (isset($seenLookup[$cid])) {
                    $alreadySeen = true;
                    break;
                }
                if (isset($translatedChapterIds[$cid])) {
                    $alreadyTranslated = true;
                }
            }
            if ($alreadySeen || $alreadyTranslated) {
                continue;
            }
            $unread->push($b);
        }

        return $unread->values();
    }

    /**
     * Unread Admin moderation alerts (translation hidden or chapter audio hidden by Administrator).
     */
    public static function unreadAdminAlertsForUser(int $userId): Collection
    {
        if (! Schema::hasTable('nahau_translator_alerts')) {
            return collect();
        }

        $alerts = NahauTranslatorAlert::unreadFor($userId)->latest('id')->get();
        if ($alerts->isEmpty()) {
            return collect();
        }

        $newsIds = $alerts->pluck('news_id')->unique()->all();
        $metaRows = DB::table('news')
            ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
            ->leftJoin('newssubcategories as sc', 'sc.id', '=', 'news.subcategory_id')
            ->leftJoin('newscategories as c', 'c.id', '=', 'sc.category_id')
            ->whereIn('news.id', $newsIds)
            ->select('news.id', 'news.title', 'news.image', 'm.series_id', 'm.chapter_no', 'ser.cover as series_cover', 'ser.title as series_title', 'c.slug as section')
            ->get()
            ->keyBy('id');

        return $alerts->map(function (NahauTranslatorAlert $a) use ($metaRows) {
            $row = $metaRows->get($a->news_id);
            $bookId = (int) $a->news_id;
            if ($row && $row->series_id) {
                $firstId = NahauStoryMeta::where('series_id', $row->series_id)->orderBy('chapter_no')->value('news_id');
                if ($firstId) {
                    $bookId = (int) $firstId;
                }
            }
            $cover = $row
                ? ($row->series_cover ? media_url($row->series_cover) : ($row->image ? media_url($row->image) : null))
                : null;
            $secKey = $row->section ?? 'fiction';

            $timing = self::formatReleaseTiming($a->created_at);

            return [
                'type' => 'admin_alert',
                'alert_id' => (int) $a->id,
                'kind' => (string) $a->kind,
                'news_id' => (int) $a->news_id,
                'book_id' => $bookId,
                'language' => strtolower((string) $a->language),
                'language_label' => NahauLanguage::label((string) $a->language),
                'title' => (string) ($a->title ?: ($row?->series_title ?: ($row?->title ?: 'Story'))),
                'chapter_title' => (string) ($row?->title ?: ''),
                'chapter_no' => $row?->chapter_no ? (int) $row->chapter_no : null,
                'section_name' => self::SECTIONS[$secKey] ?? ucfirst((string) $secKey),
                'message' => (string) $a->message,
                'reason' => $a->reason,
                'cover' => $cover,
                'date' => $a->created_at,
                'exact_datetime' => $timing['exact_datetime'],
                'days_elapsed' => $timing['days_elapsed'],
                'days_label' => $timing['days_label'],
                'studio_url' => route('translator.stories.show', [
                    'news' => $bookId,
                    'chapter' => (int) $a->news_id,
                    'lang' => strtolower((string) $a->language),
                    'alert' => (int) $a->id,
                ]),
            ];
        })->values();
    }

    public static function unreadAdminAlertsCount(int $userId): int
    {
        if (! Schema::hasTable('nahau_translator_alerts')) {
            return 0;
        }

        return NahauTranslatorAlert::unreadFor($userId)->count();
    }

    public static function unreadNotificationsCount(int $userId): int
    {
        return self::unreadAdminAlertsCount($userId) + self::unreadNotificationsForUser($userId)->count();
    }

    /** Mark a story (all its chapters) as seen/cleared for the given translator. */
    protected static function markStoryNotificationsSeen(int $userId, int $newsId): void
    {
        if (! Schema::hasTable('nahau_translator_notifications_seen')) {
            return;
        }
        $meta = NahauStoryMeta::where('news_id', $newsId)->first();
        $ids = ($meta && $meta->series_id)
            ? NahauStoryMeta::where('series_id', $meta->series_id)->pluck('news_id')->map(fn ($id) => (int) $id)->all()
            : [$newsId];
        if (! in_array($newsId, $ids, true)) {
            $ids[] = $newsId;
        }

        $now = now();
        foreach ($ids as $cid) {
            DB::table('nahau_translator_notifications_seen')->updateOrInsert(
                ['user_id' => $userId, 'news_id' => $cid],
                ['cleared_at' => $now, 'updated_at' => $now, 'created_at' => $now]
            );
        }
    }

    /** GET /translator/notifications — Admin hide alerts + new published stories awaiting translation (paginated). */
    public function notificationsIndex(Request $r)
    {
        $uid = (int) auth()->id();
        $adminAlerts = self::unreadAdminAlertsForUser($uid);
        $newStories = self::unreadNotificationsForUser($uid)->map(fn (array $s) => $s + ['type' => 'new_story']);
        $combined = $adminAlerts->concat($newStories)->values();

        $perPage = 10;
        $page = max(1, (int) $r->query('page', 1));
        $paginated = new LengthAwarePaginator(
            $combined->forPage($page, $perPage)->values(),
            $combined->count(),
            $perPage,
            $page,
            ['path' => $r->url(), 'query' => $r->query()]
        );

        return view('translator.notifications', [
            'items' => $paginated,
            'adminAlertsCount' => $adminAlerts->count(),
            'newStoriesCount' => $newStories->count(),
        ]);
    }

    /** POST /translator/notifications/{news}/clear — Clear a single new-story notification. */
    public function notificationClear(int $news)
    {
        $uid = (int) auth()->id();
        self::markStoryNotificationsSeen($uid, $news);

        return response()->json([
            'ok' => true,
            'remaining' => self::unreadNotificationsCount($uid),
            'message' => 'Notification cleared.',
        ]);
    }

    /** POST /translator/notifications/alerts/{alert}/clear — Clear a single Admin-hidden alert. */
    public function alertClear(int $alert)
    {
        $uid = (int) auth()->id();
        if (Schema::hasTable('nahau_translator_alerts')) {
            NahauTranslatorAlert::where('id', $alert)
                ->where(function ($w) use ($uid) {
                    $w->whereNull('user_id')->orWhere('user_id', $uid);
                })
                ->update(['read_at' => now()]);
        }

        return response()->json([
            'ok' => true,
            'remaining' => self::unreadNotificationsCount($uid),
            'message' => 'Alert cleared.',
        ]);
    }

    /** POST /translator/notifications/clear-all — Clear all current notifications & admin alerts. */
    public function notificationsClearAll()
    {
        $uid = (int) auth()->id();
        foreach (self::unreadNotificationsForUser($uid) as $item) {
            self::markStoryNotificationsSeen($uid, (int) $item['book_id']);
        }
        if (Schema::hasTable('nahau_translator_alerts')) {
            NahauTranslatorAlert::unreadFor($uid)->update(['read_at' => now()]);
        }

        return response()->json([
            'ok' => true,
            'remaining' => 0,
            'message' => 'All notifications cleared.',
        ]);
    }

    /** GET /translator/stories/{news} — Per-chapter Responsive Translation & Audio Studio. */
    public function storyShow(Request $r, int $news)
    {
        // Viewing a story automatically clears its unread notification / clicked Admin alert for this translator
        if (auth()->check()) {
            $uid = (int) auth()->id();
            self::markStoryNotificationsSeen($uid, $news);
            if ($r->filled('alert') && Schema::hasTable('nahau_translator_alerts')) {
                NahauTranslatorAlert::where('id', (int) $r->query('alert'))
                    ->where(function ($w) use ($uid) {
                        $w->whereNull('user_id')->orWhere('user_id', $uid);
                    })
                    ->update(['read_at' => now()]);
            }
        }
        $story = Stories::query(false)->where('news.id', $news)->firstOrFail();
        $series = $story->series_id ? \App\Models\NahauSeries::find($story->series_id) : null;
        $langMap = NahauLanguage::allMap();

        $chapters = $series
            ? Stories::query(false)->where('m.series_id', $series->id)->reorder('m.chapter_no')->orderBy('news.id')->get()
            : collect([$story]);

        $activeChapterId = (int) $r->query('chapter', $story->id);
        $activeChapter = $chapters->firstWhere('id', $activeChapterId) ?: $chapters->first();

        $chapterIds = $chapters->pluck('id')->map(fn ($id) => (int) $id)->all();

        $translations = NahauChapterTranslation::whereIn('news_id', $chapterIds)->get();
        $audios = NahauChapterAudio::whereIn('news_id', $chapterIds)->get();

        $transMap = [];
        foreach ($translations as $t) {
            $transMap[$t->news_id][$t->language] = [
                'id' => $t->id,
                'language' => $t->language,
                'title' => $t->title,
                'description' => $t->description,
                'status' => $t->status,
                'admin_hidden' => (bool) ($t->admin_hidden ?? false),
                'admin_hidden_reason' => $t->admin_hidden_reason ?? null,
                'updated_at' => $t->updated_at?->format('M j, Y H:i'),
                'published_at' => $t->published_at?->format('M j, Y H:i'),
            ];
        }

        $audioMap = [];
        foreach ($audios as $au) {
            $cues = $au->cues();
            $audioMap[$au->news_id][$au->language] = [
                'id' => $au->id,
                'language' => $au->language,
                'url' => $au->url() . '?v=' . ($au->updated_at?->timestamp ?? time()),
                'duration' => (float) $au->duration_seconds,
                'status' => $au->status,
                'admin_hidden' => (bool) ($au->admin_hidden ?? false),
                'admin_hidden_reason' => $au->admin_hidden_reason ?? null,
                'synced' => count($cues) > 0,
                'cues' => $cues,
                'updated_at' => $au->updated_at?->format('M j, Y H:i'),
            ];
        }

        $origLang = strtolower((string) ($activeChapter->language ?: ($series?->language ?: 'en')));
        if (! isset($langMap[$origLang])) {
            $origLang = 'en';
        }

        $requestedLang = strtolower(trim((string) $r->query('lang', '')));
        $targetChoices = array_values(array_diff(array_keys($langMap), [$origLang]));
        $defaultTargetLang = ($requestedLang !== '' && isset($langMap[$requestedLang]) && $requestedLang !== $origLang)
            ? $requestedLang
            : ($targetChoices[0] ?? ($origLang === 'sw' ? 'en' : 'sw'));

        $bookTitle = $series ? $series->titleFor() : $story->title;
        $cover = ($series && $series->cover) ? media_url($series->cover) : nimage($story);
        $sectionName = self::SECTIONS[$story->section ?? 'fiction'] ?? ucfirst((string) ($story->section ?? 'Story'));

        $availablePresets = array_values(array_filter(
            NahauLanguage::PRESETS,
            fn ($p) => ! isset($langMap[$p['code']])
        ));

        return view('translator.studio', [
            'bookTitle' => $bookTitle,
            'bookId' => (int) ($chapters->first()->id),
            'cover' => $cover,
            'sectionName' => $sectionName,
            'authorName' => Stories::authorName($story),
            'chapters' => $chapters,
            'activeChapter' => $activeChapter,
            'origLang' => $origLang,
            'defaultTargetLang' => $defaultTargetLang,
            'languages' => $langMap,
            'audioLanguages' => NahauLanguage::audioMap(),
            'availablePresets' => $availablePresets,
            'origImagesCount' => ChapterImagePreserver::countImages((string) $activeChapter->description),
            'transMap' => $transMap,
            'audioMap' => $audioMap,
            'activeTranslations' => $transMap[$activeChapter->id] ?? [],
            'activeAudios' => $audioMap[$activeChapter->id] ?? [],
        ]);
    }

    /** Fast primary-key lookup for a chapter + its language (avoids multi-table catalog joins on AJAX clicks). */
    protected function fastChapterLookup(int $newsId): array
    {
        $chapter = News::findOrFail($newsId);
        $meta = NahauStoryMeta::where('news_id', $newsId)->first();
        $origLang = strtolower((string) ($meta?->language ?: 'en'));
        if (! isset(NahauLanguage::allMap()[$origLang])) {
            $origLang = 'en';
        }

        return [$chapter, $origLang];
    }

    /** Resolve the HTML text of a chapter in the requested language (original or saved translation). */
    protected function resolveChapterHtmlForLanguage(News $chapter, string $origLang, string $lang): ?string
    {
        if ($lang === $origLang) {
            return (string) $chapter->description;
        }

        $tr = NahauChapterTranslation::where('news_id', $chapter->id)->where('language', $lang)->first();
        if (! $tr || trim(strip_tags((string) $tr->description)) === '') {
            return null;
        }

        return (string) $tr->description;
    }

    /** POST /translator/chapters/{news}/translation — Fast save draft / publish preserving original chapter images. */
    public function saveTranslation(Request $r, int $news)
    {
        [$chapter, $origLang] = $this->fastChapterLookup($news);

        $allowedLangs = array_keys(NahauLanguage::allMap());
        $data = $r->validate([
            'language' => ['required', 'string', 'in:' . implode(',', $allowedLangs)],
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:250000',
            'action' => 'required|in:draft,publish,unpublish',
        ]);

        if ($data['language'] === $origLang) {
            return response()->json([
                'ok' => false,
                'message' => 'Target translation language must differ from the original chapter language.',
            ], 422);
        }

        $desc = trim($data['description']);
        if (! preg_match('/<(p|div|h[1-6]|blockquote|figure|ul|ol)\b/i', $desc)) {
            $paras = preg_split('/\R{2,}|\R/', $desc) ?: [];
            $htmlParts = [];
            foreach ($paras as $p) {
                $p = trim($p);
                if ($p !== '') {
                    $htmlParts[] = '<p>' . e($p) . '</p>';
                }
            }
            $desc = implode("\n", $htmlParts);
        }

        // Preserve all original chapter images in their exact relative positions
        $desc = ChapterImagePreserver::mergeOriginalImages((string) $chapter->description, $desc);

        $status = $data['action'] === 'publish' ? 'published' : 'draft';
        $translation = NahauChapterTranslation::updateOrCreate(
            ['news_id' => $chapter->id, 'language' => $data['language']],
            [
                'title' => trim($data['title']),
                'description' => $desc,
                'summary' => Str::limit(trim(strip_tags($desc)), 220),
                'status' => $status,
                'translator_id' => auth()->id(),
                'published_at' => $status === 'published' ? now() : null,
            ]
        );

        $langName = NahauLanguage::label($data['language']);
        $imgCount = ChapterImagePreserver::countImages($desc);

        return response()->json([
            'ok' => true,
            'message' => $status === 'published'
                ? "{$langName} translation published!" . ($imgCount ? " ({$imgCount} chapter image" . ($imgCount === 1 ? '' : 's') . ' preserved)' : '')
                : ($data['action'] === 'unpublish'
                    ? "{$langName} translation moved to Draft."
                    : "{$langName} draft saved!"),
            'translation' => [
                'id' => $translation->id,
                'language' => $translation->language,
                'title' => $translation->title,
                'description' => $translation->description,
                'status' => $translation->status,
                'updated_at' => $translation->updated_at?->format('M j, Y H:i'),
                'published_at' => $translation->published_at?->format('M j, Y H:i'),
            ],
        ]);
    }

    /** POST /translator/chapters/{news}/audio/generate — Fast parallel MP3 generation + auto word cues. */
    public function generateAudio(Request $r, int $news)
    {
        @set_time_limit(300);

        [$chapter, $origLang] = $this->fastChapterLookup($news);

        $allowedAudioLangs = array_keys(NahauLanguage::allMap());
        $data = $r->validate([
            'language' => ['required', 'string', 'in:' . implode(',', $allowedAudioLangs)],
        ]);

        $lang = $data['language'];
        $sourceHtml = $this->resolveChapterHtmlForLanguage($chapter, $origLang, $lang);
        if ($sourceHtml === null) {
            $langName = NahauLanguage::label($lang);

            return response()->json([
                'ok' => false,
                'message' => "Please write and save the {$langName} translation for this chapter first before generating {$langName} audio.",
            ], 422);
        }

        // Release PHP session lock immediately so parallel requests never stall behind TTS synthesis
        $userId = auth()->id();
        if (session()->isStarted()) {
            session()->save();
        }

        try {
            $audio = ChapterAudioGenerator::generate($chapter->id, $lang, $sourceHtml, $userId);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $langName = NahauLanguage::label($lang);
        $cues = $audio->cues();

        return response()->json([
            'ok' => true,
            'message' => "{$langName} audio ready (" . count($cues) . ' words synced)! Play to test before publishing.',
            'audio' => [
                'id' => $audio->id,
                'language' => $audio->language,
                'url' => $audio->url() . '?v=' . ($audio->updated_at?->timestamp ?? time()),
                'duration' => (float) $audio->duration_seconds,
                'status' => $audio->status,
                'synced' => count($cues) > 0,
                'cues' => $cues,
                'updated_at' => $audio->updated_at?->format('M j, Y H:i'),
            ],
        ]);
    }

    /** POST /translator/chapters/{news}/audio/upload — Upload custom recorded narration for a chapter. */
    public function uploadAudio(Request $r, int $news)
    {
        [$chapter] = $this->fastChapterLookup($news);

        $allowedLangs = array_keys(NahauLanguage::allMap());
        $data = $r->validate([
            'language' => ['required', 'string', 'in:' . implode(',', $allowedLangs)],
            'audio_file' => 'required|file|mimes:mp3,wav,m4a,ogg,aac,webm,mpga|max:30720',
            'duration_seconds' => 'nullable|numeric|min:0|max:36000',
        ]);

        $lang = $data['language'];
        $file = $r->file('audio_file');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'mp3');
        if (! in_array($ext, ['mp3', 'wav', 'm4a', 'ogg', 'aac', 'webm'], true)) {
            $ext = 'mp3';
        }

        $relDir = 'uploads/audio/nahau';
        $fileName = 'ch_' . $chapter->id . '_' . $lang . '_upload_' . time() . '.' . $ext;
        $relPath = $relDir . '/' . $fileName;

        // Detect duration from the temporary uploaded file BEFORE streaming to local/cloud bucket
        $dur = (float) ($data['duration_seconds'] ?? 0);
        if ($dur <= 0.1) {
            $dur = ChapterAudioGenerator::detectFileDuration($file->getRealPath());
        }

        if (! media_put_audio($file, $relDir, $fileName)) {
            return response()->json([
                'ok' => false,
                'message' => 'Could not store uploaded audio on the configured storage disk.',
            ], 500);
        }

        $existing = NahauChapterAudio::where('news_id', $chapter->id)->where('language', $lang)->first();
        $oldPath = $existing?->audio_path;

        $record = NahauChapterAudio::updateOrCreate(
            ['news_id' => $chapter->id, 'language' => $lang],
            [
                'audio_path' => $relPath,
                'duration_seconds' => round($dur, 2),
                'cues_json' => json_encode([]),
                'source_hash' => null,
                'status' => 'draft',
                'published_at' => null,
                'generated_by' => auth()->id(),
            ]
        );

        if ($oldPath && $oldPath !== $relPath && str_starts_with($oldPath, 'uploads/audio/nahau/')) {
            media_delete($oldPath);
        }

        $langName = NahauLanguage::label($lang);

        return response()->json([
            'ok' => true,
            'message' => "{$langName} audio uploaded! Now click 'Link & Sync Audio with Chapter Text' to align word highlights.",
            'audio' => [
                'id' => $record->id,
                'language' => $record->language,
                'url' => $record->url() . '?v=' . ($record->updated_at?->timestamp ?? time()),
                'duration' => (float) $record->duration_seconds,
                'status' => $record->status,
                'synced' => false,
                'cues' => [],
                'updated_at' => $record->updated_at?->format('M j, Y H:i'),
            ],
        ]);
    }

    /** POST /translator/chapters/{news}/audio/sync — Fast word-level alignment of audio with chapter text. */
    public function syncAudio(Request $r, int $news)
    {
        [$chapter, $origLang] = $this->fastChapterLookup($news);

        $allowedLangs = array_keys(NahauLanguage::allMap());
        $data = $r->validate([
            'language' => ['required', 'string', 'in:' . implode(',', $allowedLangs)],
            'duration_seconds' => 'nullable|numeric|min:0.2|max:36000',
            'lead_in_seconds' => 'nullable|numeric|min:0|max:300',
            'lead_out_seconds' => 'nullable|numeric|min:0|max:300',
            'anchors' => 'nullable|array|max:200',
            'anchors.*.word_idx' => 'required_with:anchors|integer|min:0',
            'anchors.*.time_sec' => 'required_with:anchors|numeric|min:0',
        ]);

        $lang = $data['language'];
        $audio = NahauChapterAudio::where('news_id', $chapter->id)->where('language', $lang)->first();
        if (! $audio) {
            return response()->json([
                'ok' => false,
                'message' => 'Please upload or generate an audio file for this language first.',
            ], 422);
        }

        $sourceHtml = $this->resolveChapterHtmlForLanguage($chapter, $origLang, $lang);
        if ($sourceHtml === null) {
            $langName = NahauLanguage::label($lang);

            return response()->json([
                'ok' => false,
                'message' => "No {$langName} chapter text found to sync with. Save the {$langName} translation first.",
            ], 422);
        }

        $words = ChapterAudioGenerator::extractWords($sourceHtml);
        if (empty($words)) {
            return response()->json([
                'ok' => false,
                'message' => 'This chapter has no readable words to synchronize.',
            ], 422);
        }

        $duration = (float) ($data['duration_seconds'] ?? $audio->duration_seconds);
        if ($duration <= 0.2) {
            $localPath = public_path($audio->audio_path);
            if (is_file($localPath)) {
                $duration = ChapterAudioGenerator::detectFileDuration($localPath);
            } elseif (media_exists($audio->audio_path)) {
                $tmp = tempnam(sys_get_temp_dir(), 'nh_aud_');
                if ($tmp !== false) {
                    try {
                        @file_put_contents($tmp, (string) media_disk()->get(media_key($audio->audio_path)));
                        $duration = ChapterAudioGenerator::detectFileDuration($tmp);
                    } finally {
                        @unlink($tmp);
                    }
                }
            }
        }
        if ($duration <= 0.2) {
            $duration = max(2.0, round(count($words) * 0.42, 2));
        }

        $cues = ChapterAudioGenerator::buildCuesForDuration(
            $words,
            $duration,
            (float) ($data['lead_in_seconds'] ?? 0),
            (float) ($data['lead_out_seconds'] ?? 0),
            $data['anchors'] ?? []
        );

        $audio->duration_seconds = round($duration, 2);
        $audio->cues_json = json_encode($cues, JSON_UNESCAPED_UNICODE);
        $audio->source_hash = hash('sha256', implode(' ', $words));
        $audio->save();

        return response()->json([
            'ok' => true,
            'message' => 'Audio linked & synced with ' . count($cues) . ' words! Press Play to test highlighting.',
            'audio' => [
                'id' => $audio->id,
                'language' => $audio->language,
                'url' => $audio->url() . '?v=' . ($audio->updated_at?->timestamp ?? time()),
                'duration' => (float) $audio->duration_seconds,
                'status' => $audio->status,
                'synced' => true,
                'cues' => $cues,
                'updated_at' => $audio->updated_at?->format('M j, Y H:i'),
            ],
        ]);
    }

    /** POST /translator/chapters/{news}/audio/publish — Fast publish / unpublish chapter audio. */
    public function publishAudio(Request $r, int $news)
    {
        [$chapter] = $this->fastChapterLookup($news);

        $allowedLangs = array_keys(NahauLanguage::allMap());
        $data = $r->validate([
            'language' => ['required', 'string', 'in:' . implode(',', $allowedLangs)],
            'publish' => 'required|boolean',
        ]);

        $audio = NahauChapterAudio::where('news_id', $chapter->id)
            ->where('language', $data['language'])
            ->first();

        if (! $audio) {
            return response()->json([
                'ok' => false,
                'message' => 'Generate or upload audio for this language first before publishing.',
            ], 422);
        }

        $isPublish = (bool) $data['publish'];
        $audio->status = $isPublish ? 'published' : 'draft';
        $audio->published_at = $isPublish ? now() : null;
        $audio->save();

        $langName = NahauLanguage::label($audio->language);
        $cues = $audio->cues();

        return response()->json([
            'ok' => true,
            'message' => $isPublish
                ? "{$langName} audio published! Readers now see the synced audio player under chapter stats."
                : "{$langName} audio unpublished (saved as Draft).",
            'audio' => [
                'id' => $audio->id,
                'language' => $audio->language,
                'url' => $audio->url() . '?v=' . ($audio->updated_at?->timestamp ?? time()),
                'duration' => (float) $audio->duration_seconds,
                'status' => $audio->status,
                'synced' => count($cues) > 0,
                'cues' => $cues,
                'updated_at' => $audio->updated_at?->format('M j, Y H:i'),
            ],
        ]);
    }

    /** DELETE /translator/chapters/{news}/audio — Delete generated or uploaded chapter audio & file. */
    public function destroyAudio(Request $r, int $news)
    {
        [$chapter] = $this->fastChapterLookup($news);

        $allowedLangs = array_keys(NahauLanguage::allMap());
        $data = $r->validate([
            'language' => ['required', 'string', 'in:' . implode(',', $allowedLangs)],
        ]);

        $audio = NahauChapterAudio::where('news_id', $chapter->id)
            ->where('language', $data['language'])
            ->first();

        if (! $audio) {
            return response()->json([
                'ok' => false,
                'message' => 'No audio found for this language.',
            ], 404);
        }

        $relPath = (string) $audio->audio_path;
        $langName = NahauLanguage::label($audio->language);
        $audio->delete();

        if ($relPath !== '' && str_starts_with($relPath, 'uploads/audio/nahau/')) {
            media_delete($relPath);
        }

        return response()->json([
            'ok' => true,
            'message' => "{$langName} audio deleted.",
        ]);
    }
}

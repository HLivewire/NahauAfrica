<?php

namespace App\Http\Controllers\Translator;

use App\Http\Controllers\Controller;
use App\Models\NahauChapterAudio;
use App\Models\NahauChapterTranslation;
use App\Models\News;
use App\Nahau\Audit;
use App\Nahau\ChapterAudioGenerator;
use App\Nahau\Stories;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Dedicated Translator workspace (/translator/*):
 * - Translation progress & language coverage graphs
 * - My Stories -> All Stories worklist (Fiction, Relationships, African Heroes)
 * - Per-chapter side-by-side translation editor (draft / publish)
 * - Per-chapter AI/TTS audio generator (Kiswahili / English), live test player & publish
 */
class TranslatorController extends Controller
{
    public const SECTIONS = [
        'fiction' => 'Fiction',
        'relationships' => 'Relationships',
        'african-heroes' => 'African Heroes',
    ];

    /**
     * Build deduplicated book/story catalog across Fiction, Relationships, and African Heroes,
     * enriched with each chapter's translations and audio records.
     */
    protected function storyCatalog(): Collection
    {
        $rows = DB::table('news')
            ->join('newssubcategories as sc', 'sc.id', '=', 'news.subcategory_id')
            ->join('newscategories as c', 'c.id', '=', 'sc.category_id')
            ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
            ->leftJoin('nahau_authors as a', 'a.id', '=', 'm.author_id')
            ->where('news.status', 1)
            ->whereIn('c.slug', array_keys(self::SECTIONS))
            ->whereNull('m.translation_of')
            ->select(
                'news.id',
                'news.title',
                'news.summary',
                'news.image',
                'news.date',
                'c.slug as section',
                'm.slug as meta_slug',
                'm.language as meta_language',
                'm.series_id',
                'm.chapter_no',
                'ser.title as series_title',
                'ser.cover as series_cover',
                'ser.language as series_language',
                'a.name as author_name'
            )
            ->orderByDesc('news.id')
            ->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $allChapterIds = $rows->pluck('id')->map(fn ($id) => (int) $id)->all();

        $translationsByChapter = Schema::hasTable('nahau_chapter_translations')
            ? NahauChapterTranslation::whereIn('news_id', $allChapterIds)->get()->groupBy('news_id')
            : collect();

        $audiosByChapter = Schema::hasTable('nahau_chapter_audios')
            ? NahauChapterAudio::whereIn('news_id', $allChapterIds)->get()->groupBy('news_id')
            : collect();

        // Also respect legacy translation_of rows if any exist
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
                if (! isset(NahauChapterTranslation::LANGUAGES[$origLang])) {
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

        // Normalize chapter order & pick canonical first chapter as book_id
        return collect($grouped)->map(function (array $book) {
            usort($book['chapters'], fn ($a, $b) => ($a['chapter_no'] <=> $b['chapter_no']) ?: ($a['id'] <=> $b['id']));
            if (! empty($book['chapters'])) {
                $book['book_id'] = $book['chapters'][0]['id'];
            }
            $book['chapters_count'] = count($book['chapters']);
            $book['published_langs'] = array_values(array_keys($book['published_langs']));
            $book['draft_langs'] = array_values(array_diff(array_keys($book['draft_langs']), $book['published_langs']));
            $book['published_audio_langs'] = array_values(array_keys($book['published_audio_langs']));
            $book['draft_audio_langs'] = array_values(array_diff(array_keys($book['draft_audio_langs']), $book['published_audio_langs']));
            $book['has_translation'] = ! empty($book['published_langs']);
            $book['has_audio'] = ! empty($book['published_audio_langs']);

            return $book;
        })->values();
    }

    /** GET /translator — Translator Dashboard with translation & language graphs. */
    public function dashboard()
    {
        $u = auth()->user();
        $catalog = $this->storyCatalog();

        $totalStories = $catalog->count();
        $translatedStories = $catalog->where('has_translation', true)->count();
        $untranslatedStories = max(0, $totalStories - $translatedStories);
        $completionPct = $totalStories > 0 ? (int) round(($translatedStories / $totalStories) * 100) : 0;

        $publishedTranslationsCount = Schema::hasTable('nahau_chapter_translations')
            ? NahauChapterTranslation::where('status', 'published')->count()
            : 0;
        $draftTranslationsCount = Schema::hasTable('nahau_chapter_translations')
            ? NahauChapterTranslation::where('status', 'draft')->count()
            : 0;
        $publishedAudiosCount = Schema::hasTable('nahau_chapter_audios')
            ? NahauChapterAudio::where('status', 'published')->count()
            : 0;
        $draftAudiosCount = Schema::hasTable('nahau_chapter_audios')
            ? NahauChapterAudio::where('status', 'draft')->count()
            : 0;

        // Section breakdown for grouped chart (Fiction, Relationships, African Heroes)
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

        // Language list for translation + bar chart data
        $languageRows = [];
        $langChartRows = [];
        foreach (NahauChapterTranslation::LANGUAGES as $code => $meta) {
            $origCount = $catalog->where('orig_lang', $code)->count();
            $pubChapCount = Schema::hasTable('nahau_chapter_translations')
                ? NahauChapterTranslation::where('language', $code)->where('status', 'published')->count()
                : 0;
            $draftChapCount = Schema::hasTable('nahau_chapter_translations')
                ? NahauChapterTranslation::where('language', $code)->where('status', 'draft')->count()
                : 0;
            $audioCount = Schema::hasTable('nahau_chapter_audios')
                ? NahauChapterAudio::where('language', $code)->where('status', 'published')->count()
                : 0;
            $translatedBooksCount = $catalog->filter(fn ($b) => in_array($code, $b['published_langs'], true))->count();
            $needsTranslationCount = $catalog->filter(fn ($b) => $b['orig_lang'] !== $code && ! in_array($code, $b['published_langs'], true))->count();

            $languageRows[] = [
                'code' => $code,
                'name' => $meta['name'],
                'native' => $meta['native'],
                'audio_supported' => (bool) $meta['audio'],
                'original_stories' => $origCount,
                'translated_stories' => $translatedBooksCount,
                'needs_translation' => $needsTranslationCount,
                'published_chapters' => $pubChapCount,
                'draft_chapters' => $draftChapCount,
                'published_audios' => $audioCount,
            ];
            $langChartRows[] = [$meta['name'], $origCount + $translatedBooksCount];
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
            'recentTranslations'
        ));
    }

    /** GET /translator/stories — My Stories -> All Stories worklist. */
    public function storiesIndex(Request $r)
    {
        $catalog = $this->storyCatalog();
        $q = trim((string) $r->query('q', ''));
        $section = (string) $r->query('section', 'all');
        $status = (string) $r->query('status', 'all');
        $langFilter = strtolower(trim((string) $r->query('lang', '')));

        $filtered = $catalog->filter(function (array $book) use ($q, $section, $status, $langFilter) {
            if ($section !== 'all' && $section !== '' && $book['section'] !== $section) {
                return false;
            }
            if ($status === 'translated' && ! $book['has_translation']) {
                return false;
            }
            if ($status === 'untranslated' && $book['has_translation']) {
                return false;
            }
            if ($langFilter !== '' && isset(NahauChapterTranslation::LANGUAGES[$langFilter])) {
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

        return view('translator.stories', [
            'stories' => $filtered,
            'totalAll' => $catalog->count(),
            'translatedAll' => $catalog->where('has_translation', true)->count(),
            'untranslatedAll' => $catalog->where('has_translation', false)->count(),
            'sections' => self::SECTIONS,
            'languages' => NahauChapterTranslation::LANGUAGES,
            'filters' => [
                'q' => $q,
                'section' => $section,
                'status' => $status,
                'lang' => $langFilter,
            ],
        ]);
    }

    /** GET /translator/stories/{news} — Per-chapter Translation & Audio Studio. */
    public function storyShow(Request $r, int $news)
    {
        $story = Stories::query(false)->where('news.id', $news)->firstOrFail();
        $series = $story->series_id ? \App\Models\NahauSeries::find($story->series_id) : null;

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
                'updated_at' => $t->updated_at?->format('M j, Y H:i'),
                'published_at' => $t->published_at?->format('M j, Y H:i'),
            ];
        }

        $audioMap = [];
        foreach ($audios as $au) {
            $audioMap[$au->news_id][$au->language] = [
                'id' => $au->id,
                'language' => $au->language,
                'url' => $au->url() . '?v=' . ($au->updated_at?->timestamp ?? time()),
                'duration' => (float) $au->duration_seconds,
                'status' => $au->status,
                'cues' => $au->cues(),
                'updated_at' => $au->updated_at?->format('M j, Y H:i'),
            ];
        }

        $origLang = strtolower((string) ($activeChapter->language ?: ($series?->language ?: 'en')));
        if (! isset(NahauChapterTranslation::LANGUAGES[$origLang])) {
            $origLang = 'en';
        }

        $requestedLang = strtolower(trim((string) $r->query('lang', '')));
        $defaultTargetLang = ($requestedLang !== '' && isset(NahauChapterTranslation::LANGUAGES[$requestedLang]) && $requestedLang !== $origLang)
            ? $requestedLang
            : ($origLang === 'sw' ? 'en' : 'sw');

        $bookTitle = $series ? $series->titleFor() : $story->title;
        $cover = ($series && $series->cover) ? media_url($series->cover) : nimage($story);
        $sectionName = self::SECTIONS[$story->section ?? 'fiction'] ?? ucfirst((string) ($story->section ?? 'Story'));

        $activeTranslations = $transMap[$activeChapter->id] ?? [];
        $activeAudios = $audioMap[$activeChapter->id] ?? [];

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
            'languages' => NahauChapterTranslation::LANGUAGES,
            'audioLanguages' => NahauChapterAudio::AUDIO_LANGUAGES,
            'transMap' => $transMap,
            'audioMap' => $audioMap,
            'activeTranslations' => $activeTranslations,
            'activeAudios' => $activeAudios,
        ]);
    }

    /** POST /translator/chapters/{news}/translation — Save draft, publish, or unpublish a chapter translation. */
    public function saveTranslation(Request $r, int $news)
    {
        $chapter = Stories::query(false)->where('news.id', $news)->firstOrFail();

        $allowedLangs = array_keys(NahauChapterTranslation::LANGUAGES);
        $data = $r->validate([
            'language' => ['required', 'string', 'in:' . implode(',', $allowedLangs)],
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:250000',
            'action' => 'required|in:draft,publish,unpublish',
        ]);

        $origLang = strtolower((string) ($chapter->language ?: 'en'));
        if ($data['language'] === $origLang) {
            return response()->json([
                'ok' => false,
                'message' => 'Target translation language must differ from the original chapter language.',
            ], 422);
        }

        // Convert plain text paragraphs cleanly to <p> HTML if raw text was entered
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

        $langName = NahauChapterTranslation::languageLabel($data['language']);
        Audit::log(
            'translation_' . $status,
            $translation,
            ($status === 'published' ? 'Published' : 'Saved draft') . " {$langName} translation for chapter: {$chapter->title}"
        );

        return response()->json([
            'ok' => true,
            'message' => $status === 'published'
                ? "{$langName} translation published! Readers can now choose {$langName} in Reading Settings."
                : ($data['action'] === 'unpublish'
                    ? "{$langName} translation unpublished (moved to Draft)."
                    : "{$langName} translation saved as Draft."),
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

    /** POST /translator/chapters/{news}/audio/generate — Generate playable MP3 + word cues for a chapter language. */
    public function generateAudio(Request $r, int $news)
    {
        $chapter = Stories::query(false)->where('news.id', $news)->firstOrFail();

        $allowedAudioLangs = array_keys(NahauChapterAudio::AUDIO_LANGUAGES);
        $data = $r->validate([
            'language' => ['required', 'string', 'in:' . implode(',', $allowedAudioLangs)],
        ]);

        $lang = $data['language'];
        $origLang = strtolower((string) ($chapter->language ?: 'en'));

        // Pick source chapter text matching the chosen audio language
        if ($lang === $origLang) {
            $sourceHtml = (string) $chapter->description;
        } else {
            $tr = NahauChapterTranslation::where('news_id', $chapter->id)->where('language', $lang)->first();
            if (! $tr || trim(strip_tags((string) $tr->description)) === '') {
                $langName = NahauChapterTranslation::languageLabel($lang);

                return response()->json([
                    'ok' => false,
                    'message' => "Please write and save the {$langName} translation for this chapter first before generating {$langName} audio.",
                ], 422);
            }
            $sourceHtml = (string) $tr->description;
        }

        try {
            $audio = ChapterAudioGenerator::generate($chapter->id, $lang, $sourceHtml, auth()->id());
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $langName = NahauChapterAudio::AUDIO_LANGUAGES[$lang] ?? strtoupper($lang);
        Audit::log('chapter_audio_generated', $audio, "Generated {$langName} audio for chapter: {$chapter->title}");

        return response()->json([
            'ok' => true,
            'message' => "{$langName} audio generated! Play and test it below before publishing.",
            'audio' => [
                'id' => $audio->id,
                'language' => $audio->language,
                'url' => $audio->url() . '?v=' . ($audio->updated_at?->timestamp ?? time()),
                'duration' => (float) $audio->duration_seconds,
                'status' => $audio->status,
                'cues' => $audio->cues(),
                'updated_at' => $audio->updated_at?->format('M j, Y H:i'),
            ],
        ]);
    }

    /** POST /translator/chapters/{news}/audio/publish — Publish or unpublish generated chapter audio. */
    public function publishAudio(Request $r, int $news)
    {
        $chapter = Stories::query(false)->where('news.id', $news)->firstOrFail();

        $allowedAudioLangs = array_keys(NahauChapterAudio::AUDIO_LANGUAGES);
        $data = $r->validate([
            'language' => ['required', 'string', 'in:' . implode(',', $allowedAudioLangs)],
            'publish' => 'required|boolean',
        ]);

        $audio = NahauChapterAudio::where('news_id', $chapter->id)
            ->where('language', $data['language'])
            ->first();

        if (! $audio) {
            return response()->json([
                'ok' => false,
                'message' => 'Generate audio for this language first before publishing.',
            ], 422);
        }

        $isPublish = (bool) $data['publish'];
        $audio->status = $isPublish ? 'published' : 'draft';
        $audio->published_at = $isPublish ? now() : null;
        $audio->save();

        $langName = NahauChapterAudio::AUDIO_LANGUAGES[$audio->language] ?? strtoupper($audio->language);
        Audit::log(
            $isPublish ? 'chapter_audio_published' : 'chapter_audio_unpublished',
            $audio,
            ($isPublish ? 'Published' : 'Unpublished') . " {$langName} audio for chapter: {$chapter->title}"
        );

        return response()->json([
            'ok' => true,
            'message' => $isPublish
                ? "{$langName} audio published! Readers will now see the audio player under chapter stats."
                : "{$langName} audio unpublished (saved as Draft).",
            'audio' => [
                'id' => $audio->id,
                'language' => $audio->language,
                'url' => $audio->url() . '?v=' . ($audio->updated_at?->timestamp ?? time()),
                'duration' => (float) $audio->duration_seconds,
                'status' => $audio->status,
                'cues' => $audio->cues(),
                'updated_at' => $audio->updated_at?->format('M j, Y H:i'),
            ],
        ]);
    }
}

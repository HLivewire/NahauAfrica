<?php

namespace App\Http\Controllers\Nahau;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\NahauAuthor;
use App\Models\NahauHero;
use App\Models\NahauSeries;
use App\Nahau\Stories;

class StoryController extends Controller
{
    protected function sectionKey(string $slug): string
    {
        foreach (config('nahau.sections') as $k => $s) {
            if (in_array($slug, $s['slug'], true)) {
                return $k;
            }
        }
        abort(404);
    }

    public function show(string $section, string $slug)
    {
        $key = $this->sectionKey($section);
        $story = Stories::find($key, $slug);
        if (! $story) {
            // Allow viewing if featured in an active Home Carousel slide or previewed by authenticated staff
            $draft = Stories::query(false)->where('newscategories.slug', $key)->where('m.slug', $slug)->first();
            if ($draft && (auth('web')->check() || \App\Models\NahauSlide::live()->where('news_id', $draft->id)->exists())) {
                $story = $draft;
            }
        }
        if (! $story && \Illuminate\Support\Str::slug(rawurldecode($slug)) === \Illuminate\Support\Str::slug(nsection($key, 'name', 'en'))) {
            return app(SectionController::class)->show(request(), $key);   // old links like /fiction/fiction
        }
        abort_unless($story, 404);

        // Correct language segment / section slug -> canonical redirect
        $canonical = Stories::url($story);
        if (rtrim(url()->current(), '/') !== rtrim($canonical, '/')) {
            return redirect($canonical, 301);
        }

        return $this->render($story, $key);
    }

    protected function render($story, string $key, $series = null)
    {
        $cfg = config("nahau.sections.$key");

        // Linked translation (either direction)
        $translation = null;
        if ($story->translation_of) {
            $translation = Stories::query()->where('news.id', $story->translation_of)->first();
        }
        if (! $translation) {
            $translation = Stories::query()->where('m.translation_of', $story->id)->first();
        }
        if ($translation) {
            request()->attributes->set('nahau.translation_url', Stories::url($translation, $translation->language === 'sw' ? 'sw' : 'en'));
        }

        // Related ("You may also like"): deduplicated per book/series & normalized title, excluding current story/series
        $currentTitleKey = mb_strtolower(trim(Stories::title($story)));
        $seenKeys = [$currentTitleKey => true];
        $seenSeries = $story->series_id ? [(int) $story->series_id => true] : [];
        $dedupePush = function ($items, $limit) use (&$seenKeys, &$seenSeries) {
            $out = collect();
            foreach ($items as $it) {
                $tKey = mb_strtolower(trim(Stories::title($it)));
                $sId = $it->series_id ? (int) $it->series_id : null;
                if (($sId && isset($seenSeries[$sId])) || ($tKey !== '' && isset($seenKeys[$tKey]))) {
                    continue;
                }
                if ($sId) {
                    $seenSeries[$sId] = true;
                }
                if ($tKey !== '') {
                    $seenKeys[$tKey] = true;
                }
                $out->push($it);
                if ($out->count() >= $limit) {
                    break;
                }
            }

            return $out;
        };

        $ids = array_filter([$story->related_1, $story->related_2, $story->related_3]);
        $picked = $ids
            ? Stories::inCatalog()->whereIn('news.id', $ids)->where('news.id', '!=', $story->id)->get()
            : collect();
        $related = $dedupePush($picked, 3);

        if ($related->count() < 3) {
            $moreCandidates = Stories::inCatalog($key)
                ->where('news.id', '!=', $story->id)
                ->when($story->series_id, fn ($q) => $q->where(fn ($w) => $w->whereNull('m.series_id')->orWhere('m.series_id', '!=', $story->series_id)))
                ->whereNotIn('news.id', $related->pluck('id'))
                ->limit(15)
                ->get();
            $related = $related->concat($dedupePush($moreCandidates, 3 - $related->count()));
        }

        $author = $story->author_id ? NahauAuthor::find($story->author_id) : null;
        $hero = $key === 'african-heroes' ? NahauHero::where('news_id', $story->id)->first() : null;

        $series = $story->series_id ? NahauSeries::find($story->series_id) : null;
        $nav = null;
        if ($series) {
            $chapters = Stories::query()->where('m.series_id', $series->id)->reorder('m.chapter_no')->get();
            $i = $chapters->search(fn ($c) => $c->id === $story->id);
            $nav = [
                'series' => $series,
                'chapters' => $chapters,
                'total' => $chapters->count(),
                'prev' => $i > 0 ? $chapters[$i - 1] : null,
                'next' => $chapters[$i + 1] ?? null,
            ];
        }
        Stories::hydrateCardStats($related);

        $corrections = collect(preg_split('/\R/', (string) $story->corrections))->filter()->map(fn ($l) => array_map('trim', explode('|', $l, 2)));
        $view = $hero ? 'nahau.hero' : 'nahau.story';

        return view($view, compact('story', 'key', 'cfg', 'translation', 'related', 'author', 'hero', 'nav', 'corrections'));
    }

    /** Full-screen reading page for a book (fiction, relationships, heroes). */
    public function read(string $slug)
    {
        $isStaffUser = auth('web')->check();
        $isAdminPreview = $isStaffUser && request()->boolean('admin_preview');
        $story = Stories::find('fiction', $slug) ?: Stories::query()->where('m.slug', $slug)->first();
        if (! $story && $isStaffUser) {
            $story = Stories::query(false)->where('m.slug', $slug)->first();
            if ($story) {
                $isAdminPreview = true;
            }
        }
        abort_unless($story, 404);

        if (! $isAdminPreview) {
            \App\Nahau\Reads::recordUniqueView((int) $story->id, $story->language ?? null);
        }
        $storyViewersCount = \App\Nahau\Reads::storyViewersCount(
            (int) $story->id,
            $story->series_id ? (int) $story->series_id : null
        );
        $story->viewers = $storyViewersCount;

        $author = $story->author_id ? NahauAuthor::find($story->author_id) : null;
        $series = $story->series_id ? NahauSeries::find($story->series_id) : null;
        $chapters = $series ? Stories::query(! $isAdminPreview)->where('m.series_id', $series->id)->reorder('m.chapter_no')->get() : collect([$story]);

        $next = null;
        $prev = null;
        if ($series && $chapters->count() > 1) {
            $curIdx = $chapters->search(fn ($c) => (int) $c->id === (int) $story->id);
            if ($curIdx !== false) {
                $prev = $curIdx > 0 ? $chapters->get($curIdx - 1) : null;
                $next = $chapters->get($curIdx + 1);
            }
        }

        $commentsPayload = CommentController::payloadForChapter(
            (int) $story->id,
            CommentController::actorKey(request()),
            'newest',
            0,
            CommentController::PAGE_SIZE
        );
        $commentsCount = (int) $commentsPayload['total_comments'];

        $isHero = ($story->section ?? '') === 'african-heroes' || \App\Models\NahauHero::where('news_id', $story->id)->exists();

        // Recommendations shelf ("You may also like"): strictly 4 unique related books (no duplicates!)
        $recommendedQuery = Stories::inCatalog()->where('news.id', '!=', $story->id);
        if ($story->series_id) {
            $recommendedQuery->where(function ($w) use ($story) {
                $w->whereNull('m.series_id')
                  ->orWhere('m.series_id', '!=', $story->series_id);
            });
        }
        if ($isHero) {
            $recommendedQuery->where('newscategories.slug', 'african-heroes');
        } else {
            $recommendedQuery->whereIn('newscategories.slug', ['fiction', 'relationships']);
        }
        $seenRecTitles = [mb_strtolower(trim(Stories::title($story))) => true];
        $seenRecSeries = $story->series_id ? [(int) $story->series_id => true] : [];
        $recommended = collect();
        foreach ($recommendedQuery->limit(20)->get() as $cand) {
            $tKey = mb_strtolower(trim(Stories::title($cand)));
            $sId = $cand->series_id ? (int) $cand->series_id : null;
            if (($sId && isset($seenRecSeries[$sId])) || ($tKey !== '' && isset($seenRecTitles[$tKey]))) {
                continue;
            }
            if ($sId) {
                $seenRecSeries[$sId] = true;
            }
            if ($tKey !== '') {
                $seenRecTitles[$tKey] = true;
            }
            $recommended->push($cand);
            if ($recommended->count() >= 4) {
                break;
            }
        }

        Stories::hydrateCardStats($recommended);

        $me = auth('maanuser')->user();
        $isFollowing = $me && $author ? \App\Models\NahauFollow::where('author_id', $author->id)->where('maanuser_id', $me->id)->exists() : false;
        $isVoted = $me ? \App\Models\NahauFavorite::where('news_id', $story->id)->where('maanuser_id', $me->id)->exists() : false;
        $votesCount = \App\Models\NahauFavorite::where('news_id', $story->id)->count();
        $inLibrary = $me ? \App\Models\NahauReadingList::where('news_id', $story->id)->where('maanuser_id', $me->id)->exists() : false;

        $chapterIds = $chapters->isNotEmpty() ? $chapters->pluck('id')->all() : [$story->id];
        $stats = \App\Nahau\Engage::bookStats($chapterIds);
        $starsCount = $stats['count'] ?: $votesCount;
        $resumeProgress = \App\Nahau\Engage::resumeProgress($story->id, $me?->id);
        if ($me && $resumeProgress === 0) {
            \App\Nahau\Engage::beat($story->id, 5);
        }

        // Published chapter translations (appear in Reading Settings language picker) & published chapter audios
        $langMap = \App\Models\NahauLanguage::allMap();
        $origLang = strtolower((string) ($story->language ?: ($series?->language ?: 'en')));
        if (! isset($langMap[$origLang])) {
            $origLang = 'en';
        }
        $formatBodyHtml = static function (string $raw): string {
            if (preg_match('/<(p|figure|div|h[1-6]|blockquote|img)\b/i', $raw)) {
                return nclean($raw);
            }
            $out = [];
            foreach (preg_split('/\R{2,}|\R/', trim($raw)) ?: [] as $para) {
                $para = trim($para);
                if ($para !== '') {
                    $out[] = '<p>' . e($para) . '</p>';
                }
            }

            return implode("\n", $out);
        };

        $availableLanguages = [
            $origLang => [
                'code' => $origLang,
                'name' => \App\Models\NahauChapterTranslation::languageLabel($origLang),
                'title' => (string) $story->title,
                'html' => $formatBodyHtml((string) $story->description),
                'is_original' => true,
                'admin_hidden' => false,
                'admin_hidden_reason' => null,
            ],
        ];
        if (\App\Nahau\SchemaCache::hasTable('nahau_chapter_translations')) {
            $trQuery = \App\Models\NahauChapterTranslation::where('news_id', $story->id);
            if (! $isAdminPreview) {
                $trQuery->where('status', 'published')->where('admin_hidden', false);
            }
            $pubTranslations = $trQuery->orderBy('id')->get();
            foreach ($pubTranslations as $pt) {
                $code = strtolower((string) $pt->language);
                $mergedTranslatedHtml = \App\Nahau\ChapterImagePreserver::mergeOriginalImages(
                    (string) $story->description,
                    $formatBodyHtml((string) $pt->description)
                );
                $availableLanguages[$code] = [
                    'code' => $code,
                    'name' => \App\Models\NahauChapterTranslation::languageLabel($code),
                    'title' => (string) $pt->title,
                    'html' => nclean($mergedTranslatedHtml),
                    'is_original' => false,
                    'admin_hidden' => (bool) $pt->admin_hidden,
                    'admin_hidden_reason' => $pt->admin_hidden_reason,
                ];
            }
        }

        $requestedLang = strtolower(trim((string) request()->query('lang', '')));
        $activeLang = ($requestedLang !== '' && isset($availableLanguages[$requestedLang])) ? $requestedLang : $origLang;

        $publishedAudiosByLang = [];
        if (\App\Nahau\SchemaCache::hasTable('nahau_chapter_audios')) {
            $auQuery = \App\Models\NahauChapterAudio::where('news_id', $story->id);
            if (! $isAdminPreview) {
                $auQuery->where('status', 'published')->where('admin_hidden', false);
            }
            $pubAudios = $auQuery->get();
            foreach ($pubAudios as $au) {
                $code = strtolower((string) $au->language);
                $publishedAudiosByLang[$code] = [
                    'language' => $code,
                    'label' => \App\Models\NahauChapterAudio::AUDIO_LANGUAGES[$code] ?? \App\Models\NahauChapterTranslation::languageLabel($code),
                    'url' => $au->url() . '?v=' . ($au->updated_at?->timestamp ?? time()),
                    'duration' => (float) $au->duration_seconds,
                    'cues' => $au->cues(),
                    'admin_hidden' => (bool) $au->admin_hidden,
                    'admin_hidden_reason' => $au->admin_hidden_reason,
                ];
            }
        }

        $previewHiddenNotices = [];
        if ($isAdminPreview) {
            if (! empty($availableLanguages[$activeLang]['admin_hidden'])) {
                $previewHiddenNotices[] = $availableLanguages[$activeLang]['name'] . ' translation is currently hidden from public readers'
                    . (! empty($availableLanguages[$activeLang]['admin_hidden_reason']) ? ' (' . $availableLanguages[$activeLang]['admin_hidden_reason'] . ')' : '') . '.';
            }
            if (! empty($publishedAudiosByLang[$activeLang]['admin_hidden'])) {
                $previewHiddenNotices[] = $publishedAudiosByLang[$activeLang]['label'] . ' chapter audio is currently hidden from public readers'
                    . (! empty($publishedAudiosByLang[$activeLang]['admin_hidden_reason']) ? ' (' . $publishedAudiosByLang[$activeLang]['admin_hidden_reason'] . ')' : '') . '.';
            }
        }

        return view('nahau.reader', compact(
            'story',
            'author',
            'series',
            'chapters',
            'next',
            'prev',
            'commentsPayload',
            'commentsCount',
            'recommended',
            'isFollowing',
            'isVoted',
            'votesCount',
            'starsCount',
            'inLibrary',
            'isHero',
            'resumeProgress',
            'availableLanguages',
            'activeLang',
            'publishedAudiosByLang',
            'isAdminPreview',
            'previewHiddenNotices'
        ));
    }

    public function author(string $slug)
    {
        $author = NahauAuthor::where('slug', $slug)->firstOrFail();

        // Always pull fresh First/Last name, email, photo, and cover from the owning account if present
        $ownerReader = $author->email
            ? \App\Models\Maanuser::whereRaw('LOWER(email) = ?', [strtolower((string) $author->email)])->first()
            : null;
        $ownerStaff = $author->user_id
            ? \App\Models\User::find($author->user_id)
            : ($author->email ? \App\Models\User::whereRaw('LOWER(email) = ?', [strtolower((string) $author->email)])->first() : null);

        $liveName = '';
        if ($ownerReader) {
            $liveName = trim(($ownerReader->first_name ?? '') . ' ' . ($ownerReader->last_name ?? ''));
        }
        if ($liveName === '' && $ownerStaff) {
            $liveName = trim(($ownerStaff->first_name ?? '') . ' ' . ($ownerStaff->last_name ?? ''));
        }
        $displayName = $liveName !== '' ? $liveName : (string) $author->name;
        if ($liveName !== '' && $liveName !== $author->name) {
            $author->name = $liveName;
        }

        $displayEmail = (string) ($ownerReader?->email ?: ($ownerStaff?->email ?: $author->email));
        $displayPhoto = $ownerReader?->photo ?: $author->photo;
        $displayBanner = $ownerReader?->cover ?: $author->cover;
        $isOfficialAuthor = (bool) ($author->is_official_author ?? false);

        // Only published & verified (visible) stories across Fiction, Relationships, and African Heroes
        $stories = Stories::inCatalog()->where('m.author_id', $author->id)->get();
        Stories::hydrateCardStats($stories);

        return view('nahau.author', compact(
            'author',
            'stories',
            'isOfficialAuthor',
            'displayName',
            'displayEmail',
            'displayPhoto',
            'displayBanner'
        ));
    }

    public function series(string $slug)
    {
        $series = NahauSeries::where('slug', $slug)->firstOrFail();
        $chapters = Stories::query()->where('m.series_id', $series->id)->reorder('m.chapter_no')->get();

        return view('nahau.series', compact('series', 'chapters'));
    }

    public function chapter(string $slug, int $n)
    {
        $series = NahauSeries::where('slug', $slug)->firstOrFail();
        $story = Stories::query()->where('m.series_id', $series->id)->where('m.chapter_no', $n)->first();
        abort_unless($story, 404);

        return $this->render($story, $story->section);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NahauChapterAudio;
use App\Models\NahauChapterTranslation;
use App\Models\NahauLanguage;
use App\Models\NahauStoryMeta;
use App\Models\NahauTranslatorAlert;
use App\Models\News;
use App\Models\User;
use App\Nahau\Audit;
use App\Nahau\Panel;
use App\Nahau\Stories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Administrator moderation screen for all Translator-created chapter translations & chapter audios:
 * - Paginated tables of translated chapters and chapter audios with search & filters
 * - Direct Preview redirect into the exact story & language in the reading environment
 * - Independent Visible / Hidden toggles for translations and audios
 * - Automatic Translator alerts when Admin hides a translation or chapter audio
 */
class TranslationModerationController extends Controller
{
    public function index(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $lang = strtolower(trim((string) $r->query('lang', '')));
        $vis = strtolower(trim((string) $r->query('visibility', 'all')));
        $tab = strtolower(trim((string) $r->query('tab', 'all')));
        if (! in_array($tab, ['all', 'translations', 'audios'], true)) {
            $tab = 'all';
        }

        $languages = NahauLanguage::allMap();

        // Exact live KPI totals across all records
        $hasTr = Schema::hasTable('nahau_chapter_translations');
        $hasAu = Schema::hasTable('nahau_chapter_audios');

        $stats = [
            'translations_total' => $hasTr ? NahauChapterTranslation::count() : 0,
            'translations_visible' => $hasTr ? NahauChapterTranslation::where('status', 'published')->where('admin_hidden', false)->count() : 0,
            'translations_hidden' => $hasTr ? NahauChapterTranslation::where('admin_hidden', true)->count() : 0,
            'translations_draft' => $hasTr ? NahauChapterTranslation::where('status', '!=', 'published')->where('admin_hidden', false)->count() : 0,
            'audios_total' => $hasAu ? NahauChapterAudio::count() : 0,
            'audios_visible' => $hasAu ? NahauChapterAudio::where('status', 'published')->where('admin_hidden', false)->count() : 0,
            'audios_hidden' => $hasAu ? NahauChapterAudio::where('admin_hidden', true)->count() : 0,
            'audios_draft' => $hasAu ? NahauChapterAudio::where('status', '!=', 'published')->where('admin_hidden', false)->count() : 0,
            'languages_count' => count($languages),
        ];

        // Paginated Translated Stories / Chapters
        $translations = NahauChapterTranslation::query()
            ->from('nahau_chapter_translations as tr')
            ->join('news as n', 'n.id', '=', 'tr.news_id')
            ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'n.id')
            ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
            ->leftJoin('newssubcategories as sc', 'sc.id', '=', 'n.subcategory_id')
            ->leftJoin('newscategories as c', 'c.id', '=', 'sc.category_id')
            ->leftJoin('users as u', 'u.id', '=', 'tr.translator_id')
            ->when($lang !== '' && isset($languages[$lang]), fn ($qr) => $qr->where('tr.language', $lang))
            ->when($vis === 'visible', fn ($qr) => $qr->where('tr.status', 'published')->where('tr.admin_hidden', false))
            ->when($vis === 'hidden', fn ($qr) => $qr->where('tr.admin_hidden', true))
            ->when($vis === 'draft', fn ($qr) => $qr->where('tr.status', '!=', 'published'))
            ->when($q !== '', function ($qr) use ($q) {
                $like = '%' . $q . '%';
                $qr->where(function ($w) use ($like) {
                    $w->where('tr.title', 'like', $like)
                        ->orWhere('n.title', 'like', $like)
                        ->orWhere('ser.title', 'like', $like)
                        ->orWhere('u.first_name', 'like', $like)
                        ->orWhere('u.last_name', 'like', $like)
                        ->orWhere('u.email', 'like', $like);
                });
            })
            ->select([
                'tr.*',
                'n.title as chapter_title',
                'n.image as chapter_image',
                'm.slug as story_slug',
                'm.chapter_no',
                'm.language as orig_language',
                'ser.title as series_title',
                'ser.cover as series_cover',
                'c.slug as section_slug',
                DB::raw("TRIM(CONCAT(COALESCE(u.first_name,''), ' ', COALESCE(u.last_name,''))) as translator_name"),
                'u.email as translator_email',
            ])
            ->orderByDesc('tr.updated_at')
            ->orderByDesc('tr.id')
            ->paginate(10, ['*'], 'tp')
            ->withQueryString();

        // Paginated Chapter Audios
        $audios = NahauChapterAudio::query()
            ->from('nahau_chapter_audios as au')
            ->join('news as n', 'n.id', '=', 'au.news_id')
            ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'n.id')
            ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
            ->leftJoin('newssubcategories as sc', 'sc.id', '=', 'n.subcategory_id')
            ->leftJoin('newscategories as c', 'c.id', '=', 'sc.category_id')
            ->leftJoin('users as u', 'u.id', '=', 'au.generated_by')
            ->when($lang !== '' && isset($languages[$lang]), fn ($qr) => $qr->where('au.language', $lang))
            ->when($vis === 'visible', fn ($qr) => $qr->where('au.status', 'published')->where('au.admin_hidden', false))
            ->when($vis === 'hidden', fn ($qr) => $qr->where('au.admin_hidden', true))
            ->when($vis === 'draft', fn ($qr) => $qr->where('au.status', '!=', 'published'))
            ->when($q !== '', function ($qr) use ($q) {
                $like = '%' . $q . '%';
                $qr->where(function ($w) use ($like) {
                    $w->where('n.title', 'like', $like)
                        ->orWhere('ser.title', 'like', $like)
                        ->orWhere('u.first_name', 'like', $like)
                        ->orWhere('u.last_name', 'like', $like)
                        ->orWhere('u.email', 'like', $like);
                });
            })
            ->select([
                'au.*',
                'n.title as chapter_title',
                'n.image as chapter_image',
                'm.slug as story_slug',
                'm.chapter_no',
                'm.language as orig_language',
                'ser.title as series_title',
                'ser.cover as series_cover',
                'c.slug as section_slug',
                DB::raw("TRIM(CONCAT(COALESCE(u.first_name,''), ' ', COALESCE(u.last_name,''))) as creator_name"),
                'u.email as creator_email',
            ])
            ->orderByDesc('au.updated_at')
            ->orderByDesc('au.id')
            ->paginate(10, ['*'], 'ap')
            ->withQueryString();

        return view('nahau-admin.translations', [
            'translations' => $translations,
            'audios' => $audios,
            'stats' => $stats,
            'languages' => $languages,
            'filters' => [
                'q' => $q,
                'lang' => $lang,
                'visibility' => $vis,
                'tab' => $tab,
            ],
        ]);
    }

    /**
     * GET /admin/translations/preview/{news}?lang={code}
     * Redirects Administrator directly to the chapter's reading page in that language (preview works even if hidden).
     */
    public function preview(Request $r, int $news)
    {
        $chapter = News::findOrFail($news);
        $meta = Stories::ensureMeta($chapter);
        $lang = strtolower(trim((string) $r->query('lang', '')));

        $url = nroute('read', ['slug' => $meta->slug]);
        $params = ['admin_preview' => 1];
        if ($lang !== '') {
            $params['lang'] = $lang;
        }

        return redirect()->to($url . '?' . http_build_query($params));
    }

    /**
     * PATCH /admin/translations/{translation}/visibility
     * Toggle whether a translated chapter is visible or hidden by Admin; notifies Translator when hidden.
     */
    public function toggleTranslation(Request $r, NahauChapterTranslation $translation)
    {
        $data = $r->validate([
            'visible' => 'required|boolean',
            'reason' => 'nullable|string|max:500',
        ]);

        $makeVisible = (bool) $data['visible'];
        $reason = trim((string) ($data['reason'] ?? ''));

        $translation->admin_hidden = ! $makeVisible;
        $translation->admin_hidden_reason = $makeVisible ? null : ($reason !== '' ? $reason : null);
        $translation->admin_hidden_at = $makeVisible ? null : now();
        $translation->admin_hidden_by = $makeVisible ? null : auth()->id();
        $translation->save();

        $chapter = News::find($translation->news_id);
        $meta = NahauStoryMeta::where('news_id', $translation->news_id)->first();
        $seriesTitle = $meta && $meta->series_id
            ? \App\Models\NahauSeries::where('id', $meta->series_id)->value('title')
            : null;
        $storyTitle = $seriesTitle ?: ($chapter?->title ?: $translation->title);
        $langName = NahauLanguage::label((string) $translation->language);

        if (! $makeVisible) {
            $targetUserId = $this->resolveTranslatorRecipientId($translation->translator_id);

            // Deduplicate any existing unread alert for this same translation so translator sees the latest reason
            NahauTranslatorAlert::where('kind', NahauTranslatorAlert::KIND_TRANSLATION_HIDDEN)
                ->where('target_id', $translation->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            NahauTranslatorAlert::create([
                'user_id' => $targetUserId,
                'kind' => NahauTranslatorAlert::KIND_TRANSLATION_HIDDEN,
                'news_id' => $translation->news_id,
                'target_id' => $translation->id,
                'language' => $translation->language,
                'title' => $storyTitle,
                'message' => "Your {$langName} translation for \"{$storyTitle}\" (" . Str::limit((string) ($chapter?->title ?: $translation->title), 70) . ') was hidden by Administrator. Please review and update it.',
                'reason' => $reason !== '' ? $reason : null,
                'created_by' => auth()->id(),
            ]);

            Audit::log('translation_hidden', $translation, "Admin hid {$langName} translation for \"{$storyTitle}\"" . ($reason ? ": {$reason}" : ''));
        } else {
            NahauTranslatorAlert::where('kind', NahauTranslatorAlert::KIND_TRANSLATION_HIDDEN)
                ->where('target_id', $translation->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            Audit::log('translation_visible', $translation, "Admin made {$langName} translation visible for \"{$storyTitle}\"");
        }

        return response()->json([
            'ok' => true,
            'visible' => $makeVisible,
            'admin_hidden' => (bool) $translation->admin_hidden,
            'status_label' => $translation->admin_hidden
                ? 'Hidden by Admin'
                : ($translation->status === 'published' ? 'Visible' : 'Draft'),
            'status_tone' => $translation->admin_hidden
                ? 'er'
                : ($translation->status === 'published' ? 'ok' : 'wr'),
            'reason' => $translation->admin_hidden_reason,
            'message' => $makeVisible
                ? "{$langName} translation is now visible on the site."
                : "{$langName} translation hidden and translator has been notified.",
        ]);
    }

    /**
     * PATCH /admin/translations/audios/{audio}/visibility
     * Toggle whether a chapter audio is visible or hidden by Admin; notifies Translator when hidden.
     */
    public function toggleAudio(Request $r, NahauChapterAudio $audio)
    {
        $data = $r->validate([
            'visible' => 'required|boolean',
            'reason' => 'nullable|string|max:500',
        ]);

        $makeVisible = (bool) $data['visible'];
        $reason = trim((string) ($data['reason'] ?? ''));

        $audio->admin_hidden = ! $makeVisible;
        $audio->admin_hidden_reason = $makeVisible ? null : ($reason !== '' ? $reason : null);
        $audio->admin_hidden_at = $makeVisible ? null : now();
        $audio->admin_hidden_by = $makeVisible ? null : auth()->id();
        $audio->save();

        $chapter = News::find($audio->news_id);
        $meta = NahauStoryMeta::where('news_id', $audio->news_id)->first();
        $seriesTitle = $meta && $meta->series_id
            ? \App\Models\NahauSeries::where('id', $meta->series_id)->value('title')
            : null;
        $storyTitle = $seriesTitle ?: ($chapter?->title ?: 'Chapter #' . $audio->news_id);
        $langName = NahauLanguage::label((string) $audio->language);

        if (! $makeVisible) {
            $targetUserId = $this->resolveTranslatorRecipientId($audio->generated_by);

            NahauTranslatorAlert::where('kind', NahauTranslatorAlert::KIND_AUDIO_HIDDEN)
                ->where('target_id', $audio->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            NahauTranslatorAlert::create([
                'user_id' => $targetUserId,
                'kind' => NahauTranslatorAlert::KIND_AUDIO_HIDDEN,
                'news_id' => $audio->news_id,
                'target_id' => $audio->id,
                'language' => $audio->language,
                'title' => $storyTitle,
                'message' => "Your {$langName} chapter audio for \"{$storyTitle}\" (" . Str::limit((string) ($chapter?->title ?: ''), 70) . ') was hidden by Administrator. Please review, regenerate, or re-upload the audio.',
                'reason' => $reason !== '' ? $reason : null,
                'created_by' => auth()->id(),
            ]);

            Audit::log('audio_hidden', $audio, "Admin hid {$langName} audio for \"{$storyTitle}\"" . ($reason ? ": {$reason}" : ''));
        } else {
            NahauTranslatorAlert::where('kind', NahauTranslatorAlert::KIND_AUDIO_HIDDEN)
                ->where('target_id', $audio->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            Audit::log('audio_visible', $audio, "Admin made {$langName} audio visible for \"{$storyTitle}\"");
        }

        return response()->json([
            'ok' => true,
            'visible' => $makeVisible,
            'admin_hidden' => (bool) $audio->admin_hidden,
            'status_label' => $audio->admin_hidden
                ? 'Hidden by Admin'
                : ($audio->status === 'published' ? 'Visible' : 'Draft'),
            'status_tone' => $audio->admin_hidden
                ? 'er'
                : ($audio->status === 'published' ? 'ok' : 'wr'),
            'reason' => $audio->admin_hidden_reason,
            'message' => $makeVisible
                ? "{$langName} audio is now visible on the site."
                : "{$langName} audio hidden and translator has been notified.",
        ]);
    }

    /** Target the specific Translator who created the item, or broadcast (null) to all translators if created by non-translator staff. */
    private function resolveTranslatorRecipientId(?int $creatorId): ?int
    {
        if (! $creatorId) {
            return null;
        }
        $creator = User::find($creatorId);
        if ($creator && Panel::isTranslator($creator)) {
            return (int) $creator->id;
        }

        return null;
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NahauAuthor;
use App\Models\NahauEditorialAlert;
use App\Models\NahauHero;
use App\Models\NahauSeries;
use App\Models\NahauStoryMeta;
use App\Models\News;
use App\Models\Newscategory;
use App\Models\Newssubcategory;
use App\Nahau\Audit;
use App\Nahau\Panel;
use App\Nahau\Stories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * All stories (Fiction, Relationships, African Heroes — never Jobs).
 * Displays ONE row per story/book (never duplicate chapter rows).
 */
class StoriesAdminController extends Controller
{
    /** Story sections only (Jobs & Careers belong exclusively in Opportunities). */
    private const STORY_SECTIONS = ['fiction', 'relationships', 'african-heroes'];

    private function sections(): array
    {
        return collect(config('nahau.sections'))
            ->only(self::STORY_SECTIONS)
            ->mapWithKeys(fn ($s, $k) => [$k => $s['name']['en']])
            ->all();
    }

    private function base()
    {
        $q = News::query()
            ->join('newssubcategories', 'news.subcategory_id', '=', 'newssubcategories.id')
            ->join('newscategories', 'newssubcategories.category_id', '=', 'newscategories.id')
            ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->leftJoin('nahau_authors as a', 'a.id', '=', 'm.author_id')
            ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
            ->whereIn('newscategories.slug', self::STORY_SECTIONS)
            ->where(function ($w) {
                // One row per book/story: standalone stories OR the canonical first chapter of a series
                $w->whereNull('m.series_id')
                    ->orWhereRaw('news.id = (SELECT m2.news_id FROM nahau_story_meta m2 WHERE m2.series_id = m.series_id ORDER BY COALESCE(m2.chapter_no, 9999), m2.news_id ASC LIMIT 1)');
            })
            ->select([
                'news.id',
                'news.title',
                'news.status',
                'news.date',
                'news.viewers',
                'news.image',
                'news.user_id',
                'newscategories.name as section',
                'newscategories.slug as section_slug',
                'm.language',
                'm.featured',
                'm.slug',
                'm.series_id',
                DB::raw('COALESCE(m.visible, 1) as visible'),
                'm.editorial_status',
                'm.editorial_note',
                'm.admin_hidden_reason',
                'a.name as author_name',
                'a.email as author_email',
                'ser.title as series_title',
                'ser.cover as series_cover',
                'ser.published_at as series_published_at',
                DB::raw('COALESCE((SELECT SUM(n2.viewers) FROM news n2 JOIN nahau_story_meta m2 ON m2.news_id = n2.id WHERE m2.series_id = m.series_id), news.viewers) as total_viewers'),
                DB::raw('CASE WHEN m.series_id IS NOT NULL THEN COALESCE((SELECT MAX(n2.status) FROM news n2 JOIN nahau_story_meta m2 ON m2.news_id = n2.id WHERE m2.series_id = m.series_id), news.status) ELSE news.status END as effective_status'),
            ]);

        if (in_array(Panel::letter(), ['W', 'C'], true)) {   // a Writer / Contributor only sees their own work
            $q->where('news.user_id', auth()->id());
        }

        return $q;
    }

    public function index(Request $r)
    {
        if (Panel::isEditorInChief() && $r->is('admin/stories')) {
            return redirect()->route('editor.stories', $r->query());
        }
        $q = $this->base();
        if ($s = trim((string) $r->query('q'))) {
            $q->where(function ($w) use ($s) {
                $w->where('news.title', 'like', "%{$s}%")
                    ->orWhere('ser.title', 'like', "%{$s}%")
                    ->orWhere('a.name', 'like', "%{$s}%");
            });
        }
        if ($r->query('status') === '1') {
            $q->where(function ($w) {
                $w->where(function ($s1) {
                    $s1->whereNull('m.series_id')->where('news.status', 1);
                })->orWhere(function ($s2) {
                    $s2->whereNotNull('m.series_id')
                        ->whereRaw('EXISTS (SELECT 1 FROM news n2 JOIN nahau_story_meta m2 ON m2.news_id = n2.id WHERE m2.series_id = m.series_id AND n2.status = 1)');
                });
            });
        } elseif ($r->query('status') === '0') {
            $q->where(function ($w) {
                $w->where(function ($s1) {
                    $s1->whereNull('m.series_id')->where('news.status', 0);
                })->orWhere(function ($s2) {
                    $s2->whereNotNull('m.series_id')
                        ->whereRaw('NOT EXISTS (SELECT 1 FROM news n2 JOIN nahau_story_meta m2 ON m2.news_id = n2.id WHERE m2.series_id = m.series_id AND n2.status = 1)');
                });
            });
        }
        if (in_array($r->query('lang'), ['sw', 'en'], true)) {
            $q->where('m.language', $r->query('lang'));
        }
        if ($sec = $r->query('section')) {
            if (in_array($sec, self::STORY_SECTIONS, true)) {
                $q->where('newscategories.slug', $sec);
            }
        }
        $rows = $q->orderByDesc('news.date')->orderByDesc('news.id')->paginate(20)->withQueryString();

        return view('nahau-admin.stories', [
            'rows' => $rows,
            'sections' => $this->sections(),
            'f' => $r->only('q', 'status', 'lang', 'section'),
        ]);
    }

    /**
     * Resolve story title, author email, and series id for editorial alerts.
     */
    private function storyAlertMeta(News $news, NahauStoryMeta $meta): array
    {
        $series = $meta->series_id ? NahauSeries::find($meta->series_id) : null;
        $title = $series?->title ?: $news->title;
        $author = $meta->author_id ? NahauAuthor::find($meta->author_id) : null;
        $email = $author?->email ?: \App\Models\User::whereKey($news->user_id)->value('email');

        return [
            'title' => (string) $title,
            'email' => $email ? strtolower(trim((string) $email)) : null,
            'series_id' => $meta->series_id ? (int) $meta->series_id : null,
        ];
    }

    /**
     * Toggle public visibility (Visible / Hidden) for a story (and all chapters if part of a series).
     * When hidden, records the Admin's reason and sends an alert to the Editor-in-Chief.
     */
    public function toggleVisibility(Request $r, int $id)
    {
        abort_unless(in_array(Panel::letter(), ['A', 'E'], true), 403);
        $news = News::findOrFail($id);
        $meta = Stories::ensureMeta($news);
        $vis = $r->boolean('value') ? 1 : 0;
        $reason = trim((string) $r->input('reason', ''));

        $updates = ['visible' => $vis];
        if (Schema::hasColumn('nahau_story_meta', 'admin_hidden_reason')) {
            if ($vis === 0) {
                $updates['admin_hidden_reason'] = $reason !== '' ? $reason : 'Hidden by Administrator for editorial review.';
                $updates['admin_hidden_at'] = now();
                $updates['admin_hidden_by'] = auth()->id();
            } else {
                $updates['admin_hidden_reason'] = null;
                $updates['admin_hidden_at'] = null;
                $updates['admin_hidden_by'] = null;
            }
        }

        if ($meta->series_id) {
            NahauStoryMeta::where('series_id', $meta->series_id)->update($updates);
        } else {
            $meta->forceFill($updates)->save();
        }

        $info = $this->storyAlertMeta($news, $meta);

        if (Schema::hasTable('nahau_editorial_alerts')) {
            if ($vis === 0) {
                NahauEditorialAlert::create([
                    'news_id' => $news->id,
                    'series_id' => $info['series_id'],
                    'story_title' => $info['title'],
                    'audience' => NahauEditorialAlert::AUDIENCE_EIC,
                    'recipient_email' => $info['email'],
                    'kind' => NahauEditorialAlert::KIND_ADMIN_HIDDEN,
                    'reason' => $reason !== '' ? $reason : 'Hidden by Administrator for editorial review.',
                    'sent_by' => auth()->id(),
                ]);
            } else {
                NahauEditorialAlert::where('audience', NahauEditorialAlert::AUDIENCE_EIC)
                    ->where('kind', NahauEditorialAlert::KIND_ADMIN_HIDDEN)
                    ->where(function ($q) use ($news, $info) {
                        $q->where('news_id', $news->id);
                        if ($info['series_id']) {
                            $q->orWhere('series_id', $info['series_id']);
                        }
                    })
                    ->whereNull('read_at')
                    ->update(['read_at' => now()]);
            }
        }

        Audit::log('story_visibility', $news, ($vis ? 'Visible' : 'Hidden') . ': ' . $info['title'] . ($vis === 0 && $reason !== '' ? ' — ' . $reason : ''));

        return response()->json([
            'ok' => true,
            'visible' => $vis,
            'reason' => $vis === 0 ? ($updates['admin_hidden_reason'] ?? null) : null,
            'message' => $vis
                ? 'Story is now visible on the site'
                : 'Story hidden from site and Editor-in-Chief notified with your reason.',
        ]);
    }

    /**
     * Editor-in-Chief approves a pending story so it becomes live and visible on the public site.
     */
    public function approve(Request $r, int $id)
    {
        abort_unless(Panel::letter() === 'E', 403);
        $news = News::findOrFail($id);
        $meta = Stories::ensureMeta($news);
        $now = now();

        $approvalMeta = [
            'visible' => 1,
            'editorial_status' => 'approved',
            'editorial_note' => null,
            'admin_hidden_reason' => null,
            'admin_hidden_at' => null,
            'admin_hidden_by' => null,
            'published_at' => $now,
        ];
        if (Schema::hasColumn('nahau_story_meta', 'approved_at')) {
            $approvalMeta['approved_at'] = $now;
            $approvalMeta['approved_by'] = auth()->id();
        }

        if ($meta->series_id) {
            $chapterIds = NahauStoryMeta::where('series_id', $meta->series_id)->pluck('news_id')->all();
            News::whereIn('id', $chapterIds)->update(['status' => 1, 'date' => $now->toDateString()]);
            NahauStoryMeta::where('series_id', $meta->series_id)->update($approvalMeta);
            NahauSeries::whereKey($meta->series_id)->whereNull('published_at')->update(['published_at' => $now]);
        } else {
            $news->forceFill(['status' => 1, 'date' => $now->toDateString()])->save();
            $meta->forceFill($approvalMeta)->save();
        }

        $info = $this->storyAlertMeta($news, $meta);
        if (Schema::hasTable('nahau_editorial_alerts') && $info['email']) {
            NahauEditorialAlert::create([
                'news_id' => $news->id,
                'series_id' => $info['series_id'],
                'story_title' => $info['title'],
                'audience' => NahauEditorialAlert::AUDIENCE_AUTHOR,
                'recipient_email' => $info['email'],
                'kind' => NahauEditorialAlert::KIND_EIC_APPROVED,
                'reason' => 'Your story has been approved by the Editor-in-Chief and is now live on Nahau Africa!',
                'sent_by' => auth()->id(),
            ]);
        }

        Audit::log('story_approved', $news, 'Editor-in-Chief approved: ' . $info['title']);

        if ($r->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Story approved and published live on the site!']);
        }

        return back()->with('ok', 'Story approved and published live on the site!');
    }

    /**
     * Editor-in-Chief rejects a pending story with a reason and notifies the author to revise.
     */
    public function reject(Request $r, int $id)
    {
        abort_unless(Panel::letter() === 'E', 403);
        $d = $r->validate(['reason' => 'required|string|max:1000']);
        $reason = trim($d['reason']);

        $news = News::findOrFail($id);
        $meta = Stories::ensureMeta($news);

        if ($meta->series_id) {
            $chapterIds = NahauStoryMeta::where('series_id', $meta->series_id)->pluck('news_id')->all();
            News::whereIn('id', $chapterIds)->update(['status' => 0]);
            NahauStoryMeta::where('series_id', $meta->series_id)->update([
                'editorial_status' => 'rejected',
                'editorial_note' => $reason,
            ]);
        } else {
            $news->forceFill(['status' => 0])->save();
            $meta->forceFill([
                'editorial_status' => 'rejected',
                'editorial_note' => $reason,
            ])->save();
        }

        $info = $this->storyAlertMeta($news, $meta);
        if (Schema::hasTable('nahau_editorial_alerts') && $info['email']) {
            NahauEditorialAlert::create([
                'news_id' => $news->id,
                'series_id' => $info['series_id'],
                'story_title' => $info['title'],
                'audience' => NahauEditorialAlert::AUDIENCE_AUTHOR,
                'recipient_email' => $info['email'],
                'kind' => NahauEditorialAlert::KIND_EIC_REJECTED,
                'reason' => $reason,
                'sent_by' => auth()->id(),
            ]);
        }

        Audit::log('story_rejected', $news, 'Editor-in-Chief requested revisions: ' . $info['title'] . ' — ' . $reason);

        if ($r->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Author has been notified with your review feedback.']);
        }

        return back()->with('ok', 'Author has been notified with your review feedback.');
    }

    /**
     * Editor-in-Chief sends the Admin's hidden reason (or an edited message) to the story's Author/User
     * so they can see the notification and edit/fix the story.
     */
    public function forwardAlertToAuthor(Request $r, int $alert)
    {
        abort_unless(Panel::letter() === 'E', 403);
        $row = NahauEditorialAlert::where('audience', NahauEditorialAlert::AUDIENCE_EIC)->findOrFail($alert);
        $d = $r->validate(['reason' => 'required|string|max:1000']);
        $reason = trim($d['reason']);

        $email = $row->recipient_email;
        if (! $email && $row->news_id) {
            $news = News::find($row->news_id);
            if ($news) {
                $meta = Stories::ensureMeta($news);
                $email = $this->storyAlertMeta($news, $meta)['email'];
            }
        }

        if ($email) {
            NahauEditorialAlert::create([
                'news_id' => $row->news_id,
                'series_id' => $row->series_id,
                'story_title' => $row->story_title,
                'audience' => NahauEditorialAlert::AUDIENCE_AUTHOR,
                'recipient_email' => strtolower(trim((string) $email)),
                'kind' => NahauEditorialAlert::KIND_EIC_HIDDEN_NOTICE,
                'reason' => $reason,
                'sent_by' => auth()->id(),
            ]);
        }

        $row->forceFill([
            'forwarded_to_author_at' => now(),
            'read_at' => now(),
        ])->save();

        Audit::log('editorial_notice_sent', $row, 'EIC sent hidden-story notice to ' . ($email ?: 'author') . ' for "' . $row->story_title . '"');

        if ($r->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Notification with reason sent to author!']);
        }

        return back()->with('ok', 'Notification with reason sent to author!');
    }

    /**
     * Dismiss an editorial alert on the contributor/staff dashboard.
     */
    public function dismissAlert(Request $r, int $alert)
    {
        $u = auth()->user();
        $row = NahauEditorialAlert::findOrFail($alert);
        $isOwner = $row->recipient_email && strcasecmp((string) $row->recipient_email, (string) $u->email) === 0;
        abort_unless($isOwner || Panel::letter() === 'E' || Panel::isAdmin(), 403);

        $row->forceFill(['read_at' => now()])->save();

        if ($r->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    /**
     * Preview a story exactly as readers see it (works even if hidden or waiting approval),
     * allowing the Administrator to inspect the story and click "Start reading".
     */
    public function preview(int $id)
    {
        $story = Stories::query(false)->where('news.id', $id)->first();
        abort_unless($story, 404);

        $key = $story->section;
        $cfg = config("nahau.sections.$key") ?: config('nahau.sections.fiction');
        $translation = null;
        $related = collect();
        $author = $story->author_id ? NahauAuthor::find($story->author_id) : null;
        $hero = $key === 'african-heroes' ? NahauHero::where('news_id', $story->id)->first() : null;
        $series = $story->series_id ? NahauSeries::find($story->series_id) : null;
        $nav = null;
        if ($series) {
            $chapters = Stories::query(false)->where('m.series_id', $series->id)->reorder('m.chapter_no')->get();
            $i = $chapters->search(fn ($c) => $c->id === $story->id);
            $nav = ['series' => $series, 'total' => $chapters->count(), 'prev' => $i > 0 ? $chapters[$i - 1] : null, 'next' => $chapters[$i + 1] ?? null];
        }
        $corrections = collect(preg_split('/\R/', (string) $story->corrections))->filter()->map(fn ($l) => array_map('trim', explode('|', $l, 2)));
        $preview = true;

        $view = $hero ? 'nahau.hero' : 'nahau.story';

        return view($view, compact('story', 'key', 'cfg', 'translation', 'related', 'author', 'hero', 'nav', 'corrections', 'preview'));
    }

    private function form(Request $r, ?News $news)
    {
        $meta = $news ? NahauStoryMeta::firstOrNew(['news_id' => $news->id]) : new NahauStoryMeta(['language' => 'sw', 'label' => 'Fiction']);
        $section = $news ? Newscategory::whereIn('id', Newssubcategory::where('id', $news->subcategory_id)->pluck('category_id'))->value('slug') : null;
        $data = [
            'news' => $news, 'meta' => $meta, 'section' => $section, 'sections' => $this->sections(),
            'labels' => array_combine(config('nahau.labels'), config('nahau.labels')),
            'authors' => NahauAuthor::orderBy('name')->pluck('name', 'id')->all(),
            'series' => NahauSeries::orderBy('title')->pluck('title', 'id')->all(),
            'others' => $this->base()->when($news, fn ($q) => $q->where('news.id', '!=', $news->id))->orderByDesc('news.id')->limit(300)->pluck('news.title', 'news.id')->all(),
            'canPublish' => in_array(Panel::letter(), ['A', 'E'], true),
        ];

        return $r->ajax()
            ? view('nahau-admin.story-form', $data)
            : view('nahau-admin.page', ['partial' => 'nahau-admin.story-form', 'data' => $data, 'title' => 'Hadithi']);
    }

    public function create(Request $r)
    {
        abort_if(in_array(Panel::letter(), ['A', 'E'], true), 403, 'Administrators and Editors-in-Chief cannot create stories.');

        return redirect()->route('admin.stories.studio.mine');
    }

    public function edit(Request $r, int $id)
    {
        abort_if(Panel::isAdmin(), 403);
        $news = $this->base()->where('news.id', $id)->firstOrFail();

        return $this->form($r, News::findOrFail($news->id));
    }

    public function store(Request $r)
    {
        abort_if(in_array(Panel::letter(), ['A', 'E'], true), 403, 'Administrators and Editors-in-Chief cannot create stories.');

        return $this->save($r, new News);
    }

    public function update(Request $r, int $id)
    {
        abort_if(Panel::isAdmin(), 403);
        $this->base()->where('news.id', $id)->firstOrFail();

        return $this->save($r, News::findOrFail($id));
    }

    private function save(Request $r, News $news)
    {
        $exists = $news->exists;
        $d = $r->validate([
            'title' => 'required|max:255', 'language' => ['required', Rule::in(['sw', 'en'])],
            'section' => ['required', Rule::in(array_keys($this->sections()))], 'label' => ['required', Rule::in(config('nahau.labels'))],
            'summary' => 'required|max:255', 'description' => 'required', 'date' => 'required|date', 'status' => 'nullable|in:0,1',
            'author_id' => 'nullable|integer', 'series_id' => 'nullable|integer', 'chapter_no' => 'nullable|integer', 'translation_of' => 'nullable|integer',
            'tags' => 'nullable|max:50', 'meta_description' => 'nullable|max:300', 'format' => 'nullable|max:60',
            'image' => 'nullable|image|max:4096', 'image_alt' => 'nullable|max:250', 'image_caption' => 'nullable|max:250', 'image_credit' => 'nullable|max:250',
            'sponsored_by' => 'nullable|max:160', 'corrections' => 'nullable',
        ]);
        $publish = Panel::letter() === 'E';

        $cat = Newscategory::where('slug', $d['section'])->firstOrFail();
        $sub = Newssubcategory::where('category_id', $cat->id)->orderBy('id')->firstOrFail();
        $row = [
            'title' => $d['title'], 'summary' => trim($d['summary']), 'description' => trim($d['description']),
            'subcategory_id' => $sub->id, 'date' => date('Y-m-d', strtotime($d['date'])), 'tags' => $d['tags'] ?? null,
            'meta_keyword' => $d['tags'] ?? null, 'meta_description' => ($d['meta_description'] ?? null) ?: Str::limit(trim($d['summary']), 290),
            'status' => $publish ? (int) ($d['status'] ?? 0) : ($exists ? $news->status : 0),
        ];
        if (! $exists) {
            $row += ['speciality_id' => 1, 'reporter_id' => auth()->id(), 'user_id' => auth()->id(), 'breaking_news' => 0, 'viewers' => 0];
        }
        if ($r->hasFile('image')) {
            $path = imageUpload($r->file('image'), 'public/uploads/images/nahau/', null, uniqid('nahau_'));
            $row['image'] = json_encode([$path]);
        } elseif (! $exists) {
            $row['image'] = json_encode('');
        }
        $news->fill($row)->save();

        $meta = NahauStoryMeta::firstOrNew(['news_id' => $news->id]);
        $slug = $meta->slug ?: Str::slug($d['title']) ?: 'story';
        if (! $meta->exists && NahauStoryMeta::where('slug', $slug)->exists()) {
            $slug .= '-'.$news->id;
        }
        $feat = $publish && $r->boolean('featured');
        if ($feat) {
            NahauStoryMeta::where('news_id', '!=', $news->id)->update(['featured' => false]);
        }
        $meta->fill([
            'slug' => $slug, 'format' => $d['format'] ?? null, 'label' => $d['label'], 'language' => $d['language'], 'dek' => Str::limit(trim($d['summary']), 215, ''),
            'reading_minutes' => nreading($d['description']), 'author_id' => $d['author_id'] ?? null, 'series_id' => $d['series_id'] ?? null,
            'chapter_no' => $d['chapter_no'] ?? null, 'translation_of' => $d['translation_of'] ?? null,
            'featured' => $publish ? $feat : (bool) $meta->featured,
            'image_alt' => $d['image_alt'] ?? null, 'image_caption' => $d['image_caption'] ?? null, 'image_credit' => $d['image_credit'] ?? null,
            'sponsored_by' => $d['sponsored_by'] ?? null, 'consent_on_file' => $r->boolean('consent_on_file'), 'corrections' => $d['corrections'] ?? null,
        ])->save();

        return response()->json(['message' => $exists ? 'Hadithi imehifadhiwa' : 'Hadithi imeongezwa']);
    }

    public function destroy(int $id)
    {
        abort_if(Panel::isAdmin(), 403);
        abort_unless(in_array(Panel::letter(), ['E'], true), 403);
        $news = News::findOrFail($this->base()->where('news.id', $id)->firstOrFail()->id);
        NahauStoryMeta::where('news_id', $news->id)->delete();
        $news->delete();

        return response()->json(['message' => 'Hadithi imefutwa']);
    }
}

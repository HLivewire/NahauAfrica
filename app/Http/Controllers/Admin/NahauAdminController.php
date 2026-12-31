<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\NahauStoryMeta;
use App\Nahau\HeroStories;
use App\Nahau\Stories;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * One compact admin screen set for all NahauAfrica content types
 * (stories' extra fields, authors, series, heroes, opportunities, inboxes, pages, team).
 */
class NahauAdminController extends Controller
{
    protected function defs(): array
    {
        $sections = collect(config('nahau.sections'))->mapWithKeys(fn ($s, $k) => [$k => $s['name']['en']])->all();
        $newsIn = fn (array $keys) => News::query()
            ->join('newssubcategories', 'news.subcategory_id', '=', 'newssubcategories.id')
            ->join('newscategories', 'newssubcategories.category_id', '=', 'newscategories.id')
            ->whereIn('newscategories.slug', $keys)->orderByDesc('news.id')->pluck('news.title', 'news.id')->all();
        $authors = fn () => \App\Models\NahauAuthor::orderBy('name')->pluck('name', 'id')->all();
        $labels = array_combine(config('nahau.labels'), config('nahau.labels'));

        return [
            'authors' => ['title' => 'Contributors', 'model' => \App\Models\NahauAuthor::class, 'cols' => ['name', 'role', 'city', 'show_on_home'], 'fields' => [
                ['name', 'Name', 'text', 'required|max:120'], ['slug', 'Slug (auto if empty)', 'text', 'nullable|alpha_dash|max:120'], ['role', 'Role', 'text', 'nullable|max:120'], ['city', 'City', 'text', 'nullable|max:120'],
                ['bio', 'Biography (max 120 words)', 'textarea', 'nullable|max:1200'], ['photo', 'Photo', 'image', 'nullable|image|max:4096'], ['email', 'Email (private)', 'text', 'nullable|email'],
                ['website', 'Website', 'text', 'nullable|url'], ['show_on_home', 'Show in "Meet the voices"', 'checkbox', 'nullable'], ['home_order', 'Home order', 'number', 'nullable|integer']]],
            'series' => ['title' => 'Series', 'model' => \App\Models\NahauSeries::class, 'cols' => ['title', 'title_sw', 'featured'], 'fields' => [
                ['title', 'Title (English)', 'text', 'required|max:160'], ['title_sw', 'Title (Kiswahili)', 'text', 'nullable|max:160'], ['slug', 'Slug (auto if empty)', 'text', 'nullable|alpha_dash'],
                ['description', 'Description', 'textarea', 'nullable'], ['cover', 'Cover image', 'image', 'nullable|image|max:4096'], ['author_id', 'Author', 'select', 'nullable', $authors],
                ['rhythm', 'Publishing rhythm', 'text', 'nullable|max:160'], ['featured', 'Featured on Home', 'checkbox', 'nullable'], ['next_chapter_date', 'Next chapter date', 'date', 'nullable|date']]],
            'carousel' => ['title' => 'Home carousel', 'model' => \App\Models\NahauSlide::class, 'orderBy' => 'slot', 'cols' => ['kind', 'title', 'days_left', 'active'], 'fields' => [
                ['kind', 'What is this slide?', 'select', 'required|in:hero,book', fn () => ['hero' => 'Hero', 'book' => 'Book'], 'Only 4 slides can be active on Home at once. Others wait as Inactive.'],
                ['hero_id', 'Hero', 'select', 'nullable|exists:nahau_heroes,id', fn () => \App\Models\NahauHero::orderBy('name')->get()->mapWithKeys(fn ($h) => [$h->id => $h->name.($h->active ? '' : ' (inactive)')])->all(), 'Every hero from Hero profiles is listed. Add new ones under Carousel > Hero profiles.', 'kind=hero'],
                ['news_id', 'Book (fiction story)', 'select', 'nullable|integer', fn () => $newsIn(['fiction']), null, 'kind=book'],
                ['kicker', 'Small label above the title (e.g. New book)', 'text', 'nullable|max:60', null, null, 'kind=book'],
                ['headline', 'Title (leave empty to use the name or book title)', 'text', 'nullable|max:160'],
                ['summary', 'Summary (max 320)', 'textarea', 'nullable|max:320'],
                ['color', 'Background colour', 'swatch', 'nullable|in:dark,cream,gray', fn () => \App\Models\NahauSlide::COLORS],
                ['image', 'Image (hero portrait or book cover; optional)', 'image', 'nullable|image|max:4096'],
                ['days', 'Days to show on Home (minimum 4)', 'number', 'required|integer|min:4|max:365', null, 'You get an alert 2 days before it ends, to add days or replace it.']]],
            'heroes' => ['title' => 'Hero profiles', 'model' => \App\Models\NahauHero::class, 'cols' => ['name', 'country', 'language', 'active'], 'fields' => [
                ['name', 'Name', 'text', 'required|max:160'], ['language', 'Story language', 'select', 'required|in:en,sw', fn () => ['en' => 'English', 'sw' => 'Kiswahili']],
                ['country', 'Country', 'text', 'nullable|max:80'], ['born', 'Born', 'text', 'nullable|max:40'], ['died', 'Died', 'text', 'nullable|max:40'],
                ['spotlight_summary', 'Summary (shown under the name, max 320)', 'textarea', 'nullable|max:320', null, 'Shown under the name on the hero page and on the Home carousel.'],
                ['story_text', 'Story (write it here)', 'textarea', 'nullable|max:200000', null, 'Write the story here, or upload a PDF below. A blank line starts a new paragraph.'],
                ['story_pdf', 'Or upload the story as a PDF', 'file', 'nullable|file|mimes:pdf|max:20480', null, 'Optional. Readers see the PDF on the hero page.'],
                ['portrait', 'Portrait', 'image', 'nullable|image|max:4096'], ['portrait_credit', 'Portrait credit and licence', 'text', 'nullable|max:200'], ['sources', 'Sources (one per line: title | URL)', 'textarea', 'nullable']]],
            'opportunities' => ['title' => 'Opportunities', 'model' => \App\Models\NahauOpportunity::class, 'cols' => ['title', 'type', 'employer', 'closing_date', 'status', 'visible'],
                'tabs' => ['Msingi' => ['title', 'type', 'work_mode', 'employer', 'location', 'terms', 'description', 'opening_date', 'closing_date'], 'Maelezo ya kazi' => ['about', 'responsibilities', 'qualifications', 'benefits'],
                    'Kuomba' => ['apply_link', 'apply_notes', 'employer_logo', 'employer_about'], 'Uchapishaji' => ['verified_by', 'verified_on', 'status', 'featured']],
                'fields' => [
                ['title', 'Title', 'text', 'required|max:160'], ['type', 'Type (job, internship, training, grant)', 'select', 'required', fn () => config('nahau.opportunity_types')],
                ['work_mode', 'Work mode', 'select', 'nullable|in:full-time,part-time,remote,hybrid', fn () => \App\Models\NahauOpportunity::WORK_MODES],
                ['employer', 'Employer or organisation', 'text', 'required|max:160'], ['location', 'Location', 'text', 'required|max:120'],
                ['terms', 'Pay or duration (optional, e.g. TZS 200,000 a month, 3 months)', 'text', 'nullable|max:120', null, 'Leave empty when the job does not state it. It is then hidden everywhere.'],
                ['description', 'Short summary shown on the card (max 300)', 'textarea', 'required|max:300'], ['opening_date', 'Opening date', 'date', 'nullable|date'], ['closing_date', 'Closing date', 'date', 'required|date'],
                ['about', 'About the position', 'textarea', 'nullable|max:5000', null, 'Write it freely. A new line starts a new paragraph.'],
                ['responsibilities', 'Key responsibilities', 'textarea', 'nullable|max:5000', null, 'One responsibility per line. Each line becomes a bullet.'],
                ['qualifications', 'Qualifications and requirements', 'textarea', 'nullable|max:5000', null, 'One requirement per line. Each line becomes a bullet.'],
                ['benefits', 'Remuneration and benefits', 'textarea', 'nullable|max:3000', null, 'One item per line.'],
                ['apply_link', 'Apply URL (the employer\'s page, or an email address)', 'text', 'required|max:500', null, 'The "Apply" button sends the reader to this link. Use the employer\'s own site.'],
                ['apply_notes', 'Application requirements', 'textarea', 'nullable|max:3000', null, 'For example: CV, cover letter, two references.'],
                ['employer_logo', 'Employer logo', 'image', 'nullable|image|max:2048'], ['employer_about', 'About the employer', 'textarea', 'nullable|max:2000'],
                ['verified_by', 'Verified by', 'text', 'nullable|max:120'], ['verified_on', 'Verified on', 'date', 'nullable|date'],
                ['status', 'Status', 'select', 'required', fn () => ['draft' => 'Draft', 'published' => 'Published', 'rejected' => 'Rejected', 'hidden' => 'Hidden']], ['featured', 'Featured', 'checkbox', 'nullable']]],
            'submissions' => ['title' => 'Story submissions', 'model' => \App\Models\NahauSubmission::class, 'create' => false, 'cols' => ['reference', 'name', 'title', 'section', 'status', 'created_at'], 'fields' => [
                ['status', 'Status', 'select', 'required', fn () => ['new' => 'New', 'under_review' => 'Under review', 'revisions' => 'Revisions requested', 'accepted' => 'Accepted', 'declined' => 'Declined']], ['notes', 'Editor notes', 'textarea', 'nullable']],
                'show' => ['reference', 'name', 'email', 'section', 'language', 'title', 'summary', 'body', 'original', 'consent', 'published_before']],
            'messages' => ['title' => 'Contact messages', 'model' => \App\Models\NahauMessage::class, 'create' => false, 'cols' => ['name', 'email', 'reason', 'status', 'created_at'], 'fields' => [
                ['status', 'Status', 'select', 'required', fn () => ['new' => 'New', 'answered' => 'Answered', 'closed' => 'Closed']]], 'show' => ['name', 'email', 'reason', 'page_url', 'message']],
            'opportunity-submissions' => ['title' => 'Opportunity submissions', 'model' => \App\Models\NahauOpportunitySubmission::class, 'create' => false, 'cols' => ['organisation', 'title', 'type', 'closing_date', 'status'], 'fields' => [
                ['status', 'Status', 'select', 'required', fn () => ['new' => 'New', 'verifying' => 'Verifying', 'listed' => 'Listed', 'declined' => 'Declined']]], 'show' => ['organisation', 'contact_person', 'email', 'phone', 'website', 'title', 'type', 'location', 'terms', 'description', 'apply_link', 'closing_date']],
            'reviews' => ['title' => 'Reader reviews', 'model' => \App\Models\NahauReview::class, 'create' => false, 'edit' => false, 'moderate' => true, 'cols' => ['story', 'reader', 'stars_label', 'body', 'visible'], 'fields' => []],
            'subscribers' => ['title' => 'Newsletter subscribers', 'model' => \App\Models\NahauSubscriber::class, 'create' => false, 'edit' => false, 'cols' => ['email', 'language', 'confirmed_at', 'unsubscribed_at'], 'fields' => []],
            'pages' => ['title' => 'Policy pages', 'model' => \App\Models\NahauPage::class, 'cols' => ['slug', 'title_en', 'title_sw', 'visible'], 'fields' => [
                ['slug', 'Slug', 'text', 'required|alpha_dash'], ['title_en', 'Title (English)', 'text', 'required'], ['title_sw', 'Title (Kiswahili)', 'text', 'nullable'],
                ['body_en', 'Text (English, HTML)', 'textarea', 'nullable'], ['body_sw', 'Text (Kiswahili, HTML)', 'textarea', 'nullable']]],
            'team' => ['title' => 'Team members', 'model' => \App\Models\NahauTeam::class, 'cols' => ['name', 'role', 'sort', 'visible'], 'fields' => [
                ['name', 'Name', 'text', 'required'], ['role', 'Role', 'text', 'required'], ['photo', 'Photo', 'image', 'nullable|image|max:4096'], ['sort', 'Order', 'number', 'nullable|integer']]],
            // Extra fields for a news row that sits in a Nahau section. Edited via /admin/nahau/stories/{news}
            'stories' => ['title' => 'Story details', 'model' => NahauStoryMeta::class, 'create' => false, 'cols' => ['slug', 'format', 'label', 'language', 'featured'], 'fields' => [
                ['format', 'Format', 'text', 'nullable|max:60'], ['label', 'Content label', 'select', 'required', fn () => $labels], ['language', 'Language', 'select', 'required', fn () => ['en' => 'English', 'sw' => 'Kiswahili']],
                ['dek', 'Dek / standfirst (max 220)', 'textarea', 'nullable|max:220'], ['slug', 'Slug', 'text', 'required|alpha_dash|max:120'], ['author_id', 'Author', 'select', 'nullable', $authors],
                ['reading_minutes', 'Reading time (minutes, auto if empty)', 'number', 'nullable|integer'], ['featured', 'Featured on Home (only one)', 'checkbox', 'nullable'], ['series_id', 'Series', 'select', 'nullable', fn () => \App\Models\NahauSeries::orderBy('title')->pluck('title', 'id')->all()], ['chapter_no', 'Chapter number', 'number', 'nullable|integer'],
                ['translation_of', 'Translation of (story)', 'select', 'nullable', fn () => $newsIn(array_keys(config('nahau.sections')))],
                ['image_alt', 'Lead image alt text', 'text', 'nullable|max:250'], ['image_caption', 'Lead image caption', 'text', 'nullable|max:250'], ['image_credit', 'Lead image credit', 'text', 'nullable|max:250'],
                ['sponsored_by', 'Sponsored by (partner name)', 'text', 'nullable|max:160'], ['consent_on_file', 'Consent on file (private)', 'checkbox', 'nullable'],
                ['corrections', 'Corrections (one per line: date | note)', 'textarea', 'nullable'],
                ['related_1', 'Related story 1', 'select', 'nullable', fn () => $newsIn(array_keys(config('nahau.sections')))], ['related_2', 'Related story 2', 'select', 'nullable', fn () => $newsIn(array_keys(config('nahau.sections')))], ['related_3', 'Related story 3', 'select', 'nullable', fn () => $newsIn(array_keys(config('nahau.sections')))]]],
        ];
    }

    protected function def(string $res): array
    {
        $d = $this->defs()[$res] ?? null;
        abort_unless($d, 404);
        abort_unless(\App\Nahau\Panel::canRes($res), 403);

        return $d + ['create' => true, 'edit' => true, 'show' => []];
    }

    protected function adminVisibilityOnly(string $res): bool
    {
        return \App\Nahau\Panel::isAdmin() && in_array($res, ['opportunities', 'pages', 'team', 'carousel'], true);
    }

    protected function eicReadOnlyAuthors(string $res): bool
    {
        return \App\Nahau\Panel::letter() === 'E' && $res === 'authors';
    }

    public function dashboard()
    {
        return redirect()->route('admin.dashboard');
    }

    public function index(string $res)
    {
        if (\App\Nahau\Panel::isEditorInChief() && request()->is('admin/nahau/*')) {
            return redirect()->route('editor.nahau.index', ['res' => $res] + request()->query());
        }

        $d = $this->def($res);
        $q = $d['model']::query();

        if ($res === 'messages') {
            $mq = \App\Models\NahauMessage::query();
            if (\Illuminate\Support\Facades\Schema::hasColumn('nahau_messages', 'is_spam')) {
                $mq->where('is_spam', false);
            }
            $rows = $mq->orderByDesc('id')->paginate(20);

            return view('nahau-admin.messages', compact('d', 'res', 'rows'));
        }

        if ($res === 'carousel') {
            $rows = \App\Models\NahauSlide::with('hero')->orderBy('slot')->orderByDesc('id')->paginate(15);

            return view('nahau-admin.carousel', compact('d', 'res', 'rows'));
        }

        if ($res === 'authors' && in_array(\App\Nahau\Panel::letter(), ['A', 'E'], true)) {
            $rows = $q->leftJoin('users as u', function ($j) {
                $j->on('u.id', '=', 'nahau_authors.user_id')
                    ->orOn('u.email', '=', 'nahau_authors.email');
            })
                ->select('nahau_authors.*', 'u.invitation_token as user_invitation_token', 'u.is_active as user_is_active')
                ->orderByDesc('nahau_authors.id')
                ->paginate(15);

            return view('nahau-admin.authors', compact('d', 'res', 'rows'));
        }

        if (\App\Nahau\Panel::isAdmin()) {
            if ($res === 'opportunities') {
                $rows = $q->orderByDesc('id')->paginate(25);

                return view('nahau-admin.opportunities', compact('d', 'res', 'rows'));
            }
            if ($res === 'pages') {
                $rows = $q->orderBy('id')->paginate(25);

                return view('nahau-admin.pages', compact('d', 'res', 'rows'));
            }
            if ($res === 'team') {
                $rows = $q->orderBy('sort')->orderBy('id')->paginate(25);

                return view('nahau-admin.team', compact('d', 'res', 'rows'));
            }
        }

        $rows = ($res === 'stories'
            ? $q->join('news', 'news.id', '=', 'nahau_story_meta.news_id')->select('nahau_story_meta.*', 'news.title as news_title')->orderByDesc('news.id')
            : $q->orderBy(...(isset($d['orderBy']) ? [$d['orderBy']] : ['id', 'desc'])))->paginate(25);

        return view('nahau-admin.resource', compact('d', 'res', 'rows'));
    }

    /** Popup modal form for Administrator to invite a new Author (role locked to Author). */
    public function authorInviteForm(Request $r)
    {
        abort_unless(\App\Nahau\Panel::isAdmin(), 403);

        return $r->ajax()
            ? view('nahau-admin.author-invite-form')
            : view('nahau-admin.page', ['partial' => 'nahau-admin.author-invite-form', 'data' => [], 'title' => 'Add Contributor']);
    }

    /** Invite a new Contributor (Author), create their User + NahauAuthor records, and send invitation email. */
    public function authorInviteStore(Request $r)
    {
        abort_unless(\App\Nahau\Panel::isAdmin(), 403);

        $d = $r->validate([
            'first_name' => 'required|string|max:80',
            'last_name' => 'required|string|max:80',
            'email' => 'required|email|max:160|unique:users,email',
        ], [
            'email.unique' => 'An account with this email address already exists.',
        ]);

        $email = strtolower(trim($d['email']));
        $first = trim($d['first_name']);
        $last = trim($d['last_name']);
        $fullName = trim($first . ' ' . $last);

        $contributorRole = \App\Models\Role::where('slug', 'contributor')->first()
            ?: \App\Models\Role::whereIn('slug', ['author', 'writer'])->first();
        if (! $contributorRole) {
            $contributorRole = new \App\Models\Role;
            $contributorRole->forceFill(['name' => 'Contributor (Author)', 'slug' => 'contributor'])->save();
        }
        $token = Str::random(64);
        $baseUserName = Str::slug($first . '.' . $last, '.') ?: 'contributor';
        $userName = $baseUserName;
        $idx = 1;
        while (\App\Models\User::where('user_name', $userName)->exists()) {
            $userName = $baseUserName . (++$idx);
        }

        $user = new \App\Models\User;
        $user->forceFill([
            'first_name' => $first,
            'last_name' => $last,
            'user_name' => $userName,
            'email' => $email,
            'password' => \Illuminate\Support\Facades\Hash::make(Str::random(32)),
            'user_type' => \App\Nahau\Panel::USER_TYPE['contributor'] ?? '0',
            'is_active' => 1,
            'is_approve' => 1,
            'must_change_password' => false,
            'invitation_token' => $token,
            'invitation_sent_at' => now(),
        ])->save();
        $user->roles()->sync([$contributorRole->id]);

        $author = \App\Models\NahauAuthor::where('email', $email)->first();
        if ($author) {
            $author->fill([
                'name' => $fullName,
                'role' => 'Author',
                'is_official_author' => true,
                'show_on_home' => 0,
                'invitation_status' => 'invited',
                'user_id' => $user->id,
            ])->save();
        } else {
            $slugBase = Str::slug($fullName) ?: 'contributor-' . $user->id;
            $slug = $slugBase;
            $c = 1;
            while (\App\Models\NahauAuthor::where('slug', $slug)->exists()) {
                $slug = $slugBase . '-' . (++$c);
            }
            $author = \App\Models\NahauAuthor::create([
                'name' => $fullName,
                'slug' => $slug,
                'email' => $email,
                'role' => 'Author',
                'is_official_author' => true,
                'show_on_home' => 0,
                'invitation_status' => 'invited',
                'user_id' => $user->id,
            ]);
        }

        $inviteUrl = route('invitation.accept', ['token' => $token]);
        $mailSent = false;
        try {
            \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\UserInvitationMail($user, $inviteUrl, 'Contributor (Author)'));
            $mailSent = true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Contributor invitation email failed: ' . $e->getMessage(), ['email' => $user->email]);
        }

        \App\Nahau\Audit::log('contributor_invited', $user, 'Invited contributor: ' . $fullName . ' (' . $email . ')');

        $msg = $mailSent
            ? 'Invitation sent to ' . $email
            : 'Contributor added. Email delivery could not complete right now — please check mail settings.';

        if ($r->expectsJson()) {
            return response()->json(['message' => $msg, 'mail_sent' => $mailSent, 'author_id' => $author->id]);
        }

        return redirect()->route('admin.nahau.index', 'authors')->with('success', $msg);
    }

    /** Deduplicated PUBLISHED & VISIBLE story/hero options for the full-page Carousel Studio. */
    protected function carouselOptions(?\App\Models\NahauSlide $editing = null): array
    {
        // 1. Published & visible African Hero profiles (linked news.status = 1 AND visible = 1)
        $publishedHeroModels = \App\Models\NahauHero::query()
            ->join('news', 'news.id', '=', 'nahau_heroes.news_id')
            ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('news.status', 1)
            ->whereRaw('COALESCE(m.visible, 1) = 1')
            ->select('nahau_heroes.*')
            ->orderBy('nahau_heroes.name')
            ->get();

        $linkedHeroNewsIds = $publishedHeroModels->pluck('news_id')->filter()->map(fn ($id) => (int) $id)->all();

        $heroes = $publishedHeroModels->map(fn ($h) => [
            'key' => 'hero:' . $h->id,
            'label' => $h->name,
        ])->values()->all();

        // Also include any published & visible African Heroes stories written in Story Studio / News (deduplicated per book/series)
        $extraHeroStories = News::query()
            ->join('newssubcategories', 'news.subcategory_id', '=', 'newssubcategories.id')
            ->join('newscategories', 'newssubcategories.category_id', '=', 'newscategories.id')
            ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
            ->where('newscategories.slug', 'african-heroes')
            ->where('news.status', 1)
            ->whereRaw('COALESCE(m.visible, 1) = 1')
            ->when(! empty($linkedHeroNewsIds), fn ($q) => $q->whereNotIn('news.id', $linkedHeroNewsIds))
            ->where(function ($w) {
                $w->whereNull('m.series_id')
                    ->orWhereRaw('news.id = (SELECT m2.news_id FROM nahau_story_meta m2 JOIN news n2 ON n2.id = m2.news_id WHERE m2.series_id = m.series_id AND n2.status = 1 AND COALESCE(m2.visible, 1) = 1 ORDER BY COALESCE(m2.chapter_no, 9999), m2.news_id ASC LIMIT 1)');
            })
            ->select('news.id', 'news.title', 'ser.title as series_title')
            ->orderByDesc('news.id')
            ->get();

        foreach ($extraHeroStories as $eh) {
            $heroes[] = [
                'key' => 'news:' . $eh->id,
                'label' => ($eh->series_title ?: $eh->title) . ' (African Heroes)',
            ];
        }

        // 2. Published & visible Fiction & Relationships stories only (one entry per book/story, first published chapter)
        $stories = News::query()
            ->join('newssubcategories', 'news.subcategory_id', '=', 'newssubcategories.id')
            ->join('newscategories', 'newssubcategories.category_id', '=', 'newscategories.id')
            ->leftJoin('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->leftJoin('nahau_series as ser', 'ser.id', '=', 'm.series_id')
            ->whereIn('newscategories.slug', ['fiction', 'relationships'])
            ->where('news.status', 1)
            ->whereRaw('COALESCE(m.visible, 1) = 1')
            ->where(function ($w) {
                $w->whereNull('m.series_id')
                    ->orWhereRaw('news.id = (SELECT m2.news_id FROM nahau_story_meta m2 JOIN news n2 ON n2.id = m2.news_id WHERE m2.series_id = m.series_id AND n2.status = 1 AND COALESCE(m2.visible, 1) = 1 ORDER BY COALESCE(m2.chapter_no, 9999), m2.news_id ASC LIMIT 1)');
            })
            ->select('news.id', 'news.title', 'ser.title as series_title', 'newscategories.slug as section_slug')
            ->orderByDesc('news.id')
            ->get()
            ->map(fn ($st) => [
                'id' => $st->id,
                'label' => ($st->series_title ?: $st->title) . ' (' . ($st->section_slug === 'relationships' ? 'Relationships' : 'Fiction') . ')',
            ])
            ->values()
            ->all();

        // Keep currently linked option visible when editing a legacy slide whose story was later unpublished
        if ($editing && $editing->exists) {
            if ($editing->kind === 'book' && $editing->news_id && ! collect($stories)->contains('id', (int) $editing->news_id)) {
                $stories[] = ['id' => (int) $editing->news_id, 'label' => ($editing->resolvedTitle() ?: 'Story #' . $editing->news_id) . ' (Unpublished)'];
            } elseif ($editing->kind === 'hero') {
                $curKey = $editing->hero_id ? ('hero:' . $editing->hero_id) : ($editing->news_id ? ('news:' . $editing->news_id) : null);
                if ($curKey && ! collect($heroes)->contains('key', $curKey)) {
                    $heroes[] = ['key' => $curKey, 'label' => ($editing->resolvedTitle() ?: 'Hero') . ' (Unpublished)'];
                }
            }
        }

        return ['heroes' => $heroes, 'stories' => $stories];
    }

    protected function saveCarousel(Request $r, \App\Models\NahauSlide $row)
    {
        $d = $r->validate([
            'kind' => 'required|in:hero,book',
            'hero_target' => 'required_if:kind,hero|nullable|string|max:40',
            'news_id' => 'required_if:kind,book|nullable|integer|exists:news,id',
            'kicker' => 'nullable|string|max:60',
            'headline' => 'nullable|string|max:160',
            'summary' => 'nullable|string|max:320',
            'color' => 'nullable|in:dark,cream,gray',
            'image' => 'nullable|image|max:4096',
            'days' => 'required|integer|min:4|max:365',
        ], [
            'days.min' => 'A slide must stay at least 4 days.',
            'hero_target.required_if' => 'Please choose an African Hero story.',
            'news_id.required_if' => 'Please choose a Fiction or Relationships story.',
        ]);

        $heroId = null;
        $newsId = null;

        if ($d['kind'] === 'hero') {
            $target = (string) ($d['hero_target'] ?? '');
            if (str_starts_with($target, 'hero:')) {
                $hid = (int) substr($target, 5);
                abort_unless(\App\Models\NahauHero::whereKey($hid)->exists(), 422);
                $heroId = $hid;
            } elseif (str_starts_with($target, 'news:')) {
                $nid = (int) substr($target, 5);
                abort_unless(News::whereKey($nid)->exists(), 422);
                $newsId = $nid;
            } else {
                return back()->withInput()->withErrors(['hero_target' => 'Please choose a valid African Hero story.']);
            }
        } else {
            $newsId = (int) $d['news_id'];
        }

        $payload = [
            'kind' => $d['kind'],
            'hero_id' => $heroId,
            'news_id' => $newsId,
            'kicker' => $d['kind'] === 'book' ? (trim((string) ($d['kicker'] ?? '')) ?: null) : null,
            'headline' => trim((string) ($d['headline'] ?? '')) ?: null,
            'summary' => trim((string) ($d['summary'] ?? '')) ?: null,
            'color' => $d['color'] ?? 'dark',
            'days' => (int) $d['days'],
        ];

        if ($r->hasFile('image')) {
            $payload['image'] = imageUpload($r->file('image'), 'public/uploads/images/nahau/', $row->image ?: null, uniqid('nahau_'));
        }

        $payload['active'] = $row->exists
            ? $row->active
            : (\App\Models\NahauSlide::live()->count() < \App\Models\NahauSlide::MAX_ACTIVE ? 1 : 0);

        if (! $row->exists) {
            $payload['slot'] = (int) \App\Models\NahauSlide::max('slot') + 1;
        }

        $start = ($row->exists && $row->starts_at && ! $row->expired()) ? $row->starts_at : now();
        $payload['starts_at'] = $start;
        $payload['ends_at'] = $start->copy()->addDays((int) $d['days']);

        $row->fill($payload)->save();

        $msg = (! $row->wasRecentlyCreated || $row->active)
            ? 'Carousel slide saved and visible on Home.'
            : 'Carousel slide saved as Hidden (4 slides are already visible on Home).';

        if ($r->expectsJson()) {
            return response()->json(['message' => $msg, 'redirect' => route('admin.nahau.index', 'carousel')]);
        }

        return redirect()->route('admin.nahau.index', 'carousel')->with('success', $msg);
    }

    public function create(Request $r, string $res)
    {
        abort_if($this->adminVisibilityOnly($res) || $this->eicReadOnlyAuthors($res), 403);
        if (\App\Nahau\Panel::isAdmin() && $res === 'authors') {
            return $this->authorInviteForm($r);
        }
        $d = $this->def($res);
        abort_unless($d['create'], 404);
        $row = new $d['model'];
        if ($res === 'heroes') {
            $row->language = 'en';
        }
        if ($res === 'carousel') {
            $row->active = 1;
            $row->kind = 'book';
            $row->color = 'dark';
            $row->days = 7;
            $opts = $this->carouselOptions();

            return view('nahau-admin.carousel-studio', [
                'row' => $row,
                'heroes' => $opts['heroes'],
                'stories' => $opts['stories'],
                'colors' => \App\Models\NahauSlide::COLORS,
            ]);
        }
        if ($res === 'opportunities' && $r->query('from')) {
            $s = \App\Models\NahauOpportunitySubmission::find($r->query('from'));
            if ($s) {
                $row->fill($s->only(['title', 'type', 'location', 'terms', 'description', 'apply_link', 'closing_date']) + ['employer' => $s->organisation]);
            }
        }

        return $this->form($r, $d, $res, $row);
    }

    protected function form(Request $r, array $d, string $res, $row)
    {
        $data = compact('d', 'res', 'row');

        return $r->ajax()
            ? view('nahau-admin.resource-form', $data)
            : view('nahau-admin.page', ['partial' => 'nahau-admin.resource-form', 'data' => $data, 'title' => $d['title']]);
    }

    public function edit(Request $r, string $res, int $id)
    {
        abort_if($this->adminVisibilityOnly($res) || $this->eicReadOnlyAuthors($res), 403);
        $d = $this->def($res);
        abort_unless($d['edit'], 404);
        $row = $d['model']::findOrFail($id);

        if ($res === 'carousel') {
            $opts = $this->carouselOptions($row);

            return view('nahau-admin.carousel-studio', [
                'row' => $row,
                'heroes' => $opts['heroes'],
                'stories' => $opts['stories'],
                'colors' => \App\Models\NahauSlide::COLORS,
            ]);
        }

        return $this->form($r, $d, $res, $row);
    }

    public function store(Request $r, string $res)
    {
        abort_if($this->adminVisibilityOnly($res) || $this->eicReadOnlyAuthors($res), 403);
        $d = $this->def($res);
        abort_unless($d['create'], 404);
        if ($res === 'carousel') {
            return $this->saveCarousel($r, new \App\Models\NahauSlide);
        }

        return $this->save($r, $res, $d, new $d['model']);
    }

    public function update(Request $r, string $res, int $id)
    {
        abort_if($this->adminVisibilityOnly($res) || $this->eicReadOnlyAuthors($res), 403);
        $d = $this->def($res);
        abort_unless($d['edit'], 404);
        if ($res === 'carousel') {
            return $this->saveCarousel($r, \App\Models\NahauSlide::findOrFail($id));
        }

        return $this->save($r, $res, $d, $d['model']::findOrFail($id));
    }

    protected function save(Request $r, string $res, array $d, $row)
    {
        $rules = [];
        foreach ($d['fields'] as $f) {
            $rules[$f[0]] = $f[3];
        }
        if ($res === 'carousel') {
            $rules['hero_id'] = 'required_if:kind,hero|nullable|exists:nahau_heroes,id';
            $rules['news_id'] = 'required_if:kind,book|nullable|integer';
        }
        $data = $r->validate($rules, $res === 'carousel' ? ['days.min' => 'A slide must stay at least 4 days.', 'hero_id.required_if' => 'Choose the hero.', 'news_id.required_if' => 'Choose the book.'] : []);
        foreach ($d['fields'] as $f) {
            [$name, , $type] = $f;
            if ($type === 'file') {
                unset($data[$name]);
            } elseif ($type === 'checkbox' || $type === 'radio') {
                $data[$name] = $r->boolean($name);
            } elseif ($type === 'image') {
                unset($data[$name]);
                if ($r->hasFile($name)) {
                    $data[$name] = imageUpload($r->file($name), 'public/uploads/images/nahau/', $row->{$name} ?: null, uniqid('nahau_'));
                }
            } elseif (($data[$name] ?? null) === '') {
                $data[$name] = null;
            }
        }

        if ($res === 'heroes') {
            return $this->saveHero($r, $row, $data);
        }

        foreach (['home_order', 'spotlight_order', 'sort'] as $k) {   // ordering columns are NOT NULL
            if (array_key_exists($k, $data) && $data[$k] === null) {
                $data[$k] = 0;
            }
        }

        if ($res === 'opportunities') {
            if (($data['status'] ?? '') === 'published' && (empty($data['verified_by']) || empty($data['verified_on']))) {
                $msg = 'Fursa haiwezi kuchapishwa hadi "Verified by" na "Verified on" zijazwe.';
                if ($r->expectsJson()) {
                    return response()->json(['message' => $msg, 'errors' => ['verified_by' => [$msg]]], 422);
                }

                return back()->withInput()->withErrors(['verified_by' => $msg]);
            }
            $data['slug'] = $row->slug ?: Str::slug($data['title']).'-'.Str::lower(Str::random(4));
            if (($data['status'] ?? '') === 'published' && ! $row->published_at) {
                $data['published_at'] = now();   // the "Posted … ago" and "New" badge count from here
            }
        }
        if (in_array($res, ['authors', 'series'], true)) {
            $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['title'] ?? $data['name']);
        }
        if ($res === 'stories' && ! empty($data['featured'])) {
            NahauStoryMeta::where('id', '!=', $row->id)->update(['featured' => false]);   // only one featured story
        }
        if ($res === 'stories' && empty($data['reading_minutes'])) {
            $data['reading_minutes'] = nreading(News::find($row->news_id)?->description);
        }

        if ($res === 'carousel') {
            $data[$data['kind'] === 'hero' ? 'news_id' : 'hero_id'] = null;
            $data['color'] = $data['color'] ?? 'dark';
            // switched on/off from the table, not the form; a new slide waits as Inactive when 4 are already live
            $data['active'] = $row->exists ? $row->active : (\App\Models\NahauSlide::live()->count() < \App\Models\NahauSlide::MAX_ACTIVE ? 1 : 0);
            if (! $row->exists) {
                $data['slot'] = (int) \App\Models\NahauSlide::max('slot') + 1;
            }
            $start = $row->starts_at ?: now();
            $data['starts_at'] = $start;
            $data['ends_at'] = $start->copy()->addDays((int) $data['days']);
        }

        $row->fill($data)->save();

        if ($r->expectsJson()) {
            return response()->json(['message' => 'Imehifadhiwa']);
        }

        return redirect()->route('admin.nahau.index', $res)->with('success', 'Saved.');
    }

    /** "Add days" from the alert: push the end date out (or restart an expired slide). */
    public function extendSlide(Request $r, int $id)
    {
        abort_unless(\App\Nahau\Panel::canRes('carousel'), 403);
        $add = max(\App\Models\NahauSlide::MIN_DAYS, min(90, (int) $r->input('days', 7)));
        $s = \App\Models\NahauSlide::findOrFail($id);
        $from = $s->ends_at && $s->ends_at->isFuture() ? $s->ends_at : now();
        $s->ends_at = $from->copy()->addDays($add);
        $s->days = (int) ceil(($s->starts_at ?? now())->diffInHours($s->ends_at) / 24);
        $s->save();

        return back()->with('success', 'Siku '.$add.' zimeongezwa.');
    }

    /** One-click Visible/Hidden switch from the list table. */
    public function toggle(Request $r, string $res, int $id, string $field)
    {
        $d = $this->def($res);
        abort_unless(in_array($field, ['show_in_spotlight', 'show_on_home', 'featured', 'active', 'visible'], true) && (($d['edit'] ?? true) !== false || ! empty($d['moderate'])), 404);
        abort_unless(in_array($field, $d['cols'], true), 404);
        $row = $d['model']::findOrFail($id);
        $row->{$field} = $r->boolean('value') ? 1 : 0;
        if ($res === 'carousel' && $field === 'active' && $row->active && ! $row->expired()
            && \App\Models\NahauSlide::live()->where('id', '!=', $row->id)->count() >= \App\Models\NahauSlide::MAX_ACTIVE) {
            return response()->json(['message' => 'The carousel already has 4 active slides. Switch one off first.'], 422);
        }
        if ($res === 'heroes' && $field === 'active' && $row->active && ! HeroStories::hasStory($row)) {
            return response()->json(['message' => 'Add the story first (text or PDF), then switch the hero on.'], 422);
        }
        $row->save();
        if ($res === 'heroes') {
            HeroStories::sync($row);
        }

        $payload = [
            'message' => $row->{$field} ? 'Visible on site' : 'Hidden from site',
            'value' => (int) $row->{$field},
        ];

        if ($res === 'authors' && $field === 'show_on_home') {
            $pendingInvite = ($row->invitation_status === 'invited')
                || ($row->user_id && \App\Models\User::where('id', $row->user_id)->whereNotNull('invitation_token')->exists());
            $payload['status_label'] = $pendingInvite ? 'Invitation sent' : ($row->show_on_home ? 'Active' : 'Inactive');
            $payload['status_tone'] = $pendingInvite ? 'wr' : ($row->show_on_home ? 'ok' : '');
        } elseif (in_array($res, ['pages', 'team'], true) && $field === 'visible') {
            $payload['status_label'] = $row->visible ? 'Visible' : 'Hidden';
            $payload['status_tone'] = $row->visible ? 'ok' : '';
        } elseif ($res === 'carousel' && $field === 'active') {
            $payload['days_left'] = $row->days_left;
            $payload['days_tone'] = ! $row->active ? '' : ($row->expired() ? 'er' : ($row->daysLeft() <= \App\Models\NahauSlide::WARN_DAYS ? 'wr' : 'ok'));
        }

        return response()->json($payload);
    }

    public function destroy(Request $r, string $res, int $id)
    {
        abort_if($this->adminVisibilityOnly($res) || $this->eicReadOnlyAuthors($res), 403);
        $d = $this->def($res);
        abort_if($res === 'stories', 404);
        $gone = $d['model']::findOrFail($id);
        if ($res === 'heroes') {
            $gone->active = false;
            HeroStories::sync($gone);   // the story is hidden, not lost
        }
        $gone->delete();

        if ($r->expectsJson()) {
            return response()->json(['message' => 'Imefutwa']);
        }

        return redirect()->route('admin.nahau.index', $res)->with('success', 'Deleted.');
    }

    protected function saveHero(Request $r, $row, array $data)
    {
        $text = $r->input('story_text');
        $pdf = $r->file('story_pdf');
        if (! $row->exists && trim((string) $text) === '' && ! $pdf) {
            $msg = 'Write the story or upload a PDF.';

            return $r->expectsJson() ? response()->json(['message' => $msg, 'errors' => ['story_text' => [$msg]]], 422) : back()->withInput()->withErrors(['story_text' => $msg]);
        }
        unset($data['story_text'], $data['story_pdf']);
        if (! $row->exists) {
            $data['active'] = false;   // hidden until previewed and switched on from the table
        }
        HeroStories::save($row, $data, $text, $pdf);

        return $r->expectsJson() ? response()->json(['message' => 'Imehifadhiwa']) : redirect()->route('admin.nahau.index', 'heroes')->with('success', 'Saved.');
    }

    /** Preview a hero exactly as readers will see it, even while it is inactive. */
    public function heroPreview(int $id)
    {
        abort_unless(\App\Nahau\Panel::canRes('heroes'), 403);
        $hero = \App\Models\NahauHero::findOrFail($id);
        $story = Stories::query(false)->where('news.id', $hero->news_id)->first();
        abort_unless($story, 404);
        $key = 'african-heroes';
        $cfg = config('nahau.sections')[$key];
        $translation = $author = $nav = null;
        $related = collect();
        $corrections = collect();
        $preview = true;

        return view('nahau.hero', compact('story', 'key', 'cfg', 'translation', 'related', 'author', 'hero', 'nav', 'corrections', 'preview'));
    }

    public function heroActivate(Request $r, int $id)
    {
        abort_unless(\App\Nahau\Panel::canRes('heroes'), 403);
        $hero = \App\Models\NahauHero::findOrFail($id);
        $on = $r->boolean('on');
        if ($on && ! HeroStories::hasStory($hero)) {
            return back()->with('error', 'Add the story first (text or PDF).');
        }
        $hero->active = $on;
        $hero->save();
        HeroStories::sync($hero);

        return redirect()->route('admin.nahau.index', 'heroes')->with('success', $on ? 'Hero is now visible.' : 'Hero is hidden.');
    }

    /** A reader's submission, shown in full so the editor can read it before deciding. */
    public function submissionPreview(int $id)
    {
        abort_unless(\App\Nahau\Panel::canRes('submissions'), 403);
        $s = \App\Models\NahauSubmission::findOrFail($id);

        return view('nahau-admin.page', ['partial' => 'nahau-admin.submission-preview', 'data' => ['s' => $s], 'title' => 'Submission '.$s->reference]);
    }

    public function submissionFile(int $id)
    {
        abort_unless(\App\Nahau\Panel::canRes('submissions'), 403);
        $s = \App\Models\NahauSubmission::findOrFail($id);
        abort_unless($s->file_path && \Illuminate\Support\Facades\Storage::exists($s->file_path), 404);

        return \Illuminate\Support\Facades\Storage::response($s->file_path, basename($s->file_path), [], 'inline');
    }

    /** Publish (hero stories only) or reject a reader's submission. */
    public function submissionDecide(Request $r, int $id)
    {
        abort_unless(\App\Nahau\Panel::canRes('submissions'), 403);
        $s = \App\Models\NahauSubmission::findOrFail($id);
        $in = $r->validate(['action' => 'required|in:publish,reject', 'note' => 'nullable|string|max:1000']);
        $note = trim((string) ($in['note'] ?? '')) ?: null;

        if ($in['action'] === 'reject') {
            $s->update(['status' => 'declined', 'notes' => $note ?: $s->notes, 'decided_at' => now()]);

            return redirect()->route('admin.nahau.index', 'submissions')->with('success', 'Submission rejected. The reader sees it on their dashboard.');
        }
        abort_unless($s->section === 'african-heroes' && \App\Nahau\Panel::canRes('heroes'), 403);
        if ($s->hero_id) {
            return back()->with('error', 'This story is already published.');
        }
        [$hero, $live] = HeroStories::fromSubmission($s);
        $s->update(['status' => 'accepted', 'hero_id' => $hero->id, 'notes' => $note ?: $s->notes, 'decided_at' => now()]);

        return redirect()->route('admin.nahau.index', 'heroes')->with('success', $live ? 'Published. The hero is now visible.' : 'Saved as a hidden draft: the file is a Word document, paste the text into the hero and switch it on.');
    }

    /** Administrator blocks or unblocks a contributor (enforced across password AND Google login). */
    public function authorToggleBlock(Request $r, int $id)
    {
        abort_unless(\App\Nahau\Panel::isAdmin(), 403);
        $author = \App\Models\NahauAuthor::findOrFail($id);
        $block = $r->boolean('block');

        \App\Nahau\AccountBlocker::setContributorBlocked($author, $block);
        \App\Nahau\Audit::log($block ? 'contributor_blocked' : 'contributor_unblocked', $author, ($block ? 'Blocked' : 'Unblocked') . ' contributor: ' . $author->name);

        if ($r->expectsJson()) {
            return response()->json([
                'ok' => true,
                'blocked' => $block,
                'message' => $block
                    ? $author->name . ' has been blocked from signing in.'
                    : $author->name . ' has been unblocked.',
            ]);
        }

        return back()->with('success', $block ? 'Contributor blocked.' : 'Contributor unblocked.');
    }

    /** Administrator deletes a contributor (with SweetAlert confirmation in UI). */
    public function authorDestroy(Request $r, int $id)
    {
        abort_unless(\App\Nahau\Panel::isAdmin(), 403);
        $author = \App\Models\NahauAuthor::findOrFail($id);
        $name = $author->name;
        $author->delete();

        \App\Nahau\Audit::log('contributor_deleted', null, 'Deleted contributor: ' . $name);

        if ($r->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $name . ' deleted.']);
        }

        return redirect()->route('admin.nahau.index', 'authors')->with('success', $name . ' deleted.');
    }

    /** View a single contact message (marks viewed_at so notification badge clears automatically). */
    public function messageView(Request $r, int $id)
    {
        abort_unless(\App\Nahau\Panel::canRes('messages'), 403);
        $msg = \App\Models\NahauMessage::findOrFail($id);

        if (\Illuminate\Support\Facades\Schema::hasColumn('nahau_messages', 'viewed_at') && ! $msg->viewed_at) {
            $msg->update(['viewed_at' => now()]);
        }

        $isAnswered = in_array(strtolower((string) $msg->status), ['answered', 'closed', 'resolved'], true)
            || ! empty($msg->replied_at);

        return response()->json([
            'ok' => true,
            'message' => [
                'id' => $msg->id,
                'name' => $msg->name,
                'email' => $msg->email,
                'reason' => $msg->reason,
                'body' => $msg->message,
                'status' => $isAnswered ? 'Answered' : 'Unanswered',
                'is_answered' => $isAnswered,
                'reply_body' => $msg->reply_body ?? null,
                'replied_at' => $msg->replied_at ? \Illuminate\Support\Carbon::parse($msg->replied_at)->format('d M Y, H:i') : null,
                'created_at' => $msg->created_at?->format('d M Y, H:i'),
            ],
        ]);
    }

    /** Reply to a contact inquiry by branded email (with Nahau Africa logo) and mark status as Answered. */
    public function messageReply(Request $r, int $id)
    {
        abort_unless(\App\Nahau\Panel::canRes('messages'), 403);
        $msg = \App\Models\NahauMessage::findOrFail($id);

        $d = $r->validate([
            'reply_body' => 'required|string|max:5000',
        ]);

        $replyText = trim($d['reply_body']);
        $token = $msg->feedback_token ?: Str::random(40);
        $replyTo = config('nahau.contact_email', 'nahauafrica@gmail.com');

        try {
            \Illuminate\Support\Facades\Mail::send('emails.nahau-inquiry-reply', [
                'recipientName' => $msg->name,
                'reason' => $msg->reason ?: 'Your inquiry',
                'replyBody' => $replyText,
                'originalMessage' => $msg->message,
                'helpfulUrl' => route('nahau.inquiry.feedback', ['token' => $token, 'rating' => 5]),
                'notHelpfulUrl' => route('nahau.inquiry.feedback', ['token' => $token, 'rating' => 2]),
            ], function ($m) use ($msg, $replyTo) {
                $m->to($msg->email, $msg->name)
                    ->replyTo($replyTo, 'Nahau Africa')
                    ->subject('Re: ' . ($msg->reason ?: 'Your message') . ' — Nahau Africa');
            });
        } catch (\Throwable $e) {
            report($e);
        }

        $updates = ['status' => 'answered'];
        $schema = \Illuminate\Support\Facades\Schema::class;
        if ($schema::hasColumn('nahau_messages', 'viewed_at')) {
            $updates['viewed_at'] = $msg->viewed_at ?: now();
        }
        if ($schema::hasColumn('nahau_messages', 'replied_at')) {
            $updates['replied_at'] = now();
        }
        if ($schema::hasColumn('nahau_messages', 'replied_by')) {
            $updates['replied_by'] = auth()->id();
        }
        if ($schema::hasColumn('nahau_messages', 'reply_body')) {
            $updates['reply_body'] = $replyText;
        }
        if ($schema::hasColumn('nahau_messages', 'resolved_at')) {
            $updates['resolved_at'] = now();
        }
        if ($schema::hasColumn('nahau_messages', 'feedback_token')) {
            $updates['feedback_token'] = $token;
        }

        $msg->update($updates);

        \App\Nahau\Audit::log('inquiry_answered', null, "Replied to inquiry #{$msg->id} from {$msg->email}");

        if ($r->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status' => 'Answered',
                'message' => 'Reply sent to ' . $msg->email . ' and marked as Answered.',
            ]);
        }

        $idxRoute = \App\Nahau\Panel::isEditorInChief() ? 'editor.nahau.index' : 'admin.nahau.index';

        return redirect()->route($idxRoute, 'messages')->with('success', 'Reply sent to ' . $msg->email . ' and status updated to Answered.');
    }
}

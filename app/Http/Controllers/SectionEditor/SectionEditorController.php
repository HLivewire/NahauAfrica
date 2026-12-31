<?php

namespace App\Http\Controllers\SectionEditor;

use App\Http\Controllers\Controller;
use App\Models\NahauOpportunity;
use App\Models\NahauPage;
use App\Models\NahauSiteSection;
use App\Models\NahauTeam;
use App\Nahau\Audit;
use App\Nahau\SiteContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Section Editor workspace (/sectioneditor/*):
 * Manages site sections (Policy Pages, Our Team, Contact Us, Mission & Vision,
 * What We Stand For, Editorial Standards, Write for Us) and Jobs/Opportunities.
 * No story creation access.
 */
class SectionEditorController extends Controller
{
    /* =====================================================================
     * 1. Dashboard (Real-Data Graphs & Banners — No Story Creation)
     * ===================================================================== */
    public function dashboard(Request $r)
    {
        $u = auth()->user();

        $range = in_array((int) $r->query('range'), [7, 30, 90, 365], true) ? (int) $r->query('range') : 30;
        $to = now()->endOfDay();
        $from = now()->subDays($range - 1)->startOfDay();

        // Real daily readership trend (from nahau_reads using `day` column)
        $rLabels = [];
        $rReads = [];
        $rUniq = [];
        $readsTotal = 0;
        $hasReads = Schema::hasTable('nahau_reads');
        if ($hasReads) {
            if ($range <= 90) {
                $rows = DB::table('nahau_reads')
                    ->whereBetween('day', [$from->toDateString(), $to->toDateString()])
                    ->select('day', DB::raw('COUNT(*) as r'), DB::raw('COUNT(DISTINCT visitor) as u'))
                    ->groupBy('day')
                    ->get()
                    ->keyBy('day');

                for ($cursor = $from->copy(); $cursor <= $to; $cursor->addDay()) {
                    $k = $cursor->toDateString();
                    $sr = (int) ($rows[$k]->r ?? 0);
                    $su = (int) ($rows[$k]->u ?? 0);
                    $rLabels[] = $cursor->format('d M');
                    $rReads[] = $sr;
                    $rUniq[] = $su;
                    $readsTotal += $sr;
                }
            } else {
                for ($i = 11; $i >= 0; $i--) {
                    $m = now()->subMonths($i);
                    $q = DB::table('nahau_reads')->whereYear('day', $m->year)->whereMonth('day', $m->month);
                    $sr = (int) (clone $q)->count();
                    $su = (int) (clone $q)->distinct()->count('visitor');
                    $rLabels[] = $m->format('M');
                    $rReads[] = $sr;
                    $rUniq[] = $su;
                    $readsTotal += $sr;
                }
            }
        }

        // Real counts of sections managed by Section Editor
        $pagesTotal = NahauPage::count();
        $pagesVisible = NahauPage::where('visible', 1)->count();
        $pagesHidden = max(0, $pagesTotal - $pagesVisible);

        $teamTotal = NahauTeam::count();
        $teamVisible = NahauTeam::where('visible', 1)->count();
        $teamHidden = max(0, $teamTotal - $teamVisible);

        $standForCount = count(SiteContent::standForCards());
        $publishCardsCount = count(SiteContent::whatWePublishCards());
        $howItWorksCount = count(SiteContent::howItWorksCards());
        $standardsPointsCount = count(SiteContent::editorialStandards()['points']);
        $cmsBlocksTotal = $standForCount + $publishCardsCount + $howItWorksCount + $standardsPointsCount;

        $oppsTotal = NahauOpportunity::count();
        $oppOpen = NahauOpportunity::open()->count();
        $oppClosed = max(0, $oppsTotal - $oppOpen);

        // Bar chart of managed website content blocks
        $contentChartLabels = ['Policies', 'Team', 'Stand For', 'Publish', 'Steps', 'Standards'];
        $contentChartVals = [$pagesTotal, $teamTotal, $standForCount, $publishCardsCount, $howItWorksCount, $standardsPointsCount];

        // Donut chart: Visible vs Hidden across Policy Pages + Team
        $visibilityDonut = [
            ['Visible', $pagesVisible + $teamVisible],
            ['Hidden', $pagesHidden + $teamHidden],
        ];

        // Managed sections overview table
        $nscSaved = SiteContent::newStoryChapters();
        $nscCount = count($nscSaved['chapter_ids'] ?? []);
        $sectionsOverview = [
            [
                'name' => 'New Story Chapters (Homepage Spotlight)',
                'count' => $nscCount > 0 ? ($nscCount . ' ' . ($nscCount === 1 ? 'chapter' : 'chapters') . ' live') : 'Not configured yet',
                'updated' => SiteContent::record('home_new_story_chapters')?->updated_at,
                'edit_url' => route('sectioneditor.newchapters.edit'),
                'preview_url' => nroute('home') . '#new-story-chapters',
            ],
            [
                'name' => 'Policy Pages (Privacy, Terms, Copyright)',
                'count' => $pagesTotal . ' ' . ($pagesTotal === 1 ? 'page' : 'pages'),
                'updated' => NahauPage::max('updated_at'),
                'edit_url' => route('sectioneditor.pages.index'),
                'preview_url' => nroute('privacy'),
            ],
            [
                'name' => 'Our Team',
                'count' => $teamTotal . ' ' . ($teamTotal === 1 ? 'member' : 'members'),
                'updated' => NahauTeam::max('updated_at'),
                'edit_url' => route('sectioneditor.team.index'),
                'preview_url' => nroute('about') . '#team',
            ],
            [
                'name' => 'Contact Us (Inside About Us)',
                'count' => SiteContent::contact()['email'],
                'updated' => SiteContent::record('contact_us')?->updated_at,
                'edit_url' => route('sectioneditor.contact.edit'),
                'preview_url' => nroute('about') . '#contact',
            ],
            [
                'name' => 'Our Mission & Vision',
                'count' => '2 statements',
                'updated' => SiteContent::record('mission_vision')?->updated_at,
                'edit_url' => route('sectioneditor.mission.edit'),
                'preview_url' => nroute('about') . '#mission-vision',
            ],
            [
                'name' => 'What We Stand For',
                'count' => $standForCount . ' cards',
                'updated' => SiteContent::record('stand_for_cards')?->updated_at,
                'edit_url' => route('sectioneditor.standfor.index'),
                'preview_url' => nroute('about') . '#what-we-stand-for',
            ],
            [
                'name' => 'Editorial Standards',
                'count' => $standardsPointsCount . ' standards',
                'updated' => SiteContent::record('editorial_standards')?->updated_at,
                'edit_url' => route('sectioneditor.standards.edit'),
                'preview_url' => nroute('about') . '#standards',
            ],
            [
                'name' => 'Write for Us (Intro, What We Publish & How It Works)',
                'count' => ($publishCardsCount + $howItWorksCount) . ' cards',
                'updated' => SiteContent::record('write_what_we_publish')?->updated_at
                    ?: SiteContent::record('write_how_it_works')?->updated_at
                    ?: SiteContent::record('write_for_us_intro')?->updated_at,
                'edit_url' => route('sectioneditor.write.index'),
                'preview_url' => nroute('write'),
            ],
        ];

        return view('section-editor.dashboard', compact(
            'u', 'range', 'from', 'to',
            'hasReads', 'readsTotal', 'rLabels', 'rReads', 'rUniq',
            'pagesTotal', 'pagesVisible', 'pagesHidden',
            'teamTotal', 'teamVisible', 'teamHidden',
            'cmsBlocksTotal', 'oppsTotal', 'oppOpen', 'oppClosed',
            'contentChartLabels', 'contentChartVals', 'visibilityDonut',
            'sectionsOverview'
        ));
    }

    /* =====================================================================
     * 2. Policy Pages (Privacy notice, Terms of use, Copyright, etc.)
     * ===================================================================== */
    public function pagesIndex()
    {
        $rows = NahauPage::orderBy('id')->paginate(25);

        return view('section-editor.pages', compact('rows'));
    }

    public function pagesCreate()
    {
        $page = new NahauPage(['visible' => true]);

        return view('section-editor.page-form', compact('page'));
    }

    public function pagesStore(Request $r)
    {
        $d = $r->validate([
            'slug' => 'required|alpha_dash|max:80|unique:nahau_pages,slug',
            'title_en' => 'required|string|max:160',
            'title_sw' => 'nullable|string|max:160',
            'body_en' => 'nullable|string',
            'body_sw' => 'nullable|string',
        ]);

        $page = NahauPage::create([
            'slug' => strtolower(trim($d['slug'])),
            'title_en' => trim($d['title_en']),
            'title_sw' => trim((string) ($d['title_sw'] ?? '')) ?: trim($d['title_en']),
            'body_en' => nclean((string) ($d['body_en'] ?? '')),
            'body_sw' => nclean((string) ($d['body_sw'] ?? '')),
            'visible' => $r->boolean('visible', true),
        ]);

        \App\Nahau\SiteContent::clearCache();
        Audit::log('created', $page, 'Section editor created policy page: ' . $page->title_en);

        return redirect()->route('sectioneditor.pages.index')->with('success', 'Policy page created.');
    }

    public function pagesEdit(int $id)
    {
        $page = NahauPage::findOrFail($id);

        return view('section-editor.page-form', compact('page'));
    }

    public function pagesUpdate(Request $r, int $id)
    {
        $page = NahauPage::findOrFail($id);

        $d = $r->validate([
            'title_en' => 'required|string|max:160',
            'title_sw' => 'nullable|string|max:160',
            'body_en' => 'nullable|string',
            'body_sw' => 'nullable|string',
        ]);

        $page->update([
            'title_en' => trim($d['title_en']),
            'title_sw' => trim((string) ($d['title_sw'] ?? '')) ?: trim($d['title_en']),
            'body_en' => nclean((string) ($d['body_en'] ?? '')),
            'body_sw' => nclean((string) ($d['body_sw'] ?? '')),
        ]);

        \App\Nahau\SiteContent::clearCache();
        Audit::log('updated', $page, 'Section editor updated policy page: ' . $page->title_en);

        return redirect()->route('sectioneditor.pages.index')->with('success', 'Policy page saved.');
    }

    public function pagesDestroy(int $id)
    {
        $page = NahauPage::findOrFail($id);
        if (in_array($page->slug, ['privacy', 'terms', 'copyright'], true)) {
            return back()->with('error', 'Core legal policy pages cannot be deleted — edit them instead.');
        }

        $title = $page->title_en;
        $page->delete();
        \App\Nahau\SiteContent::clearCache();
        Audit::log('deleted', null, 'Section editor deleted policy page: ' . $title);

        return redirect()->route('sectioneditor.pages.index')->with('success', 'Policy page deleted.');
    }

    /* =====================================================================
     * 3. Our Team (Add, Edit, Delete Team Members)
     * ===================================================================== */
    public function teamIndex()
    {
        $rows = NahauTeam::orderBy('sort')->orderBy('id')->paginate(25);

        return view('section-editor.team', compact('rows'));
    }

    public function teamStore(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:120',
            'role' => 'required|string|max:120',
            'sort' => 'nullable|integer|min:0|max:999',
            'photo' => 'nullable|image|max:4096',
        ]);

        $photoPath = null;
        if ($r->hasFile('photo')) {
            $photoPath = imageUpload($r->file('photo'), 'public/uploads/images/nahau/', null, 'team_' . time() . '_' . Str::lower(Str::random(4)));
        }

        $member = NahauTeam::create([
            'name' => trim($d['name']),
            'role' => trim($d['role']),
            'sort' => (int) ($d['sort'] ?? (NahauTeam::max('sort') + 1)),
            'photo' => $photoPath,
            'visible' => 1,
        ]);

        Audit::log('created', $member, 'Section editor added team member: ' . $member->name);

        return redirect()->route('sectioneditor.team.index')->with('success', 'Team member added.');
    }

    public function teamUpdate(Request $r, int $id)
    {
        $member = NahauTeam::findOrFail($id);

        $d = $r->validate([
            'name' => 'required|string|max:120',
            'role' => 'required|string|max:120',
            'sort' => 'nullable|integer|min:0|max:999',
            'photo' => 'nullable|image|max:4096',
        ]);

        $photoPath = $member->photo;
        if ($r->hasFile('photo')) {
            $photoPath = imageUpload($r->file('photo'), 'public/uploads/images/nahau/', $member->photo, 'team_' . $member->id . '_' . time());
        }

        $member->update([
            'name' => trim($d['name']),
            'role' => trim($d['role']),
            'sort' => (int) ($d['sort'] ?? $member->sort ?? 0),
            'photo' => $photoPath,
        ]);

        Audit::log('updated', $member, 'Section editor updated team member: ' . $member->name);

        return redirect()->route('sectioneditor.team.index')->with('success', 'Team member updated.');
    }

    public function teamDestroy(int $id)
    {
        $member = NahauTeam::findOrFail($id);
        $name = $member->name;
        $member->delete();
        Audit::log('deleted', null, 'Section editor removed team member: ' . $name);

        return redirect()->route('sectioneditor.team.index')->with('success', 'Team member removed.');
    }

    /* =====================================================================
     * 4. Contact Us (Inside About Us section & /contact page)
     * ===================================================================== */
    public function contactEdit()
    {
        $contact = SiteContent::contact();

        return view('section-editor.contact', compact('contact'));
    }

    public function contactUpdate(Request $r)
    {
        $d = $r->validate([
            'title' => 'required|string|max:120',
            'description' => 'required|string|max:1000',
            'email' => 'required|email|max:160',
            'location' => 'required|string|max:160',
            'phone' => 'nullable|string|max:60',
        ]);

        SiteContent::put('contact_us', [
            'title' => trim($d['title']),
            'description' => trim($d['description']),
            'email' => trim($d['email']),
            'location' => trim($d['location']),
            'phone' => trim((string) ($d['phone'] ?? '')),
        ]);

        Audit::log('updated', null, 'Section editor updated Contact Us section');

        return redirect()->route('sectioneditor.contact.edit')->with('success', 'Contact Us section updated.');
    }

    /* =====================================================================
     * 5. Our Mission & Vision (Inside About Us section)
     * ===================================================================== */
    public function missionVisionEdit()
    {
        $mv = SiteContent::missionVision();

        return view('section-editor.mission-vision', compact('mv'));
    }

    public function missionVisionUpdate(Request $r)
    {
        $d = $r->validate([
            'vision_title' => 'required|string|max:80',
            'vision_text' => 'required|string|max:1500',
            'mission_title' => 'required|string|max:80',
            'mission_text' => 'required|string|max:1500',
        ]);

        SiteContent::put('mission_vision', [
            'vision_title' => trim($d['vision_title']),
            'vision_text' => trim($d['vision_text']),
            'mission_title' => trim($d['mission_title']),
            'mission_text' => trim($d['mission_text']),
        ]);

        Audit::log('updated', null, 'Section editor updated Mission & Vision');

        return redirect()->route('sectioneditor.mission.edit')->with('success', 'Mission & Vision updated.');
    }

    /* =====================================================================
     * 6. What We Stand For Cards (Inside About Us section)
     * ===================================================================== */
    public function standForIndex()
    {
        $cards = SiteContent::standForCards();

        return view('section-editor.what-we-stand-for', compact('cards'));
    }

    public function standForStore(Request $r)
    {
        $d = $r->validate([
            'title' => 'required|string|max:120',
            'content' => 'required|string|max:1000',
        ]);

        $cards = SiteContent::standForCards();
        $cards[] = [
            'id' => SiteContent::newCardId($d['title']),
            'title' => trim($d['title']),
            'content' => trim($d['content']),
        ];

        SiteContent::put('stand_for_cards', ['cards' => array_values($cards)]);
        Audit::log('created', null, 'Section editor added What We Stand For card: ' . trim($d['title']));

        return redirect()->route('sectioneditor.standfor.index')->with('success', 'Card added to "What we stand for".');
    }

    public function standForUpdate(Request $r, string $cardId)
    {
        $d = $r->validate([
            'title' => 'required|string|max:120',
            'content' => 'required|string|max:1000',
        ]);

        $cards = SiteContent::standForCards();
        $found = false;
        foreach ($cards as &$card) {
            if (($card['id'] ?? '') === $cardId) {
                $card['title'] = trim($d['title']);
                $card['content'] = trim($d['content']);
                $found = true;
                break;
            }
        }
        unset($card);
        abort_unless($found, 404);

        SiteContent::put('stand_for_cards', ['cards' => array_values($cards)]);
        Audit::log('updated', null, 'Section editor updated What We Stand For card: ' . trim($d['title']));

        return redirect()->route('sectioneditor.standfor.index')->with('success', 'Card updated.');
    }

    public function standForDestroy(string $cardId)
    {
        $cards = SiteContent::standForCards();
        $filtered = array_values(array_filter($cards, fn ($c) => ($c['id'] ?? '') !== $cardId));

        SiteContent::put('stand_for_cards', ['cards' => $filtered]);
        Audit::log('deleted', null, 'Section editor removed What We Stand For card: ' . $cardId);

        return redirect()->route('sectioneditor.standfor.index')->with('success', 'Card removed.');
    }

    /* =====================================================================
     * 7. Editorial Standards (About Us #standards + /editorial-standards)
     * ===================================================================== */
    public function editorialStandardsEdit()
    {
        $standards = SiteContent::editorialStandards();

        return view('section-editor.editorial-standards', compact('standards'));
    }

    public function editorialStandardsUpdate(Request $r)
    {
        $d = $r->validate([
            'title' => 'required|string|max:120',
            'intro' => 'required|string|max:1200',
            'points' => 'nullable|array',
            'points.*' => 'nullable|string|max:600',
            'full_body_en' => 'nullable|string',
            'full_body_sw' => 'nullable|string',
        ]);

        $points = array_values(array_filter(
            array_map(fn ($p) => trim((string) $p), $d['points'] ?? []),
            fn ($p) => $p !== ''
        ));

        $rawBody = trim(strip_tags((string) ($d['full_body_en'] ?? '')));
        $paragraphs = array_values(array_filter(
            array_map('trim', preg_split('/\R{2,}/', $rawBody) ?: []),
            fn ($p) => $p !== ''
        ));
        $fullEn = ! empty($paragraphs)
            ? implode("\n", array_map(fn ($p) => '<p>' . nl2br(e($p), false) . '</p>', $paragraphs))
            : '<p>' . e(trim($d['intro'])) . '</p>';

        SiteContent::put('editorial_standards', [
            'title' => trim($d['title']),
            'intro' => trim($d['intro']),
            'points' => $points,
            'full_body_en' => $fullEn,
            'full_body_sw' => '',
        ]);

        // Keep full /editorial-standards policy page in sync
        NahauPage::updateOrCreate(
            ['slug' => 'editorial-standards'],
            [
                'title_en' => trim($d['title']),
                'title_sw' => trim($d['title']),
                'body_en' => $fullEn,
                'body_sw' => $fullEn,
                'visible' => 1,
            ]
        );

        Audit::log('updated', null, 'Section editor updated Editorial Standards');

        return redirect()->route('sectioneditor.standards.edit')->with('success', 'Editorial Standards updated.');
    }

    /* =====================================================================
     * 8. Write for Us (Intro Banner, What We Publish Cards, How It Works Cards)
     * ===================================================================== */
    public function writeForUsIndex(Request $r)
    {
        $tab = in_array($r->query('tab'), ['intro', 'publish', 'steps'], true) ? $r->query('tab') : 'intro';
        $intro = SiteContent::writeIntro();
        $publishCards = SiteContent::whatWePublishCards();
        $stepsCards = SiteContent::howItWorksCards();

        return view('section-editor.write-for-us', compact('tab', 'intro', 'publishCards', 'stepsCards'));
    }

    public function writeIntroUpdate(Request $r)
    {
        $d = $r->validate([
            'eyebrow' => 'required|string|max:80',
            'headline' => 'required|string|max:200',
            'paragraph_1' => 'required|string|max:1500',
            'paragraph_2' => 'nullable|string|max:1500',
            'cta_label' => 'nullable|string|max:80',
        ]);

        SiteContent::put('write_for_us_intro', [
            'eyebrow' => trim($d['eyebrow']),
            'headline' => trim($d['headline']),
            'paragraph_1' => trim($d['paragraph_1']),
            'paragraph_2' => trim((string) ($d['paragraph_2'] ?? '')),
            'cta_label' => trim((string) ($d['cta_label'] ?? '')),
        ]);

        Audit::log('updated', null, 'Section editor updated Write for Us intro copy');

        return redirect()->route('sectioneditor.write.index', ['tab' => 'intro'])->with('success', 'Write for Us intro updated.');
    }

    public function whatWePublishStore(Request $r)
    {
        $d = $r->validate([
            'title' => 'required|string|max:120',
            'content' => 'required|string|max:1000',
            'length' => 'nullable|string|max:80',
        ]);

        $cards = SiteContent::whatWePublishCards();
        $cards[] = [
            'id' => SiteContent::newCardId($d['title']),
            'title' => trim($d['title']),
            'content' => trim($d['content']),
            'length' => trim((string) ($d['length'] ?? '')),
        ];

        SiteContent::put('write_what_we_publish', ['cards' => array_values($cards)]);
        Audit::log('created', null, 'Section editor added What We Publish card: ' . trim($d['title']));

        return redirect()->route('sectioneditor.write.index', ['tab' => 'publish'])->with('success', 'Card added to "What we publish".');
    }

    public function whatWePublishUpdate(Request $r, string $cardId)
    {
        $d = $r->validate([
            'title' => 'required|string|max:120',
            'content' => 'required|string|max:1000',
            'length' => 'nullable|string|max:80',
        ]);

        $cards = SiteContent::whatWePublishCards();
        $found = false;
        foreach ($cards as &$card) {
            if (($card['id'] ?? '') === $cardId) {
                $card['title'] = trim($d['title']);
                $card['content'] = trim($d['content']);
                $card['length'] = trim((string) ($d['length'] ?? ''));
                $found = true;
                break;
            }
        }
        unset($card);
        abort_unless($found, 404);

        SiteContent::put('write_what_we_publish', ['cards' => array_values($cards)]);
        Audit::log('updated', null, 'Section editor updated What We Publish card: ' . trim($d['title']));

        return redirect()->route('sectioneditor.write.index', ['tab' => 'publish'])->with('success', 'Card updated.');
    }

    public function whatWePublishDestroy(string $cardId)
    {
        $cards = SiteContent::whatWePublishCards();
        $filtered = array_values(array_filter($cards, fn ($c) => ($c['id'] ?? '') !== $cardId));

        SiteContent::put('write_what_we_publish', ['cards' => $filtered]);
        Audit::log('deleted', null, 'Section editor removed What We Publish card: ' . $cardId);

        return redirect()->route('sectioneditor.write.index', ['tab' => 'publish'])->with('success', 'Card removed.');
    }

    public function howItWorksStore(Request $r)
    {
        $d = $r->validate([
            'title' => 'required|string|max:120',
            'content' => 'required|string|max:1000',
        ]);

        $cards = SiteContent::howItWorksCards();
        $cards[] = [
            'id' => SiteContent::newCardId($d['title']),
            'title' => trim($d['title']),
            'content' => trim($d['content']),
        ];

        SiteContent::put('write_how_it_works', ['cards' => array_values($cards)]);
        Audit::log('created', null, 'Section editor added How It Works step: ' . trim($d['title']));

        return redirect()->route('sectioneditor.write.index', ['tab' => 'steps'])->with('success', 'Step card added to "How it works".');
    }

    public function howItWorksUpdate(Request $r, string $cardId)
    {
        $d = $r->validate([
            'title' => 'required|string|max:120',
            'content' => 'required|string|max:1000',
        ]);

        $cards = SiteContent::howItWorksCards();
        $found = false;
        foreach ($cards as &$card) {
            if (($card['id'] ?? '') === $cardId) {
                $card['title'] = trim($d['title']);
                $card['content'] = trim($d['content']);
                $found = true;
                break;
            }
        }
        unset($card);
        abort_unless($found, 404);

        SiteContent::put('write_how_it_works', ['cards' => array_values($cards)]);
        Audit::log('updated', null, 'Section editor updated How It Works step: ' . trim($d['title']));

        return redirect()->route('sectioneditor.write.index', ['tab' => 'steps'])->with('success', 'Step card updated.');
    }

    public function howItWorksDestroy(string $cardId)
    {
        $cards = SiteContent::howItWorksCards();
        $filtered = array_values(array_filter($cards, fn ($c) => ($c['id'] ?? '') !== $cardId));

        SiteContent::put('write_how_it_works', ['cards' => $filtered]);
        Audit::log('deleted', null, 'Section editor removed How It Works step: ' . $cardId);

        return redirect()->route('sectioneditor.write.index', ['tab' => 'steps'])->with('success', 'Step card removed.');
    }

    /* =====================================================================
     * 9. Homepage "New Story Chapters" Spotlight & Chapter Notifications
     * ===================================================================== */
    public static function seenChapterIds(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        $data = SiteContent::get('se_seen_chapters_' . $userId, []);
        $ids = is_array($data['ids'] ?? null) ? $data['ids'] : [];

        return array_values(array_unique(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)));
    }

    public static function markChaptersSeen(int $userId, array $newsIds): void
    {
        if ($userId <= 0) {
            return;
        }
        $clean = array_values(array_filter(array_map('intval', $newsIds), fn ($id) => $id > 0));
        if (empty($clean)) {
            return;
        }
        $merged = array_values(array_unique(array_merge(self::seenChapterIds($userId), $clean)));
        SiteContent::put('se_seen_chapters_' . $userId, ['ids' => $merged], $userId);
    }

    public static function unreadChapterGroupsForUser(int $userId): array
    {
        if ($userId <= 0 || ! Schema::hasTable('news') || ! Schema::hasTable('nahau_story_meta')) {
            return [];
        }

        $seen = array_flip(self::seenChapterIds($userId));
        $rows = \App\Nahau\Stories::query(true)
            ->whereIn('newscategories.slug', ['fiction', 'relationships', 'african-heroes'])
            ->reorder()
            ->orderByDesc('news.id')
            ->get();

        $groups = [];
        foreach ($rows as $ch) {
            $id = (int) $ch->id;
            if (isset($seen[$id])) {
                continue;
            }
            $storyKey = $ch->series_id ? ('series:' . $ch->series_id) : ('news:' . $ch->id);
            if (! isset($groups[$storyKey])) {
                $groups[$storyKey] = [
                    'story_key' => $storyKey,
                    'series_id' => $ch->series_id ? (int) $ch->series_id : null,
                    'title' => \App\Nahau\Stories::title($ch),
                    'section' => nsection($ch->section, 'name', 'en'),
                    'section_slug' => (string) $ch->section,
                    'author' => \App\Nahau\Stories::authorName($ch),
                    'cover' => nimage($ch),
                    'latest_date' => $ch->date ? \Illuminate\Support\Carbon::parse($ch->date)->format('d M Y') : '',
                    'latest_human' => $ch->date ? \Illuminate\Support\Carbon::parse($ch->date)->diffForHumans() : 'Published',
                    'chapters' => [],
                ];
            }

            $chSlug = $ch->slug ?: Str::slug($ch->title) . '-' . $ch->id;
            $groups[$storyKey]['chapters'][] = [
                'id' => $id,
                'chapter_no' => (int) ($ch->chapter_no ?: 1),
                'title' => (string) $ch->title,
                'date' => $ch->date ? \Illuminate\Support\Carbon::parse($ch->date)->format('d M Y') : '',
                'human_date' => $ch->date ? \Illuminate\Support\Carbon::parse($ch->date)->diffForHumans() : 'Published',
                'read_url' => nroute('read', ['slug' => $chSlug]),
            ];
        }

        return array_values($groups);
    }

    public static function unreadNotificationsCount(int $userId): int
    {
        if ($userId <= 0 || ! Schema::hasTable('news') || ! Schema::hasTable('nahau_story_meta')) {
            return 0;
        }
        $seen = self::seenChapterIds($userId);
        $q = \App\Nahau\Stories::query(true)
            ->whereIn('newscategories.slug', ['fiction', 'relationships', 'african-heroes']);
        if (! empty($seen)) {
            $q->whereNotIn('news.id', $seen);
        }

        return (int) $q->count();
    }

    protected function publishedStoriesCatalog(): array
    {
        $catalog = \App\Nahau\Stories::inCatalog()
            ->whereIn('newscategories.slug', ['fiction', 'relationships', 'african-heroes'])
            ->reorder()
            ->orderByDesc('news.id')
            ->get();

        $out = [];
        foreach ($catalog as $st) {
            $key = $st->series_id ? ('series:' . $st->series_id) : ('news:' . $st->id);
            if ($st->series_id) {
                $chapterRows = \App\Nahau\Stories::query(true)
                    ->where('m.series_id', $st->series_id)
                    ->reorder('m.chapter_no')
                    ->orderBy('news.id')
                    ->get();
            } else {
                $chapterRows = collect([$st]);
            }

            if ($chapterRows->isEmpty()) {
                continue;
            }

            $chapters = [];
            foreach ($chapterRows as $idx => $ch) {
                $chSlug = $ch->slug ?: Str::slug($ch->title) . '-' . $ch->id;
                $chapters[] = [
                    'id' => (int) $ch->id,
                    'chapter_no' => (int) ($ch->chapter_no ?: ($idx + 1)),
                    'title' => (string) $ch->title,
                    'slug' => $chSlug,
                    'read_url' => nroute('read', ['slug' => $chSlug]),
                    'date' => $ch->date ? \Illuminate\Support\Carbon::parse($ch->date)->format('d M Y') : '',
                ];
            }

            $out[$key] = [
                'key' => $key,
                'series_id' => $st->series_id ? (int) $st->series_id : null,
                'news_id' => (int) $st->id,
                'title' => \App\Nahau\Stories::title($st),
                'section' => nsection($st->section, 'name', 'en'),
                'section_slug' => (string) $st->section,
                'author' => \App\Nahau\Stories::authorName($st),
                'default_description' => Str::words(trim(strip_tags((string) ($st->series_description ?: ($st->dek ?: ($st->summary ?: $st->description))))), 68, ''),
                'story_url' => \App\Nahau\Stories::url($st),
                'chapters' => $chapters,
            ];
        }

        return $out;
    }

    public function newChaptersEdit(Request $r)
    {
        $catalog = $this->publishedStoriesCatalog();
        $items = SiteContent::newStoryChaptersList();

        $editId = trim((string) $r->query('edit', ''));
        $reqStory = trim((string) $r->query('story', ''));
        $reqChapter = (int) $r->query('chapter', 0);
        $fromNotification = false;

        $editingItem = null;
        if ($editId !== '') {
            foreach ($items as $it) {
                if (($it['id'] ?? '') === $editId) {
                    $editingItem = $it;
                    break;
                }
            }
        }

        if ($editingItem) {
            $selectedKey = isset($catalog[$editingItem['story_key']]) ? $editingItem['story_key'] : '';
            $prefillChapterIds = array_values(array_slice(array_map('intval', $editingItem['chapter_ids'] ?? []), 0, 3));
            $prefillDescription = (string) ($editingItem['description'] ?? '');
        } elseif ($reqStory !== '' && isset($catalog[$reqStory])) {
            $selectedKey = $reqStory;
            $validIds = collect($catalog[$reqStory]['chapters'])->pluck('id')->map(fn ($id) => (int) $id)->all();
            if ($reqChapter > 0 && in_array($reqChapter, $validIds, true)) {
                $prefillChapterIds = [$reqChapter];
                $fromNotification = true;
            } else {
                $prefillChapterIds = [];
            }
            $prefillDescription = $catalog[$reqStory]['default_description'] ?? '';
        } else {
            // Do NOT auto-select any story or chapter when opening the Add form
            $selectedKey = '';
            $prefillChapterIds = [];
            $prefillDescription = '';
        }

        // Enrich published spotlights list with live story title, section, and chapter labels for clean management table
        $enrichedItems = [];
        foreach ($items as $idx => $it) {
            $st = $catalog[$it['story_key']] ?? null;
            $chMap = $st ? collect($st['chapters'])->keyBy('id') : collect();
            $chList = [];
            foreach ($it['chapter_ids'] as $cid) {
                $found = $chMap->get((int) $cid);
                if ($found) {
                    $chList[] = $found;
                }
            }
            $enrichedItems[] = [
                'id' => $it['id'],
                'slot' => $idx + 1,
                'story_key' => $it['story_key'],
                'story_title' => $st ? $st['title'] : 'Published Story',
                'section' => $st ? $st['section'] : '',
                'author' => $st ? $st['author'] : '',
                'description' => $it['description'],
                'chapter_ids' => $it['chapter_ids'],
                'chapters' => $chList,
            ];
        }

        return view('section-editor.new-chapters', [
            'catalog' => $catalog,
            'items' => $enrichedItems,
            'editingItem' => $editingItem,
            'saved' => $editingItem ?: SiteContent::newStoryChapters(),
            'selectedKey' => $selectedKey,
            'prefillChapterIds' => $prefillChapterIds,
            'prefillDescription' => $prefillDescription,
            'fromNotification' => $fromNotification,
            'maxSpotlights' => 3,
        ]);
    }

    protected function validateAndResolveSpotlight(Request $r, array $catalog): array
    {
        $rawIds = array_values(array_filter(
            (array) $r->input('chapter_ids', []),
            fn ($v) => $v !== null && $v !== ''
        ));
        $r->merge(['chapter_ids' => $rawIds]);

        $d = $r->validate([
            'item_id' => 'nullable|string|max:64',
            'story_key' => 'required|string|max:40',
            'description' => [
                'required',
                'string',
                'max:1200',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $words = preg_split('/\s+/u', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY);
                    if (is_array($words) && count($words) > 50) {
                        $fail('The Attractive Book Description must not exceed 50 words (currently ' . count($words) . ' words).');
                    }
                },
            ],
            'chapter_ids' => 'required|array|min:1|max:3',
            'chapter_ids.*' => 'required|integer|distinct',
        ], [
            'story_key.required' => 'Please choose a published story.',
            'description.required' => 'Please write an attractive description to draw readers in.',
            'chapter_ids.required' => 'Please choose at least 1 chapter (up to 3 chapters at once).',
            'chapter_ids.max' => 'You can feature up to 3 chapters at once.',
            'chapter_ids.*.distinct' => 'Please choose different chapters in each dropdown slot.',
        ]);

        if (! isset($catalog[$d['story_key']])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'story_key' => 'Please choose a live story published and visible by the Editor-in-Chief.',
            ]);
        }

        $chosen = $catalog[$d['story_key']];
        $validChapterIds = collect($chosen['chapters'])->pluck('id')->map(fn ($id) => (int) $id)->all();
        $pickedIds = array_values(array_slice(
            array_filter(array_map('intval', $d['chapter_ids']), fn ($id) => in_array($id, $validChapterIds, true)),
            0,
            3
        ));

        if (empty($pickedIds)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'chapter_ids' => 'Selected chapters must belong to the chosen published story.',
            ]);
        }

        return [
            'item_id' => trim((string) ($d['item_id'] ?? '')),
            'chosen' => $chosen,
            'description' => trim($d['description']),
            'chapter_ids' => $pickedIds,
        ];
    }

    public function newChaptersStore(Request $r)
    {
        $catalog = $this->publishedStoriesCatalog();
        $resolved = $this->validateAndResolveSpotlight($r, $catalog);
        $items = SiteContent::newStoryChaptersList();

        if (count($items) >= 3) {
            return back()->withInput()->withErrors([
                'story_key' => 'Maximum 3 New Story Chapters spotlights are already published. Please edit or delete an existing one first.',
            ]);
        }

        $chosen = $resolved['chosen'];
        $items[] = [
            'id' => SiteContent::newCardId('nsc-' . $chosen['title']),
            'story_key' => $chosen['key'],
            'series_id' => $chosen['series_id'],
            'news_id' => $chosen['news_id'],
            'description' => $resolved['description'],
            'chapter_ids' => $resolved['chapter_ids'],
        ];

        SiteContent::put('home_new_story_chapters', ['items' => array_values(array_slice($items, 0, 3))]);
        self::markChaptersSeen((int) auth()->id(), $resolved['chapter_ids']);
        Audit::log('created', null, 'Section editor added New Story Chapters spotlight: ' . $chosen['title'] . ' (' . count($resolved['chapter_ids']) . ' chapters)');

        return redirect()->route('sectioneditor.newchapters.edit')->with('success', 'New Story Chapters spotlight published to the homepage carousel!');
    }

    public function newChaptersUpdate(Request $r)
    {
        $catalog = $this->publishedStoriesCatalog();
        $resolved = $this->validateAndResolveSpotlight($r, $catalog);
        $items = SiteContent::newStoryChaptersList();
        $chosen = $resolved['chosen'];
        $itemId = $resolved['item_id'];

        $payload = [
            'id' => $itemId !== '' ? $itemId : SiteContent::newCardId('nsc-' . $chosen['title']),
            'story_key' => $chosen['key'],
            'series_id' => $chosen['series_id'],
            'news_id' => $chosen['news_id'],
            'description' => $resolved['description'],
            'chapter_ids' => $resolved['chapter_ids'],
        ];

        $updated = false;
        if ($itemId !== '') {
            foreach ($items as $idx => $it) {
                if (($it['id'] ?? '') === $itemId) {
                    $items[$idx] = $payload;
                    $updated = true;
                    break;
                }
            }
        }

        if (! $updated) {
            if (count($items) >= 3) {
                return back()->withInput()->withErrors([
                    'story_key' => 'Maximum 3 New Story Chapters spotlights are already published. Please edit or delete an existing one first.',
                ]);
            }
            $items[] = $payload;
        }

        SiteContent::put('home_new_story_chapters', ['items' => array_values(array_slice($items, 0, 3))]);
        self::markChaptersSeen((int) auth()->id(), $resolved['chapter_ids']);

        Audit::log('updated', null, 'Section editor updated New Story Chapters spotlight: ' . $chosen['title'] . ' (' . count($resolved['chapter_ids']) . ' chapters)');

        return redirect()->route('sectioneditor.newchapters.edit')->with('success', $updated
            ? 'New Story Chapters spotlight updated and live on the homepage!'
            : 'New Story Chapters spotlight published to the homepage carousel!');
    }

    public function newChaptersDestroy(string $itemId)
    {
        $items = SiteContent::newStoryChaptersList();
        $remaining = array_values(array_filter($items, fn ($it) => ($it['id'] ?? '') !== $itemId));

        if (empty($remaining)) {
            if (Schema::hasTable('nahau_site_sections')) {
                NahauSiteSection::where('key', 'home_new_story_chapters')->delete();
                SiteContent::clearCache();
            }
        } else {
            SiteContent::put('home_new_story_chapters', ['items' => $remaining]);
        }

        Audit::log('deleted', null, 'Section editor removed one New Story Chapters spotlight: ' . $itemId);

        return redirect()->route('sectioneditor.newchapters.edit')->with('success', 'Spotlight removed from the homepage carousel.');
    }

    public function newChaptersClear()
    {
        if (Schema::hasTable('nahau_site_sections')) {
            NahauSiteSection::where('key', 'home_new_story_chapters')->delete();
            SiteContent::clearCache();
        }
        Audit::log('deleted', null, 'Section editor removed all New Story Chapters spotlights from homepage');

        return redirect()->route('sectioneditor.newchapters.edit')->with('success', 'All New Story Chapters spotlights removed from the homepage.');
    }

    /* =====================================================================
     * 9b. Homepage "Explore our sections" Cards (Fiction, Relationships, Jobs, African Heroes)
     * ===================================================================== */
    public function exploreSectionsEdit()
    {
        $explore = SiteContent::exploreSections('en');

        return view('section-editor.explore-sections', compact('explore'));
    }

    public function exploreSectionsUpdate(Request $r)
    {
        $sectionKeys = array_keys((array) config('nahau.sections', []));

        $rules = [
            'heading' => 'required|string|max:120',
            'visible' => 'nullable|boolean',
            'cards' => 'required|array',
        ];
        foreach ($sectionKeys as $k) {
            $rules["cards.{$k}.title"] = 'required|string|max:80';
            $rules["cards.{$k}.tagline"] = 'required|string|max:160';
            $rules["cards.{$k}.intro"] = 'required|string|max:400';
            $rules["cards.{$k}.visible"] = 'nullable|boolean';
        }

        $d = $r->validate($rules);

        $cardsPayload = [];
        foreach ($sectionKeys as $k) {
            $c = $d['cards'][$k] ?? [];
            $cardsPayload[$k] = [
                'title' => trim((string) ($c['title'] ?? '')),
                'tagline' => trim((string) ($c['tagline'] ?? '')),
                'intro' => trim((string) ($c['intro'] ?? '')),
                'visible' => $r->boolean("cards.{$k}.visible"),
            ];
        }

        SiteContent::put('explore_sections', [
            'visible' => $r->boolean('visible'),
            'heading' => trim($d['heading']),
            'cards' => $cardsPayload,
        ]);

        Audit::log('updated', null, 'Section editor updated Explore our sections homepage cards');

        return redirect()->route('sectioneditor.explore.edit')->with('success', '"Explore our sections" updated on the homepage.');
    }

    public function notificationsIndex()
    {
        $groups = self::unreadChapterGroupsForUser((int) auth()->id());
        $totalUnread = array_sum(array_map(fn ($g) => count($g['chapters']), $groups));

        return view('section-editor.notifications', [
            'groups' => $groups,
            'totalUnread' => $totalUnread,
        ]);
    }

    public function notificationMarkReviewed(Request $r, int $news)
    {
        $uid = (int) auth()->id();
        self::markChaptersSeen($uid, [$news]);

        if ($r->boolean('publish')) {
            $ch = \App\Nahau\Stories::query(true)
                ->where('news.id', $news)
                ->first();

            if ($ch) {
                $storyKey = $ch->series_id ? ('series:' . $ch->series_id) : ('news:' . $ch->id);

                return redirect()
                    ->route('sectioneditor.newchapters.edit', ['story' => $storyKey, 'chapter' => $news])
                    ->with('success', 'Chapter loaded and ready to publish on the homepage.');
            }

            return redirect()
                ->route('sectioneditor.notifications.index')
                ->with('success', 'Notification reviewed.');
        }

        return redirect()
            ->route('sectioneditor.notifications.index')
            ->with('success', 'Notification reviewed and dismissed.');
    }

    public function notificationsClearAll()
    {
        $uid = (int) auth()->id();
        $groups = self::unreadChapterGroupsForUser($uid);
        $ids = [];
        foreach ($groups as $g) {
            foreach ($g['chapters'] as $ch) {
                $ids[] = (int) $ch['id'];
            }
        }
        self::markChaptersSeen($uid, $ids);

        return redirect()
            ->route('sectioneditor.notifications.index')
            ->with('success', 'All chapter notifications cleared.');
    }

    /* =====================================================================
     * 10. Jobs & Opportunities (Ready for next Job Creation step)
     * ===================================================================== */
    public function opportunitiesIndex()
    {
        $rows = NahauOpportunity::orderByDesc('id')->paginate(25);

        return view('section-editor.opportunities', compact('rows'));
    }
}

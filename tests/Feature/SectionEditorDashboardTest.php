<?php

namespace Tests\Feature;

use App\Models\NahauPage;
use App\Models\NahauSiteSection;
use App\Models\NahauTeam;
use App\Models\Role;
use App\Models\User;
use App\Nahau\SiteContent;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SectionEditorDashboardTest extends TestCase
{
    private function makeSectionEditor(): User
    {
        $role = Role::where('slug', 'section-editor')->firstOrFail();
        $ts = time() . '_' . rand(100, 999);
        $u = User::forceCreate([
            'first_name' => 'Sam',
            'last_name' => 'Editor',
            'user_name' => 'se_' . $ts,
            'email' => 'se_' . $ts . '@nahau.test',
            'password' => Hash::make('Secret123!'),
            'user_type' => '2',
            'is_active' => 1,
            'is_approve' => 1,
        ]);
        $u->roles()->sync([$role->id]);

        return $u;
    }

    public function test_section_editor_uses_sectioneditor_url_has_no_story_creation_and_has_real_graphs(): void
    {
        $se = $this->makeSectionEditor();
        try {
            // 1. Visiting /admin redirects section-editor to /sectioneditor
            $this->actingAs($se, 'web')->get('/admin')->assertRedirect(route('sectioneditor.dashboard'));

            // 2. Story creation routes are strictly blocked (403/404)
            $this->assertContains($this->actingAs($se, 'web')->get('/admin/stories')->getStatusCode(), [403, 404]);
            $this->assertContains($this->actingAs($se, 'web')->get('/admin/stories/studio')->getStatusCode(), [403, 404]);

            // 3. Dashboard loads under /sectioneditor with graphs and zero story creation links
            $res = $this->actingAs($se, 'web')->get('/sectioneditor');
            $res->assertOk();
            $html = $res->getContent();
            $this->assertStringContainsString('seReadsChart', $html);
            $this->assertStringContainsString('seContentChart', $html);
            $this->assertStringContainsString('seVisDonut', $html);
            $this->assertStringContainsString('seOppGauge', $html);
            $this->assertStringContainsString('/sectioneditor/pages', $html);
            $this->assertStringContainsString('/sectioneditor/team', $html);
            $this->assertStringContainsString('/sectioneditor/contact', $html);
            $this->assertStringContainsString('/sectioneditor/mission-vision', $html);
            $this->assertStringContainsString('/sectioneditor/what-we-stand-for', $html);
            $this->assertStringContainsString('/sectioneditor/editorial-standards', $html);
            $this->assertStringContainsString('/sectioneditor/write-for-us', $html);
            $this->assertStringNotContainsString('/admin/stories', $html);
            $this->assertStringNotContainsString('Hadithi mpya', $html);
        } finally {
            $se->roles()->detach();
            $se->delete();
        }
    }

    public function test_section_editor_can_manage_all_site_sections_and_changes_reflect_publicly(): void
    {
        $se = $this->makeSectionEditor();

        // Snapshot existing site sections so test leaves DB 100% clean
        $backupKeys = [
            'contact_us', 'mission_vision', 'stand_for_cards',
            'editorial_standards', 'write_for_us_intro',
            'write_what_we_publish', 'write_how_it_works',
        ];
        $backups = NahauSiteSection::whereIn('key', $backupKeys)->get()->keyBy('key');
        $origPrivacy = NahauPage::where('slug', 'privacy')->first();
        $origPrivacyBody = $origPrivacy?->body_en;
        $origStandardsPage = NahauPage::where('slug', 'editorial-standards')->first();
        $createdTeamId = null;

        try {
            // 1. Verify EVERY Section Editor GET screen renders 200 OK with zero Blade errors
            foreach ([
                '/sectioneditor/pages',
                '/sectioneditor/pages/create',
                '/sectioneditor/team',
                '/sectioneditor/contact',
                '/sectioneditor/mission-vision',
                '/sectioneditor/what-we-stand-for',
                '/sectioneditor/editorial-standards',
                '/sectioneditor/write-for-us',
                '/sectioneditor/write-for-us?tab=publish',
                '/sectioneditor/write-for-us?tab=steps',
                '/sectioneditor/opportunities',
            ] as $url) {
                $this->actingAs($se, 'web')->get($url)->assertOk();
            }

            // 1b. Policy pages: edit Privacy notice
            if ($origPrivacy) {
                $this->actingAs($se, 'web')->get('/sectioneditor/pages/' . $origPrivacy->id . '/edit')->assertOk();
                $this->actingAs($se, 'web')->put('/sectioneditor/pages/' . $origPrivacy->id, [
                    'title_en' => $origPrivacy->title_en,
                    'title_sw' => $origPrivacy->title_sw,
                    'body_en' => '<p>Updated privacy policy text by section editor.</p>',
                ])->assertRedirect(route('sectioneditor.pages.index'));
                $this->get('/privacy')->assertOk()->assertSee('Updated privacy policy text by section editor.');
            }

            // 2. Our Team: add & edit member
            $this->actingAs($se, 'web')->post('/sectioneditor/team', [
                'name' => 'Amina QA Editor',
                'role' => 'Managing Editor',
                'sort' => 99,
            ])->assertRedirect(route('sectioneditor.team.index'));
            $member = NahauTeam::where('name', 'Amina QA Editor')->firstOrFail();
            $createdTeamId = $member->id;

            $this->actingAs($se, 'web')->put('/sectioneditor/team/' . $member->id, [
                'name' => 'Amina QA Senior',
                'role' => 'Senior Managing Editor',
                'sort' => 99,
            ])->assertRedirect(route('sectioneditor.team.index'));

            // 3. Contact Us inside About Us
            $this->actingAs($se, 'web')->put('/sectioneditor/contact', [
                'title' => 'Contact Nahau Desk',
                'description' => 'Reach our editorial desk anytime.',
                'email' => 'desk@nahauafrica.com',
                'location' => 'Arusha, Tanzania',
            ])->assertRedirect(route('sectioneditor.contact.edit'));

            // 4. Our Mission & Vision inside About Us
            $this->actingAs($se, 'web')->put('/sectioneditor/mission-vision', [
                'vision_title' => 'Our Vision',
                'vision_text' => 'Connecting every African storyteller globally.',
                'mission_title' => 'Our Mission',
                'mission_text' => 'Publishing unforgettable authentic African voices.',
            ])->assertRedirect(route('sectioneditor.mission.edit'));

            // 5. What We Stand For cards: add & edit card
            $this->actingAs($se, 'web')->post('/sectioneditor/what-we-stand-for', [
                'title' => 'Ubuntu Spirit',
                'content' => 'Uplifting communities through shared storytelling.',
            ])->assertRedirect(route('sectioneditor.standfor.index'));

            // 6. Editorial Standards
            $this->actingAs($se, 'web')->put('/sectioneditor/editorial-standards', [
                'title' => 'Editorial standards',
                'intro' => 'Every piece is verified with journalistic precision.',
                'points' => ['Transparent labelling of every story.', 'Open corrections policy for readers.'],
                'full_body_en' => '<p>Complete Nahau Editorial Standards document.</p>',
            ])->assertRedirect(route('sectioneditor.standards.edit'));

            // Verify ALL About Us updates appear live on /about and /editorial-standards
            $aboutRes = $this->get('/about');
            $aboutRes->assertOk()
                ->assertSee('Amina QA Senior')
                ->assertSee('Senior Managing Editor')
                ->assertSee('Contact Nahau Desk')
                ->assertSee('desk@nahauafrica.com')
                ->assertSee('Connecting every African storyteller globally.')
                ->assertSee('Publishing unforgettable authentic African voices.')
                ->assertSee('Ubuntu Spirit')
                ->assertSee('Every piece is verified with journalistic precision.')
                ->assertSee('Transparent labelling of every story.');

            $this->get('/editorial-standards')->assertOk()->assertSee('Complete Nahau Editorial Standards document.');

            // 7. Write for Us: Intro (before "Send us your story"), What we publish cards, How it works cards
            $this->actingAs($se, 'web')->put('/sectioneditor/write-for-us/intro', [
                'eyebrow' => 'Write for us',
                'headline' => 'Your story could find its home here.',
                'paragraph_1' => 'Do you have a short story, a personal experience, a working-life lesson, or the story of someone whose contribution deserves recognition? Nahau Africa welcomes original writing that brings African experiences and imagination to life.',
                'paragraph_2' => 'We look for a clear voice, thoughtful storytelling, and respect for the people represented. You do not need to be an established author. You need a story worth sharing and the willingness to develop it with care.',
                'cta_label' => 'Send us your story',
            ])->assertRedirect(route('sectioneditor.write.index', ['tab' => 'intro']));

            $this->actingAs($se, 'web')->post('/sectioneditor/write-for-us/publish-cards', [
                'title' => 'Culture & Heritage',
                'content' => 'Timeless essays exploring African traditions and modern identity.',
                'length' => '1,000–2,500 words',
            ])->assertRedirect(route('sectioneditor.write.index', ['tab' => 'publish']));

            $this->actingAs($se, 'web')->post('/sectioneditor/write-for-us/steps', [
                'title' => 'Celebrate & Share',
                'content' => 'We feature your published story across our reader community.',
            ])->assertRedirect(route('sectioneditor.write.index', ['tab' => 'steps']));

            $writeRes = $this->get('/write-for-us');
            $writeRes->assertOk()
                ->assertSee('Your story could find its home here.')
                ->assertSee('Culture &amp; Heritage', false)
                ->assertSee('1,000–2,500 words')
                ->assertSee('Celebrate &amp; Share', false)
                ->assertSee('We feature your published story across our reader community.');
        } finally {
            // Restore original DB state cleanly
            if ($createdTeamId) {
                NahauTeam::where('id', $createdTeamId)->delete();
            }
            if ($origPrivacy) {
                $origPrivacy->update(['body_en' => $origPrivacyBody]);
            }
            if ($origStandardsPage) {
                $origStandardsPage->save();
            } else {
                NahauPage::where('slug', 'editorial-standards')->delete();
            }
            foreach ($backupKeys as $k) {
                if (isset($backups[$k])) {
                    NahauSiteSection::updateOrCreate(['key' => $k], ['data' => $backups[$k]->data, 'updated_by' => $backups[$k]->updated_by]);
                } else {
                    NahauSiteSection::where('key', $k)->delete();
                }
            }
            SiteContent::clearCache();
            $se->roles()->detach();
            $se->delete();
        }
    }

    public function test_section_editor_can_curate_up_to_3_new_story_chapters_on_homepage(): void
    {
        $se = $this->makeSectionEditor();
        $origNsc = NahauSiteSection::where('key', 'home_new_story_chapters')->first();
        $createdNewsIds = [];
        $series = null;
        $author = null;

        try {
            $cat = \App\Models\Newscategory::where('slug', 'fiction')->firstOrFail();
            $sub = \App\Models\Newssubcategory::where('category_id', $cat->id)->orderBy('id')->firstOrFail();
            $author = \App\Models\NahauAuthor::create([
                'name' => 'Test Chapter Author',
                'slug' => 'test-chap-auth-' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(5)),
                'email' => 'chapauth.' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(5)) . '@nahau.test',
            ]);
            $series = \App\Models\NahauSeries::create([
                'title' => 'River of Stars QA',
                'slug' => 'river-of-stars-qa-' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(5)),
                'author_id' => $author->id,
                'language' => 'en',
                'story_type' => 'fiction',
                'description' => 'Default summary',
                'published_at' => now(),
            ]);

            $chapterIds = [];
            for ($i = 1; $i <= 4; $i++) {
                $n = new \App\Models\News;
                $n->forceFill([
                    'subcategory_id' => $sub->id,
                    'speciality_id' => 1,
                    'reporter_id' => 1,
                    'user_id' => 1,
                    'title' => "River Star Chapter {$i}",
                    'summary' => "Summary {$i}",
                    'description' => "<p>Body of chapter {$i}</p>",
                    'date' => now()->toDateString(),
                    'status' => 1,
                    'breaking_news' => 0,
                    'viewers' => 0,
                    'image' => json_encode(''),
                ])->save();
                $createdNewsIds[] = $n->id;
                \App\Models\NahauStoryMeta::updateOrCreate(
                    ['news_id' => $n->id],
                    [
                        'slug' => $series->slug . '-c' . $i,
                        'language' => 'en',
                        'label' => 'Fiction',
                        'author_id' => $author->id,
                        'series_id' => $series->id,
                        'chapter_no' => $i,
                        'visible' => 1,
                        'published_at' => now(),
                    ]
                );
                $chapterIds[] = $n->id;
            }

            // 0. Ensure homepage does NOT auto-add New Story Chapters when nothing is explicitly published
            NahauSiteSection::where('key', 'home_new_story_chapters')->delete();
            SiteContent::clearCache();
            $this->get('/')->assertOk()->assertDontSee('id="new-story-chapters"', false);

            // 1. Section Editor sidebar places "New Story Chapters" & "Notifications" under "Stories"
            //    and /sectioneditor/new-chapters uses dropdown slots (no checkbox list)
            $page = $this->actingAs($se, 'web')->get(route('sectioneditor.newchapters.edit'));
            $page->assertOk()
                ->assertSee('<div class="sl">Stories</div>', false)
                ->assertSee('New Story Chapters')
                ->assertSee('Notifications')
                ->assertSee('nscChapterSlots', false)
                ->assertSee('nscAddSlotBtn', false)
                ->assertDontSee('type="checkbox"', false)
                ->assertSee('River of Stars QA');

            // 1b. Notifications page shows unread published chapters grouped in collapsible story accordion
            $notifRes = $this->actingAs($se, 'web')->get(route('sectioneditor.notifications.index'));
            $notifRes->assertOk()
                ->assertSee('data-se-story-accordion', false)
                ->assertSee('River of Stars QA')
                ->assertSee('River Star Chapter 1')
                ->assertSee('Publish');

            // Clicking Publish marks that chapter reviewed (disappears from notifications) & redirects to edit ready for publish
            $pubRedirect = $this->actingAs($se, 'web')->post(route('sectioneditor.notifications.review', $chapterIds[0]), [
                'publish' => 1,
            ]);
            $pubRedirect->assertRedirect(route('sectioneditor.newchapters.edit', [
                'story' => 'series:' . $series->id,
                'chapter' => $chapterIds[0],
            ]));

            // After review, chapter 1 disappears from Notifications
            $this->actingAs($se, 'web')->get(route('sectioneditor.notifications.index'))
                ->assertOk()
                ->assertDontSee('River Star Chapter 1')
                ->assertSee('River Star Chapter 2');

            // 2. Submitting >3 chapters is rejected, and submitting >68 words in description is rejected
            $this->actingAs($se, 'web')->put(route('sectioneditor.newchapters.update'), [
                'story_key' => 'series:' . $series->id,
                'description' => 'Too many chapters test',
                'chapter_ids' => $chapterIds, // 4 chapters
            ])->assertSessionHasErrors('chapter_ids');

            $over68Words = implode(' ', array_fill(0, 69, 'story'));
            $this->actingAs($se, 'web')->post(route('sectioneditor.newchapters.store'), [
                'story_key' => 'series:' . $series->id,
                'description' => $over68Words,
                'chapter_ids' => [$chapterIds[0]],
            ])->assertSessionHasErrors('description');

            // 3. Submitting 3 chapters at once with attractive persuasive copy succeeds
            $hook = 'A gripping journey across East Africa — open these three fresh chapters and feel every twist.';
            $this->actingAs($se, 'web')->put(route('sectioneditor.newchapters.update'), [
                'story_key' => 'series:' . $series->id,
                'description' => $hook,
                'chapter_ids' => array_slice($chapterIds, 0, 3),
            ])->assertRedirect(route('sectioneditor.newchapters.edit'));

            // 3b. Live spotlight page uses SweetAlert2 confirm modal for "Remove from Homepage" (no native confirm())
            //     and top-bar notification dropdown uses clean .nrow-body layout
            $liveEditPage = $this->actingAs($se, 'web')->get(route('sectioneditor.newchapters.edit'));
            $liveEditPage->assertOk()
                ->assertSee('nscClearBtn', false)
                ->assertSee('Swal.fire', false)
                ->assertSee('nrow-body', false)
                ->assertDontSee('return confirm(', false);

            // 4. Homepage with 1 spotlight shows NO pagination dots (single-slide graceful mode), black card spinner overlay & auth drawer gate
            auth('web')->logout();
            $home = $this->get('/');
            $home->assertOk()
                ->assertSee('New story Chapters')
                ->assertSee('River of Stars QA')
                ->assertSee($hook)
                ->assertSee('River Star Chapter 1')
                ->assertSee('River Star Chapter 2')
                ->assertSee('River Star Chapter 3')
                ->assertSee('nx-nsc-badge-new', false)
                ->assertSee('nx-nsc-spin-overlay', false)
                ->assertSee('data-nsc-auth="0"', false)
                ->assertDontSee('data-nsc-dot=', false)
                ->assertDontSee('River Star Chapter 4');

            // 4b. Add 2nd & 3rd spotlight slides -> carousel renders with 3 clickable pagination dots & 4th is rejected!
            $this->actingAs($se, 'web')->post(route('sectioneditor.newchapters.store'), [
                'story_key' => 'series:' . $series->id,
                'description' => 'Slide 2 persuasive hook',
                'chapter_ids' => [$chapterIds[1]],
            ])->assertRedirect(route('sectioneditor.newchapters.edit'));

            $this->actingAs($se, 'web')->post(route('sectioneditor.newchapters.store'), [
                'story_key' => 'series:' . $series->id,
                'description' => 'Slide 3 persuasive hook',
                'chapter_ids' => [$chapterIds[2]],
            ])->assertRedirect(route('sectioneditor.newchapters.edit'));

            // 4th spotlight MUST be rejected (max 3!)
            $this->actingAs($se, 'web')->post(route('sectioneditor.newchapters.store'), [
                'story_key' => 'series:' . $series->id,
                'description' => 'Slide 4 should fail',
                'chapter_ids' => [$chapterIds[3]],
            ])->assertSessionHasErrors('story_key');

            // Homepage now renders autoplay carousel with 3 pagination dots (no arrows)
            auth('web')->logout();
            $home3 = $this->get('/');
            $home3->assertOk()
                ->assertSee('data-nsc-carousel', false)
                ->assertSee('data-autoplay-ms="4500"', false)
                ->assertSee('data-nsc-dot="0"', false)
                ->assertSee('data-nsc-dot="1"', false)
                ->assertSee('data-nsc-dot="2"', false)
                ->assertDontSee('data-nsc-dot="3"', false)
                ->assertSee('Slide 2 persuasive hook')
                ->assertSee('Slide 3 persuasive hook');

            // 4c. Edit 2nd spotlight in place and delete 3rd spotlight individually
            $savedList = SiteContent::newStoryChaptersList();
            $this->assertCount(3, $savedList);
            $this->actingAs($se, 'web')->put(route('sectioneditor.newchapters.update'), [
                'item_id' => $savedList[1]['id'],
                'story_key' => 'series:' . $series->id,
                'description' => 'Slide 2 EDITED hook',
                'chapter_ids' => [$chapterIds[1]],
            ])->assertRedirect(route('sectioneditor.newchapters.edit'));

            $this->actingAs($se, 'web')->delete(route('sectioneditor.newchapters.destroy', $savedList[2]['id']))
                ->assertRedirect(route('sectioneditor.newchapters.edit'));
            $this->assertCount(2, SiteContent::newStoryChaptersList());

            // 4d. Homepage for Section Editor sets data-nsc-auth="1" and hides Profile link in header dropdown (only for Section Editor)
            $seHome = $this->actingAs($se, 'web')->get('/');
            $seHome->assertOk()
                ->assertSee('Slide 2 EDITED hook')
                ->assertDontSee('Slide 3 persuasive hook')
                ->assertSee('data-nsc-auth="1"', false)
                ->assertSee('nh-rd-icon--dashboard', false)
                ->assertDontSee('fa-user-circle', false);

            // 5. Removing all spotlights clears section from homepage cleanly (never auto-added back)
            $this->actingAs($se, 'web')->delete(route('sectioneditor.newchapters.clear'))
                ->assertRedirect(route('sectioneditor.newchapters.edit'));
            $this->get('/')->assertOk()->assertDontSee('id="new-story-chapters"', false);
        } finally {
            foreach ($createdNewsIds as $nid) {
                \App\Models\NahauStoryMeta::where('news_id', $nid)->delete();
                \App\Models\News::where('id', $nid)->delete();
            }
            if ($series) $series->delete();
            if ($author) $author->delete();
            NahauSiteSection::where('key', 'se_seen_chapters_' . $se->id)->delete();
            if ($origNsc) {
                NahauSiteSection::updateOrCreate(['key' => 'home_new_story_chapters'], ['data' => $origNsc->data, 'updated_by' => $origNsc->updated_by]);
            } else {
                NahauSiteSection::where('key', 'home_new_story_chapters')->delete();
            }
            SiteContent::clearCache();
            $se->roles()->detach();
            $se->delete();
        }
    }

    public function test_section_editor_can_edit_and_toggle_visibility_of_explore_our_sections(): void
    {
        $se = $this->makeSectionEditor();
        $origExplore = NahauSiteSection::where('key', 'explore_sections')->first();

        try {
            $this->actingAs($se, 'web')->get(route('sectioneditor.explore.edit'))
                ->assertOk()
                ->assertSee('Explore Our Sections')
                ->assertSee('Fiction Card')
                ->assertSee('Relationships Card')
                ->assertSee('Jobs Card')
                ->assertSee('African Heroes Card');

            // Update Fiction copy and hide Jobs card while keeping section visible
            $this->actingAs($se, 'web')->put(route('sectioneditor.explore.update'), [
                'heading' => 'Discover Our Curated Sections',
                'visible' => 1,
                'cards' => [
                    'fiction' => [
                        'title' => 'African Fiction',
                        'tagline' => 'Fresh Worlds & Bold Voices',
                        'intro' => 'Curated short stories and serials from East Africa and beyond.',
                        'visible' => 1,
                    ],
                    'relationships' => [
                        'title' => 'Relationships',
                        'tagline' => 'The People Who Shape Our Lives',
                        'intro' => 'Personal essays and real stories.',
                        'visible' => 1,
                    ],
                    'jobs-careers' => [
                        'title' => 'Jobs',
                        'tagline' => 'Work & Progress',
                        'intro' => 'Career journeys.',
                        'visible' => 0,
                    ],
                    'african-heroes' => [
                        'title' => 'African Heroes',
                        'tagline' => 'Lives Worth Remembering',
                        'intro' => 'Researched biographies.',
                        'visible' => 1,
                    ],
                ],
            ])->assertRedirect(route('sectioneditor.explore.edit'));

            $home = $this->get('/');
            $home->assertOk()
                ->assertSee('Discover Our Curated Sections')
                ->assertSee('African Fiction')
                ->assertSee('Fresh Worlds &amp; Bold Voices', false)
                ->assertDontSee('nx-paper-card--jobs-careers', false);

            // Hide the entire Explore our sections block
            $this->actingAs($se, 'web')->put(route('sectioneditor.explore.update'), [
                'heading' => 'Discover Our Curated Sections',
                'visible' => 0,
                'cards' => [
                    'fiction' => ['title' => 'Fiction', 'tagline' => 'T', 'intro' => 'I', 'visible' => 1],
                    'relationships' => ['title' => 'Relationships', 'tagline' => 'T', 'intro' => 'I', 'visible' => 1],
                    'jobs-careers' => ['title' => 'Jobs', 'tagline' => 'T', 'intro' => 'I', 'visible' => 1],
                    'african-heroes' => ['title' => 'African Heroes', 'tagline' => 'T', 'intro' => 'I', 'visible' => 1],
                ],
            ])->assertRedirect(route('sectioneditor.explore.edit'));

            $this->get('/')->assertOk()->assertDontSee('id="explore-sections"', false);
        } finally {
            if ($origExplore) {
                NahauSiteSection::updateOrCreate(['key' => 'explore_sections'], ['data' => $origExplore->data, 'updated_by' => $origExplore->updated_by]);
            } else {
                NahauSiteSection::where('key', 'explore_sections')->delete();
            }
            SiteContent::clearCache();
            $se->roles()->detach();
            $se->delete();
        }
    }
}

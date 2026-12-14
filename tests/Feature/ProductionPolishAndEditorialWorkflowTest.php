<?php

namespace Tests\Feature;

use App\Models\Maanuser;
use App\Models\NahauAuthor;
use App\Models\NahauEditorialAlert;
use App\Models\NahauSeries;
use App\Models\NahauStoryMeta;
use App\Models\News;
use App\Models\Newscategory;
use App\Models\Newssubcategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductionPolishAndEditorialWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    private function makeStaffUser(string $roleSlug, string $firstName = 'Staff', string $lastName = 'Member'): User
    {
        $role = Role::firstOrCreate(['slug' => $roleSlug], ['name' => ucfirst($roleSlug)]);
        $u = new User;
        $u->forceFill([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'user_name' => Str::slug($firstName) . '-' . Str::lower(Str::random(5)),
            'email' => $roleSlug . '.' . Str::lower(Str::random(6)) . '@nahau.test',
            'password' => Hash::make('SecretPass123!'),
            'is_active' => 1,
            'is_approve' => 1,
            'user_type' => '1',
        ])->save();
        $u->roles()->sync([$role->id]);

        return $u;
    }

    private function makeReader(string $firstName = 'Amina', string $lastName = 'Bakari'): Maanuser
    {
        $u = new Maanuser;
        $u->forceFill([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => 'reader.' . Str::lower(Str::random(6)) . '@nahau.test',
            'password' => Hash::make('ReaderPass123!'),
            'email_verified_at' => now(),
            'lang' => 'en',
        ])->save();

        return $u;
    }

    private function makeSeriesWithChapters(NahauAuthor $author, string $sectionSlug = 'fiction', int $status = 1, int $chapters = 2): array
    {
        $cat = Newscategory::where('slug', $sectionSlug)->firstOrFail();
        $sub = Newssubcategory::where('category_id', $cat->id)->orderBy('id')->firstOrFail();

        $series = NahauSeries::create([
            'title' => 'QA Test Story ' . Str::random(5),
            'slug' => 'qa-story-' . Str::lower(Str::random(8)),
            'author_id' => $author->id,
            'language' => 'en',
            'story_type' => $sectionSlug,
            'progression' => 'completed',
            'published_at' => now(),
        ]);

        $parts = [];
        for ($i = 1; $i <= $chapters; $i++) {
            $news = new News;
            $news->forceFill([
                'subcategory_id' => $sub->id,
                'speciality_id' => 1,
                'reporter_id' => 1,
                'user_id' => 1,
                'title' => "Chapter {$i} of {$series->title}",
                'summary' => "Summary for chapter {$i}",
                'description' => "<p>This is paragraph one of chapter {$i} for automated verification.</p>",
                'date' => now()->toDateString(),
                'status' => $status,
                'breaking_news' => 0,
                'viewers' => 0,
                'image' => json_encode(''),
            ])->save();

            $meta = NahauStoryMeta::updateOrCreate(
                ['news_id' => $news->id],
                [
                    'slug' => $series->slug . '-ch-' . $i,
                    'language' => 'en',
                    'label' => 'Fiction',
                    'author_id' => $author->id,
                    'series_id' => $series->id,
                    'chapter_no' => $i,
                    'visible' => 1,
                    'editorial_status' => $status === 1 ? 'approved' : 'pending_approval',
                    'published_at' => now(),
                ]
            );

            $parts[] = [$news, $meta];
        }

        return [$series, $parts];
    }

    public function test_sample_stories_contributors_and_slides_were_cleaned(): void
    {
        $this->assertFalse(News::where('title', 'like', '%Julius Nyerere%')->exists());
        $this->assertFalse(News::where('title', 'like', '%Wangari Maathai%')->exists());
        $this->assertFalse(News::where('title', 'like', '%Bibi Titi%')->exists());
        $this->assertFalse(NahauSeries::where('title', 'like', '%Test African Legends%')->exists());
        $this->assertFalse(NahauAuthor::whereIn('name', ['Juma Mwakyusa', 'Baraka Ndege', 'Neema Kileo'])->exists());
    }

    public function test_unique_chapter_views_combined_totals_and_no_stars_or_follow_in_reader(): void
    {
        $author = NahauAuthor::create([
            'name' => 'Test Writer',
            'slug' => 'test-writer-' . Str::lower(Str::random(5)),
            'email' => 'writer.' . Str::lower(Str::random(5)) . '@nahau.test',
            'is_official_author' => false,
        ]);
        [$series, $parts] = $this->makeSeriesWithChapters($author, 'african-heroes', 1, 2);
        [$ch1, $m1] = $parts[0];
        [$ch2, $m2] = $parts[1];

        $reader1 = $this->makeReader('Juma', 'Hassan');
        $reader2 = $this->makeReader('Neema', 'Musa');

        // Visiting story summary page MUST NOT increment chapter viewers
        $summaryResp = $this->actingAs($reader1, 'maanuser')->get('/african-heroes/' . $m1->slug);
        $summaryResp->assertOk();
        $this->assertSame(0, (int) News::whereKey($ch1->id)->value('viewers'));

        // Visiting Chapter 1 ("Start reading") counts reader1 ONCE for the entire story even after reloads
        $r1a = $this->actingAs($reader1, 'maanuser')->get('/read/' . $m1->slug);
        $r1a->assertOk();
        $r1a->assertDontSee('+ Follow');
        $r1a->assertDontSee('title="Stars"');
        // Chapter dropdown is shown for African Heroes too, and Next chapter button exists
        $r1a->assertSee('rd-chapters-dropdown', false);
        $r1a->assertSee('Next chapter');
        // Floating mini audio dock present in DOM
        $r1a->assertSee('rd-au-float', false);

        $this->actingAs($reader1, 'maanuser')->get('/read/' . $m1->slug)->assertOk();
        $this->assertSame(1, \App\Nahau\Reads::storyViewersCount($ch1->id, $series->id));

        // Second unique reader clicks "Start reading" (only opens Chapter 1, does not read Chapter 2) -> total becomes 2
        $this->actingAs($reader2, 'maanuser')->get('/read/' . $m1->slug)->assertOk();
        $this->assertSame(2, \App\Nahau\Reads::storyViewersCount($ch1->id, $series->id));

        // Reader1 opens Chapter 2 (even from another environment/UA) -> NOT double-counted! Story total stays 2
        // and Chapter 2 displays the exact same unified story total (2)
        $r2 = $this->actingAs($reader1, 'maanuser')
            ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_4 like Mac OS X)')
            ->get('/read/' . $m2->slug);
        $r2->assertOk();
        $r2->assertSee('Previous chapter');
        $r2->assertSee('Completed this story');
        $this->assertSame(2, \App\Nahau\Reads::storyViewersCount($ch2->id, $series->id));
        $r2->assertSee('<span>2</span>', false);

        // Unified story viewers on story summary page = 2 (no star stat)
        $summaryAfter = $this->get('/african-heroes/' . $m1->slug);
        $summaryAfter->assertOk();
        $summaryAfter->assertSee('<span>2</span>', false);
        $summaryAfter->assertDontSee('nb-stat-star');
    }

    public function test_public_profile_shows_email_cards_and_role_only_for_official_authors(): void
    {
        $normalAuthor = NahauAuthor::create([
            'name' => 'Regular Storyteller',
            'slug' => 'regular-' . Str::lower(Str::random(5)),
            'email' => 'regular@nahau.test',
            'is_official_author' => false,
        ]);
        $officialAuthor = NahauAuthor::create([
            'name' => 'Invited Contributor',
            'slug' => 'invited-' . Str::lower(Str::random(5)),
            'email' => 'invited@nahau.test',
            'role' => 'Author',
            'is_official_author' => true,
        ]);

        $this->makeSeriesWithChapters($normalAuthor, 'fiction', 1, 1);

        $resNormal = $this->get(nroute('author', ['slug' => $normalAuthor->slug], 'en'));
        $resNormal->assertOk();
        $resNormal->assertSee('Regular Storyteller');
        $resNormal->assertSee('regular@nahau.test');
        $resNormal->assertDontSee('class="nx-author-official-pill"', false);
        $resNormal->assertDontSee('People following');
        $resNormal->assertDontSee('Reading Lists');

        $resOfficial = $this->get(nroute('author', ['slug' => $officialAuthor->slug], 'en'));
        $resOfficial->assertOk();
        $resOfficial->assertSee('Invited Contributor');
        $resOfficial->assertSee('invited@nahau.test');
        $resOfficial->assertSee('class="nx-author-official-pill"', false);
        $resOfficial->assertSee('Author');
    }

    public function test_profile_name_change_syncs_across_stories(): void
    {
        $reader = $this->makeReader('OldFirst', 'OldLast');
        $author = NahauAuthor::create([
            'name' => 'OldFirst OldLast',
            'slug' => 'oldfirst-' . Str::lower(Str::random(5)),
            'email' => $reader->email,
            'is_official_author' => false,
        ]);
        [$series, $parts] = $this->makeSeriesWithChapters($author, 'fiction', 1, 1);

        $resp = $this->actingAs($reader, 'maanuser')->post(route('account.profile.save'), [
            'first_name' => 'NewFirst',
            'last_name' => 'NewLast',
            'country' => 'Tanzania',
            'lang' => 'en',
        ]);
        $resp->assertRedirect();

        $this->assertSame('NewFirst NewLast', $author->fresh()->name);

        $storyPage = $this->get('/fiction/' . $parts[0][1]->slug);
        $storyPage->assertOk();
        $storyPage->assertSee('NewFirst NewLast');
    }

    public function test_reader_notifications_disappear_on_view_and_clear_all(): void
    {
        $author = NahauAuthor::create([
            'name' => 'Notify Author',
            'slug' => 'notify-auth-' . Str::lower(Str::random(5)),
            'email' => 'notifyauth@nahau.test',
        ]);
        [$series, $parts] = $this->makeSeriesWithChapters($author, 'fiction', 1, 1);
        $reader = $this->makeReader('Reader', 'One');

        $notesBefore = \App\Nahau\ReaderNotes::for($reader, 50);
        $storyNote = collect($notesBefore)->first(fn ($n) => $n['key'] === 'story:s' . $series->id);
        $this->assertNotNull($storyNote, 'Approved story should appear in normal user notifications');

        // Opening the notification dismisses it and redirects to the story
        $openResp = $this->actingAs($reader, 'maanuser')->get($storyNote['url']);
        $openResp->assertRedirect($storyNote['target_url']);

        $notesAfterOpen = \App\Nahau\ReaderNotes::for($reader, 50);
        $this->assertNull(collect($notesAfterOpen)->first(fn ($n) => $n['key'] === 'story:s' . $series->id));

        // Clear All clears every remaining notification
        $this->actingAs($reader, 'maanuser')->post(route('account.notifications.clear'))->assertRedirect();
        $this->assertCount(0, \App\Nahau\ReaderNotes::for($reader, 50));
    }

    public function test_full_editorial_approval_and_admin_hide_reason_to_eic_to_author_workflow(): void
    {
        $reader = $this->makeReader('Salma', 'Writer');
        $eic = $this->makeStaffUser('editor', 'Chief', 'Editor');
        $admin = $this->makeStaffUser('admin', 'Super', 'Admin');

        // 1. Reader creates & publishes a story -> MUST start as status=0 (pending_approval), NOT on public site
        $author = NahauAuthor::create([
            'name' => 'Salma Writer',
            'slug' => 'salma-writer-' . Str::lower(Str::random(5)),
            'email' => $reader->email,
        ]);
        [$series, $parts] = $this->makeSeriesWithChapters($author, 'relationships', 0, 1);
        [$ch1, $m1] = $parts[0];

        $pubResp = $this->actingAs($reader, 'maanuser')->postJson(route('account.story.partPublish', $ch1->id), [
            'title' => $ch1->title,
            'description' => '<p>A heartfelt relationship story awaiting review.</p>',
        ]);
        $pubResp->assertOk()->assertJson(['status' => 'pending_approval']);

        $this->assertSame(0, (int) $ch1->fresh()->status);
        $this->assertSame('pending_approval', $m1->fresh()->editorial_status);
        $this->assertFalse(\App\Nahau\Stories::inCatalog()->where('news.id', $ch1->id)->exists());

        // 2. Editor-in-Chief approves the story -> becomes live & visible on public site!
        $approveResp = $this->actingAs($eic, 'web')->postJson(route('admin.stories.approve', $ch1->id));
        $approveResp->assertOk()->assertJson(['ok' => true]);

        $this->assertSame(1, (int) $ch1->fresh()->status);
        $this->assertSame('approved', $m1->fresh()->editorial_status);
        $this->assertTrue(\App\Nahau\Stories::inCatalog()->where('news.id', $ch1->id)->exists());

        // 3. Administrator hides the story with a reason -> disappears from public site + creates alert for EIC!
        $hideResp = $this->actingAs($admin, 'web')->patchJson(route('admin.stories.visibility', $ch1->id), [
            'value' => 0,
            'reason' => 'Chapter 1 needs factual verification before staying live.',
        ]);
        $hideResp->assertOk()->assertJson(['ok' => true, 'visible' => 0]);

        $this->assertFalse(\App\Nahau\Stories::inCatalog()->where('news.id', $ch1->id)->exists());
        $eicAlert = NahauEditorialAlert::where('audience', NahauEditorialAlert::AUDIENCE_EIC)
            ->where('news_id', $ch1->id)
            ->where('kind', NahauEditorialAlert::KIND_ADMIN_HIDDEN)
            ->first();
        $this->assertNotNull($eicAlert);
        $this->assertStringContainsString('factual verification', $eicAlert->reason);

        // 4. Editor-in-Chief forwards the reason to the Author -> Author sees it in /account/notifications!
        $fwdResp = $this->actingAs($eic, 'web')->postJson(route('admin.stories.alerts.notifyAuthor', $eicAlert->id), [
            'reason' => 'Please verify the dates in Chapter 1 and re-submit.',
        ]);
        $fwdResp->assertOk()->assertJson(['ok' => true]);
        $this->assertNotNull($eicAlert->fresh()->forwarded_to_author_at);

        $readerNotes = \App\Nahau\ReaderNotes::for($reader, 50);
        $hiddenNotice = collect($readerNotes)->first(fn ($n) => $n['type'] === 'editorial' && str_contains($n['body'], 'verify the dates'));
        $this->assertNotNull($hiddenNotice, 'Author must receive the Editor-in-Chief hidden-story notification with reason');
    }

    public function test_staff_visiting_site_does_not_render_pwa_splash_overlay(): void
    {
        $admin = $this->makeStaffUser('admin', 'Panel', 'Admin');
        $resp = $this->actingAs($admin, 'web')->get('/');
        $resp->assertOk();
        $resp->assertDontSee('id="nx-app-splash"', false);
    }

    public function test_swahili_image_dedup_profile_url_live_creator_name_and_new_ribbon(): void
    {
        // 1. Swahili translation image deduplication across localhost vs cloud R2 URLs
        $origHtml = '<p>English para 1</p><figure class="nx-story-img-block"><img src="http://127.0.0.1:4040/uploads/images/nahau/harvard_test.jpg" alt="Harvard"></figure><p>English para 2</p>';
        $swAlreadyHasCloudImg = '<p>Kiswahili aya 1</p><figure class="nx-story-img-block"><img src="https://fls-bucket.r2.dev/uploads/images/nahau/harvard_test.jpg" alt="Harvard"></figure><p>Kiswahili aya 2</p>';
        $merged = \App\Nahau\ChapterImagePreserver::mergeOriginalImages($origHtml, $swAlreadyHasCloudImg);
        $this->assertSame(1, \App\Nahau\ChapterImagePreserver::countImages($merged), 'Must NOT duplicate image when localhost and cloud URLs refer to the same uploads path');

        // Also deduplicates pre-existing duplicate images inside saved translation HTML
        $dupSw = '<figure><img src="https://fls-bucket.r2.dev/uploads/images/nahau/harvard_test.jpg"></figure><figure><img src="http://127.0.0.1:4040/uploads/images/nahau/harvard_test.jpg"></figure><p>Aya</p>';
        $cleaned = \App\Nahau\ChapterImagePreserver::mergeOriginalImages($origHtml, $dupSw);
        $this->assertSame(1, \App\Nahau\ChapterImagePreserver::countImages($cleaned), 'Pre-existing duplicate images must be collapsed to 1');

        // 2. Public profile URL is /profile/{slug} and legacy /authors/{slug} 301-redirects to /profile/{slug}
        $author = NahauAuthor::create([
            'name' => 'Bakili Mtili',
            'slug' => 'bakili-mtili-' . Str::lower(Str::random(5)),
            'email' => 'bakili.' . Str::lower(Str::random(5)) . '@nahau.test',
            'is_official_author' => false,
        ]);
        $expectedProfileUrl = nroute('author', ['slug' => $author->slug], 'en');
        $this->assertStringContainsString('/profile/' . $author->slug, $expectedProfileUrl);
        $this->get('/profile/' . $author->slug)->assertOk()->assertSee('Bakili Mtili');
        $this->get('/authors/' . $author->slug)->assertStatus(301)->assertRedirect($expectedProfileUrl);

        // 3. Homepage renders NEW corner ribbon, top-aligned tall New Release, pure-white AI icon, exact flags, iOS apple-touch-icon, and black spinner on Google button
        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('frontend/img/nahau/new-ribbon.png', false);
        $home->assertSee('nx-featured-desc', false);
        $home->assertSee('min-height: 410px !important', false);
        $home->assertSee('align-items: start !important', false);
        $home->assertSee('fill:none !important;stroke:#ffffff !important', false);
        $home->assertSee('nahau-google nahau-d-item nx-light', false);
        $home->assertSee('nahau-g-black-spin', false);
        $home->assertSee('apple-touch-icon-180.png', false);
        $home->assertSee('viewport-fit=cover', false);
        $home->assertSee('#1EB53A', false);
        $home->assertSee('#00A3DD', false);

        // 4. Homepage header user dropdown keeps Profile for readers/other roles, and hides Profile ONLY for Section Editor
        $reader = \App\Models\Maanuser::create([
            'first_name' => 'Julius',
            'last_name' => 'John',
            'user_name' => 'julius_' . Str::lower(Str::random(5)),
            'email' => 'julius.' . Str::lower(Str::random(5)) . '@nahau.test',
            'password' => bcrypt('Secret123!'),
            'email_verified_at' => now(),
        ]);
        try {
            $authHome = $this->actingAs($reader, 'maanuser')->get('/');
            $authHome->assertOk();
            $authHome->assertSee('data-nh-reader-dropdown', false);
            $authHome->assertSee('nh-rd-icon--profile', false);
            $authHome->assertSee('nh-rd-icon--dashboard', false);
            $authHome->assertSee('Log Out');
        } finally {
            $reader->delete();
        }
    }

    public function test_story_and_reader_pages_render_dynamic_non_duplicate_open_graph_and_twitter_cards(): void
    {
        $author = NahauAuthor::create([
            'name' => 'Asha Nyerere',
            'slug' => 'asha-nyerere-' . Str::lower(Str::random(5)),
            'email' => 'asha.' . Str::lower(Str::random(5)) . '@nahau.test',
        ]);
        [$series, $parts] = $this->makeSeriesWithChapters($author, 'fiction', 1, 1);
        $series->update([
            'title' => 'Voices Across Kilimanjaro',
            'description' => 'An unforgettable Tanzanian novel of courage, heritage, and family bonds.',
            'cover' => 'uploads/images/logo/broadcast_logo_footer.png',
        ]);
        [$ch1, $m1] = $parts[0];

        // 1. Story summary page Open Graph & Twitter Card tags
        $storyRes = $this->get('/fiction/' . $m1->slug);
        $storyRes->assertOk();
        $html = $storyRes->getContent();

        $this->assertStringContainsString('<meta property="og:site_name" content="Nahau Africa">', $html);
        $this->assertStringContainsString('<meta property="og:type" content="article">', $html);
        $this->assertStringContainsString('<meta property="og:title" content="Voices Across Kilimanjaro">', $html);
        $this->assertStringContainsString('An unforgettable Tanzanian novel of courage', $html);
        $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);
        $this->assertStringContainsString('<meta name="twitter:title" content="Voices Across Kilimanjaro">', $html);
        $this->assertStringContainsString('<meta name="twitter:image" content="http', $html);
        $this->assertMatchesRegularExpression('#<head[^>]*>(.*?)</head>#is', $html);
        preg_match('#<head[^>]*>(.*?)</head>#is', $html, $headMatch);
        $this->assertStringNotContainsString('Maan News', $headMatch[1] ?? '');
        $this->assertStringContainsString('<meta charset="utf-8">', $headMatch[1] ?? '');

        // Zero duplicate OG / robots meta tags
        $this->assertSame(1, substr_count($html, 'property="og:title"'));
        $this->assertSame(1, substr_count($html, 'property="og:image"'));
        $this->assertSame(1, substr_count($html, 'property="og:image:type"'));
        $this->assertSame(1, substr_count($html, 'name="robots"'));

        // 2. Chapter reader page (/read/{slug}) ALSO renders rich Open Graph & Twitter Card tags
        $readRes = $this->get('/read/' . $m1->slug);
        $readRes->assertOk();
        $readHtml = $readRes->getContent();
        $this->assertStringContainsString('property="og:title"', $readHtml);
        $this->assertStringContainsString('Voices Across Kilimanjaro', $readHtml);
        $this->assertStringContainsString('property="og:image"', $readHtml);
        $this->assertStringContainsString('name="twitter:card" content="summary_large_image"', $readHtml);
        $this->assertStringContainsString('name="twitter:image"', $readHtml);
    }
}

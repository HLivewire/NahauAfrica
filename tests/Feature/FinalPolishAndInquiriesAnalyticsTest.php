<?php

namespace Tests\Feature;

use App\Models\Maanuser;
use App\Models\NahauAuthor;
use App\Models\NahauMessage;
use App\Models\NahauSeries;
use App\Models\NahauStoryMeta;
use App\Models\NahauSubscriber;
use App\Models\News;
use App\Models\Newscategory;
use App\Models\Newssubcategory;
use App\Models\Role;
use App\Models\User;
use App\Nahau\AdminAnalytics;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class FinalPolishAndInquiriesAnalyticsTest extends TestCase
{
    private function makeStaff(string $roleSlug, string $emailPrefix): User
    {
        $role = Role::firstOrCreate(['slug' => $roleSlug], ['name' => ucfirst($roleSlug)]);
        $email = $emailPrefix . '.' . Str::lower(Str::random(6)) . '@nahau.test';
        $u = new User;
        $u->forceFill([
            'first_name' => ucfirst($emailPrefix),
            'last_name' => 'Staff',
            'user_name' => Str::slug($emailPrefix . Str::random(5)),
            'email' => $email,
            'password' => Hash::make('StrongPass#2026!'),
            'user_type' => $roleSlug === 'super-admin' ? '4' : '2',
            'is_active' => 1,
            'is_approve' => 1,
            'password_changed_at' => now(),
        ])->save();
        $u->roles()->sync([$role->id]);

        return $u;
    }

    public function test_subscribe_flow_asks_gmail_confirmation_no_auto_drawer_and_preferences_notice(): void
    {
        Mail::fake();
        $email = 'reader.' . Str::lower(Str::random(6)) . '@gmail.com';

        $res = $this->post(route('nahau.newsletter'), [
            'email' => $email,
            'language' => 'en',
            'interests' => ['fiction'],
        ]);
        $res->assertRedirect();
        $res->assertSessionHas('nahau_subscribed', true);

        // Home renders Gmail confirmation prompt, NOT "You're on the list"
        $home = $this->withSession(['nahau_subscribed' => true])->get('/');
        $home->assertOk();
        $home->assertSee('Check your Gmail inbox to confirm!', false);
        $home->assertDontSee("Asante! You're on the list", false);

        // Confirm link redirects home with banner and does NOT auto-open login drawer
        $sub = NahauSubscriber::where('email', $email)->firstOrFail();
        $this->assertNull($sub->confirmed_at);

        // Saving preferences BEFORE confirmation tells reader to return to Gmail
        $prefRes = $this->post(route('nahau.newsletter.preferences.update', $sub->manage_token), [
            'interests' => ['fiction', 'african-heroes'],
            'language' => 'en',
        ]);
        $prefRes->assertRedirect();
        $prefRes->assertSessionHas('nahau_pref_saved');
        $this->assertStringContainsString('Gmail', (string) session('nahau_pref_saved'));

        // Now confirm subscription
        $confirmRes = $this->followingRedirects()->get(route('nahau.newsletter.confirm', $sub->token));
        $confirmRes->assertOk();
        $confirmRes->assertSee("Asante! You&#039;re on the list", false);
        $confirmRes->assertDontSee('data-nahau-start="login"', false);

        // Re-subscribing an ALREADY confirmed email returns a clear already_subscribed message
        $dupJson = $this->postJson(route('nahau.newsletter'), [
            'email' => $email,
            'language' => 'en',
            'interests' => ['fiction'],
        ]);
        $dupJson->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('already_subscribed', true);
        $this->assertStringContainsString('already registered', strtolower((string) $dupJson->json('message')));

        $sub->delete();
    }

    public function test_section_editor_owns_newsletter_sending_and_50_word_limit_and_subscriber_analytics(): void
    {
        Mail::fake();
        $admin = $this->makeStaff('super-admin', 'subadmin');
        $se = $this->makeStaff('section-editor', 'subse');

        $sub = NahauSubscriber::create([
            'email' => 'active.' . Str::lower(Str::random(6)) . '@gmail.com',
            'language' => 'en',
            'interests' => ['fiction'],
            'token' => Str::random(40),
            'manage_token' => Str::random(40),
            'confirmed_at' => now(),
        ]);

        try {
            // Admin directory works, does NOT show composer, and Admin has Subscriber & Newsletter Analytics
            $this->actingAs($admin)->get(route('admin.subscribers.index'))
                ->assertOk()
                ->assertDontSee('Send Story Alert');

            $this->actingAs($admin)->get(route('admin.analytics', 'subscribers'))
                ->assertOk()
                ->assertSee('Subscriber &amp; Newsletter Analytics', false)
                ->assertSee('Newsletter Open Rate')
                ->assertSee('Newsletter Click Rate')
                ->assertSee('Subscriber Story Views');

            // Section Editor gets Subscribers Hub with unclipped chart + Composer
            $this->actingAs($se)->get(route('sectioneditor.subscribers.index'))
                ->assertOk()
                ->assertSee('Send New Story Alert')
                ->assertSee('Newsletter Open Rate')
                ->assertDontSee('style="height:210px"', false);

            // Section Editor Editorial Standards uses plain English paragraphs (no HTML tags, no Kiswahili optional box)
            $this->actingAs($se)->get(route('sectioneditor.standards.edit'))
                ->assertOk()
                ->assertDontSee('HTML or paragraphs')
                ->assertDontSee('Kiswahili — optional')
                ->assertDontSee('&lt;p&gt;Reader trust', false);

            // Section Editor sends newsletter -> campaign + tracking works
            $sendRes = $this->actingAs($se)->post(route('sectioneditor.subscribers.send'), [
                'subject' => 'Fresh Story Alert Test',
                'section' => 'fiction',
                'body' => 'Discover an unforgettable new chapter tonight.',
            ]);
            $sendRes->assertRedirect(route('sectioneditor.subscribers.index'));

            $camp = DB::table('nahau_newsletter_campaigns')->where('subject', 'Fresh Story Alert Test')->latest('id')->first();
            $this->assertNotNull($camp);

            // Track open & click events
            $this->get(route('nahau.newsletter.track.open', ['campaign' => $camp->id, 'sub' => $sub->id]))
                ->assertOk()
                ->assertHeader('Content-Type', 'image/gif');

            $this->get(route('nahau.newsletter.track.click', ['campaign' => $camp->id, 'sub' => $sub->id, 'u' => url('/')]))
                ->assertRedirect(url('/'));

            $an = AdminAnalytics::subscriberAnalytics(30);
            $this->assertGreaterThan(0, $an['unique_opens']);
            $this->assertGreaterThan(0, $an['unique_clicks']);
            $this->assertGreaterThan(0, $an['subscriber_story_views']);

            // 50-word limit enforced on New Story Chapters description
            $fiftyOneWords = implode(' ', array_fill(0, 51, 'story'));
            $this->actingAs($se)->post(route('sectioneditor.newchapters.store'), [
                'story_key' => 'nonexistent',
                'description' => $fiftyOneWords,
                'chapter_ids' => [1],
            ])->assertSessionHasErrors('description');

            DB::table('nahau_newsletter_events')->where('campaign_id', $camp->id)->delete();
            DB::table('nahau_newsletter_campaigns')->where('id', $camp->id)->delete();
        } finally {
            $sub->delete();
            $admin->delete();
            $se->delete();
        }
    }

    public function test_lockout_uses_shrinking_progress_bar_not_liquid_wave(): void
    {
        $res = $this->get('/');
        $res->assertOk();
        $res->assertSee('nahauLockoutBar', false);
        $res->assertSee('nahau-lockout-track', false);
        $res->assertDontSee('nahau-liquid-stage', false);
        $res->assertDontSee('nahau-wave-front', false);
    }

    public function test_editor_in_chief_uses_editor_urls_and_no_profile_for_admin_or_eic(): void
    {
        $admin = $this->makeStaff('super-admin', 'noprofadm');
        $eic = $this->makeStaff('editor', 'noprofeic');

        try {
            // EIC hitting /admin or /admin/stories redirects cleanly to /editor*
            $this->actingAs($eic)->get('/admin')->assertRedirect(route('editor.dashboard'));
            $this->actingAs($eic)->get('/admin/stories')->assertRedirect(route('editor.stories'));

            // EIC dashboard & stories work on /editor/* and hide "My profile" / "Wasifu wangu"
            $this->actingAs($eic)->get(route('editor.dashboard'))
                ->assertOk()
                ->assertDontSee('Wasifu wangu');

            $this->actingAs($eic)->get(route('editor.stories'))
                ->assertOk();

            // Admin dashboard hides "Wasifu wangu" and homepage dropdown hides "Profile" for Admin & EIC
            $this->actingAs($admin)->get(route('admin.dashboard'))
                ->assertOk()
                ->assertDontSee('Wasifu wangu');

            $this->actingAs($admin)->get('/')
                ->assertOk()
                ->assertDontSee('<span class="nh-rd-link-icon nh-rd-icon--profile">', false);

            $this->actingAs($eic)->get('/')
                ->assertOk()
                ->assertDontSee('<span class="nh-rd-link-icon nh-rd-icon--profile">', false);
        } finally {
            $admin->delete();
            $eic->delete();
        }
    }

    public function test_profile_deduplicates_multi_chapter_series_to_one_story_entry(): void
    {
        $cat = Newscategory::where('slug', 'fiction')->first();
        $sub = $cat ? Newssubcategory::where('category_id', $cat->id)->first() : null;
        if (! $cat || ! $sub) {
            $this->markTestSkipped('Fiction category not seeded.');
        }

        $email = 'author.' . Str::lower(Str::random(6)) . '@nahau.test';
        $reader = new Maanuser;
        $reader->forceFill([
            'first_name' => 'Amina',
            'last_name' => 'Kondo',
            'email' => $email,
            'password' => Hash::make('ReaderPass123!'),
            'email_verified_at' => now(),
        ])->save();

        $author = NahauAuthor::create([
            'name' => 'Amina Kondo',
            'slug' => 'amina-kondo-' . Str::lower(Str::random(5)),
            'email' => $email,
            'role' => 'Author',
        ]);

        $series = NahauSeries::create([
            'title' => 'River of Stars QA',
            'slug' => 'river-of-stars-qa-' . Str::lower(Str::random(5)),
            'author_id' => $author->id,
        ]);

        $specId = (int) (DB::table('newsspecialities')->value('id') ?: 1);
        $repId = 1;
        $uid = (int) (User::value('id') ?: 1);
        $n1 = new News;
        $n1->forceFill([
            'subcategory_id' => $sub->id,
            'speciality_id' => $specId,
            'reporter_id' => $repId,
            'user_id' => $uid,
            'title' => 'Chapter One: Dawn',
            'summary' => 'Ch 1',
            'description' => '<p>Body 1</p>',
            'status' => 1,
            'date' => now(),
            'viewers' => 12,
        ])->save();
        NahauStoryMeta::updateOrCreate(
            ['news_id' => $n1->id],
            ['slug' => 'ros-ch1-' . $n1->id, 'author_id' => $author->id, 'series_id' => $series->id, 'chapter_no' => 1, 'language' => 'en', 'visible' => 1]
        );

        $n2 = new News;
        $n2->forceFill([
            'subcategory_id' => $sub->id,
            'speciality_id' => $specId,
            'reporter_id' => $repId,
            'user_id' => $uid,
            'title' => 'Chapter Two: Dusk',
            'summary' => 'Ch 2',
            'description' => '<p>Body 2</p>',
            'status' => 1,
            'date' => now(),
            'viewers' => 8,
        ])->save();
        NahauStoryMeta::updateOrCreate(
            ['news_id' => $n2->id],
            ['slug' => 'ros-ch2-' . $n2->id, 'author_id' => $author->id, 'series_id' => $series->id, 'chapter_no' => 2, 'language' => 'en', 'visible' => 1]
        );

        try {
            $res = $this->actingAs($reader, 'maanuser')->get(route('account.profile'));
            $res->assertOk();
            $res->assertSee('River of Stars QA');
            $res->assertSee('2 chapters');
            $res->assertDontSee('Chapter Two: Dusk');
        } finally {
            NahauStoryMeta::whereIn('news_id', [$n1->id, $n2->id])->delete();
            News::whereIn('id', [$n1->id, $n2->id])->delete();
            $series->delete();
            $author->delete();
            $reader->delete();
        }
    }

    public function test_contact_form_cleanup_admin_view_reply_and_inquiries_analytics(): void
    {
        Mail::fake();
        $admin = $this->makeStaff('super-admin', 'inqadm');

        // Contact page no longer renders Page address or Privacy notice inside the form
        $contactPage = $this->get('/contact');
        $contactPage->assertOk();
        $contactPage->assertDontSee('Page address (if about a story or advert)');
        $contactPage->assertDontSee('name="page_url"', false);

        // Submit an inquiry
        $senderEmail = 'partner.' . Str::lower(Str::random(6)) . '@example.com';
        $this->post(route('nahau.contact.store'), [
            'name' => 'Juma Ally',
            'email' => $senderEmail,
            'reason' => config('nahau.contact_reasons')[0],
            'message' => 'I would like to collaborate with Nahau Africa.',
        ])->assertRedirect();

        $msg = NahauMessage::where('email', $senderEmail)->firstOrFail();
        try {
            // Admin Messages page shows View & Reply (not Open), Unanswered status, and clean Reply label
            $this->actingAs($admin)->get(route('admin.nahau.index', 'messages'))
                ->assertOk()
                ->assertSee('Unanswered')
                ->assertSee('View')
                ->assertSee('Reply')
                ->assertDontSee('(emailed with Nahau Africa logo)');

            // View marks viewed_at -> clears unread notification
            $this->actingAs($admin)->getJson(route('admin.nahau.messages.view', $msg->id))
                ->assertOk()
                ->assertJsonPath('message.status', 'Unanswered');
            $this->assertNotNull($msg->fresh()->viewed_at);

            // Reply sends branded email & updates status to Answered
            $this->actingAs($admin)->postJson(route('admin.nahau.messages.reply', $msg->id), [
                'reply_body' => 'Asante Juma! We would love to partner with you.',
            ])->assertOk()->assertJsonPath('status', 'Answered');

            $fresh = $msg->fresh();
            $this->assertSame('answered', $fresh->status);
            $this->assertSame($admin->id, (int) $fresh->replied_by);
            $this->assertNotNull($fresh->feedback_token);

            // Reader clicks helpful feedback link -> recorded for satisfaction analytics
            $this->get(route('nahau.inquiry.feedback', ['token' => $fresh->feedback_token, 'rating' => 5]))
                ->assertRedirect();
            $this->assertSame(5, (int) $fresh->fresh()->satisfaction_rating);

            // Inquiries Analytics page loads with all 12 metrics & interactive segmented ring chart
            $this->actingAs($admin)->get(route('admin.analytics', 'inquiries'))
                ->assertOk()
                ->assertSee('Inquiries Analytics')
                ->assertSee('Unanswered Inquiries')
                ->assertSee('Overdue Inquiries')
                ->assertSee('Repeat Senders')
                ->assertSee('Inquiry Satisfaction')
                ->assertSee('Spam Inquiries')
                ->assertSee('NH.inquiryRing', false);
        } finally {
            $msg->delete();
            $admin->delete();
        }
    }

    public function test_ai_assistant_has_bouncing_dots_and_real_time_response(): void
    {
        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('nx-ai-dots', false);

        $res = $this->postJson(route('nahau.assistant'), [
            'message' => 'How do I subscribe?',
            'lang' => 'en',
        ]);
        $res->assertOk();
        $res->assertJsonStructure(['reply', 'links']);
        $this->assertStringContainsString('Gmail', (string) $res->json('reply'));
    }

    public function test_eic_bell_shows_pending_story_and_editor_has_30_fonts_bold_italic_and_sweetalert_delete(): void
    {
        $cat = Newscategory::where('slug', 'fiction')->first();
        $sub = $cat ? Newssubcategory::where('category_id', $cat->id)->first() : null;
        if (! $cat || ! $sub) {
            $this->markTestSkipped('Fiction category not seeded.');
        }

        $eic = $this->makeStaff('editor', 'bellEic');
        $email = 'writer.' . Str::lower(Str::random(6)) . '@nahau.test';
        $reader = new Maanuser;
        $reader->forceFill([
            'first_name' => 'Salma',
            'last_name' => 'Mussa',
            'email' => $email,
            'password' => Hash::make('WriterPass#2026'),
            'email_verified_at' => now(),
        ])->save();

        $author = NahauAuthor::create([
            'name' => 'Salma Mussa',
            'slug' => 'salma-mussa-' . Str::lower(Str::random(5)),
            'email' => $email,
            'role' => 'Author',
        ]);

        $series = NahauSeries::create([
            'title' => 'Sunset Over Zanzibar QA',
            'slug' => 'sunset-zanzibar-' . Str::lower(Str::random(5)),
            'author_id' => $author->id,
            'story_type' => 'fiction',
        ]);

        $specId = (int) (DB::table('newsspecialities')->value('id') ?: 1);
        $part = new News;
        $part->forceFill([
            'subcategory_id' => $sub->id,
            'speciality_id' => $specId,
            'reporter_id' => 1,
            'user_id' => 1,
            'title' => 'Chapter One: Harbour Breeze',
            'summary' => 'Opening',
            'description' => '<p>Opening scene.</p>',
            'status' => 0,
            'date' => now()->toDateString(),
            'viewers' => 0,
        ])->save();

        NahauStoryMeta::updateOrCreate(
            ['news_id' => $part->id],
            [
                'slug' => 'sunset-ch1-' . $part->id,
                'author_id' => $author->id,
                'series_id' => $series->id,
                'chapter_no' => 1,
                'language' => 'en',
                'visible' => 1,
            ]
        );

        try {
            // 1. Writer studio renders SweetAlert2 delete (no native confirm) + 30 fonts + Bold/Italic bar + generic approval notice
            $writeView = $this->actingAs($reader, 'maanuser')->get(route('account.story.partWrite', [$series->id, $part->id]));
            $writeView->assertOk()
                ->assertDontSee('return confirm(', false)
                ->assertSee('sweetalert2.all.min.js', false)
                ->assertSee('wait for approval')
                ->assertDontSee('sends it to the Editor-in-Chief')
                ->assertSee('id="btnFmtBold"', false)
                ->assertSee('id="btnFmtItalic"', false)
                ->assertSee('id="btnFontPicker"', false)
                ->assertSee('Playfair Display')
                ->assertSee('Dancing Script')
                ->assertSee('Great Vibes')
                ->assertSee('Pacifico')
                ->assertSee('Allura');

            // 2. Saving formatted Bold + Italic + Font Family preserves styling in DB
            $styledHtml = '<p><span style="font-family:\'Dancing Script\', cursive"><strong>Hello</strong> <em>Zanzibar</em></span></p>';
            $this->actingAs($reader, 'maanuser')->postJson(route('account.story.partSave', $part->id), [
                'title' => 'Chapter One: Harbour Breeze',
                'description' => $styledHtml,
            ])->assertOk();

            $savedDesc = (string) $part->fresh()->description;
            $this->assertStringContainsString('Dancing Script', $savedDesc);
            $this->assertStringContainsString('<strong>Hello</strong>', $savedDesc);
            $this->assertStringContainsString('<em>Zanzibar</em>', $savedDesc);

            // 3. Contributor submits Chapter 1 -> Editor-in-Chief approves Chapter 1 -> Contributor submits Chapter 2 on ongoing story -> EIC bell shows Chapter 2!
            $pubCh1 = $this->actingAs($reader, 'maanuser')->post(route('account.story.partPublish', $part->id), [
                'title' => 'Chapter One: Harbour Breeze',
                'description' => $styledHtml,
                'progression' => 'ongoing',
            ]);
            $pubCh1->assertRedirect();
            $this->assertStringContainsString('waiting for approval', strtolower((string) session('ok')));
            $this->assertStringNotContainsString('editor-in-chief', strtolower((string) session('ok')));

            $this->actingAs($eic)->get(route('editor.dashboard'))
                ->assertOk()
                ->assertSee('Chapter Awaiting Approval')
                ->assertSee('Sunset Over Zanzibar QA')
                ->assertSee('<span class="dot"></span>', false);

            // Approve Chapter 1
            $this->actingAs($eic)->postJson(route('editor.stories.approve', $part->id))->assertOk();
            $this->assertSame(1, (int) $part->fresh()->status);

            // Now add Chapter 2 (submitted for approval) + Chapter 3 (still unfinished draft)
            $part2 = new News;
            $part2->forceFill([
                'subcategory_id' => $sub->id, 'speciality_id' => $specId, 'reporter_id' => 1, 'user_id' => 1,
                'title' => 'Chapter Two: Midnight Dhow', 'summary' => 'Ch 2', 'description' => '<p>Ch 2</p>',
                'status' => 0, 'date' => now()->toDateString(), 'viewers' => 0,
            ])->save();
            NahauStoryMeta::updateOrCreate(['news_id' => $part2->id], [
                'slug' => 'sunset-ch2-' . $part2->id, 'author_id' => $author->id, 'series_id' => $series->id,
                'chapter_no' => 2, 'language' => 'en', 'visible' => 1,
            ]);

            $part3Draft = new News;
            $part3Draft->forceFill([
                'subcategory_id' => $sub->id, 'speciality_id' => $specId, 'reporter_id' => 1, 'user_id' => 1,
                'title' => 'Chapter Three: Draft Only', 'summary' => 'Ch 3', 'description' => '<p>Draft</p>',
                'status' => 0, 'date' => now()->toDateString(), 'viewers' => 0,
            ])->save();
            NahauStoryMeta::updateOrCreate(['news_id' => $part3Draft->id], [
                'slug' => 'sunset-ch3-' . $part3Draft->id, 'author_id' => $author->id, 'series_id' => $series->id,
                'chapter_no' => 3, 'language' => 'en', 'visible' => 1,
            ]);

            // Submit Chapter 2 -> EIC bell & dashboard MUST show Chapter 2 even though Chapter 1 is already live!
            $this->actingAs($reader, 'maanuser')->post(route('account.story.partPublish', $part2->id), [
                'title' => 'Chapter Two: Midnight Dhow', 'description' => '<p>Ch 2</p>', 'progression' => 'ongoing',
            ])->assertRedirect();

            $this->actingAs($eic)->get(route('editor.dashboard'))
                ->assertOk()
                ->assertSee('Chapter Awaiting Approval')
                ->assertSee('Chapter Two: Midnight Dhow');

            // Approving Chapter 2 publishes Chapter 2 ONLY (unfinished draft Chapter 3 stays status 0)
            $this->actingAs($eic)->postJson(route('editor.stories.approve', $part2->id))->assertOk();
            $this->assertSame(1, (int) $part2->fresh()->status);
            $this->assertSame(0, (int) $part3Draft->fresh()->status);

            // 4. Contributor Dashboard renders all real-data analytics charts (Donut, Ongoing vs Complete, Views, Chapters, Stars & Comments)
            $dash = $this->actingAs($reader, 'maanuser')->get(route('account.dashboard'));
            $dash->assertOk()
                ->assertSee('Submitted Stories Status')
                ->assertSee('Ongoing vs Complete Stories')
                ->assertSee('Readers Viewing Each Story')
                ->assertSee('Chapters per Story')
                ->assertSee('Stars &amp; Comments per Story', false)
                ->assertSee('chContribStatusDonut', false)
                ->assertSee('chContribProgDonut', false)
                ->assertSee('chContribViews', false)
                ->assertSee('chContribChapters', false)
                ->assertSee('chContribEngagement', false)
                ->assertSee('Sunset Over Zanzibar QA');

            NahauStoryMeta::whereIn('news_id', [$part2->id, $part3Draft->id])->delete();
            $part2->delete();
            $part3Draft->delete();
        } finally {
            NahauStoryMeta::where('news_id', $part->id)->delete();
            $part->delete();
            $series->delete();
            $author->delete();
            $reader->delete();
            $eic->delete();
        }
    }

    public function test_voices_counts_distinct_stories_reader_hides_staff_profile_and_ignores_staff_views(): void
    {
        $cat = DB::table('newscategories')->where('slug', 'fiction')->first();
        $sub = $cat ? DB::table('newssubcategories')->where('category_id', $cat->id)->first() : null;
        if (! $cat || ! $sub) {
            $this->markTestSkipped('Fiction category/subcategory missing in DB.');
        }

        $tag = Str::lower(Str::random(6));
        $author = NahauAuthor::create([
            'name' => 'Voices QA Author ' . $tag,
            'slug' => 'voices-qa-' . $tag,
            'email' => 'voices-' . $tag . '@nahau.test',
            'role' => 'Writer',
            'city' => 'Tanzania',
            'show_on_home' => 1,
            'home_order' => 0,
        ]);

        $series = NahauSeries::create([
            'title' => 'Four Chapter Novel ' . $tag,
            'slug' => 'four-chapter-novel-' . $tag,
            'author_id' => $author->id,
            'story_type' => 'fiction',
        ]);

        $specId = (int) (DB::table('newsspecialities')->value('id') ?: 1);
        $chapters = [];
        for ($i = 1; $i <= 4; $i++) {
            $n = new News;
            $n->forceFill([
                'subcategory_id' => $sub->id,
                'speciality_id' => $specId,
                'reporter_id' => 1,
                'user_id' => 1,
                'title' => "Chapter {$i}: Voices Test {$tag}",
                'summary' => "Summary {$i}",
                'description' => "<p>Body of chapter {$i}.</p>",
                'status' => 1,
                'date' => now()->toDateString(),
                'viewers' => 0,
            ])->save();

            NahauStoryMeta::updateOrCreate(['news_id' => $n->id], [
                'slug' => "voices-ch{$i}-{$tag}-{$n->id}",
                'author_id' => $author->id,
                'series_id' => $series->id,
                'chapter_no' => $i,
                'language' => 'en',
                'visible' => 1,
            ]);
            $chapters[] = $n;
        }

        $ch1 = $chapters[0];
        $ch1Slug = "voices-ch1-{$tag}-{$ch1->id}";

        $admin = $this->makeStaff('super-admin', 'adminqa');
        $eic = $this->makeStaff('editor', 'eicqa');
        $se = $this->makeStaff('section-editor', 'seqa');
        $translator = $this->makeStaff('translator', 'transqa');

        $normalReader = Maanuser::create([
            'first_name' => 'Amina',
            'last_name' => 'Reader',
            'email' => 'amina-' . $tag . '@nahau.test',
            'password' => Hash::make('ReaderPass123!'),
        ]);

        try {
            \App\Nahau\Reads::clearStaticCache();

            // 1. Meet the voices must show "1 story" (NOT "4 stories") for a 1-story, 4-chapter author
            $homeRes = $this->get('/');
            $homeRes->assertOk();
            $voices = $homeRes->viewData('voices');
            $matchedVoice = $voices->firstWhere('id', $author->id);
            $this->assertNotNull($matchedVoice);
            $this->assertSame(1, (int) $matchedVoice->story_count, 'Meet the voices must count distinct stories, not chapters.');

            // 2. Reading environment hides Profile link for ALL 4 staff roles AND completely ignores their book views!
            foreach (['admin' => $admin, 'eic' => $eic, 'section_editor' => $se, 'translator' => $translator] as $label => $staff) {
                \App\Nahau\Reads::clearStaticCache();

                $readRes = $this->actingAs($staff, 'web')->get(route('n.en.read', ['slug' => $ch1Slug]));
                $readRes->assertOk()
                    ->assertDontSee('<span>Profile</span>', false)
                    ->assertSee('<span>Dashboard</span>', false);

                // Homepage dropdown must also hide Profile for all 4 staff roles (including Translator)
                $this->actingAs($staff, 'web')->get('/')
                    ->assertOk()
                    ->assertDontSee('<span class="nh-rd-link-text">Profile</span>', false);

                // Sending reading beat & audio event as staff must also be ignored
                $this->actingAs($staff, 'web')->postJson(route('engage.beat', $ch1->id), ['p' => 55])->assertOk();
                $this->actingAs($staff, 'web')->postJson(route('engage.audio', $ch1->id), [
                    'event' => 'play',
                    'lang' => 'en',
                    'listened' => 12,
                    'duration' => 60,
                ])->assertOk();

                $this->assertSame(
                    0,
                    (int) $ch1->fresh()->viewers,
                    "Staff role [{$label}] must NOT increment news.viewers."
                );
                $this->assertSame(
                    0,
                    DB::table('nahau_reads')->whereIn('news_id', collect($chapters)->pluck('id'))->count(),
                    "Staff role [{$label}] must NOT insert into nahau_reads."
                );
                $this->assertSame(
                    0,
                    DB::table('nahau_reading')->where('news_id', $ch1->id)->count(),
                    "Staff role [{$label}] must NOT insert into nahau_reading."
                );
            }

            // 3. Normal reader DOES see Profile in reading environment AND IS tracked as 1 unique viewer
            \App\Nahau\Reads::clearStaticCache();
            $this->app['auth']->guard('web')->logout();
            $readerRes = $this->actingAs($normalReader, 'maanuser')->get(route('n.en.read', ['slug' => $ch1Slug]));
            $readerRes->assertOk()
                ->assertSee('<span>Profile</span>', false);

            $this->assertSame(1, (int) $ch1->fresh()->viewers);
            $this->assertSame(1, \App\Nahau\Reads::storyViewersCount($ch1->id, $series->id));

            // 4. Even if historical staff view rows exist in nahau_reads, storyViewersCount & card stats exclude them
            if (Schema::hasColumn('nahau_reads', 'viewer_user_id')) {
                DB::table('nahau_reads')->insert([
                    'news_id' => $ch1->id,
                    'visitor' => 'legacy-staff-visitor-' . $tag,
                    'viewer_user_id' => $admin->id,
                    'day' => now()->toDateString(),
                    'created_at' => now(),
                ]);
                News::where('id', $ch1->id)->increment('viewers');
                \App\Nahau\Reads::clearStaticCache();

                $this->assertSame(1, \App\Nahau\Reads::storyViewersCount($ch1->id, $series->id));
                $cardRow = \App\Nahau\Stories::inCatalog()->where('news.id', $ch1->id)->first();
                \App\Nahau\Stories::hydrateCardStats([$cardRow]);
                $this->assertSame(1, (int) $cardRow->_card_stats['viewers_count']);
                $viewerNames = $cardRow->_card_stats['viewers']->pluck('name')->all();
                $this->assertContains('Amina', $viewerNames);
                $this->assertNotContains($admin->first_name, $viewerNames);
            }
        } finally {
            $ids = collect($chapters)->pluck('id')->all();
            DB::table('nahau_reads')->whereIn('news_id', $ids)->delete();
            DB::table('nahau_reading')->whereIn('news_id', $ids)->delete();
            if (Schema::hasTable('nahau_audio_events')) {
                DB::table('nahau_audio_events')->whereIn('news_id', $ids)->delete();
            }
            NahauStoryMeta::whereIn('news_id', $ids)->delete();
            News::whereIn('id', $ids)->delete();
            $series->delete();
            $author->delete();
            $normalReader->delete();
            $admin->delete();
            $eic->delete();
            $se->delete();
            $translator->delete();
            \App\Nahau\Reads::clearStaticCache();
        }
    }
}

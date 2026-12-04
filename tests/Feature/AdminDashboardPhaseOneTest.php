<?php

namespace Tests\Feature;

use App\Mail\UserInvitationMail;
use App\Models\NahauAuthor;
use App\Models\NahauOpportunity;
use App\Models\NahauPage;
use App\Models\NahauSeries;
use App\Models\NahauStoryMeta;
use App\Models\NahauTeam;
use App\Models\News;
use App\Models\Newscategory;
use App\Models\Newssubcategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDashboardPhaseOneTest extends TestCase
{
    private function makeAdmin(): User
    {
        $role = Role::where('slug', 'admin')->first() ?: Role::where('slug', 'super-admin')->firstOrFail();
        $u = new User;
        $u->forceFill([
            'first_name' => 'Test',
            'last_name' => 'Administrator',
            'user_name' => 'testadmin_' . uniqid(),
            'email' => 'testadmin_' . uniqid() . '@nahau.test',
            'password' => Hash::make('AdminPass1234!'),
            'user_type' => '3',
            'is_active' => 1,
            'is_approve' => 1,
            'must_change_password' => false,
        ])->save();
        $u->roles()->sync([$role->id]);

        return $u;
    }

    private function dropUser(?User $u): void
    {
        if (! $u) {
            return;
        }
        $u->roles()->detach();
        $u->delete();
    }

    public function test_admin_all_stories_deduplicates_series_excludes_jobs_controls_visibility_and_previews(): void
    {
        $admin = $this->makeAdmin();
        $uid = uniqid();
        $author = NahauAuthor::create([
            'name' => 'Neema Writer ' . $uid,
            'slug' => 'neema-writer-' . $uid,
            'email' => 'neema_' . $uid . '@nahau.test',
            'role' => 'Author',
        ]);

        $ficCat = Newscategory::where('slug', 'fiction')->firstOrFail();
        $ficSub = Newssubcategory::where('category_id', $ficCat->id)->firstOrFail();
        $jobCat = Newscategory::where('slug', 'jobs-careers')->first();
        $jobSub = $jobCat ? Newssubcategory::where('category_id', $jobCat->id)->first() : null;

        $series = NahauSeries::create([
            'title' => 'River of Gold ' . $uid,
            'slug' => 'river-of-gold-' . $uid,
            'author_id' => $author->id,
            'language' => 'en',
            'story_type' => 'fiction',
            'progression' => 'ongoing',
            'published_at' => now(),
        ]);

        $ch1 = News::create([
            'title' => 'Chapter 1 Opening ' . $uid,
            'summary' => 'Opening chapter',
            'description' => 'Chapter one full text for testing visibility and reading.',
            'subcategory_id' => $ficSub->id,
            'speciality_id' => 1,
            'reporter_id' => $admin->id,
            'user_id' => $admin->id,
            'breaking_news' => 0,
            'viewers' => 12,
            'status' => 1,
            'date' => now()->toDateString(),
            'image' => json_encode([]),
        ]);
        NahauStoryMeta::updateOrCreate(['news_id' => $ch1->id], [
            'slug' => 'river-ch1-' . $uid,
            'series_id' => $series->id,
            'author_id' => $author->id,
            'chapter_no' => 1,
            'language' => 'en',
            'label' => 'Fiction',
            'visible' => 1,
        ]);

        $ch2 = News::create([
            'title' => 'Chapter 2 Horizon ' . $uid,
            'summary' => 'Second chapter',
            'description' => 'Chapter two full text.',
            'subcategory_id' => $ficSub->id,
            'speciality_id' => 1,
            'reporter_id' => $admin->id,
            'user_id' => $admin->id,
            'breaking_news' => 0,
            'viewers' => 30,
            'status' => 1,
            'date' => now()->toDateString(),
            'image' => json_encode([]),
        ]);
        NahauStoryMeta::updateOrCreate(['news_id' => $ch2->id], [
            'slug' => 'river-ch2-' . $uid,
            'series_id' => $series->id,
            'author_id' => $author->id,
            'chapter_no' => 2,
            'language' => 'en',
            'label' => 'Fiction',
            'visible' => 1,
        ]);

        $jobStory = null;
        if ($jobSub) {
            $jobStory = News::create([
                'title' => 'Hidden Jobs Article ' . $uid,
                'summary' => 'Should never appear in All Stories',
                'description' => 'Job career content',
                'subcategory_id' => $jobSub->id,
                'speciality_id' => 1,
                'reporter_id' => $admin->id,
                'user_id' => $admin->id,
                'breaking_news' => 0,
                'viewers' => 5,
                'status' => 1,
                'date' => now()->toDateString(),
                'image' => json_encode([]),
            ]);
            NahauStoryMeta::updateOrCreate(['news_id' => $jobStory->id], [
                'slug' => 'hidden-job-' . $uid,
                'author_id' => $author->id,
                'language' => 'en',
                'label' => 'Jobs',
                'visible' => 1,
            ]);
        }

        try {
            $html = $this->actingAs($admin, 'web')
                ->get(route('admin.stories', ['q' => $uid]))
                ->assertOk()
                ->getContent();

            // Sidebar has NO Series (Novels)
            $this->assertStringNotContainsString('Series (Novels)', $html);
            // Status filter has Waiting approval & Published
            $this->assertStringContainsString('Waiting approval', $html);
            $this->assertStringContainsString('All status', $html);
            // Shows book ONCE (not Chapter 2 as a second row) and sums real views (12 + 30 = 42)
            $this->assertStringContainsString('River of Gold ' . $uid, $html);
            $this->assertStringNotContainsString('Chapter 2 Horizon ' . $uid, $html);
            $this->assertStringContainsString('>42<', $html);
            // Excludes Jobs section story
            $this->assertStringNotContainsString('Hidden Jobs Article ' . $uid, $html);
            // No Edit / Delete buttons in table
            $this->assertStringNotContainsString('data-del=', $html);
            $this->assertStringNotContainsString(route('admin.stories.edit', $ch1->id), $html);
            // New story links to in-admin studio
            $this->assertStringContainsString(route('admin.stories.studio.mine'), $html);
            // Preview eye links to admin preview
            $this->assertStringContainsString(route('admin.stories.preview', $ch1->id), $html);

            // Toggle visibility to Hidden (0)
            $this->actingAs($admin, 'web')
                ->patchJson(route('admin.stories.visibility', $ch1->id), ['value' => 0])
                ->assertOk()
                ->assertJson(['ok' => true, 'visible' => 0]);

            // Both chapters hidden in DB
            $this->assertSame(0, (int) NahauStoryMeta::where('news_id', $ch1->id)->value('visible'));
            $this->assertSame(0, (int) NahauStoryMeta::where('news_id', $ch2->id)->value('visible'));

            // Hidden story does NOT appear in public Latest Stories API or Fiction section
            $apiHtml = $this->getJson(route('api.latest.stories', ['offset' => 0, 'limit' => 40]))
                ->assertOk()
                ->json('html');
            $this->assertStringNotContainsString('River of Gold ' . $uid, $apiHtml);

            // Admin can STILL preview the hidden story and click Start reading
            $this->actingAs($admin, 'web')
                ->get(route('admin.stories.preview', $ch1->id))
                ->assertOk()
                ->assertSee('River of Gold ' . $uid)
                ->assertSee('Start reading');

            $this->actingAs($admin, 'web')
                ->get(nroute('read', ['slug' => 'river-ch1-' . $uid]))
                ->assertOk()
                ->assertSee('Chapter one full text');

            // Toggle back to Visible (1)
            $this->actingAs($admin, 'web')
                ->patchJson(route('admin.stories.visibility', $ch1->id), ['value' => 1])
                ->assertOk()
                ->assertJson(['ok' => true, 'visible' => 1]);

            $this->assertSame(1, (int) NahauStoryMeta::where('news_id', $ch1->id)->value('visible'));
        } finally {
            NahauStoryMeta::whereIn('news_id', array_filter([$ch1->id, $ch2->id, $jobStory?->id]))->delete();
            News::whereIn('id', array_filter([$ch1->id, $ch2->id, $jobStory?->id]))->delete();
            $series->delete();
            $author->delete();
            $this->dropUser($admin);
        }
    }

    public function test_admin_new_story_studio_workflow_mirrors_my_stories(): void
    {
        $admin = $this->makeAdmin();
        $seriesId = null;
        $partId = null;

        try {
            // 1. Clicking "New story" opens My Stories pipeline inside All Stories
            $this->actingAs($admin, 'web')
                ->get(route('admin.stories.studio.mine'))
                ->assertOk()
                ->assertSee('Writing: My Stories')
                ->assertSee('Add New Story');

            // 2. Add New Story creates draft series and redirects to details studio
            $resp = $this->actingAs($admin, 'web')
                ->get(route('admin.stories.studio.create'));
            $resp->assertRedirect();
            $location = (string) $resp->headers->get('Location');
            $this->assertMatchesRegularExpression('#/admin/stories/studio/(\d+)/edit#', $location);
            preg_match('#/admin/stories/studio/(\d+)/edit#', $location, $m);
            $seriesId = (int) $m[1];

            // 3. Save Story Details -> moves to contents tab
            $this->actingAs($admin, 'web')
                ->post(route('admin.stories.studio.saveDetails'), [
                    'id' => $seriesId,
                    'title' => 'Admin Studio Tale ' . $seriesId,
                    'description' => 'A compelling story crafted inside the Admin studio.',
                    'language' => 'en',
                    'story_type' => 'fiction',
                    'genre' => 'Short Story',
                    'copyright' => 'All Rights Reserved',
                    'rating' => 'general',
                ])
                ->assertRedirect(route('admin.stories.studio.edit', ['id' => $seriesId, 'tab' => 'contents']));

            // 4. Create Part -> opens distraction-free writer
            $partResp = $this->actingAs($admin, 'web')
                ->post(route('admin.stories.studio.partCreate', $seriesId));
            $partResp->assertRedirect();
            preg_match('#/part/(\d+)#', (string) $partResp->headers->get('Location'), $pm);
            $partId = (int) $pm[1];

            // 5. Writer page loads, draft saves via AJAX, and publishes cleanly
            $this->actingAs($admin, 'web')
                ->get(route('admin.stories.studio.partWrite', [$seriesId, $partId]))
                ->assertOk()
                ->assertSee('Admin Studio Tale ' . $seriesId);

            $this->actingAs($admin, 'web')
                ->postJson(route('admin.stories.studio.partSave', $partId), [
                    'title' => 'Part One: Sunrise',
                    'description' => 'The sunrise painted Kilimanjaro in warm gold.',
                ])
                ->assertOk()
                ->assertJson(['status' => 'saved']);

            $this->actingAs($admin, 'web')
                ->post(route('admin.stories.studio.partPublish', $partId), [
                    'title' => 'Part One: Sunrise',
                    'description' => 'The sunrise painted Kilimanjaro in warm gold.',
                    'progression' => 'ongoing',
                ])
                ->assertRedirect(route('admin.stories.studio.edit', ['id' => $seriesId, 'tab' => 'contents']));

            // 6. Verify story now appears in Admin's My Stories list as Published
            $this->actingAs($admin, 'web')
                ->get(route('admin.stories.studio.mine'))
                ->assertOk()
                ->assertSee('Admin Studio Tale ' . $seriesId)
                ->assertSee('Published');

            // 7. Reader preview renders cleanly
            $this->actingAs($admin, 'web')
                ->get(route('admin.stories.studio.readerPreview', [$seriesId, $partId]))
                ->assertOk()
                ->assertSee('Part One: Sunrise');

            // 8. Delete cleans up series and chapter
            $this->actingAs($admin, 'web')
                ->deleteJson(route('admin.stories.studio.delete', $seriesId))
                ->assertOk()
                ->assertJson(['success' => true]);
            $seriesId = null;
            $partId = null;
        } finally {
            if ($partId) {
                NahauStoryMeta::where('news_id', $partId)->delete();
                News::where('id', $partId)->delete();
            }
            if ($seriesId) {
                NahauSeries::where('id', $seriesId)->delete();
            }
            NahauAuthor::where('user_id', $admin->id)->delete();
            $this->dropUser($admin);
        }
    }

    public function test_admin_opportunities_table_visibility_and_conditional_preview(): void
    {
        $admin = $this->makeAdmin();
        $uid = uniqid();

        $pubOpp = NahauOpportunity::create([
            'slug' => 'senior-dev-' . $uid,
            'title' => 'Senior Dev ' . $uid,
            'type' => 'job',
            'employer' => 'Ubitech Labs',
            'location' => 'Dar es Salaam',
            'description' => 'Great role.',
            'apply_link' => 'https://example.com/apply',
            'opening_date' => now()->toDateString(),
            'closing_date' => now()->addDays(15)->toDateString(),
            'verified_by' => 'Editor',
            'verified_on' => now()->toDateString(),
            'status' => 'published',
            'visible' => 1,
            'published_at' => now(),
        ]);

        $rejOpp = NahauOpportunity::create([
            'slug' => 'rejected-role-' . $uid,
            'title' => 'Rejected Role ' . $uid,
            'type' => 'internship',
            'employer' => 'Demo Corp',
            'location' => 'Arusha',
            'description' => 'Rejected role.',
            'apply_link' => 'https://example.com/apply2',
            'opening_date' => now()->toDateString(),
            'closing_date' => now()->addDays(10)->toDateString(),
            'status' => 'rejected',
            'visible' => 1,
        ]);

        try {
            $html = $this->actingAs($admin, 'web')
                ->get(route('admin.nahau.index', 'opportunities'))
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString('Senior Dev ' . $uid, $html);
            $this->assertStringContainsString('Rejected Role ' . $uid, $html);
            $this->assertStringContainsString('Opening date', $html);
            $this->assertStringContainsString('Closing date', $html);
            $this->assertStringContainsString('id="tf"', $html);
            // NO Add / Edit / Delete for Admin
            $this->assertStringNotContainsString(route('admin.nahau.create', 'opportunities'), $html);
            $this->assertStringNotContainsString('data-del=', $html);
            // Published job has Preview link; Rejected job has NO Preview link
            $this->assertStringContainsString(nroute('opportunity', ['slug' => $pubOpp->slug]), $html);
            $this->assertStringNotContainsString(nroute('opportunity', ['slug' => $rejOpp->slug]), $html);

            // Admin blocked from creating/deleting opportunities
            $this->actingAs($admin, 'web')
                ->get(route('admin.nahau.create', 'opportunities'))
                ->assertForbidden();

            // Toggle visibility to Hidden (0) -> hidden from public site
            $this->actingAs($admin, 'web')
                ->patchJson(route('admin.nahau.toggle', ['opportunities', $pubOpp->id, 'visible']), ['value' => 0])
                ->assertOk()
                ->assertJson(['value' => 0]);

            // Guest cannot see hidden opportunity on list or detail page
            $this->app['auth']->guard('web')->logout();
            $this->get(nroute('opportunities'))
                ->assertOk()
                ->assertDontSee('Senior Dev ' . $uid);
            $this->get(nroute('opportunity', ['slug' => $pubOpp->slug]))
                ->assertNotFound();

            // Toggle back Visible (1) -> visible on public site
            $this->actingAs($admin, 'web')
                ->patchJson(route('admin.nahau.toggle', ['opportunities', $pubOpp->id, 'visible']), ['value' => 1])
                ->assertOk()
                ->assertJson(['value' => 1]);
            $this->app['auth']->guard('web')->logout();
            $this->get(nroute('opportunity', ['slug' => $pubOpp->slug]))
                ->assertOk()
                ->assertSee('Senior Dev ' . $uid);
        } finally {
            $pubOpp->delete();
            $rejOpp->delete();
            $this->dropUser($admin);
        }
    }

    public function test_admin_authors_invite_accept_and_redirect_to_author_dashboard(): void
    {
        Mail::fake();
        $admin = $this->makeAdmin();
        $uid = uniqid();
        $inviteEmail = 'invited_author_' . $uid . '@nahau.test';
        $invitedUser = null;
        $invitedAuthor = null;

        try {
            // 1. Invite modal renders with locked Role = Author
            $modalHtml = $this->actingAs($admin, 'web')
                ->get(route('admin.nahau.authors.inviteForm'), ['X-Requested-With' => 'XMLHttpRequest'])
                ->assertOk()
                ->getContent();
            $this->assertStringContainsString('value="Author" readonly', $modalHtml);

            // 2. Submit invite -> creates User (role author), NahauAuthor (status: Invitation sent), sends email
            $this->actingAs($admin, 'web')
                ->postJson(route('admin.nahau.authors.inviteStore'), [
                    'first_name' => 'Baraka',
                    'last_name' => 'Mushi',
                    'email' => $inviteEmail,
                    'role' => 'SuperAdminTamperAttempt', // must be ignored & locked to Author
                ])
                ->assertOk()
                ->assertJson(['mail_sent' => true]);

            Mail::assertSent(UserInvitationMail::class, function (UserInvitationMail $mail) use ($inviteEmail) {
                return $mail->hasTo($inviteEmail) && $mail->roleName === 'Author';
            });

            $invitedUser = User::where('email', $inviteEmail)->firstOrFail();
            $this->assertTrue($invitedUser->hasRole('author'));
            $this->assertFalse($invitedUser->hasRole('admin'));
            $this->assertNotEmpty($invitedUser->invitation_token);

            $invitedAuthor = NahauAuthor::where('email', $inviteEmail)->firstOrFail();
            $this->assertSame('Author', $invitedAuthor->role);
            $this->assertSame('invited', $invitedAuthor->invitation_status);
            $this->assertFalse((bool) $invitedAuthor->show_on_home);

            // Authors table shows "Invitation sent" and clickable link to profile
            $authorsHtml = $this->actingAs($admin, 'web')
                ->get(route('admin.nahau.index', 'authors'))
                ->assertOk()
                ->getContent();
            $this->assertStringContainsString('Baraka Mushi', $authorsHtml);
            $this->assertStringContainsString('Invitation sent', $authorsHtml);
            $this->assertStringContainsString(nroute('author', ['slug' => $invitedAuthor->slug]), $authorsHtml);

            // 3. Author accepts invitation and creates password -> status flips to Active + redirects to login drawer
            $token = $invitedUser->invitation_token;
            $this->app['auth']->guard('web')->logout();

            $this->get(route('invitation.accept', ['token' => $token]))
                ->assertOk()
                ->assertSee($inviteEmail);

            $this->post(route('invitation.accept.store', ['token' => $token]), [
                'password' => 'StrongAuthor2026',
                'password_confirmation' => 'StrongAuthor2026',
            ])
                ->assertRedirect('/')
                ->assertSessionHas('nahau_panel', 'login');

            $invitedAuthor->refresh();
            $this->assertNull($invitedAuthor->invitation_status);
            $this->assertTrue((bool) $invitedAuthor->show_on_home);

            // Homepage "Meet the voices" now displays Baraka Mushi with link to their profile
            $this->get('/')
                ->assertOk()
                ->assertSee('Baraka Mushi')
                ->assertSee(nroute('author', ['slug' => $invitedAuthor->slug]));

            // 4. Author signs in from homepage login drawer -> redirected straight to Author Dashboard (/admin)
            $this->from('/')->post(route('signin'), [
                'email' => $inviteEmail,
                'password' => 'StrongAuthor2026',
            ])->assertRedirect(route('admin.dashboard'));

            $this->get(route('admin.dashboard'))
                ->assertOk();

            // 5. Admin toggles Author Visibility to Hidden -> status becomes Inactive & hidden from homepage
            $this->actingAs($admin, 'web')
                ->patchJson(route('admin.nahau.toggle', ['authors', $invitedAuthor->id, 'show_on_home']), ['value' => 0])
                ->assertOk()
                ->assertJson(['value' => 0, 'status_label' => 'Inactive']);

            $this->app['auth']->guard('web')->logout();
            $this->get('/')
                ->assertOk()
                ->assertDontSee('Baraka Mushi');
        } finally {
            if ($invitedAuthor) {
                $invitedAuthor->delete();
            }
            if ($invitedUser) {
                $this->dropUser($invitedUser);
            }
            $this->dropUser($admin);
        }
    }

    public function test_admin_policy_pages_and_team_are_visibility_only_and_enforced_publicly(): void
    {
        $admin = $this->makeAdmin();
        $uid = uniqid();

        $page = NahauPage::create([
            'slug' => 'test-policy-' . $uid,
            'title_en' => 'Test Policy ' . $uid,
            'title_sw' => 'Sera Jaribio',
            'body_en' => '<p>Policy body text.</p>',
            'visible' => 1,
        ]);

        $member = NahauTeam::create([
            'name' => 'Amina Editor ' . $uid,
            'role' => 'Managing Editor',
            'sort' => 99,
            'visible' => 1,
        ]);

        try {
            // Policy Pages admin screen: NO Add / Edit / Delete, has Preview eye + Visibility radio
            $pagesHtml = $this->actingAs($admin, 'web')
                ->get(route('admin.nahau.index', 'pages'))
                ->assertOk()
                ->getContent();
            $this->assertStringContainsString('Test Policy ' . $uid, $pagesHtml);
            $this->assertStringNotContainsString(route('admin.nahau.create', 'pages'), $pagesHtml);
            $this->assertStringNotContainsString('data-del=', $pagesHtml);
            $this->assertStringContainsString(nroute('policy', ['page' => $page->slug]), $pagesHtml);

            // Team admin screen: NO Add / Edit / Delete, has Preview eye + Visibility radio
            $teamHtml = $this->actingAs($admin, 'web')
                ->get(route('admin.nahau.index', 'team'))
                ->assertOk()
                ->getContent();
            $this->assertStringContainsString('Amina Editor ' . $uid, $teamHtml);
            $this->assertStringNotContainsString(route('admin.nahau.create', 'team'), $teamHtml);
            $this->assertStringNotContainsString('data-del=', $teamHtml);
            $this->assertStringContainsString(nroute('about') . '#team', $teamHtml);

            // Admin cannot create/edit/delete Policy Pages or Team (403)
            $this->actingAs($admin, 'web')->get(route('admin.nahau.create', 'pages'))->assertForbidden();
            $this->actingAs($admin, 'web')->get(route('admin.nahau.create', 'team'))->assertForbidden();

            // Toggle Policy Page Hidden -> 404 for guests
            $this->actingAs($admin, 'web')
                ->patchJson(route('admin.nahau.toggle', ['pages', $page->id, 'visible']), ['value' => 0])
                ->assertOk()
                ->assertJson(['value' => 0, 'status_label' => 'Hidden']);

            // Toggle Team member Hidden -> hidden on public /about
            $this->actingAs($admin, 'web')
                ->patchJson(route('admin.nahau.toggle', ['team', $member->id, 'visible']), ['value' => 0])
                ->assertOk()
                ->assertJson(['value' => 0, 'status_label' => 'Hidden']);

            $this->app['auth']->guard('web')->logout();
            $this->get(nroute('policy', ['page' => $page->slug]))->assertNotFound();
            $this->get(nroute('about'))->assertOk()->assertDontSee('Amina Editor ' . $uid);

            // Toggle back to Visible -> publicly visible again
            $this->actingAs($admin, 'web')
                ->patchJson(route('admin.nahau.toggle', ['pages', $page->id, 'visible']), ['value' => 1])
                ->assertOk()
                ->assertJson(['value' => 1, 'status_label' => 'Visible']);
            $this->actingAs($admin, 'web')
                ->patchJson(route('admin.nahau.toggle', ['team', $member->id, 'visible']), ['value' => 1])
                ->assertOk()
                ->assertJson(['value' => 1, 'status_label' => 'Visible']);

            $this->app['auth']->guard('web')->logout();
            $this->get(nroute('policy', ['page' => $page->slug]))->assertOk()->assertSee('Test Policy ' . $uid);
            $this->get(nroute('about'))->assertOk()->assertSee('Amina Editor ' . $uid);
        } finally {
            $page->delete();
            $member->delete();
            $this->dropUser($admin);
        }
    }
}

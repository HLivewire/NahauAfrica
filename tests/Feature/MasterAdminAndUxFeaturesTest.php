<?php

namespace Tests\Feature;

use App\Models\NahauAuthor;
use App\Models\NahauPage;
use App\Models\NahauSubscriber;
use App\Models\Role;
use App\Models\User;
use App\Nahau\ActivePresence;
use App\Nahau\SiteContent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Tests\TestCase;

class MasterAdminAndUxFeaturesTest extends TestCase
{
    private array $cleanupUserIds = [];
    private array $cleanupAuthorIds = [];
    private array $cleanupSubEmails = [];

    protected function tearDown(): void
    {
        SiteContent::setSectionVisible('explore_sections', true);
        SiteContent::setSectionVisible('mission_vision', true);
        SiteContent::clearCache();

        if (! empty($this->cleanupAuthorIds)) {
            NahauAuthor::whereIn('id', $this->cleanupAuthorIds)->delete();
        }
        if (! empty($this->cleanupUserIds)) {
            DB::table('users_roles')->whereIn('user_id', $this->cleanupUserIds)->delete();
            User::whereIn('id', $this->cleanupUserIds)->delete();
        }
        if (! empty($this->cleanupSubEmails)) {
            NahauSubscriber::whereIn('email', $this->cleanupSubEmails)->delete();
            DB::table('nahau_newsletter_campaigns')->where('subject', 'QA Fiction Alert')->delete();
        }
        DB::table('nahau_active_presence')->where('path', '/qa-presence-test')->delete();

        parent::tearDown();
    }

    private function makeStaff(string $slug, string $pass = 'Pass@1234!'): User
    {
        $role = Role::where('slug', $slug)->firstOrFail();
        $u = new User;
        $u->forceFill([
            'first_name' => 'QA',
            'last_name' => ucfirst($slug),
            'email' => 'qa_' . $slug . '_' . uniqid() . '@nahauafrica.test',
            'user_name' => 'qa_' . uniqid(),
            'password' => $pass,
            'user_type' => $slug === 'admin' ? 2 : 3,
            'is_active' => 1,
            'password_changed_at' => now(),
        ])->save();
        DB::table('users_roles')->insert(['user_id' => $u->id, 'role_id' => $role->id]);
        $this->cleanupUserIds[] = $u->id;

        return $u->fresh();
    }

    public function test_role_controls_branding_carousel_and_read_only_eic_contributors(): void
    {
        $admin = $this->makeStaff('admin');
        $eic = $this->makeStaff('editor');

        // 1. No "Ubitech Solutions" anywhere in Admin dashboard + no New Story creation for Admin or EIC
        $admDash = $this->actingAs($admin, 'web')->withSession(['nahau_last_activity' => time()])->get('/admin');
        $admDash->assertOk();
        $admDash->assertDontSee('Ubitech Solutions');

        $this->actingAs($admin, 'web')->withSession(['nahau_last_activity' => time()])
            ->get('/admin/stories')
            ->assertOk()
            ->assertDontSee('New story');

        $this->actingAs($admin, 'web')->withSession(['nahau_last_activity' => time()])
            ->get('/admin/stories/create')
            ->assertStatus(403);

        $this->actingAs($eic, 'web')->withSession(['nahau_last_activity' => time()])
            ->get('/admin/stories/create')
            ->assertStatus(403);

        // 2. Editor-in-Chief has NO Site access and read-only Contributors directory (under /editor/*)
        $this->actingAs($eic, 'web')->withSession(['nahau_last_activity' => time()])
            ->get('/editor/nahau/pages')
            ->assertStatus(403);

        $eicAuth = $this->actingAs($eic, 'web')->withSession(['nahau_last_activity' => time()])
            ->get('/editor/nahau/authors');
        $eicAuth->assertOk();
        $eicAuth->assertSee('Read-only directory');
        $eicAuth->assertDontSee('data-block-toggle', false);
        $eicAuth->assertDontSee('data-author-del', false);
        $eicAuth->assertDontSee('authors/invite', false);

        // 3. Admin Carousel is visibility-only (cannot add/edit/delete), while EIC can add
        $this->actingAs($admin, 'web')->withSession(['nahau_last_activity' => time()])
            ->get('/admin/nahau/carousel')
            ->assertOk()
            ->assertSee('Admin visibility control only')
            ->assertDontSee(route('admin.nahau.create', 'carousel'), false);

        $this->actingAs($admin, 'web')->withSession(['nahau_last_activity' => time()])
            ->get('/admin/nahau/carousel/create')
            ->assertStatus(403);

        $this->actingAs($eic, 'web')->withSession(['nahau_last_activity' => time()])
            ->get('/admin/nahau/carousel/create')
            ->assertOk();
    }

    public function test_admin_site_sections_panel_hides_and_restores_public_sections(): void
    {
        $admin = $this->makeStaff('admin');

        $this->actingAs($admin, 'web')->withSession(['nahau_last_activity' => time()])
            ->get(route('admin.site-sections.index'))
            ->assertOk()
            ->assertSee('Explore Our Sections')
            ->assertSee('New Story Chapters')
            ->assertSee('Our Mission &amp; Vision', false);

        // Hide Mission & Vision -> disappears from About Us
        $this->actingAs($admin, 'web')->withSession(['nahau_last_activity' => time()])
            ->patchJson(route('admin.site-sections.toggle', 'mission_vision'), ['value' => 0])
            ->assertOk()
            ->assertJson(['ok' => true, 'visible' => false]);

        $this->get('/about')->assertOk()->assertDontSee('id="mission-vision"', false);

        // Restore Mission & Vision -> reappears on About Us
        $this->actingAs($admin, 'web')->withSession(['nahau_last_activity' => time()])
            ->patchJson(route('admin.site-sections.toggle', 'mission_vision'), ['value' => 1])
            ->assertOk()
            ->assertJson(['ok' => true, 'visible' => true]);

        $this->get('/about')->assertOk()->assertSee('id="mission-vision"', false);
    }

    public function test_admin_can_block_contributor_across_password_and_google_login_and_delete(): void
    {
        $admin = $this->makeStaff('admin');
        $contribUser = $this->makeStaff('contributor', 'WriterPass@123');
        $author = NahauAuthor::create([
            'user_id' => $contribUser->id,
            'name' => 'QA Blocked Author',
            'slug' => 'qa-blocked-' . uniqid(),
            'email' => $contribUser->email,
            'role' => 'Contributor',
            'show_on_home' => true,
        ]);
        $this->cleanupAuthorIds[] = $author->id;

        // Admin blocks contributor
        $this->actingAs($admin, 'web')->withSession(['nahau_last_activity' => time()])
            ->patchJson(route('admin.nahau.authors.block', $author->id), ['block' => 1])
            ->assertOk()
            ->assertJson(['ok' => true, 'blocked' => true]);

        $this->get('/logout');

        // Password login is refused
        $this->post('/signin', ['email' => $contribUser->email, 'password' => 'WriterPass@123'])
            ->assertRedirect()
            ->assertSessionHas('type', 'danger');
        $this->assertGuest('web');

        // Google OAuth callback is ALSO refused and redirected to login
        config(['services.google.client_id' => 'test-id', 'services.google.client_secret' => 'test-secret']);
        $fakeGoogleUser = new class($contribUser->email) {
            public array $user;
            public function __construct(private string $em) { $this->user = ['email_verified' => true]; }
            public function getEmail(): string { return $this->em; }
            public function getId(): string { return 'g-blocked-123'; }
            public function getName(): string { return 'QA Blocked'; }
            public function getAvatar(): ?string { return null; }
        };
        $driverMock = \Mockery::mock();
        $driverMock->shouldReceive('redirectUrl')->andReturnSelf();
        $driverMock->shouldReceive('user')->andReturn($fakeGoogleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($driverMock);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('home'))
            ->assertSessionHas('nahau_panel', 'login')
            ->assertSessionHas('type', 'danger');
        $this->assertGuest('web');
        $this->assertGuest('maanuser');

        // Admin deletes contributor
        $this->actingAs($admin, 'web')->withSession(['nahau_last_activity' => time()])
            ->deleteJson(route('admin.nahau.authors.destroy', $author->id))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseMissing('nahau_authors', ['id' => $author->id]);
    }

    public function test_section_editor_english_policy_editor_our_team_without_order_and_sweetalert(): void
    {
        $se = $this->makeStaff('section-editor');
        $page = NahauPage::first();
        if ($page) {
            $edit = $this->actingAs($se, 'web')->withSession(['nahau_last_activity' => time()])
                ->get(route('sectioneditor.pages.edit', $page->id));
            $edit->assertOk()
                ->assertSee('id="policyVisualEditor"', false)
                ->assertDontSee('Title (Kiswahili)')
                ->assertDontSee('Content (Kiswahili');
        }

        $team = $this->actingAs($se, 'web')->withSession(['nahau_last_activity' => time()])
            ->get(route('sectioneditor.team.index'));
        $team->assertOk()
            ->assertDontSee('<th>Order</th>', false)
            ->assertDontSee('Display Order')
            ->assertDontSee('return confirm(', false);
    }

    public function test_real_time_active_presence_distinguishes_multiple_browsers_on_same_ip(): void
    {
        // Two distinct browser tokens on the exact same IP address
        $this->withCookie('nh_vid', 'browser_token_alpha_1234567890')
            ->postJson(route('presence.ping'), ['path' => '/qa-presence-test'])
            ->assertOk();

        $this->withCookie('nh_vid', 'browser_token_beta_0987654321')
            ->postJson(route('presence.ping'), ['path' => '/qa-presence-test'])
            ->assertOk();

        $counts = ActivePresence::counts(5);
        $this->assertGreaterThanOrEqual(2, $counts['total']);
        $this->assertGreaterThanOrEqual(2, $counts['guests']);
    }

    public function test_three_stage_subscribe_interests_confirmation_preferences_and_targeted_newsletter(): void
    {
        Mail::fake();

        // Disposable email blocked
        $this->postJson(route('nahau.newsletter'), [
            'email' => 'spam@mailinator.com',
            'interests' => ['fiction'],
        ])->assertStatus(422);

        // Stage 1: Real reader subscribes with specific interests
        $email = 'reader_' . uniqid() . '@nahauafrica.test';
        $this->cleanupSubEmails[] = $email;

        $this->postJson(route('nahau.newsletter'), [
            'email' => $email,
            'interests' => ['fiction', 'african-heroes'],
            'language' => 'en',
        ])->assertOk();

        $sub = NahauSubscriber::where('email', $email)->firstOrFail();
        $this->assertSame(['fiction', 'african-heroes'], $sub->activeInterests());
        $this->assertNotNull($sub->manage_token);

        // Confirm subscription
        $this->get(route('nahau.newsletter.confirm', $sub->token))->assertRedirect();
        $sub->refresh();
        $this->assertNotNull($sub->confirmed_at);

        // Stage 3: Update preferences via signed manage link
        $this->get(route('nahau.newsletter.preferences', $sub->manage_token))
            ->assertOk()
            ->assertSee('Choose Your Story Interests');

        $this->post(route('nahau.newsletter.preferences.update', $sub->manage_token), [
            'interests' => ['fiction'],
            'language' => 'both',
        ])->assertRedirect();

        $sub->refresh();
        $this->assertSame(['fiction'], $sub->activeInterests());

        // Stage 2: Admin views Subscribers directory, while Section Editor dispatches Fiction newsletter
        $admin = $this->makeStaff('admin');
        $se = $this->makeStaff('section-editor');
        $this->actingAs($admin, 'web')->withSession(['nahau_last_activity' => time()])
            ->get(route('admin.subscribers.index'))
            ->assertOk()
            ->assertSee($email);

        $this->actingAs($se, 'web')->withSession(['nahau_last_activity' => time()])
            ->post(route('sectioneditor.subscribers.send'), [
                'subject' => 'QA Fiction Alert',
                'section' => 'fiction',
                'body' => 'Fresh fiction chapter just went live!',
            ])->assertRedirect(route('sectioneditor.subscribers.index'));

        $this->assertDatabaseHas('nahau_newsletter_campaigns', ['subject' => 'QA Fiction Alert', 'section' => 'fiction']);
    }

    public function test_liquid_wave_lockout_ui_and_clean_error_message(): void
    {
        $home = $this->get('/');
        $home->assertOk()
            ->assertSee('nahau-lockout-bar', false)
            ->assertSee('id="nahauLockoutBar"', false)
            ->assertDontSee('nahau-wave-back', false)
            ->assertDontSee('nahau-wave-front', false)
            ->assertDontSee('Too many consecutive failed login attempts (3/3)');

        // Wrong login attempt shows clean simple "Invalid email or password."
        $resp = $this->post('/signin', [
            'email' => 'nonexistent_' . uniqid() . '@nahauafrica.test',
            'password' => 'wrongpass',
        ]);
        $resp->assertRedirect();
        $this->assertSame('Invalid email or password.', session('message'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\Role;
use App\Models\User;
use App\Nahau\AdminAnalytics;
use App\Nahau\ClientTelemetry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAnalyticsAndSecurityTest extends TestCase
{
    private array $cleanupUserIds = [];

    protected function tearDown(): void
    {
        if (! empty($this->cleanupUserIds)) {
            DB::table('users_roles')->whereIn('user_id', $this->cleanupUserIds)->delete();
            User::whereIn('id', $this->cleanupUserIds)->delete();
        }
        DB::table('nahau_search_logs')->where('term', 'analyticsqa_term_xyz')->delete();
        DB::table('nahau_audio_events')->where('language', 'qa')->delete();
        parent::tearDown();
    }

    private function createStaff(string $roleSlug, string $plainPassword = 'OldPassword@123', ?\Carbon\Carbon $pwChangedAt = null): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $email = 'qa_' . $roleSlug . '_' . uniqid() . '@nahauafrica.test';

        $u = new User;
        $u->forceFill([
            'first_name' => 'QA',
            'last_name' => ucfirst($roleSlug),
            'email' => $email,
            'user_name' => 'qa_' . uniqid(),
            'password' => $plainPassword,
            'user_type' => $roleSlug === 'super-admin' ? 1 : ($roleSlug === 'admin' ? 2 : 3),
            'is_active' => 1,
            'password_changed_at' => $pwChangedAt ?? now(),
        ])->save();

        DB::table('users_roles')->insert(['user_id' => $u->id, 'role_id' => $role->id]);
        $this->cleanupUserIds[] = $u->id;

        return $u->fresh();
    }

    public function test_admin_dashboard_renders_all_six_analytics_pillars_and_charts(): void
    {
        $admin = $this->createStaff('admin', 'FreshPass@123', now());

        // 1. Overview page renders sidebar Dashboard dropdown with all separate analytics links
        $overview = $this->actingAs($admin, 'web')
            ->withSession(['nahau_last_activity' => time()])
            ->get('/admin?range=30');

        $overview->assertStatus(200);
        $overview->assertSee('data-g="Dashboard"', false);
        foreach ([
            route('admin.analytics', 'content'),
            route('admin.analytics', 'readers'),
            route('admin.analytics', 'authors'),
            route('admin.analytics', 'translation'),
            route('admin.analytics', 'technical'),
            route('admin.analytics', 'editorial'),
        ] as $navUrl) {
            $overview->assertSee($navUrl, false);
        }
        $overview->assertSee('id="chOvMonthly"', false);
        $overview->assertSee('id="chOvReaders"', false);
        // Overview should NOT cram Technical Monitoring charts onto the main overview page
        $overview->assertDontSee('id="chUptimeLine"', false);

        // 2. Each of the 6 analytics sections loads cleanly on its own dedicated page with its specific charts
        $pages = [
            'content' => ['Content Analytics', ['chContentDonut3d', 'chContentMonthly', 'chMostViewed']],
            'readers' => ['Reader Engagement Analytics', ['chNewVsReturning', 'chDailyActivity', 'chDevicePie', 'chSearchTerms']],
            'authors' => ['Authors &amp; Contributors Analytics', ['chTopAuthorsViews', 'chMostActiveAuthors']],
            'translation' => ['Translation &amp; Audio Analytics', ['chLangDonut', 'chMostPlayedAudio']],
            'technical' => ['Website Traffic &amp; Technical Monitoring', ['chUptimeLine', 'chServerResources']],
            'editorial' => ['Editorial Workflow Analytics', ['chEditorStacked', 'chApprovalFunnel']],
        ];

        foreach ($pages as $slug => [$heading, $chartIds]) {
            $r = $this->actingAs($admin, 'web')
                ->withSession(['nahau_last_activity' => time()])
                ->get('/admin/analytics/' . $slug . '?range=30');
            $r->assertStatus(200);
            $r->assertSee($heading, false);
            foreach ($chartIds as $cid) {
                $r->assertSee('id="' . $cid . '"', false);
            }
        }

        $data = AdminAnalytics::build(30);
        $this->assertArrayHasKey('content', $data);
        $this->assertArrayHasKey('readers', $data);
        $this->assertArrayHasKey('authors', $data);
        $this->assertArrayHasKey('translation_audio', $data);
        $this->assertArrayHasKey('technical', $data);
        $this->assertArrayHasKey('editorial', $data);
        $this->assertGreaterThanOrEqual(0, $data['technical']['db_size_mb']);
    }

    public function test_telemetry_captures_search_terms_audio_events_devices_and_traffic_sources(): void
    {
        // Device & traffic source classification
        $this->assertSame('mobile', ClientTelemetry::deviceType('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148'));
        $this->assertSame('tablet', ClientTelemetry::deviceType('Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X)'));
        $this->assertSame('desktop', ClientTelemetry::deviceType('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/125.0'));

        $reqGoogle = Request::create('/fiction', 'GET', [], [], [], ['HTTP_HOST' => 'nahauafrica.test', 'HTTP_REFERER' => 'https://www.google.com/search?q=nahau']);
        $reqSocial = Request::create('/fiction', 'GET', [], [], [], ['HTTP_HOST' => 'nahauafrica.test', 'HTTP_REFERER' => 'https://l.facebook.com/l.php']);
        $reqDirect = Request::create('/fiction', 'GET', [], [], [], ['HTTP_HOST' => 'nahauafrica.test']);
        $this->assertSame('google', ClientTelemetry::trafficSource($reqGoogle));
        $this->assertSame('social', ClientTelemetry::trafficSource($reqSocial));
        $this->assertSame('direct', ClientTelemetry::trafficSource($reqDirect));

        // Real search logging
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/125.0'])
            ->get('/search?q=analyticsqa_term_xyz')
            ->assertStatus(200);

        $this->assertDatabaseHas('nahau_search_logs', ['term' => 'analyticsqa_term_xyz']);

        // Real audio play & complete telemetry
        $news = News::first();
        if ($news) {
            $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/125.0'])
                ->postJson('/engage/' . $news->id . '/audio', [
                    'event' => 'play',
                    'lang' => 'qa',
                    'listened' => 0,
                    'duration' => 120,
                ])->assertOk();

            $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/125.0'])
                ->postJson('/engage/' . $news->id . '/audio', [
                    'event' => 'complete',
                    'lang' => 'qa',
                    'listened' => 118,
                    'duration' => 120,
                ])->assertOk();

            $this->assertDatabaseHas('nahau_audio_events', ['news_id' => $news->id, 'language' => 'qa', 'event_type' => 'play']);
            $this->assertDatabaseHas('nahau_audio_events', ['news_id' => $news->id, 'language' => 'qa', 'event_type' => 'complete']);
        }
    }

    public function test_session_timeout_keeps_active_users_signed_in_and_restores_exact_page_after_inactivity(): void
    {
        $admin = $this->createStaff('admin', 'ActivePass@123', now());

        // 1. Active user (last activity 2 minutes ago) is NOT logged out
        $activeResp = $this->actingAs($admin, 'web')
            ->withSession(['nahau_last_activity' => time() - 120])
            ->get('/admin/stories');
        $activeResp->assertStatus(200);
        $this->assertAuthenticatedAs($admin, 'web');

        // 2. Idle user (last activity 31 minutes ago) IS logged out and redirected to login with intended URL saved
        $targetPath = '/admin/stories?section=fiction';
        $expiredResp = $this->actingAs($admin, 'web')
            ->withSession(['nahau_last_activity' => time() - (31 * 60)])
            ->get($targetPath);

        $expiredResp->assertRedirect(route('login'));
        $this->assertGuest('web');
        $this->assertStringContainsString('/admin/stories?section=fiction', (string) session('nahau_expired_return'));

        // 3. After signing back in via /signin (even if drawer sends return_to='/'), user returns to exact page!
        $loginResp = $this->post('/signin', [
            'email' => $admin->email,
            'password' => 'ActivePass@123',
            'return_to' => '/',
        ]);

        $this->assertAuthenticatedAs($admin, 'web');
        $this->assertStringContainsString('/admin/stories?section=fiction', (string) $loginResp->headers->get('Location'));
    }

    public function test_mandatory_admin_password_change_after_30_days_blocks_admin_until_updated(): void
    {
        $this->assertSame(43200, (int) config('nahau.admin_password_max_age_minutes'));

        // Admin whose password was changed 31 days ago (> 30-day policy)
        $expiredAdmin = $this->createStaff('admin', 'OldAdmin@123', now()->subDays(31));

        // 1. Blocked from dashboard AND other protected admin pages
        $this->actingAs($expiredAdmin, 'web')
            ->withSession(['nahau_last_activity' => time()])
            ->get('/admin')
            ->assertRedirect(route('admin.password.expired'));

        $this->actingAs($expiredAdmin, 'web')
            ->withSession(['nahau_last_activity' => time()])
            ->get('/admin/stories')
            ->assertRedirect(route('admin.password.expired'));

        // 2. Mandatory password change page renders cleanly with logo and 30 days policy
        $this->actingAs($expiredAdmin, 'web')
            ->withSession(['nahau_last_activity' => time()])
            ->get(route('admin.password.expired'))
            ->assertStatus(200)
            ->assertSee('adminassets/img/nahau/logo-light.png', false)
            ->assertSee('30 days', false)
            ->assertSee('Update Your Administrator Password', false)
            ->assertSee('Current Password', false)
            ->assertSee('New Password', false)
            ->assertSee('Confirm New Password', false);

        // 3. Wrong current password is rejected
        $this->actingAs($expiredAdmin, 'web')
            ->withSession(['nahau_last_activity' => time()])
            ->post(route('admin.password.expired.save'), [
                'current_password' => 'WrongPass@999',
                'password' => 'NewStrong@2026',
                'password_confirmation' => 'NewStrong@2026',
            ])
            ->assertSessionHasErrors('current_password');

        // 4. Weak or mismatched password is rejected
        $this->actingAs($expiredAdmin, 'web')
            ->withSession(['nahau_last_activity' => time()])
            ->post(route('admin.password.expired.save'), [
                'current_password' => 'OldAdmin@123',
                'password' => 'weak',
                'password_confirmation' => 'mismatch',
            ])
            ->assertSessionHasErrors('password');

        // 5. Valid strong password updates hash + password_changed_at and restores dashboard access
        $okResp = $this->actingAs($expiredAdmin, 'web')
            ->withSession(['nahau_last_activity' => time(), 'nahau_pw_intended' => url('/admin/stories')])
            ->post(route('admin.password.expired.save'), [
                'current_password' => 'OldAdmin@123',
                'password' => 'NewStrong@2026!',
                'password_confirmation' => 'NewStrong@2026!',
            ]);

        $okResp->assertRedirect(url('/admin/stories'));

        $expiredAdmin->refresh();
        $this->assertTrue(Hash::check('NewStrong@2026!', $expiredAdmin->password));
        $this->assertNotNull($expiredAdmin->password_changed_at);
        $this->assertTrue($expiredAdmin->password_changed_at->gt(now()->subMinute()));

        // 6. Now /admin loads normally without redirect!
        $this->actingAs($expiredAdmin, 'web')
            ->withSession(['nahau_last_activity' => time()])
            ->get('/admin')
            ->assertStatus(200);
    }

    public function test_non_admin_roles_are_not_blocked_by_admin_password_rotation(): void
    {
        $translator = $this->createStaff('translator', 'TransPass@123', now()->subHours(2));

        $this->actingAs($translator, 'web')
            ->withSession(['nahau_last_activity' => time()])
            ->get('/translator')
            ->assertStatus(200);
    }
}

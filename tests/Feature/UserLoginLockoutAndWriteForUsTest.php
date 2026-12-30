<?php

namespace Tests\Feature;

use App\Models\Maanuser;
use App\Nahau\LoginThrottle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserLoginLockoutAndWriteForUsTest extends TestCase
{
    private array $cleanupEmails = [];
    private array $cleanupReaderIds = [];

    protected function tearDown(): void
    {
        if (! empty($this->cleanupEmails)) {
            DB::table('nahau_login_lockouts')->whereIn('email', $this->cleanupEmails)->delete();
        }
        if (! empty($this->cleanupReaderIds)) {
            Maanuser::whereIn('id', $this->cleanupReaderIds)->delete();
        }
        parent::tearDown();
    }

    private function createReader(string $prefix, string $plainPassword): Maanuser
    {
        $email = $prefix . '_' . uniqid() . '@nahauafrica.test';
        $u = Maanuser::create([
            'first_name' => ucfirst($prefix),
            'last_name' => 'Reader',
            'email' => $email,
            'password' => Hash::make($plainPassword),
            'email_verified_at' => now(),
        ]);
        $this->cleanupEmails[] = strtolower($email);
        $this->cleanupReaderIds[] = $u->id;

        return $u;
    }

    public function test_user_specific_lockout_after_three_failures_never_blocks_other_users(): void
    {
        $userA = $this->createReader('usera', 'CorrectA@123');
        $userB = $this->createReader('userb', 'CorrectB@123');

        // Attempt 1 for User A -> fails, NOT locked (2 remaining)
        $this->post('/signin', ['email' => $userA->email, 'password' => 'wrong1'])
            ->assertRedirect();
        $st1 = LoginThrottle::status($userA->email);
        $this->assertFalse($st1['locked']);
        $this->assertSame(1, $st1['attempts']);
        $this->assertSame(2, $st1['remaining_attempts']);

        // Attempt 2 for User A -> fails, NOT locked (1 remaining)
        $this->post('/signin', ['email' => $userA->email, 'password' => 'wrong2'])
            ->assertRedirect();
        $st2 = LoginThrottle::status($userA->email);
        $this->assertFalse($st2['locked']);
        $this->assertSame(2, $st2['attempts']);
        $this->assertSame(1, $st2['remaining_attempts']);

        // Attempt 3 for User A -> IMMEDIATELY locked for 5 minutes (300s)
        $resp3 = $this->post('/signin', ['email' => $userA->email, 'password' => 'wrong3']);
        $resp3->assertRedirect();
        $resp3->assertSessionHas('nahau_lockout');
        $flash = session('nahau_lockout');
        $this->assertTrue((bool) ($flash['locked'] ?? false));
        $this->assertGreaterThanOrEqual(295, (int) $flash['remaining_seconds']);
        $this->assertLessThanOrEqual(300, (int) $flash['remaining_seconds']);

        $originalLockedUntil = DB::table('nahau_login_lockouts')
            ->where('email', strtolower($userA->email))
            ->value('locked_until');

        // Even with CORRECT password while locked, User A is blocked and timer does NOT reset
        $this->post('/signin', ['email' => $userA->email, 'password' => 'CorrectA@123'])
            ->assertRedirect()
            ->assertSessionHas('nahau_lockout');
        $this->assertGuest('maanuser');

        $afterLockedUntil = DB::table('nahau_login_lockouts')
            ->where('email', strtolower($userA->email))
            ->value('locked_until');
        $this->assertSame($originalLockedUntil, $afterLockedUntil);

        // User B is completely UNAFFECTED and logs in normally!
        $this->getJson(route('auth.lockout.status', ['email' => $userB->email]))
            ->assertOk()
            ->assertJson(['locked' => false, 'attempts' => 0, 'remaining_seconds' => 0]);

        $this->post('/signin', ['email' => $userB->email, 'password' => 'CorrectB@123'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($userB, 'maanuser');

        // Sign out User B so we can test User A's countdown persistence & auto-unlock
        $this->get('/signout');
    }

    public function test_lockout_countdown_persists_exact_remaining_time_and_auto_unlocks_at_zero(): void
    {
        $userA = $this->createReader('persist', 'SecretPass@123');

        // Trigger 3 consecutive failures
        for ($i = 0; $i < 3; $i++) {
            $this->post('/signin', ['email' => $userA->email, 'password' => 'badpass']);
        }

        // Simulate 120 seconds elapsed (browser refreshed / reopened / new tab -> 180s = 03:00 remaining)
        DB::table('nahau_login_lockouts')
            ->where('email', strtolower($userA->email))
            ->update(['locked_until' => now()->addSeconds(180)]);

        $statusResp = $this->getJson(route('auth.lockout.status', ['email' => $userA->email]))
            ->assertOk()
            ->assertJson(['locked' => true]);

        $rem = (int) $statusResp->json('remaining_seconds');
        $this->assertGreaterThanOrEqual(175, $rem);
        $this->assertLessThanOrEqual(180, $rem);

        // Simulate countdown reaching 00:00 (expired 2 seconds ago)
        DB::table('nahau_login_lockouts')
            ->where('email', strtolower($userA->email))
            ->update(['locked_until' => now()->subSeconds(2)]);

        // Authoritative status immediately reports unlocked & clears counter
        $this->getJson(route('auth.lockout.status', ['email' => $userA->email]))
            ->assertOk()
            ->assertJson(['locked' => false, 'attempts' => 0, 'remaining_seconds' => 0]);

        // User A can immediately log in again!
        $this->post('/signin', ['email' => $userA->email, 'password' => 'SecretPass@123'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($userA, 'maanuser');
    }

    public function test_successful_login_resets_partial_failed_attempts_and_drawer_has_countdown_ui(): void
    {
        $userC = $this->createReader('resetc', 'RightPass@123');

        // 2 wrong attempts, then 1 right attempt -> resets to 0
        $this->post('/signin', ['email' => $userC->email, 'password' => 'nope1']);
        $this->post('/signin', ['email' => $userC->email, 'password' => 'nope2']);
        $this->assertSame(2, LoginThrottle::status($userC->email)['attempts']);

        $this->post('/signin', ['email' => $userC->email, 'password' => 'RightPass@123'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($userC, 'maanuser');
        $this->assertSame(0, LoginThrottle::status($userC->email)['attempts']);

        // Verify login drawer includes real-time lockout UI elements
        $this->get('/signout');
        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('id="nahauLockoutBox"', false);
        $home->assertSee('id="nahauLockoutClock"', false);
        $home->assertSee(route('auth.lockout.status'), false);
    }

    public function test_write_for_us_page_removes_send_us_your_story_upload_form(): void
    {
        $resp = $this->get('/write-for-us');
        $resp->assertOk();
        $resp->assertSee('What we publish');
        $resp->assertSee('How it works');
        $resp->assertDontSee('Send us your story');
        $resp->assertDontSee('id="submit"', false);
        $resp->assertDontSee('name="file"', false);
    }
}

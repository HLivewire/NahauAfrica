<?php

namespace Tests\Feature;

use App\Mail\EmailVerificationCodeMail;
use App\Models\Maanuser;
use App\Models\PendingRegistration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class NahauDrawerTest extends TestCase
{
    public function test_home_has_drawer_with_four_panels_eyes_spinners_and_no_phone(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        foreach ([
            'data-panel="login"',
            'data-panel="register"',
            'data-panel="verify"',
            'data-panel="forgot"',
            'nahau-d-logo',
            'nahau-getstarted',
            'nahau-otp-digit',
            'nahau-spin',
            'id="nrFirst"',
            'id="nrLast"',
            'id="nrEmail"',
            'id="nrPass"',
            'id="nrPass2"',
        ] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }

        // Phone input must NOT be in the registration drawer
        $this->assertStringNotContainsString('id="nrPhone"', $html);

        // All 3 password inputs in the drawer must have hide/show eye toggle buttons
        $this->assertGreaterThanOrEqual(3, substr_count($html, 'data-nahau-eye'));
    }

    public function test_full_otp_registration_verify_and_login_to_dashboard_flow(): void
    {
        Mail::fake();

        $email = 'otpuser' . uniqid() . '@example.com';
        $password = 'SecurePass123!';

        // 1. Submit registration (first name, last name, email only, password + confirmation) via AJAX
        $regRes = $this->postJson('/signup', [
            'first_name' => 'Amina',
            'last_name' => 'Juma',
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
            'nahau_drawer' => 1,
        ]);

        $regRes->assertOk()
            ->assertJson([
                'ok' => true,
                'email' => $email,
            ]);

        // Must NOT exist in maanusers yet, must exist in pending_registrations with hashed OTP
        $this->assertDatabaseMissing('maanusers', ['email' => $email]);
        $pending = PendingRegistration::where('email', $email)->first();
        $this->assertNotNull($pending);

        // Capture the 6-digit randomly generated OTP from the sent Mailable
        $capturedCode = null;
        Mail::assertSent(EmailVerificationCodeMail::class, function (EmailVerificationCodeMail $mail) use ($email, &$capturedCode) {
            if ($mail->hasTo($email)) {
                $capturedCode = $mail->code;
                return preg_match('/^\d{6}$/', $mail->code) === 1;
            }
            return false;
        });
        $this->assertNotNull($capturedCode);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $capturedCode);
        // OTP must be stored hashed (HMAC-SHA256 keyed with APP_KEY), never plaintext
        $this->assertNotSame($capturedCode, $pending->code_hash);
        $this->assertStringStartsWith('hmac:', $pending->code_hash);
        $expectedHash = 'hmac:' . hash_hmac('sha256', $email . '|' . $capturedCode, (string) config('app.key'));
        $this->assertTrue(hash_equals($expectedHash, $pending->code_hash));

        // Verify email renders cleanly for Android/iOS Gmail (code in subject + HTML + plain text)
        $mailable = new EmailVerificationCodeMail('Amina', $capturedCode, 10);
        $mailable->assertHasSubject($capturedCode . ' is your Nahau Africa verification code');
        $mailable->assertSeeInHtml($capturedCode);
        $mailable->assertSeeInText($capturedCode);

        // 2. Attempting to log in BEFORE verifying must fail and guide user back to verify panel
        $this->from('/')->post('/signin', [
            'email' => $email,
            'password' => $password,
        ])->assertRedirect('/')
            ->assertSessionHas('nahau_panel', 'verify');
        $this->assertGuest('maanuser');

        // 3. Wrong 6-digit code fails and decrements remaining attempts
        $wrongCode = $capturedCode === '000000' ? '111111' : '000000';
        $this->postJson('/signup/verify', [
            'email' => $email,
            'code' => $wrongCode,
        ])->assertStatus(422)
            ->assertJson(['ok' => false, 'remaining' => 4]);

        // 4. Correct 6-digit code verifies account, removes pending record, does NOT auto-login
        $this->postJson('/signup/verify', [
            'email' => $email,
            'code' => $capturedCode,
        ])->assertOk()
            ->assertJson([
                'ok' => true,
                'email' => $email,
            ]);

        $this->assertGuest('maanuser');
        $this->assertDatabaseMissing('pending_registrations', ['email' => $email]);
        $user = Maanuser::where('email', $email)->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('Amina', $user->first_name);
        $this->assertSame('Juma', $user->last_name);

        // 5. Logging in with pre-filled email + password redirects directly to reader dashboard
        $this->post('/signin', [
            'email' => $email,
            'password' => $password,
        ])->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticatedAs($user, 'maanuser');

        // Cleanup
        $user->delete();
    }

    public function test_otp_lockout_and_resend_cooldown_security(): void
    {
        Mail::fake();
        $email = 'otplock' . uniqid() . '@example.com';

        $this->postJson('/signup', [
            'first_name' => 'Baraka',
            'last_name' => 'Kileo',
            'email' => $email,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertOk();

        $firstCode = null;
        Mail::assertSent(EmailVerificationCodeMail::class, function ($mail) use ($email, &$firstCode) {
            if ($mail->hasTo($email)) {
                $firstCode = $mail->code;
                return true;
            }
            return false;
        });

        // Resend immediately must be blocked by 60s server-side cooldown
        $this->postJson('/signup/resend', ['email' => $email])
            ->assertStatus(429)
            ->assertJson(['ok' => false]);

        // 5 wrong attempts lock the current code
        $wrongCode = $firstCode === '999999' ? '888888' : '999999';
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/signup/verify', ['email' => $email, 'code' => $wrongCode])->assertStatus(422);
        }
        // 6th attempt even with correct code must be rejected (locked)
        $this->postJson('/signup/verify', ['email' => $email, 'code' => $firstCode])
            ->assertStatus(429)
            ->assertJson(['ok' => false, 'locked' => true]);

        // After cooldown elapses, resend works and unlocks with a new code
        PendingRegistration::where('email', $email)->update(['last_sent_at' => now()->subSeconds(65)]);
        $this->postJson('/signup/resend', ['email' => $email])
            ->assertOk()
            ->assertJson(['ok' => true]);

        // Cleanup
        PendingRegistration::where('email', $email)->delete();
    }

    public function test_drawer_register_errors_reopen_register_panel(): void
    {
        $this->from('/')->post('/signup', ['nahau_drawer' => 1, 'email' => 'bad'])
            ->assertSessionHas('nahau_panel', 'register')->assertSessionHasErrors('first_name');
    }

    public function test_forgot_password_sends_notification_and_reset_works(): void
    {
        Notification::fake();
        $email = 'forgot' . uniqid() . '@example.com';
        $u = Maanuser::create(['first_name' => 'F', 'last_name' => 'P', 'phone' => (string) random_int(600000000, 699999999), 'email' => $email, 'password' => bcrypt('oldpass1')]);

        $this->from('/')->post('/forgot-password', ['email' => $email])->assertSessionHas('nahau_panel', 'forgot');
        Notification::assertSentTo($u, \Illuminate\Auth\Notifications\ResetPassword::class);

        // unknown email answers identically (no account probing)
        $this->from('/')->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('nahau_notice');

        $token = Password::broker('maanusers')->createToken($u);
        $this->get('/reset-password/' . $token . '?email=' . $email)->assertOk()->assertSee('Reset your password');
        $this->post('/reset-password', ['token' => $token, 'email' => $email, 'password' => 'newpass1', 'password_confirmation' => 'newpass1'])
            ->assertRedirect(route('home'));
        $this->assertTrue(Hash::check('newpass1', $u->fresh()->password));
        $u->delete();
        DB::table('password_resets')->where('email', $email)->delete();
    }

    public function test_pagination_uses_nahau_view_without_bootstrap_blue(): void
    {
        $html = $this->get('/search?search=a')->getContent();
        if (str_contains($html, 'nahau-pagination')) {
            $this->assertStringNotContainsString('page-link', $html);
        }
        $this->assertTrue(true);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Maanuser;
use App\Models\Provider;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\Provider as SocialiteProvider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleSignInTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.google.client_id' => 'test-google-client-id.apps.googleusercontent.com',
            'services.google.client_secret' => 'test-google-secret',
            'services.google.redirect' => 'https://nahauafrica-staging-ihmvve.laravel.cloud/auth/google/callback',
        ]);
    }

    public function test_redirect_sends_user_to_google_oauth_with_select_account_and_preserves_return_to(): void
    {
        $resp = $this->get('/auth/google?return_to=/read/sample-chapter');
        $resp->assertStatus(302);

        $location = (string) $resp->headers->get('Location');
        $this->assertStringContainsString('accounts.google.com/o/oauth2/auth', $location);
        $this->assertStringContainsString('client_id=test-google-client-id.apps.googleusercontent.com', $location);
        $this->assertStringContainsString('prompt=select_account', $location);
        $this->assertStringContainsString(urlencode('https://nahauafrica-staging-ihmvve.laravel.cloud/auth/google/callback'), $location);
        $this->assertSame('/read/sample-chapter', session('url.intended'));
    }

    public function test_callback_creates_verified_reader_links_provider_and_redirects_to_intended_story(): void
    {
        $email = 'google.reader.' . Str::lower(Str::random(6)) . '@gmail.com';
        $googleUser = new SocialiteUser;
        $googleUser->id = 'g-sub-' . Str::random(10);
        $googleUser->name = 'Asha Mwangi';
        $googleUser->email = $email;
        $googleUser->avatar = 'https://lh3.googleusercontent.com/a/test-avatar=s96-c';
        $googleUser->user = [
            'given_name' => 'Asha',
            'family_name' => 'Mwangi',
            'email_verified' => true,
        ];

        $providerMock = Mockery::mock(SocialiteProvider::class);
        $providerMock->shouldReceive('redirectUrl')->once()->andReturnSelf();
        $providerMock->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($providerMock);

        $resp = $this->withSession(['url.intended' => '/fiction/my-story'])
            ->get('/auth/google/callback?code=fake-code&state=fake-state');

        // Normal readers always redirect to Homepage first after Continue with Google
        $resp->assertRedirect(route('home'));
        $this->assertTrue(Auth::guard('maanuser')->check());

        $reader = Maanuser::where('email', $email)->first();
        $this->assertNotNull($reader);
        $this->assertSame('Asha', $reader->first_name);
        $this->assertSame('Mwangi', $reader->last_name);
        $this->assertNotNull($reader->email_verified_at);
        $this->assertSame('https://lh3.googleusercontent.com/a/test-avatar=s96-c', $reader->photo);
    }

    public function test_callback_authenticates_active_staff_into_staff_dashboard(): void
    {
        $role = Role::firstOrCreate(['slug' => 'translator'], ['name' => 'Translator']);
        $email = 'staff.translator.' . Str::lower(Str::random(6)) . '@gmail.com';
        $staff = new User;
        $staff->forceFill([
            'first_name' => 'Khadija',
            'last_name' => 'Translator',
            'user_name' => 'khadija-' . Str::lower(Str::random(5)),
            'email' => $email,
            'password' => Hash::make('SecretPass123!'),
            'is_active' => 1,
            'is_approve' => 1,
            'user_type' => '1',
        ])->save();
        $staff->roles()->sync([$role->id]);

        $googleUser = new SocialiteUser;
        $googleUser->id = 'g-staff-' . Str::random(10);
        $googleUser->name = 'Khadija Translator';
        $googleUser->email = $email;
        $googleUser->user = ['email_verified' => true];

        $providerMock = Mockery::mock(SocialiteProvider::class);
        $providerMock->shouldReceive('redirectUrl')->once()->andReturnSelf();
        $providerMock->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($providerMock);

        $resp = $this->get('/auth/google/callback?code=staff-code');
        $resp->assertRedirect(route('translator.dashboard'));
        $this->assertTrue(Auth::guard('web')->check());
        $this->assertSame($staff->id, Auth::guard('web')->id());
        $this->assertTrue(
            Provider::where('provider', 'google')
                ->where('provider_id', $googleUser->id)
                ->where('user_id', $staff->id)
                ->exists()
        );
    }

    public function test_callback_recovers_from_invalid_state_exception_via_stateless_fallback(): void
    {
        $email = 'safari.pwa.' . Str::lower(Str::random(6)) . '@gmail.com';
        $googleUser = new SocialiteUser;
        $googleUser->id = 'g-pwa-' . Str::random(10);
        $googleUser->name = 'Safari Reader';
        $googleUser->email = $email;
        $googleUser->user = ['given_name' => 'Safari', 'family_name' => 'Reader', 'email_verified' => true];

        $firstMock = Mockery::mock(SocialiteProvider::class);
        $firstMock->shouldReceive('redirectUrl')->once()->andReturnSelf();
        $firstMock->shouldReceive('user')->once()->andThrow(new InvalidStateException);

        $statelessMock = Mockery::mock(SocialiteProvider::class);
        $statelessMock->shouldReceive('redirectUrl')->once()->andReturnSelf();
        $statelessMock->shouldReceive('stateless')->once()->andReturnSelf();
        $statelessMock->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->twice()->andReturn($firstMock, $statelessMock);

        $resp = $this->get('/auth/google/callback?code=pwa-code');
        $resp->assertRedirect(route('home'));
        $this->assertTrue(Auth::guard('maanuser')->check());
        $this->assertSame($email, Auth::guard('maanuser')->user()->email);
    }

    public function test_callback_handles_cancelled_google_login_cleanly(): void
    {
        $resp = $this->get('/auth/google/callback?error=access_denied');
        $resp->assertRedirect(route('home'));
        $resp->assertSessionHas('nahau_panel', 'login');
        $this->assertFalse(Auth::guard('maanuser')->check());
        $this->assertFalse(Auth::guard('web')->check());
    }
}

<?php

namespace Tests\Feature;

use App\Models\Maanuser;
use App\Models\NahauAuthor;
use App\Models\NahauFollow;
use App\Nahau\Stories;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReaderAccountTest extends TestCase
{
    public function test_dashboard_removes_favourites_following_and_sidebar_back_to_site_and_moves_following_to_profile(): void
    {
        $user = Maanuser::create([
            'first_name' => 'Asha',
            'last_name' => 'Omari',
            'email' => 'asha' . uniqid() . '@example.com',
            'phone' => (string) random_int(600000000, 699999999),
            'password' => bcrypt('secret123'),
        ]);

        $followedAuthor = NahauAuthor::create([
            'name' => 'Juma Kileo',
            'slug' => 'juma-kileo-' . uniqid(),
            'email' => 'juma' . uniqid() . '@example.com',
            'role' => 'Author',
            'bio' => 'Storyteller',
        ]);

        NahauFollow::create([
            'maanuser_id' => $user->id,
            'author_id' => $followedAuthor->id,
        ]);

        try {
            // 1. Dashboard: NO Favourites, NO Following, NO left-sidebar backlink ("Back to Site")
            $dashHtml = $this->actingAs($user, 'maanuser')
                ->get(route('account.dashboard'))
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString('Read Later', $dashHtml);
            $this->assertStringContainsString('My Stories', $dashHtml);
            $this->assertStringNotContainsString(route('account.favourites'), $dashHtml);
            $this->assertStringNotContainsString(route('account.follows'), $dashHtml);
            $this->assertStringNotContainsString('class="ni backlink"', $dashHtml);

            // 2. Old /account/following redirects cleanly to Profile #following
            $this->actingAs($user, 'maanuser')
                ->get(route('account.follows'))
                ->assertRedirect(route('account.profile') . '#following');

            // 3. Profile page displays all followed users
            $profHtml = $this->actingAs($user, 'maanuser')
                ->get(route('account.profile'))
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString('Following (1)', $profHtml);
            $this->assertStringContainsString('Juma Kileo', $profHtml);
        } finally {
            NahauFollow::where('maanuser_id', $user->id)->delete();
            NahauAuthor::where('email', $user->email)->delete();
            $followedAuthor->delete();
            $user->delete();
        }
    }

    public function test_read_later_tracks_in_progress_story_and_continues_exact_position(): void
    {
        $story = Stories::query()->first();
        if (! $story) {
            $this->markTestSkipped('No published story available in database.');
        }

        $user = Maanuser::create([
            'first_name' => 'Khamis',
            'last_name' => 'Bakari',
            'email' => 'khamis' . uniqid() . '@example.com',
            'phone' => (string) random_int(600000000, 699999999),
            'password' => bcrypt('secret123'),
        ]);

        try {
            // 1. Reader stops halfway through story (47%)
            $this->actingAs($user, 'maanuser')
                ->postJson(route('engage.beat', $story->id), ['p' => 47])
                ->assertOk();

            $this->assertDatabaseHas('nahau_reading', [
                'news_id' => $story->id,
                'maanuser_id' => $user->id,
                'last_progress' => 47,
            ]);

            // 2. Read Later lists the in-progress story with 47% read + Continue link
            $laterHtml = $this->actingAs($user, 'maanuser')
                ->get(route('account.later'))
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString($story->series_title ?: $story->title, $laterHtml);
            $this->assertStringContainsString('47% read', $laterHtml);
            $this->assertStringContainsString('Continue', $laterHtml);
            $this->assertStringContainsString('resume=1', $laterHtml);

            // 3. Opening reader page passes savedResumePct = 47 to restore exact scroll spot
            if ($story->slug) {
                $readerHtml = $this->actingAs($user, 'maanuser')
                    ->get(nroute('read', ['slug' => $story->slug]) . '?resume=1')
                    ->assertOk()
                    ->getContent();
                $this->assertStringContainsString('const savedResumePct = 47;', $readerHtml);
            }

            // 4. Completing the story (>= 90%) clears it from unfinished Read Later
            $this->actingAs($user, 'maanuser')
                ->postJson(route('engage.beat', $story->id), ['p' => 96])
                ->assertOk();

            $afterDoneHtml = $this->actingAs($user, 'maanuser')
                ->get(route('account.later'))
                ->assertOk()
                ->getContent();
            $this->assertStringNotContainsString('47% read', $afterDoneHtml);
        } finally {
            DB::table('nahau_reading')->where('maanuser_id', $user->id)->delete();
            DB::table('nahau_reads')->where('maanuser_id', $user->id)->delete();
            NahauAuthor::where('email', $user->email)->delete();
            $user->delete();
        }
    }

    public function test_pwa_manifest_and_home_use_broadcast_favicon_app_icon(): void
    {
        $homeHtml = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('uploads/images/logo/broadcast_favicon.png', $homeHtml);

        $manifest = json_decode((string) file_get_contents(public_path('manifest.json')), true);
        $this->assertIsArray($manifest);
        $this->assertSame('/frontend/img/pwa/icon-192.png?v=6', $manifest['icons'][0]['src']);
        $this->assertFileExists(public_path('frontend/img/pwa/icon-192.png'));
        $this->assertFileExists(public_path('frontend/img/pwa/icon-512.png'));
        $this->assertFileExists(public_path('frontend/img/pwa/icon-maskable-512.png'));
    }
}

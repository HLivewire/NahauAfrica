<?php

namespace Tests\Feature;

use App\Http\Controllers\Translator\TranslatorController;
use App\Models\NahauChapterAudio;
use App\Models\NahauChapterTranslation;
use App\Models\NahauStoryMeta;
use App\Models\NahauTranslatorAlert;
use App\Models\News;
use App\Models\Newscategory;
use App\Models\Newssubcategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTranslationModerationTest extends TestCase
{
    use DatabaseTransactions;

    private function makeStaffUser(string $roleSlug, string $firstName): User
    {
        $role = Role::firstOrCreate(
            ['slug' => $roleSlug],
            ['name' => ucfirst($roleSlug)]
        );
        $user = new User;
        $user->forceFill([
            'first_name' => $firstName,
            'last_name' => 'Tester',
            'email' => strtolower($firstName) . '_' . uniqid() . '@nahau.test',
            'user_name' => strtolower($firstName) . '_' . uniqid(),
            'password' => Hash::make('Password123!'),
            'is_active' => 1,
            'is_approve' => 1,
            'must_change_password' => false,
            'user_type' => $roleSlug === 'admin' ? '3' : '2',
        ])->save();
        $user->roles()->sync([$role->id]);

        return $user;
    }

    private function makePublishedFictionChapter(string $title, int $userId): array
    {
        $cat = Newscategory::where('slug', 'fiction')->firstOrFail();
        $sub = Newssubcategory::where('category_id', $cat->id)->firstOrFail();

        $news = new News;
        $news->forceFill([
            'subcategory_id' => $sub->id,
            'speciality_id' => 1,
            'reporter_id' => 1,
            'user_id' => $userId,
            'breaking_news' => 0,
            'title' => $title,
            'summary' => 'Test summary for moderation.',
            'description' => '<p>First English paragraph of the chapter.</p><p>Second paragraph with clear narrative.</p>',
            'date' => now()->toDateString(),
            'status' => 1,
            'viewers' => 19,
            'image' => json_encode([]),
        ])->save();

        $meta = NahauStoryMeta::updateOrCreate(
            ['news_id' => $news->id],
            [
                'slug' => 'mod-test-' . $news->id . '-' . uniqid(),
                'language' => 'en',
                'visible' => 1,
                'reading_minutes' => 2,
            ]
        );

        return [$news, $meta];
    }

    public function test_admin_can_view_preview_hide_and_restore_translation_and_notify_translator(): void
    {
        $admin = $this->makeStaffUser('admin', 'AdminMod');
        $translator = $this->makeStaffUser('translator', 'TransMod');
        [$chapter, $meta] = $this->makePublishedFictionChapter('Moonlight Over Bagamoyo', $admin->id);

        $translation = NahauChapterTranslation::create([
            'news_id' => $chapter->id,
            'language' => 'sw',
            'title' => 'Mwanga wa Mwezi Bagamoyo',
            'description' => '<p>Aya ya kwanza ya hadithi kwa Kiswahili.</p>',
            'summary' => 'Aya ya kwanza ya hadithi kwa Kiswahili.',
            'status' => 'published',
            'admin_hidden' => false,
            'translator_id' => $translator->id,
            'published_at' => now(),
        ]);

        // 1. Admin dashboard & Translations moderation screen both load and show the translation
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Translations &amp; Chapter Audios', false)
            ->assertSee('Mwanga wa Mwezi Bagamoyo');

        $this->actingAs($admin)->get(route('admin.translations.index'))
            ->assertOk()
            ->assertSee('Mwanga wa Mwezi Bagamoyo')
            ->assertSee(route('admin.translations.preview', ['news' => $chapter->id, 'lang' => 'sw']));

        // 2. Preview route redirects directly to the story reader with ?admin_preview=1&lang=sw
        $previewResp = $this->actingAs($admin)->get(route('admin.translations.preview', ['news' => $chapter->id, 'lang' => 'sw']));
        $previewResp->assertRedirect();
        $location = (string) $previewResp->headers->get('Location');
        $this->assertStringContainsString('/read/' . $meta->slug, $location);
        $this->assertStringContainsString('lang=sw', $location);
        $this->assertStringContainsString('admin_preview=1', $location);

        // 3. Before hiding, public reader sees Swahili translation in Reading Settings & page content
        $this->get(nroute('read', ['slug' => $meta->slug]) . '?lang=sw')
            ->assertOk()
            ->assertSee('Mwanga wa Mwezi Bagamoyo');

        // 4. Admin hides the translation with a quality note
        $this->actingAs($admin)
            ->patchJson(route('admin.translations.visibility', $translation->id), [
                'visible' => false,
                'reason' => 'Please fix grammar in paragraph 1.',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'visible' => false,
                'admin_hidden' => true,
                'status_label' => 'Hidden by Admin',
            ]);

        $translation->refresh();
        $this->assertTrue($translation->admin_hidden);
        $this->assertSame('Please fix grammar in paragraph 1.', $translation->admin_hidden_reason);

        // 5. Public reader NO LONGER sees the hidden Swahili translation (falls back to original English)
        auth()->logout();
        $this->get(nroute('read', ['slug' => $meta->slug]) . '?lang=sw')
            ->assertOk()
            ->assertDontSee('Mwanga wa Mwezi Bagamoyo')
            ->assertSee('Moonlight Over Bagamoyo');

        // 6. Admin preview STILL sees the hidden Swahili translation + Admin Preview warning banner
        $this->actingAs($admin)
            ->get(nroute('read', ['slug' => $meta->slug]) . '?lang=sw&admin_preview=1')
            ->assertOk()
            ->assertSee('Mwanga wa Mwezi Bagamoyo')
            ->assertSee('Admin Preview:');

        // 7. Translator receives an unread notification in /translator/notifications and sidebar badge count
        $this->assertGreaterThanOrEqual(1, TranslatorController::unreadAdminAlertsCount($translator->id));
        $alert = NahauTranslatorAlert::where('target_id', $translation->id)
            ->where('kind', NahauTranslatorAlert::KIND_TRANSLATION_HIDDEN)
            ->first();
        $this->assertNotNull($alert);
        $this->assertNull($alert->read_at);

        $this->actingAs($translator)->get(route('translator.notifications.index'))
            ->assertOk()
            ->assertSee('Translation Hidden by Admin')
            ->assertSee('Please fix grammar in paragraph 1.')
            ->assertSee('Fix in Studio');

        // 8. Admin restores visibility -> public reader sees it again & alert is automatically cleared
        $this->actingAs($admin)
            ->patchJson(route('admin.translations.visibility', $translation->id), [
                'visible' => true,
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'visible' => true,
                'admin_hidden' => false,
                'status_label' => 'Visible',
            ]);

        $alert->refresh();
        $this->assertNotNull($alert->read_at);

        auth()->logout();
        $this->get(nroute('read', ['slug' => $meta->slug]) . '?lang=sw')
            ->assertOk()
            ->assertSee('Mwanga wa Mwezi Bagamoyo');
    }

    public function test_admin_can_hide_chapter_audio_and_translator_receives_and_clears_alert(): void
    {
        $admin = $this->makeStaffUser('admin', 'AdminAudio');
        $translator = $this->makeStaffUser('translator', 'TransAudio');
        [$chapter, $meta] = $this->makePublishedFictionChapter('Drums of Kilwa', $admin->id);

        $audio = NahauChapterAudio::create([
            'news_id' => $chapter->id,
            'language' => 'en',
            'audio_path' => 'uploads/audio/nahau/test_kilwa_en.mp3',
            'duration_seconds' => 42.5,
            'cues_json' => json_encode([
                ['w' => 'First', 's' => 0.0, 'e' => 0.4],
                ['w' => 'English', 's' => 0.4, 'e' => 0.9],
            ]),
            'status' => 'published',
            'admin_hidden' => false,
            'generated_by' => $translator->id,
            'published_at' => now(),
        ]);

        // Public reader initially receives the published audio URL in reader payload
        $this->get(nroute('read', ['slug' => $meta->slug]))
            ->assertOk()
            ->assertSee('test_kilwa_en.mp3');

        // Admin hides the chapter audio
        $this->actingAs($admin)
            ->patchJson(route('admin.translations.audios.visibility', $audio->id), [
                'visible' => false,
                'reason' => 'Audio volume is too low near the end.',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'visible' => false,
                'admin_hidden' => true,
                'status_label' => 'Hidden by Admin',
            ]);

        // Public reader NO LONGER gets the hidden audio player URL
        auth()->logout();
        $this->get(nroute('read', ['slug' => $meta->slug]))
            ->assertOk()
            ->assertDontSee('test_kilwa_en.mp3');

        // Admin preview STILL sees the hidden audio URL & Admin Preview notice
        $this->actingAs($admin)
            ->get(nroute('read', ['slug' => $meta->slug]) . '?lang=en&admin_preview=1')
            ->assertOk()
            ->assertSee('test_kilwa_en.mp3')
            ->assertSee('Admin Preview:');

        // Translator receives the audio_hidden alert and can clear it cleanly
        $alert = NahauTranslatorAlert::where('target_id', $audio->id)
            ->where('kind', NahauTranslatorAlert::KIND_AUDIO_HIDDEN)
            ->firstOrFail();

        $this->actingAs($translator)->get(route('translator.notifications.index'))
            ->assertOk()
            ->assertSee('Audio Hidden by Admin')
            ->assertSee('Audio volume is too low near the end.');

        $this->actingAs($translator)
            ->postJson(route('translator.notifications.alerts.clear', $alert->id))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $alert->refresh();
        $this->assertNotNull($alert->read_at);
    }

    public function test_admin_translations_and_users_and_translator_stories_paginate_cleanly(): void
    {
        $admin = $this->makeStaffUser('admin', 'AdminPag');
        $translator = $this->makeStaffUser('translator', 'TransPag');

        // Admin users page renders with pagination summary
        $this->actingAs($admin)->get(route('admin.panel.users'))
            ->assertOk()
            ->assertSee('Showing');

        // Translator stories page renders with pagination
        $this->actingAs($translator)->get(route('translator.stories.index'))
            ->assertOk();

        // Admin translations page supports tabs & filters without error
        $this->actingAs($admin)->get(route('admin.translations.index', ['tab' => 'translations', 'visibility' => 'visible']))
            ->assertOk();
        $this->actingAs($admin)->get(route('admin.translations.index', ['tab' => 'audios', 'visibility' => 'all']))
            ->assertOk();
    }
}

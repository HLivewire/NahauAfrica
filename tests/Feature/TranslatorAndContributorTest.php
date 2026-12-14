<?php

namespace Tests\Feature;

use App\Mail\UserInvitationMail;
use App\Models\NahauAuthor;
use App\Models\NahauChapterAudio;
use App\Models\NahauChapterTranslation;
use App\Models\NahauLanguage;
use App\Models\NahauSeries;
use App\Models\NahauStoryMeta;
use App\Models\News;
use App\Models\Newscategory;
use App\Models\Newssubcategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TranslatorAndContributorTest extends TestCase
{
    private function fakeMp3Bytes(int $frames = 12): string
    {
        $frame = "\xFF\xFB\x90\x00" . str_repeat("\x00", 413);

        return str_repeat($frame, $frames);
    }

    public function test_admin_renames_author_to_contributor_removes_invite_maelezo_and_sends_logo_gmail_invitation(): void
    {
        $ts = time() . rand(100, 999);
        $admin = null;
        $invited = null;

        try {
            $adminRole = Role::where('slug', 'admin')->firstOrFail();
            $admin = new User;
            $admin->forceFill([
                'first_name' => 'AdminTest',
                'last_name' => 'Check',
                'user_name' => 'admintest_' . $ts,
                'email' => "admintest_{$ts}@nahau.test",
                'password' => Hash::make('Secret123!'),
                'user_type' => '3',
                'is_active' => 1,
                'is_approve' => 1,
                'must_change_password' => false,
            ])->save();
            $admin->roles()->sync([$adminRole->id]);

            // 1. Contributors list & sidebar nav say Contributors
            $contribPage = $this->actingAs($admin)->get('/admin/nahau/authors');
            $contribPage->assertOk();
            $html = $contribPage->getContent();
            $this->assertStringContainsString('<h2>Contributors</h2>', $html);
            $this->assertStringContainsString('Search contributors', $html);

            // 2. Invite modal says Add Contributor & has NO helper note
            $invPage = $this->actingAs($admin)->get('/admin/nahau/authors/invite');
            $invPage->assertOk();
            $invHtml = $invPage->getContent();
            $this->assertStringContainsString('Add Contributor', $invHtml);
            $this->assertStringContainsString('Contributor (Author)', $invHtml);
            $this->assertStringNotContainsString('An invitation email will be sent', $invHtml);

            // 3. Users & Roles invite form shows exact 5 roles & NO maelezo note
            $userCreate = $this->actingAs($admin)->get('/admin/panel/users/create');
            $userCreate->assertOk();
            $uHtml = $userCreate->getContent();
            foreach (['Administrator', 'Editor-in-Chief', 'Section editor', 'Translator', 'Contributor (Author)'] as $roleLabel) {
                $this->assertStringContainsString($roleLabel, $uHtml);
            }
            $this->assertSame(5, substr_count($uHtml, '<option value='));
            $this->assertStringNotContainsString('Administrator ndiye pekee', $uHtml);

            // 4. Inviting a user dispatches UserInvitationMail with embedded logo & NO "Our Stories. Our Voices."
            Mail::fake();
            $inviteEmail = "invitee_{$ts}@gmail.com";
            $storeRes = $this->actingAs($admin)->postJson('/admin/panel/users', [
                'first_name' => 'Neema',
                'last_name' => 'Translator',
                'email' => $inviteEmail,
                'role' => 'translator',
            ]);
            $storeRes->assertOk()->assertJsonPath('mail_sent', true);

            $invited = User::where('email', $inviteEmail)->firstOrFail();

            Mail::assertSent(UserInvitationMail::class, function (UserInvitationMail $mail) use ($inviteEmail) {
                $renderedHtml = $mail->render();
                $this->assertStringNotContainsString('Our Stories. Our Voices.', $renderedHtml);
                $this->assertMatchesRegularExpression('/<img\s+src="(data:image\/png;base64,|cid:|[^"]*broadcast_logo_footer\.png)/', $renderedHtml);

                return $mail->hasTo($inviteEmail);
            });

            // 5. Resend invite button works too
            $resendRes = $this->actingAs($admin)->postJson("/admin/panel/users/{$invited->id}/resend-invite");
            $resendRes->assertOk()->assertJsonPath('mail_sent', true);
        } finally {
            if ($invited) {
                $invited->roles()->detach();
                $invited->delete();
            }
            if ($admin) {
                $admin->roles()->detach();
                $admin->delete();
            }
        }
    }

    public function test_translator_dynamic_languages_parallel_audio_upload_sync_and_reader(): void
    {
        $ts = time() . rand(100, 999);
        $cat = Newscategory::where('slug', 'fiction')->first() ?: Newscategory::first();
        $sub = Newssubcategory::where('category_id', $cat->id)->first() ?: Newssubcategory::first();

        $translator = null;
        $author = null;
        $series = null;
        $chapter = null;
        $customLangCode = 'fr';
        $createdCustomLang = false;
        $createdAudioPaths = [];

        try {
            $trRole = Role::where('slug', 'translator')->firstOrFail();
            $translator = new User;
            $translator->forceFill([
                'first_name' => 'Salma',
                'last_name' => 'Translator',
                'user_name' => 'salma_tr_' . $ts,
                'email' => "salma_tr_{$ts}@nahau.test",
                'password' => Hash::make('Secret123!'),
                'user_type' => '2',
                'is_active' => 1,
                'is_approve' => 1,
                'must_change_password' => false,
            ])->save();
            $translator->roles()->sync([$trRole->id]);

            $author = NahauAuthor::create([
                'name' => 'Translator Test Writer ' . $ts,
                'slug' => 'tr-writer-' . $ts,
                'email' => "tr_writer_{$ts}@nahau.test",
                'role' => 'Contributor (Author)',
            ]);

            $series = NahauSeries::create([
                'title' => 'River of Stars ' . $ts,
                'slug' => 'river-of-stars-' . $ts,
                'author_id' => $author->id,
                'language' => 'en',
                'story_type' => 'fiction',
                'description' => 'An original English chapter ready for translation and audio.',
            ]);

            // Multi-paragraph English text WITH an inline image in the middle to verify image preservation across translation!
            $longPara = str_repeat('Dawn broke softly over the wide waters of Lake Victoria while Amina guided the wooden boat past the reeds. ', 4);
            $origImgHtml = '<figure class="nx-story-img-block"><img src="/uploads/images/nahau/test_scene.jpg" alt="Lake scene"></figure>';
            $chapter = News::create([
                'title' => 'Chapter One: Dawn Over Lake Victoria',
                'summary' => 'Dawn breaks over the calm water.',
                'description' => '<p>' . trim($longPara) . '</p>' . "\n" . $origImgHtml . "\n" . '<p>The sun climbed above the distant hills as fishermen sang.</p>',
                'subcategory_id' => $sub->id,
                'speciality_id' => 1,
                'reporter_id' => 1,
                'user_id' => $translator->id,
                'breaking_news' => 0,
                'viewers' => 0,
                'status' => 1,
                'date' => now()->toDateString(),
                'image' => json_encode([]),
            ]);

            $slug = 'river-stars-ch1-' . $ts;
            NahauStoryMeta::updateOrCreate(
                ['news_id' => $chapter->id],
                [
                    'slug' => $slug,
                    'series_id' => $series->id,
                    'author_id' => $author->id,
                    'chapter_no' => 1,
                    'language' => 'en',
                    'visible' => 1,
                ]
            );

            // 1. Default languages = 2 (Swahili & English) + Add Language button works & updates graph!
            $this->assertTrue(NahauLanguage::where('code', 'sw')->exists());
            $this->assertTrue(NahauLanguage::where('code', 'en')->exists());

            if (! NahauLanguage::where('code', $customLangCode)->exists()) {
                $addLang = $this->actingAs($translator)->postJson('/translator/languages', [
                    'name' => 'French',
                    'native_name' => 'Français',
                    'code' => $customLangCode,
                    'audio_supported' => 1,
                ]);
                $addLang->assertStatus(201)->assertJsonPath('ok', true);
                $createdCustomLang = true;
            }

            // Dashboard graph & table now track French (FR), 9-dot menu ddA removed, nav says Stories + Notifications!
            $dashHtml = $this->actingAs($translator)->get('/translator')->assertOk()->getContent();
            $this->assertStringContainsString('French (FR)', $dashHtml);
            $this->assertStringContainsString('id="btnOpenAddLang"', $dashHtml);
            $this->assertStringNotContainsString('id="btnOpenAddLangTop"', $dashHtml);
            $this->assertStringNotContainsString('id="ddA"', $dashHtml);
            $this->assertStringNotContainsString('>My Stories<', $dashHtml);
            $this->assertStringContainsString('>Stories<', $dashHtml);
            $this->assertStringContainsString('>Notifications<', $dashHtml);
            $this->assertStringContainsString('min-width:0 !important', $dashHtml);

            // Notifications lists newly published visible story with exact release datetime & days elapsed, and clearing removes it!
            $timing4 = \App\Http\Controllers\Translator\TranslatorController::formatReleaseTiming(now()->subDays(4));
            $this->assertSame(4, $timing4['days_elapsed']);
            $this->assertSame('4 days ago', $timing4['days_label']);

            $notifHtml = $this->actingAs($translator)->get('/translator/notifications')->assertOk()->getContent();
            $this->assertStringContainsString('River of Stars ' . $ts, $notifHtml);
            $this->assertStringContainsString('Released ', $notifHtml);
            $this->assertStringContainsString('Today', $notifHtml);
            $this->actingAs($translator)
                ->postJson("/translator/notifications/{$chapter->id}/clear")
                ->assertOk()
                ->assertJsonPath('ok', true);
            $notifAfterClear = $this->actingAs($translator)->get('/translator/notifications')->assertOk()->getContent();
            $this->assertStringNotContainsString('River of Stars ' . $ts, $notifAfterClear);

            // Cannot delete default Swahili
            $this->actingAs($translator)->deleteJson('/translator/languages/sw')->assertStatus(422);

            // 2. Studio page has responsive CSS fixes, NO duplicate btnPublishAudio, has Delete Audio & FA icons (no emojis)
            $studioHtml = $this->actingAs($translator)->get('/translator/stories/' . $chapter->id)->assertOk()->getContent();
            $this->assertStringContainsString('minmax(0,1fr)', $studioHtml);
            $this->assertStringContainsString('Link &amp; Sync Audio with Chapter Text', $studioHtml);
            $this->assertStringContainsString('Upload Audio &amp; Sync Text', $studioHtml);
            $this->assertStringNotContainsString('id="btnPublishAudio"', $studioHtml);
            $this->assertStringContainsString('id="btnDeleteAudio"', $studioHtml);
            $this->assertStringContainsString('fa-images', $studioHtml);
            $this->assertStringNotContainsString('📷', $studioHtml);
            $this->assertStringNotContainsString('🎧', $studioHtml);

            // 3. Publish Swahili translation (plain text) -> original chapter image is preserved in exact middle position!
            $this->actingAs($translator)
                ->postJson("/translator/chapters/{$chapter->id}/translation", [
                    'language' => 'sw',
                    'title' => 'Sura ya Kwanza: Alfajiri Ziwa Victoria',
                    'description' => "Alfajiri ilipambazuka polepole juu ya maji tulivu ya Ziwa Victoria.\n\nJua lilipanda juu ya vilima vya mbali huku wavuvi wakiimba.",
                    'action' => 'publish',
                ])
                ->assertOk()
                ->assertJsonPath('translation.status', 'published');

            $savedSw = NahauChapterTranslation::where('news_id', $chapter->id)->where('language', 'sw')->firstOrFail();
            $posP1 = strpos($savedSw->description, 'Alfajiri ilipambazuka');
            $posImg = strpos($savedSw->description, '/uploads/images/nahau/test_scene.jpg');
            $posP2 = strpos($savedSw->description, 'Jua lilipanda');
            $this->assertNotFalse($posImg, 'Original chapter image must be preserved in Swahili translation.');
            $this->assertTrue($posP1 < $posImg && $posImg < $posP2, 'Original chapter image must remain positioned between paragraph 1 and paragraph 2.');

            // 4. Parallel TTS Audio Generation for long English text succeeds without timeout
            Http::fake([
                'https://translate.google.com/translate_tts*' => Http::response($this->fakeMp3Bytes(10), 200, ['Content-Type' => 'audio/mpeg']),
            ]);
            $genEn = $this->actingAs($translator)
                ->postJson("/translator/chapters/{$chapter->id}/audio/generate", ['language' => 'en']);
            $genEn->assertOk()->assertJsonPath('ok', true)->assertJsonPath('audio.synced', true);
            $enRec = NahauChapterAudio::where('news_id', $chapter->id)->where('language', 'en')->firstOrFail();
            $createdAudioPaths[] = public_path($enRec->audio_path);
            $this->assertGreaterThan(50, count($enRec->cues()));

            // 5. Upload Custom Audio for Swahili -> initially unsynced -> click "Link & Sync Audio with Chapter Text" -> synced!
            $fakeUpload = UploadedFile::fake()->createWithContent('narration_sw.mp3', $this->fakeMp3Bytes(30));
            $upRes = $this->actingAs($translator)
                ->postJson("/translator/chapters/{$chapter->id}/audio/upload", [
                    'language' => 'sw',
                    'audio_file' => $fakeUpload,
                    'duration_seconds' => 14.5,
                ]);
            $upRes->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('audio.synced', false)
                ->assertJsonPath('audio.status', 'draft');

            $swRec = NahauChapterAudio::where('news_id', $chapter->id)->where('language', 'sw')->firstOrFail();
            $createdAudioPaths[] = public_path($swRec->audio_path);
            $this->assertTrue(File::exists(public_path($swRec->audio_path)));

            // Now link & sync the uploaded audio with the Swahili chapter text!
            $syncRes = $this->actingAs($translator)
                ->postJson("/translator/chapters/{$chapter->id}/audio/sync", [
                    'language' => 'sw',
                    'duration_seconds' => 14.5,
                    'lead_in_seconds' => 0.5,
                    'lead_out_seconds' => 0.3,
                ]);
            $syncRes->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('audio.synced', true);

            $swRec->refresh();
            $this->assertGreaterThan(10, count($swRec->cues()));
            $this->assertEquals(0.5, $swRec->cues()[0]['s']);

            // 6. Publish synced Swahili uploaded audio -> visible right below chapter stats in Reader!
            $this->actingAs($translator)
                ->postJson("/translator/chapters/{$chapter->id}/audio/publish", [
                    'language' => 'sw',
                    'publish' => true,
                ])
                ->assertOk()
                ->assertJsonPath('audio.status', 'published');

            $readerHtml = $this->get('/read/' . $slug . '?lang=sw')->assertOk()->getContent();
            $this->assertStringNotContainsString('id="rd-audio-wrap" hidden', $readerHtml);
            $this->assertStringContainsString($swRec->audio_path, $readerHtml);
            $this->assertStringContainsString('data-rd-lang="sw"', $readerHtml);
            $this->assertStringContainsString('/uploads/images/nahau/test_scene.jpg', $readerHtml);

            // 7. Delete generated English audio removes DB record & file cleanly
            $enPath = public_path($enRec->audio_path);
            $this->assertTrue(File::exists($enPath));
            $this->actingAs($translator)
                ->deleteJson("/translator/chapters/{$chapter->id}/audio", ['language' => 'en'])
                ->assertOk()
                ->assertJsonPath('ok', true);
            $this->assertFalse(NahauChapterAudio::where('news_id', $chapter->id)->where('language', 'en')->exists());
            $this->assertFalse(File::exists($enPath));

            // Confirm temporary QA story is absent from DB
            $this->assertFalse(NahauSeries::where('slug', 'qa-golden-horizon')->exists());
        } finally {
            foreach ($createdAudioPaths as $p) {
                if (File::exists($p)) {
                    @File::delete($p);
                }
            }
            if ($chapter) {
                \Illuminate\Support\Facades\DB::table('nahau_translator_notifications_seen')->where('news_id', $chapter->id)->delete();
                NahauChapterAudio::where('news_id', $chapter->id)->delete();
                NahauChapterTranslation::where('news_id', $chapter->id)->delete();
                NahauStoryMeta::where('news_id', $chapter->id)->delete();
                $chapter->delete();
            }
            if ($createdCustomLang) {
                NahauLanguage::where('code', $customLangCode)->delete();
            }
            if ($series) $series->delete();
            if ($author) $author->delete();
            if ($translator) {
                $translator->roles()->detach();
                $translator->delete();
            }
        }
    }
}

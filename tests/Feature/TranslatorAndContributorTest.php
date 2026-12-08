<?php

namespace Tests\Feature;

use App\Models\NahauAuthor;
use App\Models\NahauChapterAudio;
use App\Models\NahauChapterTranslation;
use App\Models\NahauSeries;
use App\Models\NahauStoryMeta;
use App\Models\News;
use App\Models\Newscategory;
use App\Models\Newssubcategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class TranslatorAndContributorTest extends TestCase
{
    /** Build minimal valid MPEG-1 Layer III 128kbps 44.1kHz frames (~0.26s) for deterministic tests. */
    private function fakeMp3Bytes(int $frames = 12): string
    {
        // Frame header: 0xFF 0xFB 0x90 0x00 => MPEG-1, Layer III, 128kbps, 44100Hz, no padding => 417 bytes/frame
        $frame = "\xFF\xFB\x90\x00" . str_repeat("\x00", 413);

        return str_repeat($frame, $frames);
    }

    public function test_admin_renames_author_to_contributor_and_shows_exact_five_roles(): void
    {
        $ts = time() . rand(100, 999);
        $admin = null;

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

            // 1. Contributors list & sidebar nav say Contributors (not Authors)
            $contribPage = $this->actingAs($admin)->get('/admin/nahau/authors');
            $contribPage->assertOk();
            $html = $contribPage->getContent();
            $this->assertStringContainsString('<h2>Contributors</h2>', $html);
            $this->assertStringContainsString('Search contributors', $html);
            $this->assertStringContainsString('>Contributors<', $html);

            // 2. Invite modal says Add Contributor & Contributor (Author)
            $invPage = $this->actingAs($admin)->get('/admin/nahau/authors/invite');
            $invPage->assertOk();
            $invHtml = $invPage->getContent();
            $this->assertStringContainsString('Add Contributor', $invHtml);
            $this->assertStringContainsString('Contributor (Author)', $invHtml);

            // 3. Users & Roles form shows the exact 5 roles
            $userCreate = $this->actingAs($admin)->get('/admin/panel/users/create');
            $userCreate->assertOk();
            $uHtml = $userCreate->getContent();
            foreach (['Administrator', 'Editor-in-Chief', 'Section editor', 'Translator', 'Contributor (Author)'] as $roleLabel) {
                $this->assertStringContainsString($roleLabel, $uHtml);
            }
            $this->assertSame(5, substr_count($uHtml, '<option value='));
        } finally {
            if ($admin) {
                $admin->roles()->detach();
                $admin->delete();
            }
        }
    }

    public function test_translator_dashboard_stories_translation_publish_and_audio_sync_in_reader(): void
    {
        $ts = time() . rand(100, 999);
        $cat = Newscategory::where('slug', 'fiction')->first() ?: Newscategory::first();
        $sub = Newssubcategory::where('category_id', $cat->id)->first() ?: Newssubcategory::first();

        $translator = null;
        $author = null;
        $series = null;
        $chapter = null;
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
                'description' => 'An original English chapter ready for Swahili translation and audio.',
            ]);

            $chapter = News::create([
                'title' => 'Chapter One: Dawn Over Lake Victoria',
                'summary' => 'Dawn breaks over the calm water.',
                'description' => '<p>Dawn broke softly over the wide waters of Lake Victoria. Amina stepped onto the wooden boat and smiled.</p>',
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

            // 1. Visiting /admin as Translator redirects to /translator
            $this->actingAs($translator)->get('/admin')->assertRedirect(route('translator.dashboard'));

            // 2. Translator Dashboard renders graphs, language list, and My Stories -> All Stories nav
            $dash = $this->actingAs($translator)->get('/translator')->assertOk()->getContent();
            $this->assertStringContainsString('trSectionChart', $dash);
            $this->assertStringContainsString('trStatusDonut', $dash);
            $this->assertStringContainsString('trLangBars', $dash);
            $this->assertStringContainsString('Languages Available for Translation', $dash);
            $this->assertStringContainsString('My Stories', $dash);
            $this->assertStringContainsString('All Stories', $dash);

            // 3. All Stories list includes our story
            $listHtml = $this->actingAs($translator)->get('/translator/stories')->assertOk()->getContent();
            $this->assertStringContainsString('River of Stars ' . $ts, $listHtml);

            // 4. Studio page loads cleanly
            $this->actingAs($translator)->get('/translator/stories/' . $chapter->id)
                ->assertOk()
                ->assertSee('Chapter Audio Studio');

            // 5. Save Swahili translation as DRAFT -> NOT yet shown in Reading Settings
            $this->actingAs($translator)
                ->postJson("/translator/chapters/{$chapter->id}/translation", [
                    'language' => 'sw',
                    'title' => 'Sura ya Kwanza: Alfajiri Ziwa Victoria',
                    'description' => "Alfajiri ilipambazuka polepole juu ya maji tulivu ya Ziwa Victoria.\n\nAmina alipanda mtumbwi wa mbao na kutabasamu.",
                    'action' => 'draft',
                ])
                ->assertOk()
                ->assertJsonPath('translation.status', 'draft');

            $readerBeforePub = $this->get('/read/' . $slug)->assertOk()->getContent();
            $this->assertStringContainsString('data-rd-lang="en"', $readerBeforePub);
            $this->assertStringNotContainsString('data-rd-lang="sw"', $readerBeforePub);

            // 6. Publish Swahili translation -> NOW appears in Reading Settings & renders on ?lang=sw
            $this->actingAs($translator)
                ->postJson("/translator/chapters/{$chapter->id}/translation", [
                    'language' => 'sw',
                    'title' => 'Sura ya Kwanza: Alfajiri Ziwa Victoria',
                    'description' => "Alfajiri ilipambazuka polepole juu ya maji tulivu ya Ziwa Victoria.\n\nAmina alipanda mtumbwi wa mbao na kutabasamu.",
                    'action' => 'publish',
                ])
                ->assertOk()
                ->assertJsonPath('translation.status', 'published');

            $readerAfterPub = $this->get('/read/' . $slug . '?lang=sw')->assertOk()->getContent();
            $this->assertStringContainsString('data-rd-lang="sw"', $readerAfterPub);
            $this->assertStringContainsString('Sura ya Kwanza: Alfajiri Ziwa Victoria', $readerAfterPub);
            $this->assertStringContainsString('Alfajiri ilipambazuka polepole', $readerAfterPub);

            // 7. Generate Swahili Audio (mocking Google TTS endpoint with valid MP3 frames)
            Http::fake([
                'https://translate.google.com/translate_tts*' => Http::response($this->fakeMp3Bytes(14), 200, ['Content-Type' => 'audio/mpeg']),
            ]);

            $genRes = $this->actingAs($translator)
                ->postJson("/translator/chapters/{$chapter->id}/audio/generate", [
                    'language' => 'sw',
                ]);
            $genRes->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('audio.status', 'draft');

            $audioRec = NahauChapterAudio::where('news_id', $chapter->id)->where('language', 'sw')->firstOrFail();
            $createdAudioPaths[] = public_path($audioRec->audio_path);
            $this->assertTrue(File::exists(public_path($audioRec->audio_path)));
            $this->assertGreaterThan(0, $audioRec->duration_seconds);
            $this->assertGreaterThan(10, count($audioRec->cues()));

            // Draft audio is NOT visible to readers yet
            $readerDraftAudio = $this->get('/read/' . $slug . '?lang=sw')->assertOk()->getContent();
            $this->assertStringContainsString('id="rd-audio-wrap" hidden', $readerDraftAudio);

            // 8. Publish Swahili Audio -> NOW visible right below views/stars/comments in Reader!
            $this->actingAs($translator)
                ->postJson("/translator/chapters/{$chapter->id}/audio/publish", [
                    'language' => 'sw',
                    'publish' => true,
                ])
                ->assertOk()
                ->assertJsonPath('audio.status', 'published');

            $readerLiveAudio = $this->get('/read/' . $slug . '?lang=sw')->assertOk()->getContent();
            $this->assertStringNotContainsString('id="rd-audio-wrap" hidden', $readerLiveAudio);
            $this->assertStringContainsString($audioRec->audio_path, $readerLiveAudio);
            $this->assertStringContainsString('rd-w-active', File::get(public_path('frontend/css/nahau-reader.css')));
        } finally {
            foreach ($createdAudioPaths as $p) {
                if (File::exists($p)) {
                    @File::delete($p);
                }
            }
            if ($chapter) {
                NahauChapterAudio::where('news_id', $chapter->id)->delete();
                NahauChapterTranslation::where('news_id', $chapter->id)->delete();
                NahauStoryMeta::where('news_id', $chapter->id)->delete();
                $chapter->delete();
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

<?php

namespace Tests\Feature;

use App\Models\NahauChapterAudio;
use App\Models\NahauStoryMeta;
use App\Models\News;
use App\Models\Newscategory;
use App\Models\Newssubcategory;
use App\Models\Role;
use App\Models\User;
use App\Nahau\ChapterAudioGenerator;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CloudStorageIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    private function fakeMp3Bytes(int $frames = 8): string
    {
        $frame = "\xFF\xFB\x90\x00" . str_repeat("\x00", 413);

        return str_repeat($frame, $frames);
    }

    private function makeTranslatorAndChapter(): array
    {
        $role = Role::firstOrCreate(['slug' => 'translator'], ['name' => 'Translator']);
        $user = new User;
        $user->forceFill([
            'first_name' => 'Cloud',
            'last_name' => 'Translator',
            'email' => 'cloud_tr_' . uniqid() . '@nahau.test',
            'user_name' => 'cloud_tr_' . uniqid(),
            'password' => Hash::make('Password123!'),
            'is_active' => 1,
            'is_approve' => 1,
            'must_change_password' => false,
            'user_type' => '2',
        ])->save();
        $user->roles()->sync([$role->id]);

        $cat = Newscategory::where('slug', 'fiction')->firstOrFail();
        $sub = Newssubcategory::where('category_id', $cat->id)->firstOrFail();

        $chapter = new News;
        $chapter->forceFill([
            'subcategory_id' => $sub->id,
            'speciality_id' => 1,
            'reporter_id' => 1,
            'user_id' => $user->id,
            'breaking_news' => 0,
            'title' => 'Cloud Storage Chapter',
            'summary' => 'Testing cloud bucket uploads.',
            'description' => '<p>Dawn rose over Zanzibar as wooden dhows glided across the turquoise tide.</p>',
            'date' => now()->toDateString(),
            'status' => 1,
            'viewers' => 0,
            'image' => json_encode([]),
        ])->save();

        NahauStoryMeta::updateOrCreate(
            ['news_id' => $chapter->id],
            [
                'slug' => 'cloud-chapter-' . $chapter->id . '-' . uniqid(),
                'language' => 'en',
                'visible' => 1,
                'reading_minutes' => 1,
            ]
        );

        return [$user, $chapter];
    }

    public function test_generated_and_uploaded_chapter_audio_store_and_delete_on_s3_cloud_bucket(): void
    {
        Storage::fake('s3');
        Config::set('filesystems.disks.s3.bucket', 'test-nahau-bucket');
        Config::set('filesystems.media_disk', 's3');

        [$translator, $chapter] = $this->makeTranslatorAndChapter();

        // 1. TTS Audio Generation writes directly to the S3/R2 cloud bucket
        Http::fake([
            'https://translate.google.com/*' => Http::response($this->fakeMp3Bytes(6), 200, ['Content-Type' => 'audio/mpeg']),
        ]);

        $audio = ChapterAudioGenerator::generate($chapter->id, 'en', (string) $chapter->description, $translator->id);
        $this->assertTrue(Storage::disk('s3')->exists($audio->audio_path));
        $this->assertStringContainsString($audio->audio_path, $audio->url());

        // 2. Translator custom audio upload stores on the S3/R2 bucket and removes the old generated object
        $oldPath = $audio->audio_path;
        $fakeFile = UploadedFile::fake()->createWithContent('narration.mp3', $this->fakeMp3Bytes(10));

        $res = $this->actingAs($translator)->post(route('translator.chapters.audio.upload', $chapter->id), [
            'language' => 'en',
            'audio_file' => $fakeFile,
            'duration_seconds' => 12.5,
        ]);
        $res->assertOk()->assertJsonPath('ok', true);

        $updated = NahauChapterAudio::where('news_id', $chapter->id)->where('language', 'en')->firstOrFail();
        $this->assertNotSame($oldPath, $updated->audio_path);
        $this->assertTrue(Storage::disk('s3')->exists($updated->audio_path));
        $this->assertFalse(Storage::disk('s3')->exists($oldPath));

        // 3. Deleting chapter audio removes the object from the S3/R2 bucket
        $delPath = $updated->audio_path;
        $this->actingAs($translator)
            ->deleteJson(route('translator.chapters.audio.destroy', $chapter->id), ['language' => 'en'])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertFalse(Storage::disk('s3')->exists($delPath));
    }

    public function test_cloud_check_command_succeeds(): void
    {
        $this->artisan('cloud:check')
            ->expectsOutputToContain('[OK] Database connected')
            ->expectsOutputToContain('[OK] Cache store')
            ->expectsOutputToContain('write/read/delete succeeded')
            ->assertExitCode(0);
    }

    public function test_media_disk_resolves_laravel_cloud_injected_public_s3_disk_even_when_media_disk_env_is_s3_with_null_bucket(): void
    {
        // Reproduces Laravel Cloud CloudBootstrapper injecting 'public' as S3 while MEDIA_DISK=s3 has null bucket
        Config::set('filesystems.media_disk', 's3');
        Config::set('filesystems.default', 'public');
        Config::set('filesystems.disks.s3.bucket', null);
        Config::set('filesystems.disks.public', [
            'driver' => 's3',
            'key' => 'test-key',
            'secret' => 'test-secret',
            'bucket' => 'fls-test-bucket',
            'url' => 'https://fls-test.laravel.cloud',
            'endpoint' => 'https://account.r2.cloudflarestorage.com',
            'region' => 'auto',
            'use_path_style_endpoint' => false,
        ]);

        $this->assertSame('public', media_disk_name());

        // When no S3 disk has a bucket (local dev), falls back safely to 'media'
        Config::set('filesystems.disks.public', ['driver' => 'local', 'root' => storage_path('app/public')]);
        Config::set('filesystems.default', 'local');
        $this->assertSame('media', media_disk_name());
    }

    public function test_inline_story_images_with_localhost_urls_rewrite_to_cloud_bucket_url_and_login_drawer_uses_logo(): void
    {
        Storage::fake('public');
        Config::set('filesystems.media_disk', 'public');
        Config::set('filesystems.default', 'public');
        Config::set('filesystems.disks.public.url', 'https://fls-test.laravel.cloud');

        $legacyHtml = '<figure class="nx-story-img-block"><img src="http://127.0.0.1:4040/uploads/images/nahau/part_inline_81_1796631355_g90d.jpg" alt="Story image"></figure>';
        $cleaned = nclean($legacyHtml);
        $this->assertStringNotContainsString('127.0.0.1:4040', $cleaned);
        $this->assertStringContainsString('uploads/images/nahau/part_inline_81_1796631355_g90d.jpg', $cleaned);

        // Login drawer on homepage renders the crisp broadcast_logo_footer.png
        $this->get('/')->assertOk()->assertSee('uploads/images/logo/broadcast_logo_footer.png');
    }
}

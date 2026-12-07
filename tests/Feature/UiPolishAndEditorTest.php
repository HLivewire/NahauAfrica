<?php

namespace Tests\Feature;

use App\Models\Maanuser;
use App\Models\NahauAuthor;
use App\Models\NahauSeries;
use App\Models\NahauStoryMeta;
use App\Models\News;
use App\Models\Newscategory;
use App\Models\Newssubcategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UiPolishAndEditorTest extends TestCase
{
    public function test_homepage_removes_motto_uses_new_logo_removes_footer_favourites_and_has_ai_outside_click(): void
    {
        $res = $this->get('/');
        $res->assertOk();

        $html = $res->getContent();
        // 1. Motto block after header removed
        $this->assertStringNotContainsString('nx-xs-top', $html);

        // 2. AI assistant outside-click handler present
        $this->assertStringContainsString('!pn.hidden&&!w.contains(e.target)', $html);

        // 3. Footer has no "My favourites" link
        $this->assertStringNotContainsString('My favourites', $html);

        // 4. Header uses broadcast_logo_footer.png
        $this->assertStringContainsString('uploads/images/logo/broadcast_logo_footer.png', $html);
    }

    public function test_reader_removes_book_details_uses_fontawesome_cog_and_keeps_only_header_create_story(): void
    {
        $meta = NahauStoryMeta::join('news', 'news.id', '=', 'nahau_story_meta.news_id')
            ->whereNotNull('nahau_story_meta.series_id')
            ->where('news.status', 1)
            ->where('nahau_story_meta.visible', 1)
            ->select('nahau_story_meta.slug')
            ->first();
        if (! $meta) {
            $this->markTestSkipped('No published series chapter available in test DB.');
        }

        $res = $this->get('/read/' . $meta->slug);
        $res->assertOk();
        $html = $res->getContent();

        // Book details link removed from reading environment
        $this->assertStringNotContainsString('rd-cd-booklink', $html);
        $this->assertStringNotContainsString('Book details', $html);

        // FontAwesome cog icon & stylesheet loaded
        $this->assertStringContainsString('frontend/fontawesome/all.css', $html);
        $this->assertStringContainsString('fas fa-cog', $html);

        // Header logo updated
        $this->assertStringContainsString('uploads/images/logo/broadcast_logo_footer.png', $html);

        // Only ONE Create Story button (in header, NOT bottom before comments)
        $this->assertSame(1, substr_count($html, 'rd-btn-create'));
        $this->assertStringNotContainsString('rd-fa-left', $html);
    }

    public function test_reader_and_admin_can_upload_inline_story_image_and_save_movable_figure_html(): void
    {
        $email = 'editor_test_' . time() . '@nahau.test';
        $reader = Maanuser::create([
            'first_name' => 'Test',
            'last_name' => 'Writer',
            'email' => $email,
            'password' => Hash::make('Secret123!'),
            'email_verified_at' => now(),
        ]);

        $author = NahauAuthor::create([
            'name' => 'Test Writer',
            'slug' => 'test-writer-' . time(),
            'email' => $email,
            'role' => 'Author',
        ]);

        $series = NahauSeries::create([
            'title' => 'Inline Image Test Book',
            'slug' => 'inline-img-book-' . time(),
            'author_id' => $author->id,
            'language' => 'en',
            'story_type' => 'fiction',
        ]);

        $cat = Newscategory::first();
        $sub = Newssubcategory::where('category_id', $cat->id)->first() ?: Newssubcategory::first();

        $part = News::create([
            'title' => 'Chapter Test',
            'summary' => '',
            'description' => '',
            'subcategory_id' => $sub->id,
            'speciality_id' => 1,
            'reporter_id' => 1,
            'user_id' => 1,
            'breaking_news' => 0,
            'viewers' => 0,
            'status' => 0,
            'date' => now()->toDateString(),
            'image' => json_encode([]),
        ]);

        NahauStoryMeta::updateOrCreate(
            ['news_id' => $part->id],
            [
                'slug' => 'chapter-test-' . $part->id,
                'series_id' => $series->id,
                'author_id' => $author->id,
                'chapter_no' => 1,
                'language' => 'en',
            ]
        );

        $uploadedPath = null;
        try {
            // Editor page loads with left "+" popover markup
            $writeRes = $this->actingAs($reader, 'maanuser')
                ->get(route('account.story.partWrite', [$series->id, $part->id]));
            $writeRes->assertOk();
            $writeRes->assertSee('plusTrigger', false);
            $writeRes->assertSee('btnInsertInlineImage', false);

            // Inline image upload works
            $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=');
            $tmpFile = tempnam(sys_get_temp_dir(), 'nh_');
            file_put_contents($tmpFile, $png);
            $file = new UploadedFile($tmpFile, 'scene.png', 'image/png', null, true);

            $uploadRes = $this->actingAs($reader, 'maanuser')
                ->postJson(route('account.story.partUploadImage', $part->id), [
                    'image' => $file,
                ]);
            $uploadRes->assertOk()->assertJson(['ok' => true]);
            $url = $uploadRes->json('url');
            $uploadedPath = $uploadRes->json('path');
            $this->assertNotEmpty($url);

            // Saving block HTML with <figure> preserves the inline image safely
            $htmlBody = '<p>Opening scene.</p><figure class="nx-story-img-block"><img src="' . $url . '" alt="Scene"><figcaption>A quiet dawn</figcaption></figure><p>Closing scene.</p>';
            $saveRes = $this->actingAs($reader, 'maanuser')
                ->postJson(route('account.story.partSave', $part->id), [
                    'title' => 'Chapter Test',
                    'description' => $htmlBody,
                ]);
            $saveRes->assertOk()->assertJson(['status' => 'saved']);

            $part->refresh();
            $this->assertStringContainsString('<figure', $part->description);
            $this->assertStringContainsString('A quiet dawn', $part->description);
        } finally {
            if ($uploadedPath) {
                $full = public_path(preg_replace('#^public/#', '', $uploadedPath));
                if (is_file($full)) {
                    @unlink($full);
                }
            }
            NahauStoryMeta::where('news_id', $part->id)->delete();
            $part->delete();
            $series->delete();
            $author->delete();
            $reader->delete();
        }
    }
}

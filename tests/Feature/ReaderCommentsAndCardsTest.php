<?php

namespace Tests\Feature;

use App\Models\Maanuser;
use App\Models\NahauAuthor;
use App\Models\NahauSeries;
use App\Models\NahauStoryMeta;
use App\Models\News;
use App\Models\Newscomment;
use App\Models\Newscategory;
use App\Models\Newssubcategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReaderCommentsAndCardsTest extends TestCase
{
    public function test_reader_removes_paragraph_comments_and_bottom_social_icons_and_uses_fontawesome_sidebar_and_limits_related_to_4(): void
    {
        $meta = NahauStoryMeta::join('news', 'news.id', '=', 'nahau_story_meta.news_id')
            ->where('news.status', 1)
            ->where('nahau_story_meta.visible', 1)
            ->select('nahau_story_meta.slug', 'nahau_story_meta.news_id')
            ->first();

        if (! $meta) {
            $this->markTestSkipped('No published story available.');
        }

        $res = $this->get('/read/' . $meta->slug);
        $res->assertOk();
        $html = $res->getContent();

        // 1. Paragraph inline comment bubbles removed
        $this->assertStringNotContainsString('rd-p-comment', $html);

        // 2. Social media icons row above comments removed
        $this->assertStringNotContainsString('rd-footer-actions', $html);

        // 5. Left sidebar below Follow uses FontAwesome icons
        $this->assertStringContainsString('fab fa-whatsapp', $html);
        $this->assertStringContainsString('fab fa-twitter', $html);
        $this->assertStringContainsString('fab fa-facebook-f', $html);
        $this->assertStringContainsString('fas fa-link', $html);

        // 1. Modern comments UI controls present
        $this->assertStringContainsString('rd-comments-card', $html);
        $this->assertStringContainsString('data-cm-sort="popular"', $html);
        $this->assertStringContainsString('data-cm-sort="newest"', $html);
        $this->assertStringContainsString('rd-header-comments-count', $html);
        $this->assertStringContainsString('rd-comments-more', $html);

        // 1. Related stories in reader ("You may also like") limited to at most 4 unique cards
        $recCount = substr_count($html, 'class="rd-rec-card"');
        $this->assertLessThanOrEqual(4, $recCount);
    }

    public function test_per_chapter_comments_replies_reactions_popular_sort_and_six_per_page_more_button(): void
    {
        $ts = time() . rand(100, 999);
        $cat = Newscategory::where('slug', 'fiction')->first() ?: Newscategory::first();
        $sub = Newssubcategory::where('category_id', $cat->id)->first() ?: Newssubcategory::first();

        $reader = null;
        $author = null;
        $series = null;
        $ch1 = null;
        $ch2 = null;
        $commentIds = [];

        try {
            $reader = Maanuser::create([
                'first_name' => 'Amina',
                'last_name' => 'Juma',
                'email' => "amina_{$ts}@nahau.test",
                'password' => Hash::make('Secret123!'),
                'email_verified_at' => now(),
            ]);

            $author = NahauAuthor::create([
                'name' => 'Test Narrator ' . $ts,
                'slug' => 'test-narrator-' . $ts,
                'email' => "author_{$ts}@nahau.test",
                'role' => 'Author',
            ]);

            $series = NahauSeries::create([
                'title' => 'Per Chapter Book ' . $ts,
                'slug' => 'per-chapter-book-' . $ts,
                'author_id' => $author->id,
                'language' => 'en',
                'story_type' => 'fiction',
                'description' => 'A vivid test story synopsis.',
            ]);

            $ch1 = News::create([
                'title' => 'Chapter One ' . $ts,
                'summary' => 'Chapter one summary',
                'description' => '<p>First chapter paragraph one.</p><p>First chapter paragraph two.</p>',
                'subcategory_id' => $sub->id,
                'speciality_id' => 1,
                'reporter_id' => 1,
                'user_id' => 1,
                'breaking_news' => 0,
                'viewers' => 0,
                'status' => 1,
                'date' => now()->toDateString(),
                'image' => json_encode([]),
            ]);
            NahauStoryMeta::updateOrCreate(
                ['news_id' => $ch1->id],
                [
                    'slug' => 'ch1-' . $ts,
                    'series_id' => $series->id,
                    'author_id' => $author->id,
                    'chapter_no' => 1,
                    'language' => 'en',
                    'visible' => 1,
                ]
            );

            $ch2 = News::create([
                'title' => 'Chapter Two ' . $ts,
                'summary' => 'Chapter two summary',
                'description' => '<p>Second chapter text.</p>',
                'subcategory_id' => $sub->id,
                'speciality_id' => 1,
                'reporter_id' => 1,
                'user_id' => 1,
                'breaking_news' => 0,
                'viewers' => 0,
                'status' => 1,
                'date' => now()->toDateString(),
                'image' => json_encode([]),
            ]);
            NahauStoryMeta::updateOrCreate(
                ['news_id' => $ch2->id],
                [
                    'slug' => 'ch2-' . $ts,
                    'series_id' => $series->id,
                    'author_id' => $author->id,
                    'chapter_no' => 2,
                    'language' => 'en',
                    'visible' => 1,
                ]
            );

            // Post 8 top-level comments on Chapter 1 as authenticated reader
            for ($i = 1; $i <= 8; $i++) {
                $r = $this->actingAs($reader, 'maanuser')
                    ->postJson("/api/chapters/{$ch1->id}/comments", [
                        'comment' => "Top comment #{$i} for chapter one",
                    ]);
                $r->assertStatus(201)->assertJsonPath('ok', true);
                $commentIds[] = $r->json('comment.id');
            }

            // Post 1 reply to comment #1 on Chapter 1 -> total comments on Chapter 1 = 9
            $replyRes = $this->actingAs($reader, 'maanuser')
                ->postJson("/api/chapters/{$ch1->id}/comments", [
                    'comment' => 'Nested reply to comment #1',
                    'parent_id' => $commentIds[0],
                ]);
            $replyRes->assertStatus(201)
                ->assertJsonPath('total_comments', 9)
                ->assertJsonPath('comment.parent_id', $commentIds[0]);
            $commentIds[] = $replyRes->json('comment.id');

            // Verify Chapter 1 initial page returns ONLY 6 top-level comments, total_comments=9, has_more=true
            $page1 = $this->getJson("/api/chapters/{$ch1->id}/comments?sort=newest&offset=0&limit=6");
            $page1->assertOk()
                ->assertJsonPath('total_comments', 9)
                ->assertJsonPath('top_level_total', 8)
                ->assertJsonPath('has_more', true)
                ->assertJsonCount(6, 'comments');

            // Click "More" -> offset=6 returns remaining 2 top-level comments, has_more=false
            $page2 = $this->getJson("/api/chapters/{$ch1->id}/comments?sort=newest&offset=6&limit=6");
            $page2->assertOk()
                ->assertJsonPath('has_more', false)
                ->assertJsonCount(2, 'comments');

            // Verify Chapter 2 has 0 comments (strict per-chapter isolation!)
            $ch2Comments = $this->getJson("/api/chapters/{$ch2->id}/comments");
            $ch2Comments->assertOk()
                ->assertJsonPath('total_comments', 0)
                ->assertJsonCount(0, 'comments');

            // Verify reader HTML header stat shows exact chapter counts (9 on ch1, 0 on ch2)
            $ch1Html = $this->actingAs($reader, 'maanuser')->get('/read/ch1-' . $ts)->assertOk()->getContent();
            $this->assertStringContainsString('<span id="rd-header-comments-count">9</span>', $ch1Html);
            $this->assertStringContainsString('<span id="rd-comments-heading-count">9</span>', $ch1Html);

            $ch2Html = $this->actingAs($reader, 'maanuser')->get('/read/ch2-' . $ts)->assertOk()->getContent();
            $this->assertStringContainsString('<span id="rd-header-comments-count">0</span>', $ch2Html);

            // Like comment #1, then switch to dislike, then toggle off dislike, then like again for popular sort
            $c1 = $commentIds[0];
            $this->actingAs($reader, 'maanuser')
                ->postJson("/api/comments/{$c1}/react", ['reaction' => 'like'])
                ->assertOk()
                ->assertJsonPath('likes_count', 1)
                ->assertJsonPath('dislikes_count', 0)
                ->assertJsonPath('my_reaction', 'like');

            $this->actingAs($reader, 'maanuser')
                ->postJson("/api/comments/{$c1}/react", ['reaction' => 'dislike'])
                ->assertOk()
                ->assertJsonPath('likes_count', 0)
                ->assertJsonPath('dislikes_count', 1)
                ->assertJsonPath('my_reaction', 'dislike');

            $this->actingAs($reader, 'maanuser')
                ->postJson("/api/comments/{$c1}/react", ['reaction' => 'dislike'])
                ->assertOk()
                ->assertJsonPath('likes_count', 0)
                ->assertJsonPath('dislikes_count', 0)
                ->assertJsonPath('my_reaction', null);

            $this->actingAs($reader, 'maanuser')
                ->postJson("/api/comments/{$c1}/react", ['reaction' => 'like'])
                ->assertOk()
                ->assertJsonPath('likes_count', 1);

            // Popular sort puts the liked comment (#1) first!
            $popular = $this->actingAs($reader, 'maanuser')
                ->getJson("/api/chapters/{$ch1->id}/comments?sort=popular&offset=0&limit=6");
            $popular->assertOk()
                ->assertJsonPath('comments.0.id', $c1)
                ->assertJsonPath('comments.0.likes_count', 1)
                ->assertJsonPath('comments.0.replies_count', 1);
        } finally {
            if (! empty($commentIds)) {
                DB::table('newscomment_reactions')->whereIn('comment_id', $commentIds)->delete();
                Newscomment::whereIn('id', $commentIds)->delete();
            }
            foreach ([$ch1, $ch2] as $ch) {
                if ($ch) {
                    DB::table('nahau_reads')->where('news_id', $ch->id)->delete();
                    NahauStoryMeta::where('news_id', $ch->id)->delete();
                    $ch->delete();
                }
            }
            if ($series) $series->delete();
            if ($author) $author->delete();
            if ($reader) $reader->delete();
        }
    }

    public function test_story_summary_hides_read_duration_deduplicates_you_may_also_like_and_cards_show_real_viewers(): void
    {
        $ts = time() . rand(100, 999);
        $heroCat = Newscategory::where('slug', 'african-heroes')->first();
        $heroSub = $heroCat ? Newssubcategory::where('category_id', $heroCat->id)->first() : null;
        if (! $heroCat || ! $heroSub) {
            $this->markTestSkipped('African Heroes category missing.');
        }

        $viewer = null;
        $author = null;
        $seriesA = null;
        $seriesB = null;
        $newsRows = [];

        try {
            $viewer = Maanuser::create([
                'first_name' => 'BarakaViewer' . $ts,
                'last_name' => 'Mushi',
                'email' => "baraka_{$ts}@nahau.test",
                'password' => Hash::make('Secret123!'),
                'email_verified_at' => now(),
            ]);

            $author = NahauAuthor::create([
                'name' => 'Hero Biographer ' . $ts,
                'slug' => 'hero-biographer-' . $ts,
                'email' => "biographer_{$ts}@nahau.test",
                'role' => 'Author',
            ]);

            // Hero A (the page we visit)
            $seriesA = NahauSeries::create([
                'title' => 'Hero Subject A ' . $ts,
                'slug' => 'hero-a-' . $ts,
                'author_id' => $author->id,
                'language' => 'en',
                'story_type' => 'african-heroes',
                'description' => 'Biography summary for Hero A.',
            ]);
            $a1 = News::create([
                'title' => 'Hero Subject A ' . $ts,
                'summary' => 'Hero A summary',
                'description' => '<p>Hero A full life story text.</p>',
                'subcategory_id' => $heroSub->id,
                'speciality_id' => 1,
                'reporter_id' => 1,
                'user_id' => 1,
                'breaking_news' => 0,
                'viewers' => 0,
                'status' => 1,
                'date' => now()->toDateString(),
                'image' => json_encode([]),
            ]);
            $newsRows[] = $a1;
            NahauStoryMeta::updateOrCreate(
                ['news_id' => $a1->id],
                [
                    'slug' => 'hero-a-ch1-' . $ts,
                    'series_id' => $seriesA->id,
                    'author_id' => $author->id,
                    'chapter_no' => 1,
                    'language' => 'en',
                    'visible' => 1,
                ]
            );

            // Hero B with TWO chapters (both chapter_no = 1 to simulate duplicate series rows!)
            $seriesB = NahauSeries::create([
                'title' => 'Unique Hero DupCheck ' . $ts,
                'slug' => 'hero-b-' . $ts,
                'author_id' => $author->id,
                'language' => 'en',
                'story_type' => 'african-heroes',
                'description' => 'Biography summary for Hero B.',
            ]);
            foreach ([1, 2] as $idx) {
                $b = News::create([
                    'title' => 'Unique Hero DupCheck ' . $ts . ' Part ' . $idx,
                    'summary' => 'Hero B summary',
                    'description' => '<p>Hero B chapter ' . $idx . ' text.</p>',
                    'subcategory_id' => $heroSub->id,
                    'speciality_id' => 1,
                    'reporter_id' => 1,
                    'user_id' => 1,
                    'breaking_news' => 0,
                    'viewers' => 0,
                    'status' => 1,
                    'date' => now()->toDateString(),
                    'image' => json_encode([]),
                ]);
                $newsRows[] = $b;
                NahauStoryMeta::updateOrCreate(
                    ['news_id' => $b->id],
                    [
                        'slug' => "hero-b-p{$idx}-" . $ts,
                        'series_id' => $seriesB->id,
                        'author_id' => $author->id,
                        'chapter_no' => 1,
                        'language' => 'en',
                        'visible' => 1,
                    ]
                );
            }

            // Have our real viewer start reading Hero B chapter (creates real unique nahau_reads row)
            $this->actingAs($viewer, 'maanuser')->get('/read/hero-b-p1-' . $ts)->assertOk();

            // Visit Hero A detail page -> check summary has NO read duration, Hero B appears ONCE in "You may also like", and shows real viewer name (NOT "friends like this")
            $html = $this->get('/african-heroes/hero-a-ch1-' . $ts)->assertOk()->getContent();

            // 4b. No read duration inside summary
            $this->assertStringNotContainsString('nx-wt-meta-duration', $html);
            $this->assertStringNotContainsString('min read', $html);

            // 3. Hero B is NOT duplicated in "You may also like"
            $occurrences = substr_count($html, 'Unique Hero DupCheck ' . $ts);
            // Appears in card title + aria-label/cover title of ONE card (never 2 separate cards)
            $cardTitleCount = preg_match_all('/class="nx-fc-title"[^>]*>\s*Unique Hero DupCheck ' . preg_quote($ts, '/') . '\s*</', $html);
            $this->assertSame(1, $cardTitleCount, 'Hero B must appear strictly once in You may also like.');

            // 4a. Real viewer copy (no "friends like this")
            $this->assertStringNotContainsString('friends like this', $html);
            $this->assertStringContainsString('BarakaViewer' . $ts . ' viewed this', $html);
        } finally {
            foreach ($newsRows as $n) {
                DB::table('nahau_reads')->where('news_id', $n->id)->delete();
                NahauStoryMeta::where('news_id', $n->id)->delete();
                $n->delete();
            }
            if ($seriesA) $seriesA->delete();
            if ($seriesB) $seriesB->delete();
            if ($author) $author->delete();
            if ($viewer) $viewer->delete();
        }
    }
}

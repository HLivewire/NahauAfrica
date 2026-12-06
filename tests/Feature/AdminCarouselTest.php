<?php

namespace Tests\Feature;

use App\Models\NahauAuthor;
use App\Models\NahauHero;
use App\Models\NahauSlide;
use App\Models\NahauStoryMeta;
use App\Models\News;
use App\Models\Newscategory;
use App\Models\Newssubcategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCarouselTest extends TestCase
{
    private function makeAdmin(): User
    {
        $role = Role::where('slug', 'admin')->first() ?: Role::where('slug', 'super-admin')->firstOrFail();
        $u = new User;
        $u->forceFill([
            'first_name' => 'Carousel',
            'last_name' => 'Admin',
            'user_name' => 'caradmin_' . uniqid(),
            'email' => 'caradmin_' . uniqid() . '@nahau.test',
            'password' => Hash::make('AdminPass1234!'),
            'user_type' => '3',
            'is_active' => 1,
            'is_approve' => 1,
            'must_change_password' => false,
        ])->save();
        $u->roles()->sync([$role->id]);

        return $u;
    }

    public function test_carousel_table_studio_conditional_options_crud_and_home_preview(): void
    {
        $admin = $this->makeAdmin();
        $uid = uniqid();

        $relCat = Newscategory::where('slug', 'relationships')->firstOrFail();
        $relSub = Newssubcategory::where('category_id', $relCat->id)->firstOrFail();
        $heroCat = Newscategory::where('slug', 'african-heroes')->firstOrFail();
        $heroSub = Newssubcategory::where('category_id', $heroCat->id)->firstOrFail();

        $author = NahauAuthor::create([
            'name' => 'Carousel Author ' . $uid,
            'slug' => 'car-author-' . $uid,
            'email' => 'carauthor_' . $uid . '@nahau.test',
            'role' => 'Author',
        ]);

        $relStory = News::create([
            'title' => 'Letters Across Dar ' . $uid,
            'summary' => 'A heartfelt relationships story.',
            'description' => 'Full text of Letters Across Dar.',
            'subcategory_id' => $relSub->id,
            'speciality_id' => 1,
            'reporter_id' => $admin->id,
            'user_id' => $admin->id,
            'breaking_news' => 0,
            'viewers' => 10,
            'status' => 1,
            'date' => now()->toDateString(),
            'image' => json_encode([]),
        ]);
        NahauStoryMeta::updateOrCreate(['news_id' => $relStory->id], [
            'slug' => 'letters-across-dar-' . $uid,
            'author_id' => $author->id,
            'language' => 'en',
            'label' => 'Relationships',
            'visible' => 1,
        ]);

        $heroStory = News::create([
            'title' => 'Hero Studio Legend ' . $uid,
            'summary' => 'Inspiring African Hero story.',
            'description' => 'Full biography text.',
            'subcategory_id' => $heroSub->id,
            'speciality_id' => 1,
            'reporter_id' => $admin->id,
            'user_id' => $admin->id,
            'breaking_news' => 0,
            'viewers' => 20,
            'status' => 1,
            'date' => now()->toDateString(),
            'image' => json_encode([]),
        ]);
        NahauStoryMeta::updateOrCreate(['news_id' => $heroStory->id], [
            'slug' => 'hero-studio-legend-' . $uid,
            'author_id' => $author->id,
            'language' => 'en',
            'label' => 'Biography',
            'visible' => 1,
        ]);

        $draftStory = News::create([
            'title' => 'Unpublished Draft Story ' . $uid,
            'summary' => 'Should NOT appear in carousel dropdown.',
            'description' => 'Draft text.',
            'subcategory_id' => $relSub->id,
            'speciality_id' => 1,
            'reporter_id' => $admin->id,
            'user_id' => $admin->id,
            'breaking_news' => 0,
            'viewers' => 0,
            'status' => 0,
            'date' => now()->toDateString(),
            'image' => json_encode([]),
        ]);
        NahauStoryMeta::updateOrCreate(['news_id' => $draftStory->id], [
            'slug' => 'unpublished-draft-' . $uid,
            'author_id' => $author->id,
            'language' => 'en',
            'label' => 'Relationships',
            'visible' => 1,
        ]);

        $createdSlideIds = [];

        try {
            // 1. Studio Create page is full-page (NOT modal), has Carousel Details tab, lists ONLY published stories & heroes (excludes drafts!)
            $createHtml = $this->actingAs($admin, 'web')
                ->get(route('admin.nahau.create', 'carousel'))
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString('Carousel Details', $createHtml);
            $this->assertStringContainsString('Letters Across Dar ' . $uid . ' (Relationships)', $createHtml);
            $this->assertStringContainsString('Hero Studio Legend ' . $uid . ' (African Heroes)', $createHtml);
            $this->assertStringNotContainsString('Unpublished Draft Story ' . $uid, $createHtml);
            $this->assertStringContainsString('Summary (max 320)', $createHtml);
            $this->assertStringContainsString('Days to show on Home (minimum 4)', $createHtml);
            $this->assertStringContainsString('id="btnCarouselSubmit"', $createHtml);
            $this->assertStringContainsString('id="bottomCarouselSpinner"', $createHtml);

            // 2. Reject days < 4
            $this->actingAs($admin, 'web')
                ->post(route('admin.nahau.store', 'carousel'), [
                    'kind' => 'book',
                    'news_id' => $relStory->id,
                    'days' => 2,
                ])
                ->assertSessionHasErrors('days');

            // 3. Create Story (Relationships) slide
            $this->actingAs($admin, 'web')
                ->post(route('admin.nahau.store', 'carousel'), [
                    'kind' => 'book',
                    'news_id' => $relStory->id,
                    'headline' => 'Featured Love Story ' . $uid,
                    'kicker' => 'Relationships Pick',
                    'color' => 'cream',
                    'summary' => 'A curated relationship story for the home carousel.',
                    'days' => 10,
                ])
                ->assertRedirect(route('admin.nahau.index', 'carousel'));

            $storySlide = NahauSlide::where('headline', 'Featured Love Story ' . $uid)->firstOrFail();
            $createdSlideIds[] = $storySlide->id;
            $this->assertSame('book', $storySlide->kind);
            $this->assertSame($relStory->id, (int) $storySlide->news_id);
            $this->assertSame('cream', $storySlide->color);

            // 4. Create African Hero slide targeting the studio-authored African Hero story (news:{id})
            $this->actingAs($admin, 'web')
                ->post(route('admin.nahau.store', 'carousel'), [
                    'kind' => 'hero',
                    'hero_target' => 'news:' . $heroStory->id,
                    'headline' => 'Featured African Hero ' . $uid,
                    'color' => 'dark',
                    'summary' => 'Celebrating an African trailblazer.',
                    'days' => 14,
                ])
                ->assertRedirect(route('admin.nahau.index', 'carousel'));

            $heroSlide = NahauSlide::where('headline', 'Featured African Hero ' . $uid)->firstOrFail();
            $createdSlideIds[] = $heroSlide->id;
            $this->assertSame('hero', $heroSlide->kind);
            $this->assertSame($heroStory->id, (int) $heroSlide->news_id);

            // 5. Carousel index table has exact headers (Category instead of Kind), NO modal Add, Edit & Delete actions, Preview link
            $indexHtml = $this->actingAs($admin, 'web')
                ->get(route('admin.nahau.index', 'carousel'))
                ->assertOk()
                ->getContent();

            $this->assertStringNotContainsString('Hero profiles', $indexHtml);
            $this->assertStringContainsString('class="swt tg"', $indexHtml);
            $this->assertStringContainsString('<th>Cover image</th>', $indexHtml);
            $this->assertStringContainsString('<th>Category</th>', $indexHtml);
            $this->assertStringContainsString('<th>Title</th>', $indexHtml);
            $this->assertStringContainsString('<th>Time left</th>', $indexHtml);
            $this->assertStringContainsString('<th>Status</th>', $indexHtml);
            $this->assertStringContainsString('<th>Preview</th>', $indexHtml);
            $this->assertStringContainsString('Action</th>', $indexHtml);
            $this->assertStringNotContainsString('data-modal="' . route('admin.nahau.create', 'carousel') . '"', $indexHtml);
            $this->assertStringContainsString('href="' . route('admin.nahau.create', 'carousel') . '"', $indexHtml);
            $this->assertStringContainsString('href="' . route('admin.nahau.edit', ['carousel', $storySlide->id]) . '"', $indexHtml);
            $this->assertStringContainsString('data-del="' . route('admin.nahau.destroy', ['carousel', $storySlide->id]) . '"', $indexHtml);
            $this->assertStringContainsString('href="' . route('home') . '"', $indexHtml);
            $this->assertStringNotContainsString('?slide=' . $storySlide->id, $indexHtml);
            $this->assertStringContainsString('Featured Love Story ' . $uid, $indexHtml);
            $this->assertStringContainsString('Featured African Hero ' . $uid, $indexHtml);

            // 6. Newly added active slide appears directly on live Homepage carousel (/) AND Preview (/?slide=ID)
            $this->get('/')
                ->assertOk()
                ->assertSee('Featured Love Story ' . $uid);

            // Toggle visibility to Hidden -> returns Hidden days_left; Preview on /?slide=ID still shows slide for Admin!
            $this->actingAs($admin, 'web')
                ->patchJson(route('admin.nahau.toggle', ['carousel', $storySlide->id, 'active']), ['value' => 0])
                ->assertOk()
                ->assertJson(['value' => 0, 'days_left' => 'Hidden']);

            $this->actingAs($admin, 'web')
                ->get('/?slide=' . $storySlide->id)
                ->assertOk()
                ->assertSee('Featured Love Story ' . $uid);

            // 7. Edit studio loads and updates slide
            $this->actingAs($admin, 'web')
                ->get(route('admin.nahau.edit', ['carousel', $storySlide->id]))
                ->assertOk()
                ->assertSee('Edit Carousel Slide')
                ->assertSee('Featured Love Story ' . $uid);

            $this->actingAs($admin, 'web')
                ->put(route('admin.nahau.update', ['carousel', $storySlide->id]), [
                    'kind' => 'book',
                    'news_id' => $relStory->id,
                    'headline' => 'Updated Love Story ' . $uid,
                    'color' => 'gray',
                    'summary' => 'Updated teaser.',
                    'days' => 12,
                ])
                ->assertRedirect(route('admin.nahau.index', 'carousel'));

            $storySlide->refresh();
            $this->assertSame('Updated Love Story ' . $uid, $storySlide->headline);
            $this->assertSame('gray', $storySlide->color);

            // 8. Delete slide via AJAX
            $this->actingAs($admin, 'web')
                ->deleteJson(route('admin.nahau.destroy', ['carousel', $storySlide->id]))
                ->assertOk();
            $this->assertNull(NahauSlide::find($storySlide->id));
        } finally {
            NahauSlide::whereIn('id', $createdSlideIds)->delete();
            NahauStoryMeta::whereIn('news_id', [$relStory->id, $heroStory->id, $draftStory->id])->delete();
            News::whereIn('id', [$relStory->id, $heroStory->id, $draftStory->id])->delete();
            $author->delete();
            $admin->roles()->detach();
            $admin->delete();
        }
    }
}

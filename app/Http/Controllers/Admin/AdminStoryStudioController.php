<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NahauAuthor;
use App\Models\NahauFavorite;
use App\Models\NahauReview;
use App\Models\NahauSeries;
use App\Models\NahauStoryMeta;
use App\Models\NahauSubmission;
use App\Models\News;
use App\Models\Newscategory;
use App\Models\Newssubcategory;
use App\Models\User;
use App\Nahau\Stories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * In-admin Story Creation & Writing Studio inside "All stories" -> "New story".
 * Mirrors the exact "My Stories" pipeline + 3-tab Wattpad-style Story Studio
 * (1. Story Details, 2. Story Content, 3. Publish) + Part Writer + Reader Preview.
 */
class AdminStoryStudioController extends Controller
{
    private function me(): User
    {
        return auth('web')->user();
    }

    private function studioViewContext(): array
    {
        return [
            'studioLayout' => 'nahau-admin.layout',
            'studioPrefix' => 'admin.stories.studio',
            'studioMineRoute' => 'admin.stories.studio.mine',
            'studioDeleteBaseUrl' => url('admin/stories/studio'),
            'studioBackUrl' => route('admin.stories'),
            'studioBackLabel' => 'All Stories',
        ];
    }

    public function getOrCreateAuthor(User $u): NahauAuthor
    {
        $author = NahauAuthor::where('user_id', $u->id)->first()
            ?: ($u->email ? NahauAuthor::where('email', $u->email)->first() : null);

        if (! $author) {
            $name = trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) ?: ($u->user_name ?: 'Author');
            $slugBase = Str::slug($name) ?: 'author-' . $u->id;
            $slug = $slugBase;
            $c = 1;
            while (NahauAuthor::where('slug', $slug)->exists()) {
                $slug = $slugBase . '-' . (++$c);
            }
            $author = NahauAuthor::create([
                'name' => $name,
                'slug' => $slug,
                'email' => $u->email,
                'role' => \App\Nahau\Panel::roleName($u),
                'bio' => 'Author on Nahau Africa.',
                'user_id' => $u->id,
                'show_on_home' => 0,
            ]);
        } elseif (! $author->user_id) {
            $author->user_id = $u->id;
            $author->save();
        }

        return $author;
    }

    /** List of this admin/staff member's own published and draft stories (just like "My Stories"). */
    public function mine()
    {
        abort_if(in_array(\App\Nahau\Panel::letter(), ['A', 'E'], true), 403, 'Administrators and Editors-in-Chief cannot create stories.');
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        $subs = $u->email ? NahauSubmission::where('email', $u->email)->orderByDesc('id')->get() : collect();

        $liveStories = Stories::query(false)
            ->where('m.author_id', $author->id)
            ->whereNull('m.series_id')
            ->get();

        $mySeries = NahauSeries::where('author_id', $author->id)
            ->withCount('chapters')
            ->orderByDesc('updated_at')
            ->get();

        return view('nahau-account.mine', array_merge($this->studioViewContext(), [
            'subs' => $subs,
            'liveStories' => $liveStories,
            'mySeries' => $mySeries,
            'u' => $u,
            'author' => $author,
        ]));
    }

    public function storyCreate()
    {
        abort_if(in_array(\App\Nahau\Panel::letter(), ['A', 'E'], true), 403, 'Administrators and Editors-in-Chief cannot create stories.');
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        $series = NahauSeries::where('author_id', $author->id)
            ->where('title', 'Untitled Story')
            ->whereNull('cover')
            ->latest()
            ->first();

        if (! $series) {
            $slugBase = 'story-' . $author->id . '-' . time();
            $series = NahauSeries::create([
                'title' => 'Untitled Story',
                'slug' => $slugBase,
                'author_id' => $author->id,
                'language' => 'en',
                'story_type' => 'fiction',
                'progression' => 'ongoing',
                'copyright' => 'All Rights Reserved',
                'rating' => 'general',
            ]);
        }

        return redirect()->route('admin.stories.studio.edit', ['id' => $series->id, 'tab' => 'details']);
    }

    public function storyEdit(Request $r, int $id)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);
        $series = NahauSeries::where('id', $id)->where('author_id', $author->id)->firstOrFail();

        $chapters = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('m.series_id', $series->id)
            ->select('news.id', 'news.title', 'news.description', 'news.status', 'news.viewers', 'news.date', 'news.created_at', 'news.updated_at', 'm.chapter_no', 'm.slug', 'm.published_at')
            ->orderBy('m.chapter_no')
            ->get();

        $genres = [
            'fiction' => ['Collection', 'Short Story', 'Flash Fiction', 'Serialized'],
            'relationships' => ['Family', 'Personal Essay', 'Love', 'Friendship', 'Interview', 'Reader Story'],
            'african-heroes' => ['Biography', 'Interview', 'Community Hero', 'Historical Essay', 'Photo Story'],
        ];

        $copyrights = [
            'All Rights Reserved' => 'You do not allow your work to be used or adapted in any way without your permission.',
            'Public Domain' => 'Anyone can use, adapt, or distribute your work without restriction.',
            'Creative Commons (CC) Attribution' => 'Others can distribute and adapt your work, provided you are credited.',
            '(CC) Attrib. NonCommercial' => 'Others can adapt your work non-commercially with attribution.',
            '(CC) Attrib. NonComm. NoDerivs' => 'Others can share your work non-commercially in its original form only.',
            '(CC) Attrib. NonComm. ShareAlike' => 'Others can adapt non-commercially, sharing under identical terms.',
            '(CC) Attribution-ShareAlike' => 'Others can adapt commercially with credit and identical license.',
            '(CC) Attribution-NoDerivs' => 'Others can reuse commercially or non-commercially unchanged with credit.',
        ];

        $activeTab = in_array($r->query('tab'), ['details', 'contents', 'publish'], true) ? $r->query('tab') : 'details';

        return view('nahau-account.story-studio', array_merge($this->studioViewContext(), [
            'u' => $u,
            'author' => $author,
            'series' => $series,
            'chapters' => $chapters,
            'genres' => $genres,
            'copyrights' => $copyrights,
            'activeTab' => $activeTab,
        ]));
    }

    public function storySaveDetails(Request $r)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        $d = $r->validate([
            'id' => 'required|integer',
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:2000',
            'language' => 'required|string|in:en,sw',
            'story_type' => 'required|string|in:fiction,relationships,african-heroes',
            'genre' => 'required|string|max:80',
            'genre_2' => 'nullable|string|max:80',
            'genre_3' => 'nullable|string|max:80',
            'copyright' => 'required|string|max:100',
            'rating' => 'required|string|in:general,mature',
            'cover' => 'nullable|image|max:5120',
        ]);

        $relGenres = ['family', 'personal essay', 'love', 'friendship', 'interview', 'reader story', 'reader'];
        $heroGenres = ['biography', 'community hero', 'historical essay', 'photo story'];
        $chosenGenreLower = strtolower($d['genre']);
        if (in_array($chosenGenreLower, $relGenres, true) && $d['story_type'] === 'fiction') {
            $d['story_type'] = 'relationships';
        } elseif (in_array($chosenGenreLower, $heroGenres, true) && $d['story_type'] === 'fiction') {
            $d['story_type'] = 'african-heroes';
        }

        $series = NahauSeries::where('id', $d['id'])->where('author_id', $author->id)->firstOrFail();

        if ($r->hasFile('cover')) {
            $filename = 'series_cover_' . $series->id . '_' . time();
            $d['cover'] = imageUpload($r->file('cover'), 'public/uploads/series/', $series->cover, $filename);
        }

        if ($series->title === 'Untitled Story' && $d['title'] !== 'Untitled Story') {
            $slugBase = Str::slug($d['title']) ?: 'story-' . $series->id;
            $slug = $slugBase;
            $c = 1;
            while (NahauSeries::where('slug', $slug)->where('id', '!=', $series->id)->exists()) {
                $slug = $slugBase . '-' . (++$c);
            }
            $d['slug'] = $slug;
        }

        $series->fill($d)->save();

        if (! empty($series->genre)) {
            NahauStoryMeta::where('series_id', $series->id)->update([
                'label' => $series->genre,
                'format' => $series->genre,
                'language' => $series->language ?: 'en',
            ]);
        }

        $targetCatSlug = $series->story_type ?: 'fiction';
        $cat = Newscategory::where('slug', $targetCatSlug)->first();
        if ($cat) {
            $sub = Newssubcategory::where('category_id', $cat->id)->first() ?: Newssubcategory::first();
            if ($sub) {
                $chapterNewsIds = NahauStoryMeta::where('series_id', $series->id)->pluck('news_id');
                if ($chapterNewsIds->isNotEmpty()) {
                    News::whereIn('id', $chapterNewsIds)->update(['subcategory_id' => $sub->id]);
                }
            }
        }

        if ($r->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Story details saved successfully.',
                'series_id' => $series->id,
                'redirect' => route('admin.stories.studio.edit', ['id' => $series->id, 'tab' => 'contents']),
            ]);
        }

        return redirect()->route('admin.stories.studio.edit', ['id' => $series->id, 'tab' => 'contents'])->with('success', 'Story details saved successfully.');
    }

    public function partCreate(Request $r, int $id)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);
        $series = NahauSeries::where('id', $id)->where('author_id', $author->id)->firstOrFail();

        $maxChapter = (int) DB::table('nahau_story_meta')->where('series_id', $series->id)->max('chapter_no');
        $nextNo = $maxChapter + 1;
        $title = 'Untitled Part ' . $nextNo;

        $cat = Newscategory::where('slug', $series->story_type ?: 'fiction')->first() ?: Newscategory::first();
        $sub = Newssubcategory::where('category_id', $cat->id)->first() ?: Newssubcategory::first();

        $news = News::create([
            'title' => $title,
            'summary' => '',
            'description' => '',
            'subcategory_id' => $sub->id,
            'speciality_id' => 1,
            'reporter_id' => $u->id,
            'user_id' => $u->id,
            'breaking_news' => 0,
            'viewers' => 0,
            'status' => 0,
            'date' => now()->toDateString(),
            'image' => json_encode([]),
        ]);

        $slugBase = Str::slug($series->title . '-part-' . $nextNo) ?: 'part-' . $nextNo;
        $slug = $slugBase . '-' . $news->id;

        NahauStoryMeta::updateOrCreate(
            ['news_id' => $news->id],
            [
                'slug' => $slug,
                'series_id' => $series->id,
                'author_id' => $author->id,
                'chapter_no' => $nextNo,
                'language' => $series->language ?: 'en',
                'label' => $series->genre ?: 'Short Story',
                'format' => $series->genre ?: 'Short Story',
                'visible' => 1,
            ]
        );

        return redirect()->route('admin.stories.studio.partWrite', ['id' => $series->id, 'partId' => $news->id]);
    }

    public function partWrite(int $id, int $partId)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);
        $series = NahauSeries::where('id', $id)->where('author_id', $author->id)->firstOrFail();

        $part = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('news.id', $partId)
            ->where('m.series_id', $series->id)
            ->select('news.id', 'news.title', 'news.description', 'news.image', 'news.status', 'news.updated_at', 'm.chapter_no', 'm.slug', 'm.published_at')
            ->firstOrFail();

        $chapters = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('m.series_id', $series->id)
            ->select('news.id', 'news.title', 'news.status', 'm.chapter_no', 'news.updated_at')
            ->orderBy('m.chapter_no')
            ->get();

        $wordCount = str_word_count(strip_tags((string) $part->description));

        return view('nahau-account.story-write', array_merge($this->studioViewContext(), [
            'u' => $u,
            'author' => $author,
            'series' => $series,
            'part' => $part,
            'chapters' => $chapters,
            'wordCount' => $wordCount,
        ]));
    }

    public function partSave(Request $r, int $partId)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        $part = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('news.id', $partId)
            ->where('m.author_id', $author->id)
            ->select('news.*')
            ->firstOrFail();

        $title = trim((string) $r->input('title', ''));
        $body = nclean(trim((string) $r->input('description', '')));

        $part->title = $title ?: 'Untitled Part';
        $part->description = $body;
        $part->summary = Str::limit(strip_tags($body), 200);

        if ($r->hasFile('photo')) {
            $filename = 'part_img_' . $part->id . '_' . time();
            $imgPath = imageUpload($r->file('photo'), 'public/uploads/images/nahau/', null, $filename);
            $part->image = json_encode([$imgPath]);
        }

        $part->save();

        $meta = NahauStoryMeta::where('news_id', $part->id)->first();
        if ($meta) {
            $meta->reading_minutes = nreading($body);
            $meta->save();
        }

        $wordCount = str_word_count(strip_tags($body));

        return response()->json([
            'status' => 'saved',
            'words' => $wordCount,
            'saved_at' => now()->format('h:i A'),
            'message' => 'Draft saved successfully',
        ]);
    }

    public function partUploadImage(Request $r, int $partId)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        $part = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('news.id', $partId)
            ->where('m.author_id', $author->id)
            ->select('news.id')
            ->firstOrFail();

        $r->validate([
            'image' => 'required|image|max:5120',
        ]);

        $filename = 'part_inline_' . $part->id . '_' . time() . '_' . Str::lower(Str::random(4));
        $imgPath = imageUpload($r->file('image'), 'public/uploads/images/nahau/', null, $filename);

        return response()->json([
            'ok' => true,
            'url' => media_url($imgPath),
            'path' => $imgPath,
        ]);
    }

    public function partPublish(Request $r, int $partId)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        $part = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('news.id', $partId)
            ->where('m.author_id', $author->id)
            ->select('news.*', 'm.series_id')
            ->firstOrFail();

        $now = now();
        $isEic = \App\Nahau\Panel::letter() === 'E';
        // Only Editor-in-Chief publishes directly live; Admin, Contributors & Writers submit for EIC approval first
        $part->status = $isEic ? 1 : 0;
        $part->date = $now->toDateString();
        if ($r->filled('title')) {
            $part->title = $r->input('title');
        }
        if ($r->filled('description')) {
            $cleanBody = nclean((string) $r->input('description'));
            $part->description = $cleanBody;
            $part->summary = Str::limit(strip_tags($cleanBody), 200);
        }
        $part->save();

        $meta = NahauStoryMeta::where('news_id', $part->id)->first();
        if ($meta) {
            $meta->published_at = $now;
            $meta->visible = 1;
            $meta->editorial_status = $isEic ? 'approved' : 'pending_approval';
            $meta->save();
        }

        if ($part->series_id) {
            $series = NahauSeries::find($part->series_id);
            if ($series) {
                if ($r->filled('progression')) {
                    $series->progression = $r->input('progression');
                }
                if (! $series->published_at) {
                    $series->published_at = $now;
                }
                $series->save();
            }
        }

        $msg = $isEic
            ? 'Chapter approved and published live!'
            : 'Submitted for Editor-in-Chief approval! Your story will go live once approved.';

        if ($r->expectsJson()) {
            return response()->json([
                'status' => $isEic ? 'published' : 'pending_approval',
                'published_at' => $now->format('M d, Y · h:i A'),
                'time_ago' => $now->diffForHumans(),
                'message' => $msg,
            ]);
        }

        return redirect()->route('admin.stories.studio.edit', ['id' => $part->series_id, 'tab' => 'contents'])->with('success', $msg);
    }

    public function partDelete(int $partId)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        $part = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('news.id', $partId)
            ->where('m.author_id', $author->id)
            ->select('news.*', 'm.series_id')
            ->firstOrFail();

        $seriesId = $part->series_id;
        NahauStoryMeta::where('news_id', $part->id)->delete();
        $part->delete();

        return redirect()->route('admin.stories.studio.edit', ['id' => $seriesId, 'tab' => 'contents'])->with('success', 'Part deleted.');
    }

    public function storyDelete(int $id)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);

        $series = NahauSeries::where('id', $id)->where('author_id', $author->id)->first();
        if ($series) {
            $chapterIds = NahauStoryMeta::where('series_id', $series->id)->pluck('news_id')->toArray();
            if (! empty($chapterIds)) {
                DB::table('nahau_reads')->whereIn('news_id', $chapterIds)->delete();
                DB::table('nahau_reading')->whereIn('news_id', $chapterIds)->delete();
                DB::table('nahau_reviews')->whereIn('news_id', $chapterIds)->delete();
                DB::table('nahau_favorites')->whereIn('news_id', $chapterIds)->delete();
                DB::table('newscomments')->whereIn('news_id', $chapterIds)->delete();
                NahauStoryMeta::whereIn('news_id', $chapterIds)->delete();
                News::whereIn('id', $chapterIds)->delete();
            }
            $series->delete();

            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Story deleted successfully!']);
            }

            return redirect()->route('admin.stories.studio.mine')->with('success', 'Story deleted successfully!');
        }

        $story = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('news.id', $id)
            ->where('m.author_id', $author->id)
            ->select('news.*')
            ->first();

        if ($story) {
            DB::table('nahau_reads')->where('news_id', $story->id)->delete();
            DB::table('nahau_reading')->where('news_id', $story->id)->delete();
            DB::table('nahau_reviews')->where('news_id', $story->id)->delete();
            DB::table('nahau_favorites')->where('news_id', $story->id)->delete();
            DB::table('newscomments')->where('news_id', $story->id)->delete();
            NahauStoryMeta::where('news_id', $story->id)->delete();
            $story->delete();

            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Story deleted successfully!']);
            }

            return redirect()->route('admin.stories.studio.mine')->with('success', 'Story deleted successfully!');
        }

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json(['success' => false, 'message' => 'Story not found or unauthorized.'], 404);
        }

        return redirect()->route('admin.stories.studio.mine')->with('error', 'Story not found.');
    }

    public function storyReaderPreview(int $id, ?int $partId = null)
    {
        $u = $this->me();
        $author = $this->getOrCreateAuthor($u);
        $series = NahauSeries::where('id', $id)->where('author_id', $author->id)->firstOrFail();

        $chapters = News::join('nahau_story_meta as m', 'm.news_id', '=', 'news.id')
            ->where('m.series_id', $series->id)
            ->select('news.id', 'news.title', 'news.description', 'news.image', 'news.status', 'news.viewers', 'm.chapter_no', 'm.slug')
            ->orderBy('m.chapter_no')
            ->get();

        $part = $partId ? ($chapters->firstWhere('id', $partId) ?: $chapters->first()) : $chapters->first();

        if (! $part) {
            return redirect()->route('admin.stories.studio.edit', ['id' => $series->id, 'tab' => 'contents'])->with('error', 'Please add a part to preview.');
        }

        $authorAvatar = $author->photo ? media_url($author->photo) : null;
        $authorName = $author->name;
        $authorSlug = '@' . $author->slug;
        $seriesCover = $series->cover ? media_url($series->cover) : null;

        $views = (int) ($part->viewers ?? 0);
        $stars = NahauFavorite::where('news_id', $part->id)->count();
        $commentsCount = NahauReview::where('news_id', $part->id)->count();

        return view('nahau-account.story-reader-preview', array_merge($this->studioViewContext(), [
            'series' => $series,
            'part' => $part,
            'chapters' => $chapters,
            'author' => $author,
            'authorName' => $authorName,
            'authorSlug' => $authorSlug,
            'authorAvatar' => $authorAvatar,
            'seriesCover' => $seriesCover,
            'views' => $views,
            'stars' => $stars,
            'commentsCount' => $commentsCount,
        ]));
    }
}

<?php

namespace App\Http\Controllers\Nahau;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\Newscomment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-chapter threaded comments with replies, like/dislike reactions,
 * Popular/Newest sorting, and "+6 More" pagination.
 */
class CommentController extends Controller
{
    public const PAGE_SIZE = 6;

    public static function actorKey(Request $r): string
    {
        if (auth('maanuser')->check()) {
            return 'm:' . auth('maanuser')->id();
        }
        if (auth('web')->check()) {
            return 'u:' . auth('web')->id();
        }

        return 'v:' . substr(hash('sha256', config('app.key') . '|' . $r->ip() . '|' . $r->userAgent()), 0, 32);
    }

    /** Load paginated top-level comments (default 6) + nested replies for ONE specific chapter. */
    public static function payloadForChapter(int $newsId, string $actorKey, string $sort = 'newest', int $offset = 0, int $limit = self::PAGE_SIZE): array
    {
        $sort = $sort === 'popular' ? 'popular' : 'newest';
        $offset = max(0, $offset);
        $limit = min(30, max(1, $limit));

        $hasThreads = Schema::hasColumn('newscomments', 'parent_id');
        $hasReactions = Schema::hasTable('newscomment_reactions');

        $totalAll = Newscomment::where('news_id', $newsId)->count();

        $topQuery = Newscomment::where('news_id', $newsId)
            ->when($hasThreads, fn ($q) => $q->whereNull('parent_id'));

        $topLevelTotal = (clone $topQuery)->count();

        if ($sort === 'popular' && Schema::hasColumn('newscomments', 'likes_count')) {
            $topQuery->orderByDesc('likes_count')->orderByDesc('created_at')->orderByDesc('id');
        } else {
            $topQuery->orderByDesc('created_at')->orderByDesc('id');
        }

        $topComments = $topQuery
            ->with(['maanuser', 'staffUser', 'replies.maanuser', 'replies.staffUser'])
            ->offset($offset)
            ->limit($limit)
            ->get();

        // Batch-fetch current actor's reactions for all visible comments & replies
        $allIds = [];
        foreach ($topComments as $c) {
            $allIds[] = $c->id;
            if ($hasThreads && $c->relationLoaded('replies')) {
                foreach ($c->replies as $rp) {
                    $allIds[] = $rp->id;
                }
            }
        }

        $myReactions = [];
        if ($hasReactions && ! empty($allIds)) {
            $myReactions = DB::table('newscomment_reactions')
                ->where('actor_key', $actorKey)
                ->whereIn('comment_id', $allIds)
                ->pluck('reaction', 'comment_id')
                ->all();
        }

        $items = $topComments->map(function (Newscomment $c) use ($myReactions, $hasThreads) {
            $replies = [];
            if ($hasThreads && $c->relationLoaded('replies')) {
                $replies = $c->replies->map(fn (Newscomment $rp) => self::serializeComment($rp, $myReactions[$rp->id] ?? null))->values()->all();
            }

            return self::serializeComment($c, $myReactions[$c->id] ?? null, $replies);
        })->values()->all();

        $nextOffset = $offset + count($items);

        return [
            'ok' => true,
            'sort' => $sort,
            'total_comments' => $totalAll,
            'top_level_total' => $topLevelTotal,
            'comments' => $items,
            'next_offset' => $nextOffset,
            'has_more' => $nextOffset < $topLevelTotal,
            'remaining' => max(0, $topLevelTotal - $nextOffset),
        ];
    }

    public static function serializeComment(Newscomment $c, ?string $myReaction = null, ?array $replies = null): array
    {
        $avatar = null;
        if ($c->maanuser && ! empty($c->maanuser->photo)) {
            $avatar = media_url($c->maanuser->photo);
        } elseif ($c->staffUser && ! empty($c->staffUser->image)) {
            $avatar = media_url($c->staffUser->image);
        }

        $displayName = trim((string) $c->name);
        if ($displayName === '' && $c->maanuser) {
            $displayName = trim(($c->maanuser->first_name ?? '') . ' ' . ($c->maanuser->last_name ?? ''));
        }
        if ($displayName === '' && $c->staffUser) {
            $displayName = trim(($c->staffUser->first_name ?? '') . ' ' . ($c->staffUser->last_name ?? ''));
        }
        if ($displayName === '') {
            $displayName = 'Reader';
        }

        $data = [
            'id' => (int) $c->id,
            'news_id' => (int) $c->news_id,
            'parent_id' => $c->parent_id ? (int) $c->parent_id : null,
            'name' => $displayName,
            'avatar' => $avatar,
            'initial' => strtoupper(mb_substr($displayName, 0, 1)) ?: 'R',
            'comment' => (string) $c->comment,
            'date_label' => $c->created_at ? $c->created_at->format('M j, Y') : now()->format('M j, Y'),
            'likes_count' => (int) ($c->likes_count ?? 0),
            'dislikes_count' => (int) ($c->dislikes_count ?? 0),
            'my_reaction' => $myReaction,
        ];

        if ($replies !== null) {
            $data['replies_count'] = count($replies);
            $data['replies'] = $replies;
        }

        return $data;
    }

    public function index(Request $r, int $news)
    {
        abort_unless(News::where('id', $news)->exists(), 404);

        $sort = $r->query('sort', 'newest');
        $offset = (int) $r->query('offset', 0);
        $limit = (int) $r->query('limit', self::PAGE_SIZE);

        return response()->json(
            self::payloadForChapter($news, self::actorKey($r), $sort, $offset, $limit)
        );
    }

    public function store(Request $r, int $news)
    {
        abort_unless(News::where('id', $news)->exists(), 404);

        $d = $r->validate([
            'comment' => 'required|string|max:2000',
            'parent_id' => 'nullable|integer',
            'name' => 'nullable|string|max:120',
            'email' => 'nullable|email|max:160',
        ]);

        $parentId = null;
        if (! empty($d['parent_id'])) {
            $parent = Newscomment::where('id', (int) $d['parent_id'])
                ->where('news_id', $news)
                ->first();
            abort_unless($parent, 422, 'Invalid parent comment.');
            // Keep threads cleanly 1 level deep (replying to a reply attaches to top-level parent)
            $parentId = $parent->parent_id ? (int) $parent->parent_id : (int) $parent->id;
        }

        $reader = auth('maanuser')->user();
        $staff = auth('web')->user();

        if ($reader) {
            $name = trim(($reader->first_name ?? '') . ' ' . ($reader->last_name ?? '')) ?: $reader->email;
            $email = $reader->email;
        } elseif ($staff) {
            $name = trim(($staff->first_name ?? '') . ' ' . ($staff->last_name ?? '')) ?: $staff->email;
            $email = $staff->email;
        } else {
            $name = trim((string) ($d['name'] ?? '')) ?: 'Reader';
            $email = trim((string) ($d['email'] ?? '')) ?: 'reader@nahau.africa';
        }

        $c = Newscomment::create([
            'news_id' => $news,
            'parent_id' => $parentId,
            'maanuser_id' => $reader?->id,
            'user_id' => (! $reader && $staff) ? $staff->id : null,
            'name' => $name,
            'email' => $email,
            'comment' => trim($d['comment']),
            'likes_count' => 0,
            'dislikes_count' => 0,
        ]);

        $c->load(['maanuser', 'staffUser']);
        $totalAll = Newscomment::where('news_id', $news)->count();

        if ($r->expectsJson() || $r->ajax()) {
            return response()->json([
                'ok' => true,
                'comment' => self::serializeComment($c, null, $parentId ? null : []),
                'total_comments' => $totalAll,
            ], 201);
        }

        return redirect()->back();
    }

    public function react(Request $r, int $comment)
    {
        $c = Newscomment::findOrFail($comment);

        $d = $r->validate([
            'reaction' => 'required|in:like,dislike',
        ]);

        $actor = self::actorKey($r);
        $target = $d['reaction'];
        $myReaction = $target;

        DB::transaction(function () use ($c, $actor, $target, &$myReaction) {
            $existing = DB::table('newscomment_reactions')
                ->where('comment_id', $c->id)
                ->where('actor_key', $actor)
                ->first();

            if ($existing) {
                if ($existing->reaction === $target) {
                    DB::table('newscomment_reactions')->where('id', $existing->id)->delete();
                    $myReaction = null;
                } else {
                    DB::table('newscomment_reactions')->where('id', $existing->id)->update([
                        'reaction' => $target,
                        'updated_at' => now(),
                    ]);
                }
            } else {
                DB::table('newscomment_reactions')->insert([
                    'comment_id' => $c->id,
                    'actor_key' => $actor,
                    'reaction' => $target,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $likes = DB::table('newscomment_reactions')->where('comment_id', $c->id)->where('reaction', 'like')->count();
            $dislikes = DB::table('newscomment_reactions')->where('comment_id', $c->id)->where('reaction', 'dislike')->count();

            $c->update([
                'likes_count' => $likes,
                'dislikes_count' => $dislikes,
            ]);
        });

        $c->refresh();

        return response()->json([
            'ok' => true,
            'comment_id' => (int) $c->id,
            'likes_count' => (int) $c->likes_count,
            'dislikes_count' => (int) $c->dislikes_count,
            'my_reaction' => $myReaction,
        ]);
    }
}

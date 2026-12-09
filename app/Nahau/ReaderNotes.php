<?php

namespace App\Nahau;

use App\Models\Maanuser;
use App\Models\NahauEditorialAlert;
use App\Models\NahauOpportunity;
use App\Models\NahauSubmission;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Live notifications for a signed-in reader:
 * - Editorial updates & Admin-hidden notices sent by Editor-in-Chief to this author/user
 * - New Fiction, Relationships, and African Heroes stories approved by Editor-in-Chief
 * - Submission status updates & open opportunities
 *
 * Viewing any notification (via account.notifications.open) dismisses it immediately,
 * and "Clear All" dismisses every active notification for the user.
 */
class ReaderNotes
{
    public const TYPES = [
        'editorial' => ['alert', 'Editorial Update'],
        'story' => ['file', 'New Story'],
        'hero' => ['star', 'African Hero'],
        'mine' => ['send', 'Your Story'],
        'job' => ['briefcase', 'Job Opportunity'],
        'opp' => ['flag', 'Opportunity'],
    ];

    public static function statusText(string $s): array
    {
        return match ($s) {
            'new' => ['Story received', 'Our editors will review your submission soon.'],
            'under_review' => ['Under editorial review', 'Editors are currently reviewing your story.'],
            'revisions' => ['Revisions requested', 'Please review the editor\'s notes and update your story.'],
            'accepted' => ['Story accepted', 'Your story has been accepted and will go live soon!'],
            'declined' => ['Story not accepted', 'Thank you for submitting. You can always revise or submit another story.'],
            default => ['Story status updated', $s],
        };
    }

    /** Load all dismissed notification keys for a given reader. */
    public static function dismissedKeys(int $maanuserId): array
    {
        if (! Schema::hasTable('nahau_reader_notifications_dismissed')) {
            return [];
        }

        return DB::table('nahau_reader_notifications_dismissed')
            ->where('maanuser_id', $maanuserId)
            ->pluck('notif_key')
            ->all();
    }

    /** Record one or more notification keys as dismissed for a reader. */
    public static function dismiss(int $maanuserId, array $keys): void
    {
        if (! Schema::hasTable('nahau_reader_notifications_dismissed') || empty($keys)) {
            return;
        }

        $now = now();
        $rows = [];
        foreach (array_unique(array_filter($keys)) as $key) {
            $rows[] = [
                'maanuser_id' => $maanuserId,
                'notif_key' => Str::limit((string) $key, 120, ''),
                'dismissed_at' => $now,
            ];
        }
        if ($rows !== []) {
            DB::table('nahau_reader_notifications_dismissed')->insertOrIgnore($rows);
        }
    }

    public static function for(Maanuser $u, int $limit = 40): array
    {
        $seen = $u->notif_seen_at;
        $dismissed = array_flip(self::dismissedKeys((int) $u->id));
        $out = [];

        $add = function (string $key, string $type, string $title, string $body, string $targetUrl, $at, bool $forceUnread = false) use (&$out, $seen, $dismissed) {
            if (isset($dismissed[$key])) {
                return;
            }
            $at = $at instanceof Carbon ? $at : Carbon::parse($at ?: now());
            $openUrl = route('account.notifications.open', [
                'key' => $key,
                'to' => $targetUrl,
            ]);
            $out[] = [
                'key' => $key,
                'type' => $type,
                'icon' => self::TYPES[$type][0] ?? 'bell',
                'label' => self::TYPES[$type][1] ?? 'Notification',
                'title' => $title,
                'body' => $body,
                'url' => $openUrl,
                'target_url' => $targetUrl,
                'at' => $at,
                'unread' => $forceUnread || ! $seen || $at->gt($seen),
            ];
        };

        // 1. Editorial alerts specifically directed to this author/user (Admin hidden reason forwarded by EIC, rejections, approvals)
        if (Schema::hasTable('nahau_editorial_alerts') && ! empty($u->email)) {
            $alerts = NahauEditorialAlert::where('audience', NahauEditorialAlert::AUDIENCE_AUTHOR)
                ->whereRaw('LOWER(recipient_email) = ?', [strtolower(trim((string) $u->email))])
                ->whereNull('read_at')
                ->orderByDesc('id')
                ->limit(15)
                ->get();

            foreach ($alerts as $al) {
                $editUrl = $al->series_id
                    ? route('account.story.edit', ['id' => $al->series_id, 'tab' => 'contents'])
                    : route('account.mine');

                $title = match ($al->kind) {
                    NahauEditorialAlert::KIND_EIC_HIDDEN_NOTICE => 'Action Required: "' . Str::limit((string) $al->story_title, 48) . '" was hidden',
                    NahauEditorialAlert::KIND_EIC_REJECTED => 'Editorial Review: "' . Str::limit((string) $al->story_title, 48) . '" needs changes',
                    NahauEditorialAlert::KIND_EIC_APPROVED => 'Approved & Live: "' . Str::limit((string) $al->story_title, 48) . '"',
                    default => 'Editorial update on "' . Str::limit((string) $al->story_title, 48) . '"',
                };
                $body = trim((string) ($al->reason ?: 'Open your story to view details or make updates.'));
                $add('editorial:' . $al->id, 'editorial', $title, $body, $editUrl, $al->created_at, true);
            }
        }

        // 2. New approved & visible stories across Fiction, Relationships, and African Heroes (deduplicated per book)
        $approvedStories = Stories::inCatalog()
            ->whereIn('newscategories.slug', ['fiction', 'relationships', 'african-heroes'])
            ->orderByDesc('news.id')
            ->limit(15)
            ->get();

        foreach ($approvedStories as $s) {
            $secSlug = (string) ($s->section ?? 'fiction');
            $isHero = $secSlug === 'african-heroes';
            $bookKey = $s->series_id ? 'story:s' . $s->series_id : 'story:n' . $s->id;
            $storyTitle = (string) ($s->series_title ?: $s->title);
            $sectionName = nsection($secSlug, 'name', 'en');
            $body = $isHero
                ? 'New African Hero story approved and live to read.'
                : 'New approved story published in ' . $sectionName . '.';
            $add($bookKey, $isHero ? 'hero' : 'story', Str::limit($storyTitle, 70), $body, Stories::url($s), $s->published_at ?: ($s->created_at ?: $s->date));
        }

        // 3. Reader's own submission status updates
        foreach (NahauSubmission::where('email', $u->email)->orderByDesc('updated_at')->limit(6)->get() as $sub) {
            [$t, $b] = self::statusText((string) $sub->status);
            $add('sub:' . $sub->id . ':' . $sub->status, 'mine', $t, '"' . Str::limit($sub->title, 50) . '" · ' . $b, route('account.mine'), $sub->updated_at);
        }

        // 4. Open job & writing opportunities
        foreach (NahauOpportunity::open()->orderByDesc('id')->limit(6)->get() as $o) {
            $isJob = $o->type === 'job';
            $add('opp:' . $o->id, $isJob ? 'job' : 'opp', $o->title, $o->employer . ' · closes ' . Carbon::parse($o->closing_date)->format('d M'), nroute('opportunity', ['slug' => $o->slug]), $o->created_at);
        }

        usort($out, fn ($a, $b) => $b['at']->timestamp <=> $a['at']->timestamp);

        return array_slice($out, 0, $limit);
    }

    public static function unread(array $notes): int
    {
        return count(array_filter($notes, fn ($n) => ! empty($n['unread'])));
    }
}

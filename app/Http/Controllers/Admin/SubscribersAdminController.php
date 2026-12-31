<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NahauSubscriber;
use App\Nahau\AdminAnalytics;
use App\Nahau\Audit;
use App\Nahau\Panel;
use App\Nahau\Stories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * 3-Stage Subscribers & Newsletter Manager:
 * - Section Editor (/sectioneditor/subscribers): full subscriber management, live Subscriber & Newsletter Analytics,
 *   and New Story Alert / Newsletter composer (with story cover image + open/click/view tracking).
 * - Administrator (/admin/subscribers): subscriber directory + delete + sent campaign log + link to Subscriber Analytics
 *   (no newsletter composer — sending story alerts belongs to Section Editor).
 */
class SubscribersAdminController extends Controller
{
    protected function buildViewData(Request $r, bool $canCompose): array
    {
        $status = (string) $r->query('status', '');
        $interest = (string) $r->query('interest', '');
        $q = NahauSubscriber::query();

        if ($status === 'confirmed') {
            $q->whereNotNull('confirmed_at')->whereNull('unsubscribed_at');
        } elseif ($status === 'pending') {
            $q->whereNull('confirmed_at')->whereNull('unsubscribed_at');
        } elseif ($status === 'unsubscribed') {
            $q->whereNotNull('unsubscribed_at');
        }

        if ($interest !== '' && array_key_exists($interest, NahauSubscriber::INTEREST_OPTIONS)) {
            $q->where(function ($w) use ($interest) {
                $w->whereNull('interests')->orWhereJsonContains('interests', $interest);
            });
        }

        if ($search = trim((string) $r->query('q', ''))) {
            $q->where('email', 'like', '%' . $search . '%');
        }

        $rows = $q->orderByDesc('id')->paginate(20)->withQueryString();

        $counts = [
            'total' => NahauSubscriber::count(),
            'confirmed' => NahauSubscriber::whereNotNull('confirmed_at')->whereNull('unsubscribed_at')->count(),
            'pending' => NahauSubscriber::whereNull('confirmed_at')->whereNull('unsubscribed_at')->count(),
            'unsubscribed' => NahauSubscriber::whereNotNull('unsubscribed_at')->count(),
        ];

        $publishedStories = [];
        if ($canCompose) {
            $publishedStories = Stories::inCatalog()
                ->whereIn('newscategories.slug', ['fiction', 'relationships', 'african-heroes'])
                ->reorder()
                ->orderByDesc('news.id')
                ->limit(30)
                ->get()
                ->map(function ($s) {
                    $cover = ! empty($s->series_cover) ? media_url($s->series_cover) : nimage($s);
                    $summary = trim(strip_tags((string) ($s->series_description ?: ($s->dek ?: $s->summary))));
                    $short = Str::words($summary, 32, '...');

                    return [
                        'id' => (int) $s->id,
                        'title' => (string) ($s->series_title ?: $s->title),
                        'section' => (string) $s->section,
                        'excerpt' => $short,
                        'cover' => $cover ? (str_starts_with($cover, 'http') ? $cover : url($cover)) : '',
                        'url' => Stories::url($s),
                    ];
                })->all();
        }

        $campaigns = Schema::hasTable('nahau_newsletter_campaigns')
            ? DB::table('nahau_newsletter_campaigns')->orderByDesc('id')->limit(12)->get()
            : collect();

        $rangeDays = max(7, min(90, (int) $r->query('range', 30)));
        $subAnalytics = AdminAnalytics::subscriberAnalytics($rangeDays);

        return compact('rows', 'counts', 'publishedStories', 'campaigns', 'status', 'interest', 'search', 'canCompose', 'subAnalytics', 'rangeDays');
    }

    /** Administrator read-only directory & campaign log (no send composer). */
    public function index(Request $r)
    {
        abort_unless(Panel::isAdmin(), 403);

        return view('nahau-admin.subscribers', $this->buildViewData($r, false));
    }

    /** Section Editor full Subscribers & Newsletter Hub (analytics + story alert composer + directory). */
    public function sectionEditorIndex(Request $r)
    {
        abort_unless(Panel::isSectionEditor(), 403);

        return view('nahau-admin.subscribers', $this->buildViewData($r, true));
    }

    /** Send New Story Alert / Newsletter — exclusively for Section Editor. */
    public function send(Request $r)
    {
        abort_unless(Panel::isSectionEditor(), 403);

        $d = $r->validate([
            'subject' => 'required|string|max:180',
            'section' => 'required|in:all,fiction,relationships,african-heroes',
            'story_id' => 'nullable|integer|min:1',
            'body' => 'required|string|max:5000',
        ]);

        $section = $d['section'];
        $storyUrl = null;
        $coverUrl = null;
        $storyTitle = null;

        if (! empty($d['story_id'])) {
            $st = Stories::query(true)->where('news.id', (int) $d['story_id'])->first();
            if ($st) {
                $storyUrl = Stories::url($st);
                $storyTitle = (string) ($st->series_title ?: $st->title);
                $rawCover = ! empty($st->series_cover) ? media_url($st->series_cover) : nimage($st);
                if ($rawCover) {
                    $coverUrl = str_starts_with($rawCover, 'http') ? $rawCover : url($rawCover);
                }
            }
        }

        // Target ONLY confirmed, non-unsubscribed readers matching the selected interest!
        $recipients = NahauSubscriber::whereNotNull('confirmed_at')
            ->whereNull('unsubscribed_at')
            ->get()
            ->filter(function (NahauSubscriber $sub) use ($section) {
                if ($section === 'all') {
                    return true;
                }

                return in_array($section, $sub->activeInterests(), true);
            })
            ->values();

        // Create campaign row first so we have a campaign ID for open/click/view tracking
        $campaignId = null;
        if (Schema::hasTable('nahau_newsletter_campaigns')) {
            $campaignId = DB::table('nahau_newsletter_campaigns')->insertGetId([
                'subject' => $d['subject'],
                'section' => $section,
                'story_id' => $d['story_id'] ?? null,
                'body' => $d['body'],
                'recipients_count' => $recipients->count(),
                'sent_count' => 0,
                'failed_count' => 0,
                'sent_by' => auth()->id(),
                'sent_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $sent = 0;
        $failed = 0;
        $sectionLabel = $section === 'all' ? 'New from Nahau Africa' : (NahauSubscriber::INTEREST_OPTIONS[$section] ?? 'Nahau Africa');
        $replyTo = config('nahau.contact_email', 'nahauafrica@gmail.com');

        foreach ($recipients as $sub) {
            if (! $sub->manage_token) {
                $sub->manage_token = Str::random(40);
                $sub->save();
            }

            $trackedStoryUrl = $storyUrl;
            $openTrackUrl = null;
            if ($campaignId) {
                $openTrackUrl = route('nahau.newsletter.track.open', ['campaign' => $campaignId, 'sub' => $sub->id]);
                if ($storyUrl) {
                    $trackedStoryUrl = route('nahau.newsletter.track.click', [
                        'campaign' => $campaignId,
                        'sub' => $sub->id,
                        'u' => $storyUrl,
                    ]);
                }
            }

            try {
                Mail::send('emails.nahau-newsletter', [
                    'subjectLine' => $d['subject'],
                    'storyTitle' => $storyTitle ?: $d['subject'],
                    'sectionLabel' => $sectionLabel,
                    'coverUrl' => $coverUrl,
                    'bodyText' => $d['body'],
                    'storyUrl' => $trackedStoryUrl,
                    'openTrackUrl' => $openTrackUrl,
                    'preferencesUrl' => route('nahau.newsletter.preferences', $sub->manage_token),
                    'unsubscribeUrl' => route('nahau.newsletter.unsubscribe', $sub->token),
                ], function ($m) use ($sub, $d, $replyTo) {
                    $m->to($sub->email)
                        ->replyTo($replyTo, 'Nahau Africa')
                        ->subject($d['subject']);
                });
                $sent++;
            } catch (\Throwable $e) {
                report($e);
                $failed++;
            }
        }

        if ($campaignId && Schema::hasTable('nahau_newsletter_campaigns')) {
            DB::table('nahau_newsletter_campaigns')
                ->where('id', $campaignId)
                ->update([
                    'sent_count' => $sent,
                    'failed_count' => $failed,
                    'updated_at' => now(),
                ]);
        }

        Audit::log('newsletter_sent', null, "Section Editor sent newsletter '{$d['subject']}' to {$sent}/{$recipients->count()} subscriber(s) [{$section}]");

        return redirect()->route('sectioneditor.subscribers.index')
            ->with('success', "Story alert dispatched to {$sent} matching subscriber(s)" . ($failed ? " ({$failed} failed)." : '.'));
    }

    public function destroy(int $id)
    {
        abort_unless(Panel::isAdmin() || Panel::isSectionEditor(), 403);
        $sub = NahauSubscriber::findOrFail($id);
        $email = $sub->email;
        $sub->delete();
        Audit::log('subscriber_deleted', null, 'Removed subscriber: ' . $email);

        $route = Panel::isSectionEditor() ? 'sectioneditor.subscribers.index' : 'admin.subscribers.index';

        return redirect()->route($route)->with('success', 'Subscriber removed.');
    }
}

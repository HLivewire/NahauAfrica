<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NahauSubscriber;
use App\Nahau\Audit;
use App\Nahau\Panel;
use App\Nahau\Stories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Administrator 3-Stage Subscribers & Newsletter Manager:
 * - View & filter Confirmed, Pending, and Unsubscribed readers + their chosen interests
 * - Compose & send New Story Alerts / Newsletters filtered by reader interest (Fiction, Relationships, African Heroes)
 * - Track sent newsletter campaign logs
 */
class SubscribersAdminController extends Controller
{
    public function index(Request $r)
    {
        abort_unless(Panel::isAdmin(), 403);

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

        $publishedStories = Stories::inCatalog()
            ->whereIn('newscategories.slug', ['fiction', 'relationships', 'african-heroes'])
            ->reorder()
            ->orderByDesc('news.id')
            ->limit(25)
            ->get()
            ->map(fn ($s) => [
                'id' => (int) $s->id,
                'title' => (string) ($s->series_title ?: $s->title),
                'section' => (string) $s->section,
                'excerpt' => Str::limit(strip_tags((string) ($s->series_description ?: ($s->dek ?: $s->summary))), 240),
                'url' => Stories::url($s),
            ])->all();

        $campaigns = Schema::hasTable('nahau_newsletter_campaigns')
            ? DB::table('nahau_newsletter_campaigns')->orderByDesc('id')->limit(10)->get()
            : collect();

        return view('nahau-admin.subscribers', compact('rows', 'counts', 'publishedStories', 'campaigns', 'status', 'interest', 'search'));
    }

    public function send(Request $r)
    {
        abort_unless(Panel::isAdmin(), 403);

        $d = $r->validate([
            'subject' => 'required|string|max:180',
            'section' => 'required|in:all,fiction,relationships,african-heroes',
            'story_id' => 'nullable|integer|min:1',
            'body' => 'required|string|max:5000',
        ]);

        $section = $d['section'];
        $storyUrl = null;
        if (! empty($d['story_id'])) {
            $st = Stories::query(true)->where('news.id', (int) $d['story_id'])->first();
            if ($st) {
                $storyUrl = Stories::url($st);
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

        $sent = 0;
        $failed = 0;
        $sectionLabel = $section === 'all' ? 'New from Nahau Africa' : (NahauSubscriber::INTEREST_OPTIONS[$section] ?? 'Nahau Africa');
        $replyTo = config('nahau.contact_email', 'nahauafrica@gmail.com');

        foreach ($recipients as $sub) {
            if (! $sub->manage_token) {
                $sub->manage_token = Str::random(40);
                $sub->save();
            }
            try {
                Mail::send('emails.nahau-newsletter', [
                    'subjectLine' => $d['subject'],
                    'sectionLabel' => $sectionLabel,
                    'bodyText' => $d['body'],
                    'storyUrl' => $storyUrl,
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

        if (Schema::hasTable('nahau_newsletter_campaigns')) {
            DB::table('nahau_newsletter_campaigns')->insert([
                'subject' => $d['subject'],
                'section' => $section,
                'story_id' => $d['story_id'] ?? null,
                'body' => $d['body'],
                'recipients_count' => $recipients->count(),
                'sent_count' => $sent,
                'failed_count' => $failed,
                'sent_by' => auth()->id(),
                'sent_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Audit::log('newsletter_sent', null, "Sent newsletter '{$d['subject']}' to {$sent}/{$recipients->count()} subscriber(s) [{$section}]");

        return redirect()->route('admin.subscribers.index')
            ->with('success', "Newsletter dispatched to {$sent} matching subscriber(s)" . ($failed ? " ({$failed} failed)." : '.'));
    }

    public function destroy(int $id)
    {
        abort_unless(Panel::isAdmin(), 403);
        $sub = NahauSubscriber::findOrFail($id);
        $email = $sub->email;
        $sub->delete();
        Audit::log('subscriber_deleted', null, 'Removed subscriber: ' . $email);

        return redirect()->route('admin.subscribers.index')->with('success', 'Subscriber removed.');
    }
}

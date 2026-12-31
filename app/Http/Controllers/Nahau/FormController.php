<?php

namespace App\Http\Controllers\Nahau;

use App\Http\Controllers\Controller;
use App\Models\NahauMessage;
use App\Models\NahauOpportunity;
use App\Models\NahauOpportunityReport;
use App\Models\NahauOpportunitySubmission;
use App\Models\NahauSubmission;
use App\Models\NahauSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class FormController extends Controller
{
    /** Honeypot: bots fill the hidden field; pretend success without saving. */
    protected function isBot(Request $r): bool
    {
        return filled($r->input('nx_website'));
    }

    protected function mail(string $to, string $subject, string $body): void
    {
        try {
            Mail::raw($body, fn ($m) => $m->to($to)->subject($subject));
        } catch (\Throwable $e) {
            report($e);   // never break the form because mail is not configured yet
        }
    }

    protected function messages(): array
    {
        return [
            'required' => __('Please fill in this field.'),
            'email' => __('Please enter an email address like name@example.com'),
            'accepted' => __('Please tick this box to continue.'),
            'url' => __('Please enter a full web address starting with https://'),
            'date' => __('Please enter a valid date.'),
            'max.file' => __('The file is too large. Please keep it under 10 MB.'),
            'mimes' => __('Please attach a .doc, .docx or .pdf file.'),
        ];
    }

    public function submitStory(Request $r)
    {
        if ($this->isBot($r)) {
            return back()->with('nahau_ok', ['first' => 'friend']);
        }
        $data = $r->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:160',
            'section' => 'required|in:'.implode(',', array_keys(config('nahau.sections'))),
            'language' => 'required|in:English,Kiswahili,Both',
            'title' => 'required|string|max:160',
            'summary' => 'nullable|string|max:700',
            'body' => 'required_without:file|nullable|string|max:200000',
            'file' => 'nullable|file|mimes:doc,docx,pdf|max:10240',
            'original' => 'accepted',
            'consent' => 'nullable|boolean',
            'published_before' => 'nullable|boolean',
        ], $this->messages() + ['body.required_without' => __('Please paste your story or attach a file.')]);

        $ref = 'NA-'.now()->format('ymd').'-'.strtoupper(Str::random(4));
        $path = $r->hasFile('file') ? $r->file('file')->store('nahau-submissions') : null;   // private disk, never public

        NahauSubmission::create([
            'reference' => $ref, 'name' => $data['name'], 'email' => $data['email'], 'section' => $data['section'],
            'language' => $data['language'], 'title' => $data['title'], 'summary' => $data['summary'] ?? null,
            'body' => $data['body'] ?? null, 'file_path' => $path, 'original' => true,
            'consent' => $r->boolean('consent'), 'published_before' => $r->boolean('published_before'),
        ]);

        $weeks = config('nahau.reply_weeks');
        $this->mail(config('nahau.editor_email'), "New story submission $ref", "{$data['name']} <{$data['email']}> sent \"{$data['title']}\" ({$data['section']}, {$data['language']}).");
        $this->mail($data['email'], 'We received your story — Nahau Africa', "Asante, {$data['name']}.\n\nWe received \"{$data['title']}\". Your reference is $ref.\nOur editors will review it and reply within about $weeks weeks.\n\nNahau Africa — Our Stories. Our Voices.");

        return back()->with('nahau_ok', ['first' => Str::before($data['name'], ' '), 'ref' => $ref]);
    }

    public function contact(Request $r)
    {
        $source = in_array((string) $r->input('source'), ['contact_form', 'about_page', 'email', 'other'], true)
            ? (string) $r->input('source')
            : (str_contains((string) $r->headers->get('referer', ''), '/about') ? 'about_page' : 'contact_form');

        if ($this->isBot($r)) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasColumn('nahau_messages', 'is_spam')) {
                    NahauMessage::create([
                        'name' => Str::limit((string) ($r->input('name') ?: 'Spam Bot'), 120, ''),
                        'email' => Str::limit((string) ($r->input('email') ?: 'spam@unknown.local'), 160, ''),
                        'reason' => 'Spam / Automated submission',
                        'message' => Str::limit((string) ($r->input('message') ?: '[Honeypot triggered]'), 1000, ''),
                        'status' => 'spam',
                        'source' => $source,
                        'is_spam' => true,
                    ]);
                }
            } catch (\Throwable $e) {
                report($e);
            }

            return back()->with('nahau_ok', true);
        }
        $data = $r->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:160',
            'reason' => 'required|in:'.implode(',', config('nahau.contact_reasons')),
            'message' => 'required|string|max:5000',
        ], $this->messages());

        $payload = $data;
        if (\Illuminate\Support\Facades\Schema::hasColumn('nahau_messages', 'source')) {
            $payload['source'] = $source;
            $payload['is_spam'] = false;
            $payload['feedback_token'] = Str::random(40);
        }

        NahauMessage::create($payload);
        $this->mail(config('nahau.contact_email'), '['.$data['reason'].'] from '.$data['name'], $data['message']."\n\nReply to: ".$data['email']);
        $this->mail($data['email'], 'We received your message — Nahau Africa', "Hello {$data['name']},\n\nThank you for writing to Nahau Africa. We read every message and will reply soon.");

        return back()->with('nahau_ok', true);
    }

    public function submitOpportunity(Request $r)
    {
        if ($this->isBot($r)) {
            return back()->with('nahau_opp_ok', true);
        }
        $data = $r->validate([
            'organisation' => 'required|string|max:160', 'contact_person' => 'required|string|max:120',
            'email' => 'required|email|max:160', 'phone' => 'required|string|max:40', 'website' => 'nullable|url|max:200',
            'title' => 'required|string|max:160', 'type' => 'required|in:'.implode(',', array_keys(config('nahau.opportunity_types'))),
            'location' => 'required|string|max:120', 'terms' => 'nullable|string|max:120', 'description' => 'required|string|max:300',
            'apply_link' => ['required', 'string', 'max:300', function ($a, $v, $fail) {
                if (! filter_var($v, FILTER_VALIDATE_EMAIL) && ! filter_var($v, FILTER_VALIDATE_URL)) {
                    $fail(__('Please enter the employer\'s web address or email.'));
                }
            }],
            'closing_date' => 'required|date|after_or_equal:today', 'confirm' => 'accepted',
        ], $this->messages());
        unset($data['confirm']);

        NahauOpportunitySubmission::create($data);
        $this->mail(config('nahau.editor_email'), 'New opportunity to verify: '.$data['title'], "{$data['organisation']} / {$data['contact_person']} <{$data['email']}> {$data['phone']}");
        $this->mail($data['email'], 'Your opportunity will be checked — Nahau Africa', "Thank you, {$data['contact_person']}. We verify every advert with the employer before it is published.");

        return back()->with('nahau_opp_ok', true);
    }

    public function report(Request $r, int $id)
    {
        $o = NahauOpportunity::findOrFail($id);
        if (! $this->isBot($r)) {
            $data = $r->validate(['reason' => 'required|in:'.implode(',', config('nahau.report_reasons')), 'details' => 'nullable|string|max:1000'], $this->messages());
            NahauOpportunityReport::create(['opportunity_id' => $o->id] + $data);
            if ($o->reports()->count() >= NahauOpportunity::HIDE_AFTER_REPORTS && $o->status === 'published') {
                $o->update(['status' => 'hidden']);   // hidden until an editor reviews it
            }
            $this->mail(config('nahau.editor_email'), 'Advert reported: '.$o->title, "Reason: {$data['reason']}\n".($data['details'] ?? ''));
        }

        if ($r->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('nahau_reported', $o->id);
    }

    private const DISPOSABLE_DOMAINS = [
        'mailinator.com', 'guerrillamail.com', '10minutemail.com', 'tempmail.com',
        'yopmail.com', 'trashmail.com', 'sharklasers.com', 'throwawaymail.com',
        'getnada.com', 'dispostable.com', 'temp-mail.org', 'fakeinbox.com',
    ];

    public function subscribe(Request $r)
    {
        if ($this->isBot($r)) {
            return $this->subscribed($r);
        }
        $data = $r->validate([
            'email' => 'required|email|max:160',
            'language' => 'nullable|in:en,sw,both',
            'interests' => 'nullable|array',
            'interests.*' => 'in:fiction,relationships,african-heroes',
        ], $this->messages());

        $email = strtolower(trim($data['email']));
        $domain = strtolower((string) Str::after($email, '@'));
        if (in_array($domain, self::DISPOSABLE_DOMAINS, true)) {
            $err = ['email' => [__('Please use a permanent personal or work email address.')]];

            return $r->expectsJson()
                ? response()->json(['message' => $err['email'][0], 'errors' => $err], 422)
                : back()->withErrors($err)->withInput();
        }

        $interests = ! empty($data['interests'])
            ? array_values(array_unique($data['interests']))
            : array_keys(NahauSubscriber::INTEREST_OPTIONS);

        $sub = NahauSubscriber::firstOrNew(['email' => $email]);
        $wasConfirmed = $sub->exists && $sub->confirmed_at && ! $sub->unsubscribed_at;

        if ($wasConfirmed) {
            $alreadyMsg = __('This email address is already registered and subscribed to Nahau Africa stories.');

            return $r->expectsJson()
                ? response()->json(['ok' => false, 'already_subscribed' => true, 'message' => $alreadyMsg], 200)
                : back()->with('nahau_already_subscribed', $alreadyMsg)->withInput();
        }

        $sub->language = $data['language'] ?? ($sub->language ?: nlocale());
        $sub->interests = $interests;
        if (! $sub->token) {
            $sub->token = Str::random(40);
        }
        if (! $sub->manage_token) {
            $sub->manage_token = Str::random(40);
        }
        $sub->consent_text = 'I agree to receive stories and updates from Nahau Africa by email.';

        $sub->token = Str::random(40);
        $sub->unsubscribed_at = null;
        $sub->save();

        $confirmUrl = route('nahau.newsletter.confirm', $sub->token);
        $preferencesUrl = route('nahau.newsletter.preferences', $sub->manage_token);
        $unsubscribeUrl = route('nahau.newsletter.unsubscribe', $sub->token);
        $interestLabels = array_values(array_intersect_key(NahauSubscriber::INTEREST_OPTIONS, array_flip($interests)));
        $replyTo = config('nahau.contact_email', 'nahauafrica@gmail.com');

        try {
            \Illuminate\Support\Facades\Mail::send('emails.nahau-subscriber-confirm', [
                'confirmUrl' => $confirmUrl,
                'preferencesUrl' => $preferencesUrl,
                'unsubscribeUrl' => $unsubscribeUrl,
                'interestLabels' => $interestLabels,
            ], function ($m) use ($sub, $replyTo) {
                $m->to($sub->email)
                    ->replyTo($replyTo, 'Nahau Africa')
                    ->subject('Please confirm your subscription — Nahau Africa');
            });
        } catch (\Throwable $e) {
            report($e);
        }

        return $this->subscribed($r);
    }

    protected function subscribed(Request $r)
    {
        return $r->expectsJson() ? response()->json(['ok' => true]) : back()->with('nahau_subscribed', true);
    }

    public function confirm(string $token)
    {
        $sub = NahauSubscriber::where('token', $token)->firstOrFail();
        $sub->update([
            'confirmed_at' => $sub->confirmed_at ?: now(),
            'unsubscribed_at' => null,
            'manage_token' => $sub->manage_token ?: Str::random(40),
        ]);

        $loc = in_array($sub->language, ['en', 'sw'], true) ? $sub->language : 'en';

        return redirect(nroute('home', [], $loc))->with('nahau_notice', __("Asante! You're on the list — look out for our next story."));
    }

    public function preferencesForm(string $token)
    {
        $sub = NahauSubscriber::where('manage_token', $token)->orWhere('token', $token)->firstOrFail();

        return view('nahau.subscriber-preferences', compact('sub'));
    }

    public function preferencesUpdate(Request $r, string $token)
    {
        $sub = NahauSubscriber::where('manage_token', $token)->orWhere('token', $token)->firstOrFail();
        $d = $r->validate([
            'interests' => 'required|array|min:1',
            'interests.*' => 'in:fiction,relationships,african-heroes',
            'language' => 'required|in:en,sw,both',
        ]);

        $sub->update([
            'interests' => array_values(array_unique($d['interests'])),
            'language' => $d['language'],
            'unsubscribed_at' => null,
        ]);

        $msg = $sub->confirmed_at
            ? __('Your story alert preferences have been updated!')
            : __('Your story interests have been saved! Please return to your Gmail inbox and click the confirmation link to complete your confirmation so you can receive stories.');

        return back()->with('nahau_pref_saved', $msg);
    }

    public function unsubscribe(string $token)
    {
        $sub = NahauSubscriber::where('token', $token)->orWhere('manage_token', $token)->firstOrFail();
        $sub->update(['unsubscribed_at' => now()]);
        $loc = in_array($sub->language, ['en', 'sw'], true) ? $sub->language : 'en';

        return redirect(nroute('home', [], $loc))->with('nahau_notice', __('You have been unsubscribed.'));
    }

    /** 1x1 tracking pixel for newsletter opens. */
    public function newsletterTrackOpen(Request $r, int $campaign, int $sub)
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('nahau_newsletter_events')) {
                $camp = \Illuminate\Support\Facades\DB::table('nahau_newsletter_campaigns')->where('id', $campaign)->first();
                \Illuminate\Support\Facades\DB::table('nahau_newsletter_events')->insert([
                    'campaign_id' => $campaign,
                    'subscriber_id' => $sub,
                    'story_id' => $camp?->story_id,
                    'event_type' => 'open',
                    'ip_hash' => hash('sha256', (string) $r->ip()),
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');

        return response($gif, 200, [
            'Content-Type' => 'image/gif',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    /** Tracked redirect for newsletter story clicks + subscriber story views. */
    public function newsletterTrackClick(Request $r, int $campaign, int $sub)
    {
        $target = (string) $r->query('u', url('/'));
        $host = parse_url($target, PHP_URL_HOST);
        $appHost = parse_url(url('/'), PHP_URL_HOST);
        if (! $target || ($host && $appHost && strtolower($host) !== strtolower($appHost))) {
            $target = url('/');
        }

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('nahau_newsletter_events')) {
                $camp = \Illuminate\Support\Facades\DB::table('nahau_newsletter_campaigns')->where('id', $campaign)->first();
                $ipHash = hash('sha256', (string) $r->ip());
                $now = now();
                \Illuminate\Support\Facades\DB::table('nahau_newsletter_events')->insert([
                    [
                        'campaign_id' => $campaign,
                        'subscriber_id' => $sub,
                        'story_id' => $camp?->story_id,
                        'event_type' => 'click',
                        'ip_hash' => $ipHash,
                        'created_at' => $now,
                    ],
                    [
                        'campaign_id' => $campaign,
                        'subscriber_id' => $sub,
                        'story_id' => $camp?->story_id,
                        'event_type' => 'story_view',
                        'ip_hash' => $ipHash,
                        'created_at' => $now,
                    ],
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->to($target);
    }

    /** 1-click reader satisfaction rating from inquiry reply email. */
    public function inquiryFeedback(string $token, int $rating)
    {
        $msg = NahauMessage::where('feedback_token', $token)->firstOrFail();
        $score = max(1, min(5, $rating));
        $msg->update(['satisfaction_rating' => $score]);

        return redirect(nroute('home'))->with('nahau_notice', __('Thank you for your feedback! It helps us improve Nahau Africa support.'));
    }
}

<?php

namespace App\Http\Controllers\Nahau;

use App\Http\Controllers\Controller;
use App\Models\NahauOpportunity;
use App\Nahau\SiteContent;
use App\Nahau\Stories;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Real-time "Ask about Nahau Africa" assistant.
 * Dynamically queries live published stories, New Story Chapters releases,
 * African Heroes, open opportunities, and live site info on every request.
 */
class AssistantController extends Controller
{
    public function ask(Request $r)
    {
        $q = trim((string) $r->input('message', ''));
        abort_if($q === '' || mb_strlen($q) > 500, 422);
        app()->setLocale($r->input('lang') === 'sw' ? 'sw' : 'en');
        $sw = nlocale() === 'sw';

        $snapshot = $this->liveSnapshot();
        $reply = null;
        if (config('nahau.assistant.key')) {
            $reply = $this->claude($q, $sw, $snapshot);
        }
        [$fallback, $links] = $this->guide($q, $sw, $snapshot);

        return response()->json([
            'reply' => $reply ?: $fallback,
            'links' => $links,
        ]);
    }

    /** Gather fresh real-time site content directly from the database. */
    private function liveSnapshot(): array
    {
        $latestStories = Stories::inCatalog()
            ->whereIn('newscategories.slug', ['fiction', 'relationships', 'african-heroes'])
            ->reorder()
            ->orderByDesc('news.id')
            ->limit(10)
            ->get()
            ->map(function ($s) {
                $title = (string) ($s->series_title ?: $s->title);
                $sec = ucfirst(str_replace('-', ' ', (string) $s->section));
                $summary = Str::limit(trim(strip_tags((string) ($s->series_description ?: ($s->dek ?: $s->summary)))), 120);

                return [
                    'id' => (int) $s->id,
                    'title' => $title,
                    'section' => (string) $s->section,
                    'section_label' => $sec,
                    'author' => (string) ($s->author_name ?: ''),
                    'summary' => $summary,
                    'views' => (int) ($s->viewers ?? 0),
                    'url' => Stories::url($s),
                ];
            })->all();

        $spotlights = [];
        try {
            foreach (SiteContent::newStoryChaptersList() as $sp) {
                $chIds = array_values(array_filter(array_map('intval', (array) ($sp['chapter_ids'] ?? []))));
                if (empty($chIds)) {
                    continue;
                }
                $chaps = Stories::query(false)->whereIn('news.id', $chIds)->get();
                if ($chaps->isEmpty()) {
                    continue;
                }
                $first = $chaps->first();
                $spotlights[] = [
                    'title' => (string) ($first->series_title ?: $first->title),
                    'description' => Str::limit((string) ($sp['description'] ?? ''), 120),
                    'chapters' => $chaps->map(fn ($c) => [
                        'title' => (string) $c->title,
                        'chapter_no' => (int) ($c->chapter_no ?: 1),
                        'url' => Stories::url($c),
                    ])->values()->all(),
                ];
            }
        } catch (\Throwable $e) {
            // Non-blocking fallback
        }

        $opps = NahauOpportunity::where('status', 'published')
            ->latest('id')
            ->limit(6)
            ->get(['title', 'slug', 'employer', 'location', 'type', 'closing_date'])
            ->map(fn ($o) => [
                'title' => (string) $o->title,
                'employer' => (string) $o->employer,
                'location' => (string) $o->location,
                'type' => (string) $o->type,
                'closing_date' => (string) $o->closing_date,
                'url' => nroute('opportunity', ['slug' => $o->slug]),
            ])->all();

        $contact = SiteContent::contact();

        return [
            'stories' => $latestStories,
            'spotlights' => $spotlights,
            'opps' => $opps,
            'contact' => $contact,
        ];
    }

    private function claude(string $q, bool $sw, array $snap): ?string
    {
        $storiesTxt = collect($snap['stories'])->map(
            fn ($s) => "- {$s['title']} [{$s['section_label']}]" . ($s['author'] ? " by {$s['author']}" : '') . ($s['summary'] ? ": {$s['summary']}" : '')
        )->implode("\n");

        $spotTxt = collect($snap['spotlights'])->map(function ($sp) {
            $chs = collect($sp['chapters'])->map(fn ($c) => "Ch {$c['chapter_no']}: {$c['title']}")->implode(', ');

            return "- {$sp['title']} ({$chs}) — {$sp['description']}";
        })->implode("\n");

        $oppsTxt = collect($snap['opps'])->map(
            fn ($o) => "- {$o['title']} ({$o['type']}) at {$o['employer']}, {$o['location']}, closes {$o['closing_date']}"
        )->implode("\n");

        $contactEmail = $snap['contact']['email'] ?? config('nahau.contact_email', 'nahauafrica@gmail.com');

        $system = "You are Nahau, the professional, helpful live assistant for Nahau Africa — an African storytelling platform featuring Fiction, Relationships, African Heroes, multilingual stories (English & Kiswahili) with audio narration, and verified Jobs & Opportunities.\n"
            . "Answer clearly, warmly, and concisely (max 4 short sentences) in " . ($sw ? 'Kiswahili' : 'English') . ".\n"
            . "NEVER invent stories or jobs. Use ONLY the live website catalog below:\n\n"
            . "LIVE PUBLISHED STORIES:\n" . ($storiesTxt ?: '(none currently listed)') . "\n\n"
            . "NEW STORY CHAPTERS SPOTLIGHT:\n" . ($spotTxt ?: '(none currently featured)') . "\n\n"
            . "OPEN OPPORTUNITIES:\n" . ($oppsTxt ?: '(none currently open)') . "\n\n"
            . "KEY SITE FACTS:\n"
            . "- Readers can subscribe to New Story Alerts at the bottom of the homepage and confirm via email, choosing Fiction, Relationships, or African Heroes.\n"
            . "- Writers can join and publish stories from their account dashboard after signing in (or learn more on Write for Us).\n"
            . "- Contact email: {$contactEmail}. Nahau Africa never charges fees for jobs or publishing.";

        try {
            $res = Http::withHeaders([
                'x-api-key' => config('nahau.assistant.key'),
                'anthropic-version' => '2023-06-01',
            ])->timeout(15)->post('https://api.anthropic.com/v1/messages', [
                'model' => config('nahau.assistant.model'),
                'max_tokens' => 380,
                'system' => $system,
                'messages' => [['role' => 'user', 'content' => $q]],
            ]);

            return $res->ok() ? trim((string) data_get($res->json(), 'content.0.text')) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function guide(string $q, bool $sw, array $snap): array
    {
        $t = mb_strtolower($q);
        $has = fn (array $w) => collect($w)->contains(fn ($x) => str_contains($t, $x));
        $links = [];

        // 1. New chapter releases / spotlights
        if ($has(['chapter', 'sura', 'new release', 'release', 'mpya', 'latest', 'recent', 'trending', 'popular', 'maarufu'])) {
            if ($has(['chapter', 'sura']) && ! empty($snap['spotlights'])) {
                $lines = [];
                foreach (array_slice($snap['spotlights'], 0, 3) as $sp) {
                    $lines[] = '• ' . $sp['title'];
                    foreach (array_slice($sp['chapters'], 0, 2) as $ch) {
                        $links[] = ['title' => $sp['title'] . ' — Ch ' . $ch['chapter_no'] . ': ' . $ch['title'], 'url' => $ch['url']];
                    }
                }
                $msg = $sw
                    ? "Hizi ndizo sura mpya zinazoangaziwa sasa kwenye Nahau Africa:\n" . implode("\n", $lines)
                    : "Here are the latest New Story Chapters featured right now on Nahau Africa:\n" . implode("\n", $lines);

                return [$msg, array_slice($links, 0, 4)];
            }

            if (! empty($snap['stories'])) {
                $top = array_slice($snap['stories'], 0, 4);
                foreach ($top as $st) {
                    $links[] = ['title' => $st['title'] . ' (' . $st['section_label'] . ')', 'url' => $st['url']];
                }
                $msg = $sw
                    ? 'Hizi ndizo hadithi za hivi karibuni zilizochapishwa kwenye Nahau Africa — bonyeza yoyote kuanza kusoma:'
                    : 'Here are the latest published stories live on Nahau Africa right now — click any title to start reading:';

                return [$msg, $links];
            }
        }

        // 2. Section-specific requests (Fiction, Relationships, African Heroes)
        if ($has(['fiction', 'riwaya', 'bunguni', 'hadithi za kubuni'])) {
            $matches = array_values(array_filter($snap['stories'], fn ($s) => $s['section'] === 'fiction'));
            foreach (array_slice($matches, 0, 3) as $st) {
                $links[] = ['title' => $st['title'], 'url' => $st['url']];
            }
            $links[] = ['title' => $sw ? 'Hadithi zote za Fiction' : 'Explore all Fiction stories', 'url' => nroute('fiction')];

            return [
                $sw ? 'Tuna hadithi za kuvutia za Fiction zilizo hai sasa kwenye Nahau Africa. Chagua mojawapo hapa chini:' : 'Explore our live Fiction collection on Nahau Africa. Here are top stories ready to read:',
                $links,
            ];
        }
        if ($has(['relationship', 'mahusiano', 'mapenzi', 'ndoa', 'marriage', 'love'])) {
            $matches = array_values(array_filter($snap['stories'], fn ($s) => $s['section'] === 'relationships'));
            foreach (array_slice($matches, 0, 3) as $st) {
                $links[] = ['title' => $st['title'], 'url' => $st['url']];
            }
            $links[] = ['title' => $sw ? 'Hadithi zote za Mahusiano' : 'Explore all Relationships stories', 'url' => nroute('relationships')];

            return [
                $sw ? 'Soma hadithi halisi za mahusiano na maisha kwenye Nahau Africa:' : 'Discover heartfelt Relationships stories currently live on Nahau Africa:',
                $links,
            ];
        }
        if ($has(['hero', 'heroes', 'shujaa', 'mashujaa', 'african hero', 'nyerere', 'nkrumah'])) {
            $matches = array_values(array_filter($snap['stories'], fn ($s) => $s['section'] === 'african-heroes'));
            foreach (array_slice($matches, 0, 3) as $st) {
                $links[] = ['title' => $st['title'], 'url' => $st['url']];
            }
            $links[] = ['title' => $sw ? 'Mashujaa wote wa Afrika' : 'Explore all African Heroes', 'url' => nroute('heroes')];

            return [
                $sw ? 'Gundua maisha na mchango wa Mashujaa wa Afrika kwenye Nahau Africa:' : 'Explore inspiring profiles and biographies in our African Heroes section:',
                $links,
            ];
        }

        // 3. Subscribe / Newsletter / Story Alerts
        if ($has(['subscribe', 'newsletter', 'alert', 'jiunge', 'barua pepe', 'taarifa'])) {
            return [
                $sw
                    ? 'Kujiunga na taarifa za hadithi mpya, nenda chini ya ukurasa wa nyumbani, weka barua pepe yako, chagua aina ya hadithi unazopenda (Fiction, Relationships, African Heroes), kisha fungua Gmail yako kuthibitisha usajili.'
                    : 'To subscribe for New Story Alerts, scroll to the newsletter section on the homepage, enter your email, pick your story interests (Fiction, Relationships, African Heroes), and confirm via the link sent to your Gmail inbox.',
                [['title' => $sw ? 'Jiunge sasa kwenye ukurasa wa nyumbani' : 'Go to Subscribe section', 'url' => nroute('home') . '#newsletter']],
            ];
        }

        // 4. Audio / Translation / Languages
        if ($has(['audio', 'listen', 'sikiliza', 'swahili', 'kiswahili', 'translate', 'lugha', 'language'])) {
            return [
                $sw
                    ? 'Unaweza kubadilisha lugha (Kiingereza au Kiswahili) kwenye ukurasa wa kusoma kupitia alama ya mipangilio (Settings), na kusikiliza sauti ya sura moja kwa moja ikiwa na mwangaza wa maneno.'
                    : 'While reading any story, open the Settings icon to switch between available languages (such as English and Kiswahili) or play chapter audio with synchronized word highlighting.',
                [['title' => $sw ? 'Vinjari hadithi' : 'Browse stories', 'url' => nroute('fiction')]],
            ];
        }

        // 5. Jobs & Opportunities
        if ($has(['apply', 'omba', 'kuomba', 'job', 'kazi', 'internship', 'grant', 'ruzuku', 'training', 'mafunzo', 'opportun', 'fursa'])) {
            foreach (array_slice($snap['opps'], 0, 3) as $o) {
                $links[] = ['title' => $o['title'] . ' — ' . $o['employer'], 'url' => $o['url']];
            }
            $links[] = ['title' => $sw ? 'Fursa zote' : 'All opportunities', 'url' => nroute('opportunities')];

            return [
                $sw ? 'Fungua kazi unayoipenda, soma sifa zinazohitajika, kisha bonyeza "Omba sasa" ili kuendelea kwenye tovuti ya mwajiri. Nahau Africa haitozi ada yoyote ya kuomba.' : 'Open any opportunity that fits you, review the requirements, and click "Apply now" to apply directly with the employer. Nahau Africa never charges any fee.',
                $links,
            ];
        }

        // 6. Write for Us / Publish a story
        if ($has(['write', 'submit', 'andika', 'tuma', 'publish', 'chapisha', 'mwandishi', 'author'])) {
            return [
                $sw ? 'Unaweza kuandika na kuchapisha hadithi yako moja kwa moja kwenye Nahau Africa kwa kuingia kwenye akaunti yako ("Get Started") na kufungua "My Stories". Pia unaweza kusoma mwongozo kwenye ukurasa wa Write for Us.' : 'You can write and submit your story directly from your Nahau Africa account after signing in via "Get Started", or review our publishing guidelines on the Write for Us page.',
                [['title' => 'Write for Us', 'url' => nroute('write')]],
            ];
        }

        // 7. Contact / About
        if ($has(['contact', 'wasiliana', 'help', 'msaada', 'email', 'report', 'ripoti', 'about', 'kuhusu'])) {
            $email = $snap['contact']['email'] ?? config('nahau.contact_email', 'nahauafrica@gmail.com');

            return [
                $sw ? "Tuandikie wakati wowote kupitia ukurasa wa Mawasiliano au barua pepe {$email}, na timu yetu itakujibu haraka." : "You can reach the Nahau Africa team anytime via our Contact page or at {$email} — we read and reply to every message.",
                [['title' => $sw ? 'Wasiliana nasi' : 'Contact us', 'url' => nroute('contact')], ['title' => $sw ? 'Kuhusu Nahau Africa' : 'About Nahau Africa', 'url' => nroute('about')]],
            ];
        }

        // 8. Live full-text search across published stories, series titles, summaries & authors
        $words = collect(preg_split('/[^\p{L}\p{N}]+/u', $t))->filter(fn ($w) => mb_strlen($w) >= 3)->take(5);
        if ($words->isNotEmpty()) {
            $q2 = Stories::inCatalog()->where(function ($w) use ($words) {
                foreach ($words as $x) {
                    $w->orWhere('news.title', 'like', "%{$x}%")
                        ->orWhere('ser.title', 'like', "%{$x}%")
                        ->orWhere('m.dek', 'like', "%{$x}%")
                        ->orWhere('a.name', 'like', "%{$x}%");
                }
            });
            foreach ($q2->limit(4)->get() as $s) {
                $links[] = ['title' => ($s->series_title ?: $s->title), 'url' => Stories::url($s)];
            }
        }
        if ($links) {
            return [
                $sw ? 'Nimepata hadithi hizi moja kwa moja kutoka kwenye maktaba yetu:' : 'I found these live stories matching your question on Nahau Africa:',
                $links,
            ];
        }

        // 9. Helpful default with real live highlights
        $defaultLinks = [];
        foreach (array_slice($snap['stories'], 0, 2) as $st) {
            $defaultLinks[] = ['title' => 'Read: ' . $st['title'], 'url' => $st['url']];
        }
        $defaultLinks[] = ['title' => $sw ? 'Vinjari Hadithi' : 'Explore Fiction', 'url' => nroute('fiction')];
        $defaultLinks[] = ['title' => $sw ? 'Fursa za Kazi' : 'Jobs & Opportunities', 'url' => nroute('opportunities')];

        return [
            $sw
                ? 'Naweza kukusaidia kupata hadithi mpya, sura mpya, Mashujaa wa Afrika, fursa za kazi, au kuwasiliana na timu yetu. Ungependa kujua nini?'
                : 'I can help you discover our latest stories, new chapter releases, African Heroes, open jobs, or connect with our team. What would you like to explore?',
            $defaultLinks,
        ];
    }
}

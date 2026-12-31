<?php

namespace App\Http\Controllers\Nahau;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\NahauReview;
use App\Nahau\ClientTelemetry;
use App\Nahau\Engage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EngageController extends Controller
{
    public function beat(Request $r, int $news)
    {
        abort_unless(News::whereKey($news)->exists(), 404);
        Engage::beat($news, (int) $r->input('p', 0));

        return response()->json(Engage::stats($news));
    }

    public function audioEvent(Request $r, int $news)
    {
        abort_unless(News::whereKey($news)->exists(), 404);
        if (\App\Nahau\Reads::isIgnoredStaffViewer()) {
            return response()->json(['ok' => true]);
        }
        if (! \App\Nahau\SchemaCache::hasTable('nahau_audio_events') || ClientTelemetry::isBot($r->userAgent())) {
            return response()->json(['ok' => true]);
        }

        $d = $r->validate([
            'event' => 'required|in:play,complete',
            'lang' => 'nullable|string|max:12',
            'audio_id' => 'nullable|integer|min:1',
            'listened' => 'nullable|numeric|min:0|max:86400',
            'duration' => 'nullable|numeric|min:0|max:86400',
        ]);

        try {
            DB::table('nahau_audio_events')->insert([
                'news_id' => $news,
                'audio_id' => $d['audio_id'] ?? null,
                'language' => strtolower(trim((string) ($d['lang'] ?? 'en'))) ?: 'en',
                'event_type' => $d['event'],
                'listened_seconds' => round((float) ($d['listened'] ?? 0), 2),
                'duration_seconds' => round((float) ($d['duration'] ?? 0), 2),
                'visitor' => ClientTelemetry::visitorHash($r),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Non-blocking telemetry
        }

        return response()->json(['ok' => true]);
    }

    /** Real-time presence heartbeat (every 60s while tab is visible) for accurate Active Readers count. */
    public function presencePing(Request $r)
    {
        $path = trim((string) $r->input('path', '/'));
        $token = \App\Nahau\ActivePresence::record($r, $path);
        $resp = response()->json(['ok' => true]);
        if ($token && ! $r->cookie('nh_vid')) {
            $resp->withCookie(cookie('nh_vid', $token, 60 * 24 * 30, '/', null, $r->isSecure(), true, false, 'Lax'));
        }

        return $resp;
    }

    public function review(Request $r, int $news)
    {
        abort_unless(News::whereKey($news)->exists(), 404);
        $d = $r->validate(['stars' => 'required|integer|between:1,5', 'body' => 'nullable|string|max:1000']);
        $rv = NahauReview::firstOrNew(['news_id' => $news, 'maanuser_id' => auth('maanuser')->id()]);
        $rv->stars = $d['stars'];
        $rv->body = trim((string) ($d['body'] ?? '')) ?: null;
        $rv->save();   // an admin-hidden review stays hidden when the reader edits it

        return $r->expectsJson() ? response()->json(['ok' => true, 'stats' => Engage::stats($news)]) : back()->with('nx_flash', __('Thank you for rating.'));
    }
}

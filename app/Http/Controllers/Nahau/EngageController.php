<?php

namespace App\Http\Controllers\Nahau;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\NahauReview;
use App\Nahau\Engage;
use Illuminate\Http\Request;

class EngageController extends Controller
{
    public function beat(Request $r, int $news)
    {
        abort_unless(News::whereKey($news)->exists(), 404);
        Engage::beat($news, (int) $r->input('p', 0));

        return response()->json(Engage::stats($news));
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

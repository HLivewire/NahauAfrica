@extends('nahau-account.layout')
@section('title', $title)
@section('content')
@php
    use App\Nahau\Icons;
    use Illuminate\Support\Facades\DB;
    $ru = auth('maanuser')->user();
@endphp

<div class="ph rise">
    <div>
        <h2>{{ $title }}</h2>
        <p>{{ $sub }}</p>
    </div>
</div>

<div class="card rise" style="padding:0;overflow:hidden;border-radius:14px">
    @forelse($stories as $s)
        @php
            $img = nimage($s);
            $isHero = ($s->section === 'african-heroes');
            $categoryName = nsection($s->section, 'name') ?: ($isHero ? 'African Heroes' : 'Story');
            
            // Resolve exact reading location
            $readUrl = \App\Nahau\Stories::url($s);
            $resumeChapter = null;
            $resumeUrl = $readUrl;

            if ($ru && $s->series_id) {
                $lastRead = DB::table('nahau_reads')
                    ->join('nahau_story_meta as sm', 'sm.news_id', '=', 'nahau_reads.news_id')
                    ->join('news', 'news.id', '=', 'sm.news_id')
                    ->where('nahau_reads.maanuser_id', $ru->id)
                    ->where('sm.series_id', $s->series_id)
                    ->orderByDesc('nahau_reads.id')
                    ->select('sm.slug', 'sm.chapter_no', 'news.title')
                    ->first();

                if ($lastRead && $lastRead->slug) {
                    $resumeUrl = route('reader.read', ['slug' => $lastRead->slug]);
                    $resumeChapter = $lastRead->chapter_no ? 'Chapter ' . $lastRead->chapter_no : $lastRead->title;
                } else {
                    $resumeUrl = $s->slug ? route('reader.read', ['slug' => $s->slug]) : $readUrl;
                }
            } elseif ($s->slug) {
                $resumeUrl = route('reader.read', ['slug' => $s->slug]);
            }
        @endphp

        <div class="lrow" style="padding:16px 20px;border-bottom:1px solid var(--border-col, #F3F4F6);display:flex;align-items:center;gap:16px">
            {{-- Book / Hero Cover --}}
            <div class="cv" style="width:54px;height:76px;border-radius:8px;background-size:cover;background-position:center;background-color:#E5E7EB;flex-shrink:0;box-shadow:0 2px 6px rgba(0,0,0,0.08);@if($img) background-image:url('{{ $img }}') @endif">
                @if(!$img)
                    <div style="display:grid;place-items:center;height:100%;color:#9CA3AF">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    </div>
                @endif
            </div>

            {{-- Story Metadata --}}
            <div class="gw" style="min-width:0;flex:1">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;flex-wrap:wrap">
                    <span class="bdg {{ $isHero ? 'cy' : 'org' }}" style="font-size:11.5px;font-weight:700">
                        {{ $categoryName }}
                    </span>
                    @if($s->language)
                        <span class="bdg {{ $s->language === 'en' ? 'en' : 'sw' }}" style="font-size:11.5px">
                            {{ $s->language === 'en' ? 'English' : 'Kiswahili' }}
                        </span>
                    @endif
                    @if($action === 'later' && $resumeChapter)
                        <span class="tag o" style="font-size:11.5px;padding:2px 8px;font-weight:700">
                            Resuming at: <b>{{ $resumeChapter }}</b>
                        </span>
                    @endif
                </div>

                <b style="font-size:15.5px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--fg, #111827)">
                    {{ $s->title }}
                </b>

                <span style="font-size:13px;color:var(--mut);display:block;margin-top:2px">
                    Author: <b>{{ \App\Nahau\Stories::authorName($s) }}</b>
                    @if($s->format) · {{ $s->format }} @endif
                </span>
            </div>

            {{-- Action Buttons --}}
            <div class="acts" style="display:flex;align-items:center;gap:8px;flex-shrink:0">
                @if($action === 'later')
                    <a class="btn sm" href="{{ $resumeUrl }}" style="background:var(--pri);color:#fff;display:inline-flex;align-items:center;gap:6px;border-radius:9999px;padding:7px 16px">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                        <span>Continue</span>
                    </a>
                    <form method="post" action="{{ route('account.later.toggle', $s->id) }}">
                        @csrf
                        <button class="btn sm sec" type="submit" style="border-radius:9999px;padding:7px 14px" title="Remove from read later">
                            Remove
                        </button>
                    </form>
                @else
                    {{-- Favorites section --}}
                    <a class="btn sm" href="{{ $resumeUrl }}" style="background:var(--pri);color:#fff;display:inline-flex;align-items:center;gap:6px;border-radius:9999px;padding:7px 16px">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                        <span>Read</span>
                    </a>
                    @if($action === 'fav')
                        <form method="post" action="{{ route('account.favourites.remove', $s->id) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn sm sec" type="submit" style="border-radius:9999px;padding:7px 14px" title="Remove from favourites">
                                Remove
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        </div>
    @empty
        <div class="empty" style="padding:56px 24px;text-align:center">
            <div style="width:54px;height:54px;border-radius:50%;background:#F3F4F6;color:#6B7280;display:grid;place-items:center;margin:0 auto 12px">
                @if($action === 'later')
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                @else
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                @endif
            </div>
            <p style="font-size:15px;color:var(--mut);margin:0">{{ $empty }}</p>
        </div>
    @endforelse

    @if($stories->total() > $stories->perPage())
        <div style="padding:14px 20px">
            @include('nahau-account._pager', ['p' => $stories])
        </div>
    @endif
</div>
@endsection

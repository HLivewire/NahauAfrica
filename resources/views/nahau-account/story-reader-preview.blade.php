<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $part->title }} · {{ $series->title }} · View as Reader</title>
    <link rel="icon" type="image/png" href="{{ asset('adminassets/img/nahau/favicon-180.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&family=Merriweather:ital,wght@0,300;0,400;0,700;1,300;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('adminassets/css/nahau-admin.css') }}?v={{ @filemtime(public_path('adminassets/css/nahau-admin.css')) }}">

    <style>
        :root {
            --rp-bg: #FFFFFF;
            --rp-fg: #1F2937;
            --rp-mut: #6B7280;
            --rp-border: #E5E7EB;
            --rp-accent: #F97316;
            --rp-card: #F9FAFB;
        }
        [data-theme="dark"] {
            --rp-bg: #111827;
            --rp-fg: #F9FAFB;
            --rp-mut: #9CA3AF;
            --rp-border: #374151;
            --rp-card: #1F2937;
        }

        body {
            background-color: var(--rp-bg);
            color: var(--rp-fg);
            margin: 0;
            padding: 0;
            font-family: 'Nunito Sans', system-ui, -apple-system, sans-serif;
        }

        /* Top Bar */
        .nx-rp-bar {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: var(--rp-bg);
            border-bottom: 1px solid var(--rp-border);
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }

        .nx-rp-left {
            display: flex;
            align-items: center;
            gap: 14px;
            position: relative;
        }

        .nx-rp-cover {
            width: 32px;
            height: 44px;
            border-radius: 4px;
            object-fit: cover;
            background: #E5E7EB;
            flex-shrink: 0;
            box-shadow: 0 1px 4px rgba(0,0,0,0.1);
        }

        .nx-rp-book-btn {
            background: none;
            border: none;
            padding: 0;
            cursor: pointer;
            text-align: left;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nx-rp-title {
            font-size: 14px;
            font-weight: 800;
            color: var(--rp-fg);
            line-height: 1.2;
            display: block;
        }
        .nx-rp-by {
            font-size: 12px;
            color: var(--rp-mut);
            display: block;
            margin-top: 1px;
        }

        /* Edit Part Button on Right */
        .nx-rp-edit-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 18px;
            border-radius: 9999px;
            background: #FFF7ED;
            border: 1.5px solid #FFEDD5;
            color: #C2410C;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            transition: all .2s ease;
        }
        .nx-rp-edit-btn:hover {
            background: #FFEDD5;
            color: #9A3412;
            border-color: #FDBA74;
        }

        /* Chapters Dropdown */
        .nx-rp-menu {
            position: absolute;
            top: calc(100% + 10px);
            left: 0;
            width: 300px;
            background: var(--rp-bg);
            border: 1.5px solid var(--rp-border);
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            display: none;
            z-index: 1100;
            padding: 8px 0;
            max-height: 400px;
            overflow-y: auto;
        }
        .nx-rp-menu.open {
            display: block;
        }
        .nx-rp-menu-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 16px;
            text-decoration: none;
            color: var(--rp-fg);
            border-bottom: 1px solid var(--rp-border);
            font-size: 13.5px;
        }
        .nx-rp-menu-item:hover {
            background: rgba(0,0,0,0.03);
        }
        .nx-rp-menu-item.current {
            background: rgba(249, 115, 22, 0.08);
            border-left: 3px solid var(--rp-accent);
            font-weight: 700;
        }

        /* Reading Container */
        .nx-reader-container {
            max-width: 740px;
            margin: 50px auto 100px;
            padding: 0 24px;
        }

        /* Title & Meta */
        .nx-reader-header {
            text-align: center;
            margin-bottom: 40px;
        }
        .nx-reader-chapter-title {
            font-size: 32px;
            font-weight: 800;
            color: var(--rp-fg);
            margin: 0 0 14px 0;
            line-height: 1.3;
        }
        .nx-reader-draft-badge {
            color: #9CA3AF;
            font-weight: 400;
            font-size: 26px;
        }

        /* Real Telemetry: Views, Stars, Comments */
        .nx-reader-stats {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 22px;
            font-size: 13.5px;
            color: var(--rp-mut);
            margin-bottom: 24px;
        }
        .nx-reader-stat-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Author Attribution Row */
        .nx-author-byline {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding-top: 14px;
            border-top: 1px solid var(--rp-border);
            max-width: 320px;
            margin: 0 auto;
        }
        .nx-author-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            background: #374151;
            color: #fff;
            display: grid;
            place-items: center;
            font-weight: 700;
            font-size: 14px;
            flex-shrink: 0;
        }
        .nx-author-link {
            color: var(--rp-fg);
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
        }
        .nx-author-link:hover {
            color: var(--rp-accent);
        }

        /* Chapter Photo */
        .nx-chapter-hero-img {
            width: 100%;
            max-height: 420px;
            object-fit: cover;
            border-radius: 12px;
            margin: 32px 0 28px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
        }

        /* Story Body */
        .nx-reader-body {
            font-family: 'Merriweather', Georgia, serif;
            font-size: 19px;
            line-height: 1.88;
            color: var(--rp-fg);
            letter-spacing: -0.003em;
            word-break: break-word;
            margin-top: 36px;
        }
        .nx-reader-body p {
            margin: 0 0 1.6em 0;
        }
        .nx-reader-body figure.nx-story-img-block {
            margin: 2em auto;
            text-align: center;
        }
        .nx-reader-body figure.nx-story-img-block img {
            max-width: 100%;
            height: auto;
            border-radius: 12px;
            display: block;
            margin: 0 auto;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        }
        .nx-reader-body figure.nx-story-img-block figcaption {
            margin-top: 10px;
            font-family: 'Nunito Sans', system-ui, sans-serif;
            font-size: 13.5px;
            color: var(--rp-mut);
            font-style: italic;
        }

        /* Bottom Chapter Navigation */
        .nx-bottom-nav {
            margin-top: 60px;
            padding-top: 30px;
            border-top: 1.5px solid var(--rp-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
@php
    $rPrefix = $studioPrefix ?? 'account.story';
    $isDraft = ($part->status == 0);
    $authorInitial = strtoupper(mb_substr($authorName, 0, 1));
    $authorUrl = nroute('author', ['slug' => $author->slug]);

    // Check for chapter photo
    $chapterPhoto = null;
    if (!empty($part->image)) {
        $decoded = json_decode($part->image, true);
        if (is_array($decoded) && !empty($decoded[0])) {
            $chapterPhoto = media_url($decoded[0]);
        }
    }

    // Previous & Next Chapter resolution
    $currIndex = $chapters->search(fn($c) => $c->id == $part->id);
    $prevChapter = ($currIndex !== false && $currIndex > 0) ? $chapters->get($currIndex - 1) : null;
    $nextChapter = ($currIndex !== false && $currIndex < $chapters->count() - 1) ? $chapters->get($currIndex + 1) : null;
@endphp

{{-- Top Bar matching Wattpad reference --}}
<header class="nx-rp-bar">
    <div class="nx-rp-left">
        @if($seriesCover)
            <img src="{{ $seriesCover }}" alt="{{ $series->title }}" class="nx-rp-cover">
        @else
            <div class="nx-rp-cover" style="display:grid;place-items:center;font-size:12px;font-weight:800;color:#6B7280">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            </div>
        @endif

        <button type="button" class="nx-rp-book-btn" id="btnChaptersMenu">
            <div>
                <span class="nx-rp-title">{{ $series->title }}</span>
                <span class="nx-rp-by">by {{ $authorName }}</span>
            </div>
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
        </button>

        {{-- Dropdown for chapters --}}
        <div class="nx-rp-menu" id="chaptersDropdown">
            <div style="padding:8px 16px 6px;font-size:11px;font-weight:800;color:var(--rp-mut);text-transform:uppercase;letter-spacing:0.5px">
                Chapters ({{ $chapters->count() }})
            </div>
            @foreach($chapters as $ch)
                @php $isChActive = ($ch->id == $part->id); @endphp
                <a href="{{ route($rPrefix . '.readerPreview', [$series->id, $ch->id]) }}" class="nx-rp-menu-item {{ $isChActive ? 'current' : '' }}">
                    <span>{{ $ch->title }}</span>
                    @if($isChActive)
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="#0D9488" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    @endif
                </a>
            @endforeach
        </div>
    </div>

    {{-- Top-Right Edit Part Button --}}
    <div>
        <a href="{{ route($rPrefix . '.partWrite', [$series->id, $part->id]) }}" class="nx-rp-edit-btn" title="Continue editing this chapter">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 20h9"/>
                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
            </svg>
            <span>Edit part</span>
        </a>
    </div>
</header>

{{-- Reader Canvas Container --}}
<main class="nx-reader-container">
    <div class="nx-reader-header">
        {{-- Chapter Title with (Draft) indicator if unpublished --}}
        <h1 class="nx-reader-chapter-title">
            {{ $part->title }}
            @if($isDraft)
                <span class="nx-reader-draft-badge">(Draft)</span>
            @endif
        </h1>

        {{-- Real Telemetry: Eyes (views), Stars (favorites), Comments --}}
        <div class="nx-reader-stats">
            <span class="nx-reader-stat-item" title="Readers">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <b>{{ number_format($views) }}</b>
            </span>
            <span class="nx-reader-stat-item" title="Stars">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                <b>{{ number_format($stars) }}</b>
            </span>
            <span class="nx-reader-stat-item" title="Comments">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <b>{{ number_format($commentsCount) }}</b>
            </span>
        </div>

        {{-- Author Attribution --}}
        <div class="nx-author-byline">
            @if($authorAvatar)
                <img src="{{ $authorAvatar }}" alt="{{ $authorName }}" class="nx-author-avatar">
            @else
                <div class="nx-author-avatar">{{ $authorInitial }}</div>
            @endif
            <a href="{{ $authorUrl }}" target="_blank" class="nx-author-link">by {{ $authorName }}</a>
        </div>
    </div>

    {{-- Optional Chapter Photo --}}
    @if($chapterPhoto)
        <img src="{{ $chapterPhoto }}" alt="{{ $part->title }}" class="nx-chapter-hero-img">
    @endif

    {{-- Formatted Story Body --}}
    <article class="nx-reader-body">
        @if(trim((string) $part->description))
            @if(preg_match('/<(p|figure|div|h[1-6]|blockquote|img)\b/i', (string) $part->description))
                {!! nclean($part->description) !!}
            @else
                {!! nl2br(e($part->description)) !!}
            @endif
        @else
            <p style="color:var(--rp-mut);font-style:italic;text-align:center;padding:40px 0">
                This chapter has no text yet. Click "Edit part" above to start writing.
            </p>
        @endif
    </article>

    {{-- Bottom Chapter Navigation --}}
    <div class="nx-bottom-nav">
        <div>
            @if($prevChapter)
                <a href="{{ route($rPrefix . '.readerPreview', [$series->id, $prevChapter->id]) }}" class="btn sec" style="border-radius:9999px;display:inline-flex;align-items:center;gap:6px">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                    <span>Previous: {{ $prevChapter->title }}</span>
                </a>
            @endif
        </div>

        <div style="display:flex;align-items:center;gap:12px">
            <a href="{{ route($rPrefix . '.edit', ['id' => $series->id, 'tab' => 'contents']) }}" class="btn sec" style="border-radius:9999px">
                Table of Contents
            </a>

            @if($nextChapter)
                <a href="{{ route($rPrefix . '.readerPreview', [$series->id, $nextChapter->id]) }}" class="btn" style="background:#111827;color:#fff;border-radius:9999px;display:inline-flex;align-items:center;gap:6px">
                    <span>Next: {{ $nextChapter->title }}</span>
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            @endif
        </div>
    </div>
</main>

<script>
(function() {
    const btnChapters = document.getElementById('btnChaptersMenu');
    const chaptersDropdown = document.getElementById('chaptersDropdown');

    btnChapters.addEventListener('click', function(e) {
        e.stopPropagation();
        chaptersDropdown.classList.toggle('open');
    });
    document.addEventListener('click', function() {
        chaptersDropdown.classList.remove('open');
    });
    chaptersDropdown.addEventListener('click', function(e) {
        e.stopPropagation();
    });
})();
</script>
</body>
</html>

<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $part->title }} · {{ $series->title }} · NahauAfrica</title>
    <link rel="icon" type="image/png" href="{{ asset('adminassets/img/nahau/favicon-180.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&family=Merriweather:ital,wght@0,300;0,400;0,700;1,300;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('adminassets/css/nahau-admin.css') }}?v={{ @filemtime(public_path('adminassets/css/nahau-admin.css')) }}">

    <style>
        :root {
            --wr-bg: #FFFFFF;
            --wr-fg: #1F2937;
            --wr-mut: #6B7280;
            --wr-border: #E5E7EB;
            --wr-pri: #E60000;
            --wr-accent: #F97316;
            --wr-canvas: #FFFFFF;
        }
        [data-theme="dark"] {
            --wr-bg: #111827;
            --wr-fg: #F9FAFB;
            --wr-mut: #9CA3AF;
            --wr-border: #374151;
            --wr-canvas: #111827;
        }

        body {
            background-color: var(--wr-bg);
            color: var(--wr-fg);
            margin: 0;
            padding: 0;
            font-family: 'Nunito Sans', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
        }

        /* Top Navigation Bar */
        .nx-writer-bar {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: var(--wr-bg);
            border-bottom: 1.5px solid var(--wr-border);
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }

        .nx-wb-left {
            display: flex;
            align-items: center;
            gap: 16px;
            min-width: 0;
        }

        .nx-back-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            color: var(--wr-fg);
            background: transparent;
            border: 1px solid var(--wr-border);
            text-decoration: none;
            transition: all .2s ease;
            flex-shrink: 0;
        }
        .nx-back-btn:hover {
            background: var(--wr-border);
        }

        .nx-wb-cover {
            width: 32px;
            height: 44px;
            border-radius: 4px;
            object-fit: cover;
            background: #D1D5DB;
            flex-shrink: 0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .nx-wb-meta {
            min-width: 0;
            position: relative;
        }

        .nx-series-dropdown-btn {
            background: none;
            border: none;
            padding: 0;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13.5px;
            font-weight: 700;
            color: var(--wr-fg);
            max-width: 260px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .nx-series-dropdown-btn:hover {
            color: var(--wr-accent);
        }

        .nx-part-status {
            font-size: 12px;
            color: var(--wr-mut);
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 2px;
        }
        .nx-status-pill {
            font-weight: 700;
        }
        .nx-status-pill.draft { color: #D97706; }
        .nx-status-pill.pub { color: #16A34A; }

        /* Chapters Dropdown Menu */
        .nx-chapters-menu {
            position: absolute;
            top: calc(100% + 10px);
            left: 0;
            width: 310px;
            background: var(--wr-bg);
            border: 1.5px solid var(--wr-border);
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            display: none;
            z-index: 1100;
            padding: 8px 0;
            max-height: 420px;
            overflow-y: auto;
        }
        .nx-chapters-menu.open {
            display: block;
        }
        .nx-cm-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 16px;
            text-decoration: none;
            color: var(--wr-fg);
            border-bottom: 1px solid var(--wr-border);
            transition: background .15s ease;
        }
        .nx-cm-item:hover {
            background: rgba(0,0,0,0.03);
        }
        .nx-cm-item.current {
            background: rgba(249, 115, 22, 0.08);
            border-left: 3px solid var(--wr-accent);
        }
        .nx-cm-title {
            font-size: 13.5px;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 200px;
        }
        .nx-cm-sub {
            font-size: 11.5px;
            color: var(--wr-mut);
        }

        /* Right Action Buttons */
        .nx-wb-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .nx-btn-pill {
            border-radius: 9999px;
            padding: 7px 18px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all .2s ease;
            text-decoration: none;
            border: 1.5px solid transparent;
        }
        .nx-btn-pill.dark {
            background: #111827;
            color: #FFFFFF;
        }
        .nx-btn-pill.dark:hover {
            background: #1F2937;
        }
        .nx-btn-pill.outline {
            background: transparent;
            border-color: var(--wr-border);
            color: var(--wr-fg);
        }
        .nx-btn-pill.outline:hover {
            border-color: #9CA3AF;
            background: rgba(0,0,0,0.02);
        }

        /* Writing Canvas */
        .nx-writer-canvas {
            max-width: 760px;
            margin: 40px auto 100px;
            padding: 0 20px;
        }

        /* Photo Upload Box */
        .nx-photo-hero-wrap {
            margin-bottom: 28px;
            text-align: center;
        }
        .nx-photo-btn {
            background: transparent;
            border: 1.5px dashed var(--wr-border);
            border-radius: 12px;
            padding: 16px 24px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--wr-mut);
            font-size: 13.5px;
            font-weight: 700;
            transition: all .2s ease;
        }
        .nx-photo-btn:hover {
            border-color: var(--wr-accent);
            color: var(--wr-accent);
            background: rgba(249, 115, 22, 0.03);
        }
        .nx-photo-preview-box {
            position: relative;
            max-width: 100%;
            height: 320px;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid var(--wr-border);
            box-shadow: 0 4px 14px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        .nx-photo-preview-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .nx-photo-remove-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(17,24,39,0.8);
            color: #fff;
            border: none;
            border-radius: 9999px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            backdrop-filter: blur(4px);
        }

        /* Title Input */
        .nx-title-input {
            width: 100%;
            border: none;
            outline: none;
            background: transparent;
            font-size: 34px;
            font-weight: 800;
            color: var(--wr-fg);
            text-align: center;
            padding: 10px 0;
            margin-bottom: 28px;
            font-family: inherit;
        }
        .nx-title-input::placeholder {
            color: #9CA3AF;
        }

        /* Writing Textarea */
        .nx-body-editor {
            width: 100%;
            min-height: 480px;
            border: none;
            outline: none;
            background: transparent;
            font-family: 'Merriweather', Georgia, serif;
            font-size: 19px;
            line-height: 1.85;
            color: var(--wr-fg);
            resize: none;
            padding: 0;
            box-sizing: border-box;
        }
        .nx-body-editor::placeholder {
            color: #9CA3AF;
            font-style: italic;
        }

        /* Spinner */
        .nx-save-spinner {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 2px solid rgba(0,0,0,0.15);
            border-radius: 50%;
            border-top-color: var(--wr-accent);
            animation: nx-spin .6s linear infinite;
        }
        @keyframes nx-spin {
            to { transform: rotate(360deg); }
        }

        /* Publish Modal */
        .nx-modal-bg {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.55);
            backdrop-filter: blur(4px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        .nx-modal-bg.active {
            display: flex;
        }
        .nx-modal-card {
            background: var(--wr-bg);
            border-radius: 14px;
            max-width: 480px;
            width: 90%;
            padding: 26px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            border: 1px solid var(--wr-border);
        }
    </style>
</head>
<body>
@php
    $rPrefix = $studioPrefix ?? 'account.story';
    $coverUrl = $series->cover ? media_url($series->cover) : null;
    $partImage = null;
    if (!empty($part->image)) {
        $decoded = json_decode($part->image, true);
        if (is_array($decoded) && !empty($decoded[0])) {
            $partImage = media_url($decoded[0]);
        }
    }
    $isPublished = ($part->status == 1);
    $publishedAtStr = $part->published_at ? \Illuminate\Support\Carbon::parse($part->published_at)->diffForHumans() : null;
@endphp

{{-- Top Writer Navigation Bar --}}
<header class="nx-writer-bar">
    <div class="nx-wb-left">
        {{-- Back arrow to Table of Contents --}}
        <a href="{{ route($rPrefix . '.edit', ['id' => $series->id, 'tab' => 'contents']) }}" class="nx-back-btn" title="Back to Table of Contents">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
        </a>

        {{-- Book cover thumbnail --}}
        @if($coverUrl)
            <img src="{{ $coverUrl }}" alt="{{ $series->title }}" class="nx-wb-cover">
        @else
            <div class="nx-wb-cover" style="display:grid;place-items:center;font-size:12px;font-weight:800;color:#6B7280">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
            </div>
        @endif

        {{-- Series dropdown & part metadata --}}
        <div class="nx-wb-meta">
            <button type="button" class="nx-series-dropdown-btn" id="btnChaptersToggle" aria-haspopup="true" aria-expanded="false">
                <span>{{ $series->title }}</span>
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
            </button>

            <div class="nx-part-status">
                <span class="nx-status-pill {{ $isPublished ? 'pub' : 'draft' }}" id="statusPill">
                    {{ $isPublished ? 'Published' : 'Draft' }}
                </span>
                <span>·</span>
                <span id="wordCountLabel">{{ $wordCount }} Words</span>
                <span>·</span>
                <span id="saveStatusLabel">Saved</span>
            </div>

            {{-- Chapters Dropdown Menu --}}
            <div class="nx-chapters-menu" id="chaptersMenu">
                <div style="padding:8px 16px 6px;font-size:11px;font-weight:800;color:var(--wr-mut);text-transform:uppercase;letter-spacing:0.5px">
                    All Chapters ({{ $chapters->count() }})
                </div>
                @foreach($chapters as $ch)
                    @php
                        $isCurrent = ($ch->id == $part->id);
                        $chDate = $ch->updated_at ? $ch->updated_at->format('M d, Y') : now()->format('M d, Y');
                    @endphp
                    <a href="{{ route($rPrefix . '.partWrite', [$series->id, $ch->id]) }}" class="nx-cm-item {{ $isCurrent ? 'current' : '' }}">
                        <div style="min-width:0;flex:1">
                            <div class="nx-cm-title">{{ $ch->title }}</div>
                            <div class="nx-cm-sub">{{ $ch->status == 1 ? 'Published' : 'Draft' }} - {{ $chDate }}</div>
                        </div>
                        @if($isCurrent)
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#0D9488" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0"><polyline points="20 6 9 17 4 12"/></svg>
                        @endif
                    </a>
                @endforeach

                <div style="padding:10px 16px;border-top:1px solid var(--wr-border);margin-top:4px">
                    <form method="post" action="{{ route($rPrefix . '.partCreate', $series->id) }}">
                        @csrf
                        <button type="submit" class="nx-btn-pill dark" style="width:100%;background:var(--wr-accent);justify-content:center;padding:8px 14px">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            <span>New Part</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Action Buttons: Publish, Save, Preview, More --}}
    <div class="nx-wb-right">
        <button type="button" class="nx-btn-pill dark" id="btnOpenPublishModal">
            <span>{{ $isPublished ? 'Update & Publish' : 'Publish' }}</span>
        </button>

        <button type="button" class="nx-btn-pill outline" id="btnManualSave">
            <span id="saveBtnText">Save</span>
        </button>

        <a href="{{ route($rPrefix . '.readerPreview', [$series->id, $part->id]) }}" target="_blank" class="nx-btn-pill outline" title="View as reader">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            <span>Preview</span>
        </a>

        <div style="position:relative">
            <button type="button" class="nx-btn-pill outline" id="btnMoreOptions" style="padding:7px 10px" title="More Options">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/><circle cx="5" cy="12" r="2"/></svg>
            </button>
            <div id="moreOptionsMenu" style="display:none;position:absolute;right:0;top:calc(100% + 8px);width:190px;background:var(--wr-bg);border:1.5px solid var(--wr-border);border-radius:10px;box-shadow:0 8px 20px rgba(0,0,0,0.12);padding:6px 0;z-index:1100">
                <a href="{{ route($rPrefix . '.readerPreview', [$series->id, $part->id]) }}" target="_blank" style="display:flex;align-items:center;gap:8px;padding:8px 16px;font-size:13px;color:var(--wr-fg);text-decoration:none">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    <span>View as reader</span>
                </a>
                <a href="{{ route($rPrefix . '.edit', ['id' => $series->id, 'tab' => 'details']) }}" style="display:flex;align-items:center;gap:8px;padding:8px 16px;font-size:13px;color:var(--wr-fg);text-decoration:none">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    <span>Story Details</span>
                </a>
                <form method="post" action="{{ route($rPrefix . '.partDelete', $part->id) }}" onsubmit="return confirm('Are you sure you want to delete this chapter? This action cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" style="width:100%;text-align:left;background:none;border:none;display:flex;align-items:center;gap:8px;padding:8px 16px;font-size:13px;color:#DC2626;cursor:pointer">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        <span>Delete Part</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>

{{-- Main Writing Canvas --}}
<main class="nx-writer-canvas">
    {{-- Photo Upload & Preview Section (Strictly Photo only, NO video, NO polls) --}}
    <div class="nx-photo-hero-wrap">
        <input type="file" id="chapterPhotoInput" accept="image/*" style="display:none">

        {{-- Uploaded Photo Preview Box --}}
        <div id="photoPreviewBox" class="nx-photo-preview-box" style="{{ $partImage ? '' : 'display:none' }}">
            <img id="photoPreviewImg" src="{{ $partImage ?: '' }}" alt="Chapter image">
            <button type="button" class="nx-photo-remove-btn" id="btnRemovePhoto">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                <span>Remove photo</span>
            </button>
        </div>

        {{-- Upload Photo Trigger Button --}}
        <div id="photoTriggerBox" style="{{ $partImage ? 'display:none' : '' }}">
            <button type="button" class="nx-photo-btn" id="btnTriggerPhoto">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                    <circle cx="8.5" cy="8.5" r="1.5"/>
                    <polyline points="21 15 16 10 5 21"/>
                </svg>
                <span>Add a photo to this chapter</span>
            </button>
        </div>
    </div>

    {{-- Centered Chapter Title Input --}}
    <input type="text" id="partTitleInput" class="nx-title-input" value="{{ $part->title }}" placeholder="Untitled Part" autocomplete="off">

    {{-- Distraction-free Body Editor --}}
    <textarea id="partBodyEditor" class="nx-body-editor" placeholder="Type your text..." rows="18">{{ $part->description }}</textarea>
</main>

{{-- Publish Chapter Modal --}}
<div class="nx-modal-bg" id="publishModal">
    <div class="nx-modal-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
            <h3 style="margin:0;font-size:18px;color:var(--wr-fg)">Publish Chapter</h3>
            <button type="button" id="btnClosePublishModal" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--wr-mut)">&times;</button>
        </div>

        <form method="post" action="{{ route($rPrefix . '.partPublish', $part->id) }}" id="formPublishChapter">
            @csrf
            <input type="hidden" name="title" id="pubHiddenTitle" value="{{ $part->title }}">
            <input type="hidden" name="description" id="pubHiddenBody" value="{{ $part->description }}">

            <div style="margin-bottom:18px">
                <label style="display:block;font-size:13.5px;font-weight:700;margin-bottom:8px">Story Progression State</label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                    <label style="display:flex;align-items:center;gap:10px;padding:12px 14px;border:1.5px solid var(--wr-border);border-radius:8px;cursor:pointer">
                        <input type="radio" name="progression" value="ongoing" @checked(($series->progression ?: 'ongoing') === 'ongoing') style="accent-color:var(--wr-accent)">
                        <div>
                            <b style="font-size:13px;display:block">Ongoing Story</b>
                            <span style="font-size:11.5px;color:var(--wr-mut)">More chapters to come</span>
                        </div>
                    </label>
                    <label style="display:flex;align-items:center;gap:10px;padding:12px 14px;border:1.5px solid var(--wr-border);border-radius:8px;cursor:pointer">
                        <input type="radio" name="progression" value="completed" @checked($series->progression === 'completed') style="accent-color:var(--wr-accent)">
                        <div>
                            <b style="font-size:13px;display:block">Complete Story</b>
                            <span style="font-size:11.5px;color:var(--wr-mut)">Final chapter finished</span>
                        </div>
                    </label>
                </div>
            </div>

            <div style="background:rgba(249,115,22,0.06);border:1px solid rgba(249,115,22,0.3);border-radius:8px;padding:12px 16px;margin-bottom:20px;font-size:12.5px;color:#9A3412">
                <b>Publication Notice:</b> Publishing this chapter makes it immediately available to your readers on Nahau Africa with exact timestamp tracking.
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px">
                <button type="button" class="nx-btn-pill outline" id="btnCancelPublish">Cancel</button>
                <button type="submit" class="nx-btn-pill dark" style="background:#111827">Publish Now</button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const saveUrl = "{{ route($rPrefix . '.partSave', $part->id) }}";

    const titleInput = document.getElementById('partTitleInput');
    const bodyEditor = document.getElementById('partBodyEditor');
    const saveStatusLabel = document.getElementById('saveStatusLabel');
    const wordCountLabel = document.getElementById('wordCountLabel');
    const btnManualSave = document.getElementById('btnManualSave');
    const saveBtnText = document.getElementById('saveBtnText');

    const photoInput = document.getElementById('chapterPhotoInput');
    const btnTriggerPhoto = document.getElementById('btnTriggerPhoto');
    const photoTriggerBox = document.getElementById('photoTriggerBox');
    const photoPreviewBox = document.getElementById('photoPreviewBox');
    const photoPreviewImg = document.getElementById('photoPreviewImg');
    const btnRemovePhoto = document.getElementById('btnRemovePhoto');

    const btnChaptersToggle = document.getElementById('btnChaptersToggle');
    const chaptersMenu = document.getElementById('chaptersMenu');
    const btnMoreOptions = document.getElementById('btnMoreOptions');
    const moreOptionsMenu = document.getElementById('moreOptionsMenu');

    const btnOpenPublishModal = document.getElementById('btnOpenPublishModal');
    const publishModal = document.getElementById('publishModal');
    const btnClosePublishModal = document.getElementById('btnClosePublishModal');
    const btnCancelPublish = document.getElementById('btnCancelPublish');
    const pubHiddenTitle = document.getElementById('pubHiddenTitle');
    const pubHiddenBody = document.getElementById('pubHiddenBody');

    let pendingPhotoFile = null;
    let autoSaveTimer = null;
    let isSaving = false;

    // Dropdown Toggles
    btnChaptersToggle.addEventListener('click', function(e) {
        e.stopPropagation();
        chaptersMenu.classList.toggle('open');
        moreOptionsMenu.style.display = 'none';
    });
    btnMoreOptions.addEventListener('click', function(e) {
        e.stopPropagation();
        moreOptionsMenu.style.display = (moreOptionsMenu.style.display === 'block') ? 'none' : 'block';
        chaptersMenu.classList.remove('open');
    });
    document.addEventListener('click', function() {
        chaptersMenu.classList.remove('open');
        moreOptionsMenu.style.display = 'none';
    });
    chaptersMenu.addEventListener('click', function(e) { e.stopPropagation(); });
    moreOptionsMenu.addEventListener('click', function(e) { e.stopPropagation(); });

    // Word Count calculation
    function updateWordCount() {
        const text = bodyEditor.value.trim();
        const words = text ? text.split(/\s+/).filter(Boolean).length : 0;
        wordCountLabel.textContent = words + ' Words';
        return words;
    }

    // Auto-expand textarea
    function autoResizeEditor() {
        bodyEditor.style.height = 'auto';
        bodyEditor.style.height = Math.max(480, bodyEditor.scrollHeight) + 'px';
    }
    bodyEditor.addEventListener('input', function() {
        updateWordCount();
        autoResizeEditor();
        scheduleAutoSave();
    });
    titleInput.addEventListener('input', scheduleAutoSave);

    // Initial sizing
    autoResizeEditor();

    // Auto-save debouncing
    function scheduleAutoSave() {
        saveStatusLabel.innerHTML = '<span style="color:#D97706">Unsaved changes</span>';
        if (autoSaveTimer) clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(performSave, 3500);
    }

    // Photo Upload Handling
    btnTriggerPhoto.addEventListener('click', function() {
        photoInput.click();
    });
    photoInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            pendingPhotoFile = this.files[0];
            const reader = new FileReader();
            reader.onload = function(e) {
                photoPreviewImg.src = e.target.result;
                photoPreviewBox.style.display = 'block';
                photoTriggerBox.style.display = 'none';
                performSave();
            };
            reader.readAsDataURL(pendingPhotoFile);
        }
    });
    btnRemovePhoto.addEventListener('click', function() {
        pendingPhotoFile = null;
        photoInput.value = '';
        photoPreviewBox.style.display = 'none';
        photoTriggerBox.style.display = 'block';
        performSave();
    });

    // Save Function via AJAX
    function performSave(callback) {
        if (isSaving) return;
        isSaving = true;
        saveStatusLabel.innerHTML = '<span class="nx-save-spinner"></span> Saving...';
        saveBtnText.textContent = 'Saving...';

        const formData = new FormData();
        formData.append('_token', csrfToken);
        formData.append('title', titleInput.value.trim() || 'Untitled Part');
        formData.append('description', bodyEditor.value);
        if (pendingPhotoFile) {
            formData.append('photo', pendingPhotoFile);
        }

        fetch(saveUrl, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            isSaving = false;
            pendingPhotoFile = null; // reset uploaded file flag
            saveStatusLabel.innerHTML = '<span style="color:#16A34A">Saved</span>';
            saveBtnText.textContent = 'Save';
            if (data.words !== undefined) {
                wordCountLabel.textContent = data.words + ' Words';
            }
            if (callback) callback();
        })
        .catch(err => {
            console.error('Save error:', err);
            isSaving = false;
            saveStatusLabel.innerHTML = '<span style="color:#DC2626">Save error</span>';
            saveBtnText.textContent = 'Retry Save';
        });
    }

    btnManualSave.addEventListener('click', function() {
        if (autoSaveTimer) clearTimeout(autoSaveTimer);
        performSave();
    });

    // Publish Modal Handling
    btnOpenPublishModal.addEventListener('click', function() {
        pubHiddenTitle.value = titleInput.value.trim() || 'Untitled Part';
        pubHiddenBody.value = bodyEditor.value;
        publishModal.classList.add('active');
    });
    btnClosePublishModal.addEventListener('click', function() {
        publishModal.classList.remove('active');
    });
    btnCancelPublish.addEventListener('click', function() {
        publishModal.classList.remove('active');
    });
})();
</script>
</body>
</html>

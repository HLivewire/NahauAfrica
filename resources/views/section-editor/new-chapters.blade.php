@extends('nahau-admin.layout')
@section('title', 'New Story Chapters')
@section('content')
@php
    use App\Nahau\Icons;
    $items = $items ?? [];
    $maxSpotlights = $maxSpotlights ?? 3;
    $editingItem = $editingItem ?? null;
    $isEditing = is_array($editingItem) && !empty($editingItem['id']);
    $isAtLimit = count($items) >= $maxSpotlights && !$isEditing;

    $initKey = (string) old('story_key', $selectedKey);
    $initDesc = (string) old('description', $prefillDescription ?? ($initKey !== '' ? ($catalog[$initKey]['default_description'] ?? '') : ''));
    $rawInitChapters = old('chapter_ids', $prefillChapterIds ?? []);
    $initChapterIds = array_values(array_slice(array_filter(array_map('intval', (array) $rawInitChapters), fn ($id) => $id > 0), 0, 3));
    $hasLiveSpotlight = count($items) > 0;
@endphp

<div class="ph rise">
    <div>
        <h2>New Story Chapters</h2>
        <p>Curate up to <strong>{{ $maxSpotlights }} New Story Chapters spotlights</strong> from any published story. They rotate automatically on the homepage with pagination dots (up to 3 dots).</p>
    </div>
    <div class="sp"></div>
    @if($hasLiveSpotlight)
        <form method="post" action="{{ route('sectioneditor.newchapters.clear') }}" id="nscClearForm" style="display:inline">
            @csrf @method('DELETE')
            <button type="button" id="nscClearBtn" class="btn sec" style="color:var(--red);border-color:rgba(220,38,38,.3)">
                {!! Icons::svg('trash', 'sm') !!}Remove All from Homepage
            </button>
        </form>
        <a class="btn sec" href="{{ nroute('home') }}#new-story-chapters" target="_blank" rel="noopener">{!! Icons::svg('eye', 'sm') !!}Preview on Homepage</a>
    @endif
</div>

@if(session('success'))
    <div class="alert-soft rise" style="border-color:var(--grn);background:var(--grn-bg);color:var(--grn);font-weight:700">{{ session('success') }}</div>
@endif

@if(!empty($fromNotification))
    <div class="alert-soft rise" style="border-color:#2563EB;background:rgba(37,99,235,.08);color:#1D4ED8;font-weight:600">
        Loaded from Chapter Notifications — review the description and click <strong>Publish Spotlight</strong> to add it to the homepage carousel.
    </div>
@endif

{{-- Published New Story Chapters Carousel Slides (Max 3) --}}
<div class="card rise" style="margin-bottom:20px">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px">
        <div>
            <h4 style="margin:0">Published Carousel Spotlights ({{ count($items) }} / {{ $maxSpotlights }})</h4>
            <small style="color:var(--mut)">Each published spotlight becomes 1 slide (and 1 pagination dot) in the homepage New Story Chapters carousel.</small>
        </div>
        @if($isEditing)
            <a href="{{ route('sectioneditor.newchapters.edit') }}" class="btn sm sec">+ Add Another Spotlight</a>
        @endif
    </div>

    @if(empty($items))
        <div class="empty" style="padding:22px 14px;border:1px dashed var(--bd);border-radius:10px">
            <b>No New Story Chapters spotlights published yet.</b><br>
            Use the editor below to choose a published story and add up to {{ $maxSpotlights }} spotlights to the homepage carousel.
        </div>
    @else
        <div class="nsc-pub-list">
            @foreach($items as $it)
                <div class="nsc-pub-row {{ ($isEditing && $editingItem['id'] === $it['id']) ? 'is-editing' : '' }}">
                    <div class="nsc-pub-slot">Slide {{ $it['slot'] }}</div>
                    <div class="nsc-pub-info">
                        <div class="nsc-pub-title">
                            {{ $it['story_title'] }}
                            @if(!empty($it['section']))
                                <span class="bdg pr" style="margin-left:6px">{{ $it['section'] }}</span>
                            @endif
                        </div>
                        <p class="nsc-pub-desc">{{ \Illuminate\Support\Str::limit($it['description'], 150) }}</p>
                        <div class="nsc-pub-chaps">
                            @foreach($it['chapters'] as $ch)
                                <span class="nsc-pub-pill">Ch {{ $ch['chapter_no'] }} · {{ \Illuminate\Support\Str::limit($ch['title'], 38) }}</span>
                            @endforeach
                        </div>
                    </div>
                    <div class="nsc-pub-actions">
                        <a href="{{ route('sectioneditor.newchapters.edit', ['edit' => $it['id']]) }}#nscEditorFormCard" class="btn sm sec">
                            {!! Icons::svg('edit', 'sm') !!}Edit
                        </a>
                        <form method="post" action="{{ route('sectioneditor.newchapters.destroy', $it['id']) }}" class="nsc-del-one-form" style="display:inline">
                            @csrf @method('DELETE')
                            <button type="button" class="btn sm sec nsc-del-one-btn" data-title="{{ $it['story_title'] }}" style="color:var(--red);border-color:rgba(220,38,38,.3)">
                                {!! Icons::svg('trash', 'sm') !!}Delete
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

@if(empty($catalog))
    <div class="card rise">
        <div class="empty">
            <b>No published &amp; visible stories found yet.</b><br>
            Once the Editor-in-Chief approves and publishes a story, it will appear here for you to choose and feature its chapters.
        </div>
    </div>
@elseif($isAtLimit)
    <div class="card rise" style="border-color:rgba(230,0,0,.25);background:rgba(230,0,0,.03)">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap">
            <div>
                <h4 style="margin:0 0 4px">Maximum 3 New Story Chapters Spotlights Reached</h4>
                <p style="margin:0;color:var(--mut)">All 3 carousel slides are currently live on the homepage. Click <strong>Edit</strong> on any slide above to update it, or <strong>Delete</strong> one to free up a slot.</p>
            </div>
        </div>
    </div>
@else
<div class="nsc-grid rise" id="nscEditorFormCard">
    {{-- Left: Add / Edit Spotlight Form --}}
    <div class="card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid var(--bd)">
            <div>
                <h4 style="margin:0">{{ $isEditing ? 'Edit Spotlight Slide' : ('Add Spotlight (Slide ' . (count($items) + 1) . ' of ' . $maxSpotlights . ')') }}</h4>
                <small style="color:var(--mut)">Pick any published story, write a compelling hook, and choose 1 to 3 chapters.</small>
            </div>
            @if($isEditing)
                <a href="{{ route('sectioneditor.newchapters.edit') }}" class="btn sm sec">Cancel Edit</a>
            @endif
        </div>

        <form method="post" action="{{ $isEditing ? route('sectioneditor.newchapters.update') : route('sectioneditor.newchapters.store') }}" class="f" id="nscForm">
            @csrf
            @if($isEditing)
                @method('PUT')
                <input type="hidden" name="item_id" value="{{ $editingItem['id'] }}">
            @endif

            <div class="fg">
                <label for="nscStorySelect">1. Choose Published Story *</label>
                <select id="nscStorySelect" name="story_key" required>
                    <option value="">-- Choose a published story --</option>
                    @foreach($catalog as $key => $st)
                        <option value="{{ $key }}" @selected($initKey === $key)>
                            {{ $st['title'] }} ({{ $st['section'] }} · {{ count($st['chapters']) }} {{ count($st['chapters']) === 1 ? 'chapter' : 'chapters' }})
                        </option>
                    @endforeach
                </select>
                <small>Only live stories approved by the Editor-in-Chief appear here. Chapters are never added automatically.</small>
                @error('story_key')<div class="err">{{ $message }}</div>@enderror
            </div>

            <div class="fg" style="margin-top:14px">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap">
                    <label for="nscDesc">2. Attractive Book Description * <span style="font-weight:600;color:var(--mut)">(Max 68 words)</span></label>
                    <div style="display:flex;align-items:center;gap:8px">
                        <span class="bdg pr" id="nscWordBadge">0 / 68 words</span>
                        <button type="button" class="btn sm sec" id="nscUseDefaultDesc">Use story summary</button>
                    </div>
                </div>
                <textarea id="nscDesc" name="description" rows="4" maxlength="1200" required placeholder="Write an intriguing, persuasive hook (up to 68 words) that convinces readers to click and read the new chapters...">{{ $initDesc }}</textarea>
                <small id="nscWordHint">Maximum <strong>68 words</strong>. Appears right below the story title on the homepage.</small>
                <div class="err" id="nscWordErr" style="display:none"></div>
                @error('description')<div class="err">{{ $message }}</div>@enderror
            </div>

            <div class="fg" style="margin-top:16px">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:8px">
                    <label style="margin:0">3. Choose Chapters (Up to 3 at once) *</label>
                    <span class="bdg pr" id="nscCountBadge">0 / 3 chosen</span>
                </div>

                <div id="nscChapterSlots" class="nsc-slots"></div>

                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:10px">
                    <button type="button" class="btn sm soft" id="nscAddSlotBtn">+ Add Another Chapter (up to 3)</button>
                    <small id="nscLimitHint" style="color:var(--mut);margin:0">Select 1, 2, or 3 chapters from the dropdown input(s) above.</small>
                </div>

                @error('chapter_ids')<div class="err" style="margin-top:6px">{{ $message }}</div>@enderror
                @error('chapter_ids.*')<div class="err" style="margin-top:6px">{{ $message }}</div>@enderror
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:20px;padding-top:14px;border-top:1px solid var(--bd)">
                <button type="submit" class="btn" id="nscSaveBtn" data-busy>{!! Icons::svg('check') !!}{{ $isEditing ? 'Save Spotlight Changes' : 'Publish Spotlight to Carousel' }}</button>
            </div>
        </form>
    </div>

    {{-- Right: Live Homepage Preview --}}
    <div class="card nsc-preview-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;gap:8px;flex-wrap:wrap">
            <h4 style="margin:0">Live Homepage Preview</h4>
            @if($isEditing)
                <span class="bdg pr">Editing Existing Slide</span>
            @elseif($hasLiveSpotlight)
                <span class="bdg ok">{{ count($items) }} / {{ $maxSpotlights }} Live</span>
            @else
                <span class="bdg wr">Not Published Yet</span>
            @endif
        </div>
        <div class="nsc-live-box">
            <div class="nsc-live-left">
                <div class="nsc-live-eyebrow">NEW STORY CHAPTERS</div>
                <h3 class="nsc-live-title" id="nscPrevTitle">Choose a story</h3>
                <p class="nsc-live-desc" id="nscPrevDesc">Pick a published story and select 1 to 3 chapters to preview how this slide will appear on the homepage.</p>
            </div>
            <div class="nsc-live-right" id="nscPrevChapters"></div>
        </div>
    </div>
</div>
@endif

<style>
.nsc-pub-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.nsc-pub-row {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 14px 16px;
    border-radius: 12px;
    border: 1.5px solid var(--bd);
    background: var(--bg);
    transition: border-color .16s ease, box-shadow .16s ease;
}
.nsc-pub-row.is-editing {
    border-color: var(--pri);
    box-shadow: 0 0 0 3px var(--pri-soft);
}
.nsc-pub-slot {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 68px;
    padding: 6px 10px;
    border-radius: 9px;
    background: rgba(230, 0, 0, .1);
    color: #DC2626;
    font-size: 12px;
    font-weight: 800;
    flex-shrink: 0;
}
.nsc-pub-info {
    flex: 1;
    min-width: 0;
}
.nsc-pub-title {
    font-size: 15px;
    font-weight: 800;
    color: var(--tx);
    margin-bottom: 4px;
}
.nsc-pub-desc {
    margin: 0 0 8px;
    font-size: 13px;
    color: var(--mut);
    line-height: 1.45;
}
.nsc-pub-chaps {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}
.nsc-pub-pill {
    display: inline-flex;
    align-items: center;
    padding: 3px 9px;
    border-radius: 999px;
    background: var(--card);
    border: 1px solid var(--bd);
    font-size: 11.5px;
    font-weight: 700;
    color: var(--tx);
}
.nsc-pub-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}
.nsc-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
    gap: 20px;
    align-items: start;
}
.nsc-slots {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.nsc-slot-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border: 1.5px solid var(--bd);
    border-radius: 10px;
    background: var(--card);
    transition: border-color .16s ease, box-shadow .16s ease;
}
.nsc-slot-row:focus-within {
    border-color: #E60000;
    box-shadow: 0 0 0 3px rgba(230, 0, 0, .08);
}
.nsc-slot-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 78px;
    padding: 5px 10px;
    border-radius: 8px;
    background: rgba(230, 0, 0, .08);
    color: #DC2626;
    font-size: 11.5px;
    font-weight: 800;
    flex-shrink: 0;
}
.nsc-slot-select {
    flex: 1;
    min-width: 0;
    width: 100%;
    padding: 9px 12px;
    border-radius: 8px;
    border: 1px solid var(--bd);
    background: var(--bg);
    color: var(--tx);
    font: inherit;
    font-size: 13.5px;
}
.nsc-slot-remove {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 8px;
    border: 1px solid rgba(220, 38, 38, .25);
    background: rgba(220, 38, 38, .06);
    color: #DC2626;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    flex-shrink: 0;
    transition: background .15s ease, color .15s ease;
}
.nsc-slot-remove:hover {
    background: #DC2626;
    color: #ffffff;
}
.nsc-live-box {
    background: #F4F5F7;
    border: 1px solid #E5E7EB;
    border-radius: 14px;
    padding: 24px 20px;
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 20px;
    color: #111827;
}
.nsc-live-eyebrow {
    color: #E60000;
    font-size: 11.5px;
    font-weight: 800;
    letter-spacing: .12em;
    text-transform: uppercase;
    margin-bottom: 6px;
}
.nsc-live-title {
    margin: 0 0 10px;
    font-size: 24px;
    font-weight: 800;
    color: #111827;
    line-height: 1.2;
}
.nsc-live-desc {
    margin: 0;
    font-size: 14.5px;
    line-height: 1.65;
    color: #4B5563;
}
.nsc-live-right {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.nsc-prev-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 15px;
    border-radius: 12px;
    background: #ffffff;
    border: 1px solid #E5E7EB;
    box-shadow: 0 2px 8px rgba(15, 23, 42, .05);
}
.nsc-prev-num {
    width: 44px;
    height: 32px;
    border-radius: 9px;
    background: #FEF2F2;
    color: #E60000;
    font-size: 12px;
    font-weight: 800;
    display: grid;
    place-items: center;
    flex-shrink: 0;
}
.nsc-prev-title {
    flex: 1;
    min-width: 0;
    font-size: 13.5px;
    font-weight: 700;
    color: #111827;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.nsc-prev-new {
    padding: 3px 9px;
    border-radius: 999px;
    background: linear-gradient(135deg, #E60000, #B91C1C);
    color: #fff;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    flex-shrink: 0;
}
@media (max-width: 960px) {
    .nsc-grid {
        grid-template-columns: minmax(0, 1fr);
    }
    .nsc-pub-row {
        flex-direction: column;
    }
}
@media (max-width: 540px) {
    .nsc-slot-row {
        flex-wrap: wrap;
    }
    .nsc-slot-badge {
        min-width: auto;
    }
}
</style>

@push('scripts')
<script>
(function () {
    // SweetAlert2 confirmation for "Remove All from Homepage"
    var clearBtn = document.getElementById('nscClearBtn');
    var clearForm = document.getElementById('nscClearForm');
    if (clearBtn && clearForm) {
        clearBtn.addEventListener('click', function () {
            if (typeof window.Swal !== 'undefined') {
                Swal.fire({
                    title: 'Remove All from Homepage?',
                    text: 'This will remove all published New Story Chapters spotlights from the homepage carousel.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Delete',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#DC2626',
                    cancelButtonColor: '#6B7280',
                    reverseButtons: true,
                    focusCancel: true
                }).then(function (res) {
                    if (res.isConfirmed) clearForm.submit();
                });
            } else {
                clearForm.submit();
            }
        });
    }

    // SweetAlert2 confirmation for deleting a single spotlight slide
    document.querySelectorAll('.nsc-del-one-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = btn.closest('form');
            var stTitle = btn.getAttribute('data-title') || 'this spotlight';
            if (!form) return;
            if (typeof window.Swal !== 'undefined') {
                Swal.fire({
                    title: 'Delete spotlight?',
                    text: 'Remove "' + stTitle + '" from the homepage New Story Chapters carousel?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Delete',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#DC2626',
                    cancelButtonColor: '#6B7280',
                    reverseButtons: true,
                    focusCancel: true
                }).then(function (res) {
                    if (res.isConfirmed) form.submit();
                });
            } else {
                form.submit();
            }
        });
    });

    var sel = document.getElementById('nscStorySelect');
    if (!sel) return;

    var CATALOG = @json($catalog);
    var savedKey = @json($isEditing ? ($editingItem['story_key'] ?? '') : '');
    var savedDesc = @json($isEditing ? ($editingItem['description'] ?? '') : '');
    var initialSlots = @json($initChapterIds).map(Number);

    var descEl = document.getElementById('nscDesc');
    var wordBadge = document.getElementById('nscWordBadge');
    var wordErr = document.getElementById('nscWordErr');
    var saveBtn = document.getElementById('nscSaveBtn');
    var nscForm = document.getElementById('nscForm');
    var MAX_WORDS = 68;

    function countWords(txt) {
        var cleaned = String(txt || '').trim();
        return cleaned ? cleaned.split(/\s+/).length : 0;
    }

    function trimToMaxWords(txt, limit) {
        var words = String(txt || '').trim().split(/\s+/).filter(Boolean);
        if (words.length <= limit) return String(txt || '').trim();
        return words.slice(0, limit).join(' ');
    }

    function updateWordCount() {
        var wc = countWords(descEl ? descEl.value : '');
        var over = wc > MAX_WORDS;
        if (wordBadge) {
            wordBadge.textContent = wc + ' / ' + MAX_WORDS + ' words';
            wordBadge.className = over ? 'bdg er' : (wc > 0 ? 'bdg ok' : 'bdg pr');
        }
        if (wordErr) {
            if (over) {
                wordErr.textContent = 'Description is ' + wc + ' words — please shorten to ' + MAX_WORDS + ' words or fewer before submitting.';
                wordErr.style.display = 'block';
            } else {
                wordErr.textContent = '';
                wordErr.style.display = 'none';
            }
        }
        if (descEl) descEl.classList.toggle('bad', over);
        if (saveBtn) saveBtn.disabled = over;
        return !over;
    }

    if (nscForm) {
        nscForm.addEventListener('submit', function (e) {
            if (!updateWordCount()) {
                e.preventDefault();
                if (descEl) descEl.focus();
            }
        });
    }

    var slotsEl = document.getElementById('nscChapterSlots');
    var addBtn = document.getElementById('nscAddSlotBtn');
    var countEl = document.getElementById('nscCountBadge');
    var defBtn = document.getElementById('nscUseDefaultDesc');
    var prevTitle = document.getElementById('nscPrevTitle');
    var prevDesc = document.getElementById('nscPrevDesc');
    var prevChaps = document.getElementById('nscPrevChapters');

    // Maintain 1 to 3 dropdown slots (empty string = unselected, NEVER auto-filled)
    var slotValues = initialSlots.length ? initialSlots.slice(0, 3).map(String) : [''];

    function currentStory() {
        return CATALOG[sel.value] || null;
    }

    function maxAllowedSlots(st) {
        if (!st || !st.chapters.length) return 1;
        return Math.min(3, st.chapters.length);
    }

    function syncPreview() {
        var st = currentStory();
        if (!st) {
            prevTitle.textContent = 'Choose a story';
            prevDesc.textContent = 'Pick a published story and choose 1 to 3 chapters via the dropdown inputs to preview them here.';
            countEl.textContent = '0 / 3 chosen';
            countEl.className = 'bdg wr';
            prevChaps.innerHTML = '<div style="font-size:13px;color:#6B7280;padding:12px;border:1px dashed #D1D5DB;border-radius:10px;text-align:center">Choose a story and chapter(s) on the left to preview them here.</div>';
            return;
        }

        prevTitle.textContent = st.title;
        prevDesc.textContent = (descEl.value || '').trim() || st.default_description || 'Write an attractive description to invite readers in.';

        var chosenIds = slotValues.map(Number).filter(function (n) { return n > 0; });
        countEl.textContent = chosenIds.length + ' / 3 chosen';
        countEl.className = chosenIds.length > 0 ? 'bdg ok' : 'bdg wr';

        prevChaps.innerHTML = '';
        if (!chosenIds.length) {
            prevChaps.innerHTML = '<div style="font-size:13px;color:#6B7280;padding:12px;border:1px dashed #D1D5DB;border-radius:10px;text-align:center">Select 1 to 3 chapters from the dropdown(s) on the left to preview them here.</div>';
            return;
        }

        chosenIds.forEach(function (cid) {
            var ch = st.chapters.find(function (c) { return Number(c.id) === cid; });
            if (!ch) return;
            var row = document.createElement('div');
            row.className = 'nsc-prev-item';
            row.innerHTML =
                '<span class="nsc-prev-num">Ch ' + ch.chapter_no + '</span>' +
                '<span class="nsc-prev-title"></span>' +
                '<span class="nsc-prev-new">NEW</span>';
            row.querySelector('.nsc-prev-title').textContent = ch.title;
            prevChaps.appendChild(row);
        });
    }

    function renderSlots() {
        var st = currentStory();
        slotsEl.innerHTML = '';

        if (!st) {
            var emptyRow = document.createElement('div');
            emptyRow.className = 'nsc-slot-row';
            emptyRow.innerHTML =
                '<span class="nsc-slot-badge">Chapter 1</span>' +
                '<select class="nsc-slot-select" disabled><option value="">-- First choose a published story above --</option></select>';
            slotsEl.appendChild(emptyRow);
            if (addBtn) addBtn.style.display = 'none';
            syncPreview();
            return;
        }

        var maxSlots = maxAllowedSlots(st);
        if (slotValues.length > maxSlots) {
            slotValues = slotValues.slice(0, maxSlots);
        }
        if (!slotValues.length) {
            slotValues = [''];
        }

        slotValues.forEach(function (val, idx) {
            var row = document.createElement('div');
            row.className = 'nsc-slot-row';

            var badge = document.createElement('span');
            badge.className = 'nsc-slot-badge';
            badge.textContent = 'Chapter ' + (idx + 1);
            row.appendChild(badge);

            var select = document.createElement('select');
            select.className = 'nsc-slot-select';
            select.name = 'chapter_ids[]';
            select.setAttribute('aria-label', 'Choose chapter ' + (idx + 1));
            if (idx === 0) select.required = true;

            var ph = document.createElement('option');
            ph.value = '';
            ph.textContent = '-- Choose a chapter --';
            select.appendChild(ph);

            var takenByOthers = slotValues.filter(function (v, i) { return i !== idx && v !== ''; });

            st.chapters.forEach(function (ch) {
                var opt = document.createElement('option');
                opt.value = String(ch.id);
                opt.textContent = 'Ch ' + ch.chapter_no + ' — ' + ch.title + (ch.date ? (' (' + ch.date + ')') : '');
                if (String(ch.id) === String(val)) {
                    opt.selected = true;
                } else if (takenByOthers.indexOf(String(ch.id)) !== -1) {
                    opt.disabled = true;
                }
                select.appendChild(opt);
            });

            select.addEventListener('change', function () {
                slotValues[idx] = select.value;
                renderSlots();
            });
            row.appendChild(select);

            if (idx > 0) {
                var rm = document.createElement('button');
                rm.type = 'button';
                rm.className = 'nsc-slot-remove';
                rm.title = 'Remove chapter slot';
                rm.setAttribute('aria-label', 'Remove chapter ' + (idx + 1));
                rm.textContent = '×';
                rm.addEventListener('click', function () {
                    slotValues.splice(idx, 1);
                    renderSlots();
                });
                row.appendChild(rm);
            }

            slotsEl.appendChild(row);
        });

        if (addBtn) {
            var canAdd = slotValues.length < maxSlots;
            addBtn.style.display = canAdd ? '' : 'none';
        }
        syncPreview();
    }

    sel.addEventListener('change', function () {
        var st = currentStory();
        if (st) {
            var nextDesc = (st.key === savedKey && savedDesc) ? savedDesc : (st.default_description || '');
            descEl.value = trimToMaxWords(nextDesc, MAX_WORDS);
            slotValues = [''];
        } else {
            descEl.value = '';
            slotValues = [''];
        }
        updateWordCount();
        renderSlots();
    });

    if (addBtn) {
        addBtn.addEventListener('click', function () {
            var st = currentStory();
            if (!st) return;
            if (slotValues.length < maxAllowedSlots(st)) {
                slotValues.push('');
                renderSlots();
            }
        });
    }

    descEl.addEventListener('input', function () {
        updateWordCount();
        syncPreview();
    });

    if (defBtn) {
        defBtn.addEventListener('click', function () {
            var st = currentStory();
            if (st) {
                descEl.value = trimToMaxWords(st.default_description || '', MAX_WORDS);
                updateWordCount();
                syncPreview();
            }
        });
    }

    updateWordCount();
    renderSlots();
})();
</script>
@endpush
@endsection

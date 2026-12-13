@extends('nahau-admin.layout')
@section('title', 'New Story Chapters')
@section('content')
@php
    use App\Nahau\Icons;
    $initKey = (string) old('story_key', $selectedKey);
    $initDesc = (string) old('description', ($initKey !== '' && $saved['story_key'] === $initKey && $saved['description'] !== '')
        ? $saved['description']
        : ($initKey !== '' ? ($catalog[$initKey]['default_description'] ?? '') : ''));
    $rawInitChapters = old('chapter_ids', $prefillChapterIds ?? []);
    $initChapterIds = array_values(array_slice(array_filter(array_map('intval', (array) $rawInitChapters), fn ($id) => $id > 0), 0, 3));
    $hasLiveSpotlight = $saved['story_key'] !== '' && !empty($saved['chapter_ids']);
@endphp

<div class="ph rise">
    <div>
        <h2>New Story Chapters</h2>
        <p>Manually choose a published story and select <strong>1 to 3 chapters</strong> via dropdowns to feature on the homepage with a live <strong>NEW</strong> badge.</p>
    </div>
    <div class="sp"></div>
    @if($hasLiveSpotlight)
        <form method="post" action="{{ route('sectioneditor.newchapters.clear') }}" id="nscClearForm" style="display:inline">
            @csrf @method('DELETE')
            <button type="button" id="nscClearBtn" class="btn sec" style="color:var(--red);border-color:rgba(220,38,38,.3)">
                {!! Icons::svg('trash', 'sm') !!}Remove from Homepage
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
        Loaded from Chapter Notifications — review the description and click <strong>Publish New Story Chapters</strong> to make it live on the homepage (you can also add up to 2 more chapters below).
    </div>
@endif

@if(empty($catalog))
    <div class="card rise">
        <div class="empty">
            <b>No published &amp; visible stories found yet.</b><br>
            Once the Editor-in-Chief approves and publishes a story, it will appear here for you to choose and feature its chapters.
        </div>
    </div>
@else
<div class="nsc-grid rise">
    {{-- Left: Manual Dropdown Editor Form --}}
    <div class="card">
        <form method="post" action="{{ route('sectioneditor.newchapters.update') }}" class="f" id="nscForm">
            @csrf @method('PUT')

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
                    <label for="nscDesc">2. Attractive Book Description *</label>
                    <button type="button" class="btn sm sec" id="nscUseDefaultDesc">Use story summary</button>
                </div>
                <textarea id="nscDesc" name="description" rows="4" maxlength="1200" required placeholder="Write an intriguing, persuasive hook about this story that convinces readers to click and read the new chapters...">{{ $initDesc }}</textarea>
                <small>Appears right below the story title on the homepage to entice readers into opening a chapter.</small>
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
                <button type="submit" class="btn" id="nscSaveBtn" data-busy>{!! Icons::svg('check') !!}Publish New Story Chapters</button>
            </div>
        </form>
    </div>

    {{-- Right: Live Homepage Preview --}}
    <div class="card nsc-preview-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;gap:8px;flex-wrap:wrap">
            <h4 style="margin:0">Live Homepage Preview</h4>
            @if($hasLiveSpotlight)
                <span class="bdg ok">Live on Homepage</span>
            @else
                <span class="bdg wr">Not Published Yet</span>
            @endif
        </div>
        <div class="nsc-live-box">
            <div class="nsc-live-left">
                <div class="nsc-live-eyebrow">NEW STORY CHAPTERS</div>
                <h3 class="nsc-live-title" id="nscPrevTitle">Choose a story</h3>
                <p class="nsc-live-desc" id="nscPrevDesc">Pick a published story and select 1 to 3 chapters to preview how this spotlight will appear on the homepage.</p>
            </div>
            <div class="nsc-live-right" id="nscPrevChapters"></div>
        </div>
    </div>
</div>

<style>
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
    var CATALOG = @json($catalog);
    var savedKey = @json($saved['story_key']);
    var savedDesc = @json($saved['description']);
    var initialSlots = @json($initChapterIds).map(Number);

    var sel = document.getElementById('nscStorySelect');
    var descEl = document.getElementById('nscDesc');
    var slotsEl = document.getElementById('nscChapterSlots');
    var addBtn = document.getElementById('nscAddSlotBtn');
    var countEl = document.getElementById('nscCountBadge');
    var defBtn = document.getElementById('nscUseDefaultDesc');
    var prevTitle = document.getElementById('nscPrevTitle');
    var prevDesc = document.getElementById('nscPrevDesc');
    var prevChaps = document.getElementById('nscPrevChapters');

    // Always maintain 1 to 3 dropdown slots (empty string = unselected, NEVER auto-filled)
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

            // Prevent selecting the same chapter in two slots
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
            descEl.value = (st.key === savedKey && savedDesc) ? savedDesc : (st.default_description || '');
            // Reset chapter dropdowns cleanly — NEVER auto-add chapters on story switch
            slotValues = [''];
        } else {
            descEl.value = '';
            slotValues = [''];
        }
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

    descEl.addEventListener('input', syncPreview);

    if (defBtn) {
        defBtn.addEventListener('click', function () {
            var st = currentStory();
            if (st) {
                descEl.value = st.default_description || '';
                syncPreview();
            }
        });
    }

    var clearBtn = document.getElementById('nscClearBtn');
    var clearForm = document.getElementById('nscClearForm');
    if (clearBtn && clearForm) {
        clearBtn.addEventListener('click', function () {
            if (typeof window.Swal !== 'undefined') {
                Swal.fire({
                    title: 'Remove from Homepage?',
                    text: 'This will remove the current New Story Chapters spotlight from the homepage. You can publish another story anytime.',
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

    renderSlots();
})();
</script>
@endpush
@endif
@endsection

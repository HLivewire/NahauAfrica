@extends('nahau-admin.layout')
@section('title', 'New Story Chapters')
@section('content')
@php
    use App\Nahau\Icons;
    $initKey = old('story_key', $selectedKey);
    $initDesc = old('description', ($saved['story_key'] === $initKey && $saved['description'] !== '')
        ? $saved['description']
        : ($catalog[$initKey]['default_description'] ?? ''));
    $initChapterIds = array_map('intval', (array) old('chapter_ids', ($saved['story_key'] === $initKey ? $saved['chapter_ids'] : [])));
@endphp

<div class="ph rise">
    <div>
        <h2>New Story Chapters</h2>
        <p>Highlight a published story and feature up to <strong>3 chapters at once</strong> with a live <strong>NEW</strong> badge on the homepage.</p>
    </div>
    <div class="sp"></div>
    <a class="btn sec" href="{{ nroute('home') }}#new-story-chapters" target="_blank" rel="noopener">{!! Icons::svg('eye', 'sm') !!}Preview on Homepage</a>
</div>

@if(session('success'))
    <div class="alert-soft rise" style="border-color:var(--grn);background:var(--grn-bg);color:var(--grn);font-weight:700">{{ session('success') }}</div>
@endif

@if(empty($catalog))
    <div class="card rise">
        <div class="empty">
            <b>No published &amp; visible stories found yet.</b><br>
            Once the Editor-in-Chief approves and publishes a story, it will appear here for you to feature its new chapters.
        </div>
    </div>
@else
<div class="nsc-grid rise">
    {{-- Left: Editor Form --}}
    <div class="card">
        <form method="post" action="{{ route('sectioneditor.newchapters.update') }}" class="f" id="nscForm">
            @csrf @method('PUT')

            <div class="fg">
                <label for="nscStorySelect">1. Choose Published Story *</label>
                <select id="nscStorySelect" name="story_key" required>
                    @foreach($catalog as $key => $st)
                        <option value="{{ $key }}" @selected($initKey === $key)>
                            {{ $st['title'] }} ({{ $st['section'] }} · {{ count($st['chapters']) }} {{ count($st['chapters']) === 1 ? 'chapter' : 'chapters' }})
                        </option>
                    @endforeach
                </select>
                <small>Only stories approved by Editor-in-Chief and visible on the site are listed here.</small>
                @error('story_key')<div class="err">{{ $message }}</div>@enderror
            </div>

            <div class="fg" style="margin-top:12px">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap">
                    <label for="nscDesc">2. Attractive Book Description *</label>
                    <button type="button" class="btn sm sec" id="nscUseDefaultDesc">Use story summary</button>
                </div>
                <textarea id="nscDesc" name="description" rows="4" maxlength="1200" required placeholder="Write an intriguing, persuasive hook about this story that convinces readers to click and read the new chapters...">{{ $initDesc }}</textarea>
                <small>Appears right below the story title on the homepage to entice readers into opening a chapter.</small>
                @error('description')<div class="err">{{ $message }}</div>@enderror
            </div>

            <div class="fg" style="margin-top:14px">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:6px">
                    <label style="margin:0">3. Choose Chapters to Feature (Add up to 3 at once) *</label>
                    <div style="display:flex;align-items:center;gap:8px">
                        <span class="bdg pr" id="nscCountBadge">0 / 3 selected</span>
                        <button type="button" class="btn sm soft" id="nscPickLatest3">Select 3 Latest</button>
                    </div>
                </div>
                <div id="nscChapterList" class="nsc-chap-picker"></div>
                <small id="nscLimitHint" style="color:var(--mut)">Pick 1, 2, or 3 chapters from the selected story. They appear on the right side with a premium <strong>NEW</strong> badge.</small>
                @error('chapter_ids')<div class="err">{{ $message }}</div>@enderror
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:18px;padding-top:14px;border-top:1px solid var(--bd)">
                <button type="submit" class="btn" id="nscSaveBtn" data-busy>{!! Icons::svg('check') !!}Publish New Story Chapters</button>
            </div>
        </form>
    </div>

    {{-- Right: Live Homepage Preview --}}
    <div class="card nsc-preview-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
            <h4 style="margin:0">Live Homepage Preview</h4>
            <span class="bdg ok">Matches Homepage UI</span>
        </div>
        <div class="nsc-live-box">
            <div class="nsc-live-left">
                <div class="nsc-live-eyebrow">NEW STORY CHAPTERS</div>
                <h3 class="nsc-live-title" id="nscPrevTitle">—</h3>
                <p class="nsc-live-desc" id="nscPrevDesc">—</p>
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
.nsc-chap-picker {
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-height: 300px;
    overflow-y: auto;
    padding: 4px 2px;
}
.nsc-ch-opt {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 14px;
    border: 1.5px solid var(--bd);
    border-radius: 10px;
    background: var(--card);
    cursor: pointer;
    transition: border-color .18s ease, background .18s ease, box-shadow .18s ease;
}
.nsc-ch-opt:hover {
    border-color: var(--pri);
    background: var(--hov);
}
.nsc-ch-opt.is-checked {
    border-color: #E60000;
    background: rgba(230, 0, 0, .04);
    box-shadow: 0 2px 8px rgba(230, 0, 0, .08);
}
.nsc-ch-opt.is-disabled {
    opacity: .5;
    cursor: not-allowed;
}
.nsc-ch-opt input[type="checkbox"] {
    width: 17px;
    height: 17px;
    accent-color: #E60000;
    flex-shrink: 0;
}
.nsc-ch-num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 44px;
    height: 24px;
    padding: 0 8px;
    border-radius: 999px;
    background: var(--hov);
    color: var(--tx);
    font-size: 11.5px;
    font-weight: 800;
    flex-shrink: 0;
}
.nsc-ch-meta {
    min-width: 0;
    flex: 1;
}
.nsc-ch-meta b {
    display: block;
    font-size: 13.5px;
    color: var(--tx);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.nsc-ch-meta small {
    color: var(--mut);
    font-size: 11.5px;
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
    width: 30px;
    height: 30px;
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
</style>

@push('scripts')
<script>
(function () {
    var CATALOG = @json($catalog);
    var savedKey = @json($saved['story_key']);
    var savedDesc = @json($saved['description']);
    var selectedIds = @json($initChapterIds).map(Number);

    var sel = document.getElementById('nscStorySelect');
    var descEl = document.getElementById('nscDesc');
    var listEl = document.getElementById('nscChapterList');
    var countEl = document.getElementById('nscCountBadge');
    var pick3Btn = document.getElementById('nscPickLatest3');
    var defBtn = document.getElementById('nscUseDefaultDesc');
    var prevTitle = document.getElementById('nscPrevTitle');
    var prevDesc = document.getElementById('nscPrevDesc');
    var prevChaps = document.getElementById('nscPrevChapters');

    function currentStory() {
        return CATALOG[sel.value] || null;
    }

    function updatePreview() {
        var st = currentStory();
        if (!st) return;
        prevTitle.textContent = st.title;
        prevDesc.textContent = (descEl.value || '').trim() || st.default_description || 'Write an attractive description to invite readers in.';

        var checked = Array.prototype.slice.call(listEl.querySelectorAll('input[name="chapter_ids[]"]:checked')).map(function (c) { return Number(c.value); });
        countEl.textContent = checked.length + ' / 3 selected';
        countEl.className = checked.length > 0 ? 'bdg ok' : 'bdg wr';

        listEl.querySelectorAll('.nsc-ch-opt').forEach(function (lbl) {
            var cb = lbl.querySelector('input[type="checkbox"]');
            var isOn = cb.checked;
            lbl.classList.toggle('is-checked', isOn);
            var lock = !isOn && checked.length >= 3;
            cb.disabled = lock;
            lbl.classList.toggle('is-disabled', lock);
        });

        prevChaps.innerHTML = '';
        if (!checked.length) {
            prevChaps.innerHTML = '<div style="font-size:13px;color:#6B7280;padding:12px;border:1px dashed #D1D5DB;border-radius:10px;text-align:center">Select 1 to 3 chapters on the left to preview them here.</div>';
            return;
        }
        st.chapters.forEach(function (ch) {
            if (checked.indexOf(Number(ch.id)) === -1) return;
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

    function renderChapters(autoPickDefaults) {
        var st = currentStory();
        listEl.innerHTML = '';
        if (!st || !st.chapters.length) {
            listEl.innerHTML = '<div class="empty">This story has no published chapters yet.</div>';
            updatePreview();
            return;
        }

        var activeIds = autoPickDefaults
            ? st.chapters.slice(-3).map(function (c) { return Number(c.id); })
            : selectedIds.filter(function (id) {
                return st.chapters.some(function (c) { return Number(c.id) === id; });
            });

        if (!activeIds.length && st.chapters.length) {
            activeIds = st.chapters.slice(-3).map(function (c) { return Number(c.id); });
        }

        st.chapters.forEach(function (ch) {
            var lbl = document.createElement('label');
            lbl.className = 'nsc-ch-opt';
            var isChecked = activeIds.indexOf(Number(ch.id)) !== -1;
            lbl.innerHTML =
                '<input type="checkbox" name="chapter_ids[]" value="' + ch.id + '"' + (isChecked ? ' checked' : '') + '>' +
                '<span class="nsc-ch-num">Ch ' + ch.chapter_no + '</span>' +
                '<span class="nsc-ch-meta"><b></b><small></small></span>';
            lbl.querySelector('b').textContent = ch.title;
            lbl.querySelector('small').textContent = ch.date ? ('Published ' + ch.date) : 'Published chapter';
            lbl.querySelector('input').addEventListener('change', updatePreview);
            listEl.appendChild(lbl);
        });
        updatePreview();
    }

    sel.addEventListener('change', function () {
        var st = currentStory();
        if (st) {
            descEl.value = (st.key === savedKey && savedDesc) ? savedDesc : (st.default_description || '');
        }
        renderChapters(true);
    });

    descEl.addEventListener('input', updatePreview);

    if (defBtn) {
        defBtn.addEventListener('click', function () {
            var st = currentStory();
            if (st) {
                descEl.value = st.default_description || '';
                updatePreview();
            }
        });
    }

    if (pick3Btn) {
        pick3Btn.addEventListener('click', function () {
            var st = currentStory();
            if (!st) return;
            var latest3 = st.chapters.slice(-3).map(function (c) { return Number(c.id); });
            listEl.querySelectorAll('input[name="chapter_ids[]"]').forEach(function (cb) {
                cb.disabled = false;
                cb.checked = latest3.indexOf(Number(cb.value)) !== -1;
            });
            updatePreview();
        });
    }

    renderChapters(false);
})();
</script>
@endpush
@endif
@endsection

@extends('nahau-admin.layout')
@section('title', 'Translate: ' . $bookTitle)
@section('content')
@php
    use App\Nahau\Icons;
    use App\Models\NahauChapterTranslation;
    $origLangLabel = NahauChapterTranslation::languageLabel($origLang);
    $readerUrl = $activeChapter->slug ? nroute('read', ['slug' => $activeChapter->slug]) : null;
@endphp

<style>
.tr-head-card{display:flex;align-items:center;gap:16px;flex-wrap:wrap;padding:18px 20px;margin-bottom:18px}
.tr-cover{width:54px;height:74px;border-radius:8px;object-fit:cover;border:1px solid var(--bd);flex:none}
.tr-ch-bar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px}
.tr-ch-pill{display:inline-flex;align-items:center;gap:7px;padding:8px 14px;border-radius:999px;border:1px solid var(--bd);background:var(--card);color:var(--ink);font-weight:700;font-size:13px;text-decoration:none;transition:all .15s ease}
.tr-ch-pill:hover{border-color:var(--pri);color:var(--pri)}
.tr-ch-pill.is-active{background:var(--pri);border-color:var(--pri);color:#fff}
.tr-ch-dot{width:7px;height:7px;border-radius:50%;background:#16a34a;display:inline-block}
.tr-ch-pill.is-active .tr-ch-dot{background:#bbf7d0}
.tr-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:20px}
@media (max-width: 960px){.tr-grid{grid-template-columns:1fr}}
.tr-orig-body{max-height:460px;overflow-y:auto;padding:16px;border-radius:10px;background:var(--bg);border:1px solid var(--bd);font-size:14.5px;line-height:1.75;color:var(--ink)}
.tr-orig-body p{margin:0 0 12px}
.tr-input{width:100%;padding:10px 14px;border:1px solid var(--bd);border-radius:10px;background:var(--bg);color:var(--ink);font:inherit;font-size:15px}
.tr-input:focus{outline:none;border-color:var(--pri);box-shadow:0 0 0 3px rgba(56,116,255,.15)}
.tr-textarea{width:100%;min-height:360px;padding:14px;border:1px solid var(--bd);border-radius:10px;background:var(--bg);color:var(--ink);font:inherit;font-size:14.5px;line-height:1.7;resize:vertical}
.tr-textarea:focus{outline:none;border-color:var(--pri);box-shadow:0 0 0 3px rgba(56,116,255,.15)}
.tr-lang-pills{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.tr-lang-pill{display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:999px;border:1px solid var(--bd);background:var(--bg);color:var(--ink);font-weight:700;font-size:12.5px;cursor:pointer;transition:all .15s ease}
.tr-lang-pill.is-active{background:#111827;border-color:#111827;color:#fff}
[data-theme="dark"] .tr-lang-pill.is-active{background:var(--pri);border-color:var(--pri)}
.tr-audio-card{padding:22px 24px}
.tr-audio-controls{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:14px}
.tr-preview-box{margin-top:16px;padding:16px 18px;border-radius:12px;background:var(--bg);border:1px solid var(--bd)}
.tr-preview-player{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:14px}
.tr-play-btn{width:44px;height:44px;border-radius:50%;border:none;background:#dc2626;color:#fff;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;flex:none;box-shadow:0 4px 12px rgba(220,38,38,.28);transition:transform .15s ease,background .15s ease}
.tr-play-btn:hover{transform:scale(1.05);background:#b91c1c}
.tr-scrub-wrap{flex:1;min-width:180px;display:flex;flex-direction:column;gap:5px}
.tr-scrub{width:100%;accent-color:#dc2626;cursor:pointer}
.tr-time-row{display:flex;justify-content:space-between;font-size:12px;color:var(--mut);font-weight:600}
.tr-sync-text{max-height:190px;overflow-y:auto;padding:14px;border-radius:10px;background:var(--card);border:1px solid var(--bd);font-size:15px;line-height:1.8;color:var(--ink)}
.tr-w{border-radius:4px;padding:0 1px;transition:background-color .12s ease,color .12s ease;cursor:pointer}
.tr-w.is-lit{background-color:rgba(220,38,38,.15);color:#b94a48;box-shadow:0 0 0 2px rgba(220,38,38,.08)}
.tr-btn-spin{display:none;width:15px;height:15px;border-radius:50%;border:2px solid rgba(255,255,255,.35);border-top-color:#fff;animation:trSpin .7s linear infinite}
.btn.is-busy .tr-btn-lbl{display:none}
.btn.is-busy .tr-btn-spin{display:inline-block}
@keyframes trSpin{to{transform:rotate(360deg)}}
</style>

<div class="ph rise">
    <div>
        <h2>Translation &amp; Audio Studio</h2>
        <p>Translate each chapter and generate, test, and publish synchronized chapter audio.</p>
    </div>
    <div class="sp"></div>
    <a class="btn sec" href="{{ route('translator.stories.index') }}">← All Stories</a>
    @if($readerUrl)
        <a class="btn soft" href="{{ $readerUrl }}" target="_blank" rel="noopener">{!! Icons::svg('eye', 'sm') !!}Preview in Reader</a>
    @endif
</div>

{{-- Story Banner --}}
<div class="card tr-head-card rise">
    @if($cover)
        <img src="{{ $cover }}" alt="" class="tr-cover">
    @endif
    <div style="min-width:0;flex:1">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px">
            <span class="bdg">{{ $sectionName }}</span>
            <span class="bdg {{ $origLang === 'sw' ? 'sw' : 'en' }}">Original: {{ $origLangLabel }}</span>
        </div>
        <h3 style="margin:0;font-size:20px;font-weight:800">{{ $bookTitle }}</h3>
        <p style="margin:2px 0 0;color:var(--mut);font-size:13px">by {{ $authorName }} · {{ $chapters->count() }} {{ $chapters->count() === 1 ? 'chapter' : 'chapters' }}</p>
    </div>
</div>

{{-- Chapter Selector Pills --}}
<div class="tr-ch-bar rise" role="tablist" aria-label="Chapters">
    @foreach($chapters as $ch)
        @php
            $isCur = (int) $ch->id === (int) $activeChapter->id;
            $hasPubTr = collect($transMap[$ch->id] ?? [])->contains(fn ($t) => ($t['status'] ?? '') === 'published');
            $hasPubAu = collect($audioMap[$ch->id] ?? [])->contains(fn ($a) => ($a['status'] ?? '') === 'published');
        @endphp
        <a href="{{ route('translator.stories.show', ['news' => $bookId, 'chapter' => $ch->id]) }}"
           class="tr-ch-pill {{ $isCur ? 'is-active' : '' }}">
            <span>Ch {{ $ch->chapter_no ?: $loop->iteration }}: {{ \Illuminate\Support\Str::limit($ch->title, 34) }}</span>
            @if($hasPubTr)
                <span class="tr-ch-dot" title="Published translation"></span>
            @endif
            @if($hasPubAu)
                <span title="Published audio" style="font-size:12px">🎧</span>
            @endif
        </a>
    @endforeach
</div>

{{-- Side-by-side Chapter Translation Workspace --}}
<div class="tr-grid rise">
    {{-- Original Chapter Reference --}}
    <div class="card" style="padding:20px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px">
            <div>
                <h4 style="margin:0">Original Chapter ({{ $origLangLabel }})</h4>
                <p class="sub-t" style="margin:2px 0 0">Read-only source text for reference</p>
            </div>
            <span class="bdg {{ $origLang === 'sw' ? 'sw' : 'en' }}">{{ strtoupper($origLang) }}</span>
        </div>
        <div style="font-weight:800;font-size:16px;margin-bottom:10px;padding:10px 14px;border-radius:10px;background:var(--bg);border:1px solid var(--bd)">
            {{ $activeChapter->title }}
        </div>
        <div class="tr-orig-body" id="trOrigBody">
            @if(preg_match('/<(p|div|h[1-6]|blockquote|figure)\b/i', (string) $activeChapter->description))
                {!! nclean($activeChapter->description) !!}
            @else
                @foreach(preg_split('/\R{2,}|\R/', trim((string) $activeChapter->description)) ?: [] as $para)
                    @if(trim($para) !== '')
                        <p>{{ trim($para) }}</p>
                    @endif
                @endforeach
            @endif
        </div>
    </div>

    {{-- Target Language Translation Editor --}}
    <div class="card" style="padding:20px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px">
            <div>
                <h4 style="margin:0">Translate Chapter</h4>
                <p class="sub-t" style="margin:2px 0 0">Published languages appear automatically in Reader Settings</p>
            </div>
            <span id="trStatusBadge" class="bdg">Not started</span>
        </div>

        <div class="tr-lang-pills" id="trLangPills">
            @foreach($languages as $code => $lm)
                @if($code !== $origLang)
                    @php
                        $st = $activeTranslations[$code]['status'] ?? null;
                    @endphp
                    <button type="button"
                            class="tr-lang-pill {{ $code === $defaultTargetLang ? 'is-active' : '' }}"
                            data-tr-lang="{{ $code }}">
                        <span>{{ $lm['name'] }}</span>
                        @if($st === 'published')
                            <span style="color:#22c55e">●</span>
                        @elseif($st === 'draft')
                            <span style="color:#f59e0b">●</span>
                        @endif
                    </button>
                @endif
            @endforeach
        </div>

        <form id="trTranslationForm">
            <div style="margin-bottom:12px">
                <label for="trTitleInput" style="display:block;font-size:12.5px;font-weight:700;margin-bottom:5px">Translated Chapter Title</label>
                <input id="trTitleInput" type="text" class="tr-input" maxlength="255" placeholder="Enter translated chapter title…" required>
            </div>
            <div style="margin-bottom:14px">
                <label for="trBodyInput" style="display:block;font-size:12.5px;font-weight:700;margin-bottom:5px">Translated Chapter Text</label>
                <textarea id="trBodyInput" class="tr-textarea" placeholder="Write or paste the translated chapter paragraphs here… (blank line starts a new paragraph)" required></textarea>
            </div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                <button type="button" class="btn sec" id="btnTrDraft" data-tr-action="draft">
                    <span class="tr-btn-lbl">Save Draft</span>
                    <span class="tr-btn-spin" aria-hidden="true"></span>
                </button>
                <button type="button" class="btn" id="btnTrPublish" data-tr-action="publish">
                    <span class="tr-btn-lbl">Publish Translation</span>
                    <span class="tr-btn-spin" aria-hidden="true"></span>
                </button>
                <button type="button" class="btn sm dng" id="btnTrUnpublish" data-tr-action="unpublish" style="display:none;margin-left:auto">
                    <span class="tr-btn-lbl">Unpublish</span>
                    <span class="tr-btn-spin" aria-hidden="true"></span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Chapter Audio Generator, Live Sync Test & Publish Card --}}
<div class="card tr-audio-card rise" id="trAudioSection">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
        <div>
            <h4 style="margin:0;display:flex;align-items:center;gap:8px">
                {!! Icons::svg('headphones') !!}
                <span>Chapter Audio Studio (Generate, Test &amp; Publish)</span>
            </h4>
            <p class="sub-t" style="margin:4px 0 0">Choose Kiswahili or English, generate narrated MP3 audio for this chapter, test the live word highlight preview, and publish directly beneath the chapter stats bar.</p>
        </div>
        <span id="trAudioStatusBadge" class="bdg">No audio yet</span>
    </div>

    <div class="tr-audio-controls">
        <div>
            <label for="trAudioLang" style="display:block;font-size:12px;font-weight:700;margin-bottom:4px;color:var(--mut)">Audio Language</label>
            <select id="trAudioLang" class="tr-input" style="min-width:190px;padding:9px 12px">
                @foreach($audioLanguages as $acode => $alabel)
                    <option value="{{ $acode }}" @selected($acode === $origLang)>{{ $alabel }} ({{ strtoupper($acode) }})</option>
                @endforeach
            </select>
        </div>

        <div style="align-self:flex-end;display:flex;gap:10px;flex-wrap:wrap">
            <button type="button" class="btn" id="btnGenerateAudio">
                <span class="tr-btn-lbl">{!! Icons::svg('volume', 'sm') !!}Generate Audio</span>
                <span class="tr-btn-spin" aria-hidden="true"></span>
            </button>
            <button type="button" class="btn" id="btnPublishAudio" style="display:none;background:#16a34a;border-color:#16a34a">
                <span class="tr-btn-lbl">{!! Icons::svg('check', 'sm') !!}Publish Audio</span>
                <span class="tr-btn-spin" aria-hidden="true"></span>
            </button>
            <button type="button" class="btn sec" id="btnUnpublishAudio" style="display:none">
                <span class="tr-btn-lbl">Unpublish Audio</span>
                <span class="tr-btn-spin" aria-hidden="true"></span>
            </button>
        </div>
    </div>

    <p id="trAudioHint" style="margin:10px 0 0;font-size:13px;color:var(--mut)"></p>

    {{-- Live Test Audio Player + Synced Highlight Preview --}}
    <div class="tr-preview-box" id="trAudioPreviewBox" style="display:none">
        <div class="tr-preview-player">
            <button type="button" class="tr-play-btn" id="trPreviewPlayBtn" aria-label="Play / Pause test audio">
                <span id="trPreviewPlayIcon">▶</span>
            </button>
            <div class="tr-scrub-wrap">
                <input type="range" id="trPreviewScrub" class="tr-scrub" min="0" max="100" step="0.1" value="0">
                <div class="tr-time-row">
                    <span id="trPreviewCur">0:00</span>
                    <span id="trPreviewMeta" style="color:var(--ink)">Test narration &amp; word sync before publishing</span>
                    <span id="trPreviewDur">0:00</span>
                </div>
            </div>
            <audio id="trPreviewAudio" preload="metadata"></audio>
        </div>

        <div style="font-size:12px;font-weight:700;color:var(--mut);margin-bottom:6px">LIVE HIGHLIGHT PREVIEW (click any word to jump)</div>
        <div class="tr-sync-text" id="trSyncPreviewText"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const chapterId = {{ (int) $activeChapter->id }};
    const origLang = @json($origLang);
    const saveTransUrl = @json(route('translator.chapters.translation.save', $activeChapter->id));
    const genAudioUrl = @json(route('translator.chapters.audio.generate', $activeChapter->id));
    const pubAudioUrl = @json(route('translator.chapters.audio.publish', $activeChapter->id));
    const csrf = document.querySelector('meta[name=csrf-token]').content;

    const translations = @json($activeTranslations);
    const audios = @json($activeAudios);
    let currentLang = @json($defaultTargetLang);

    const langPills = Array.from(document.querySelectorAll('[data-tr-lang]'));
    const titleInput = document.getElementById('trTitleInput');
    const bodyInput = document.getElementById('trBodyInput');
    const statusBadge = document.getElementById('trStatusBadge');
    const btnDraft = document.getElementById('btnTrDraft');
    const btnPublish = document.getElementById('btnTrPublish');
    const btnUnpublish = document.getElementById('btnTrUnpublish');

    function htmlToEditableText(html) {
        if (!html) return '';
        const div = document.createElement('div');
        div.innerHTML = html.replace(/<\/p>/gi, '\n\n').replace(/<br\s*\/?>/gi, '\n');
        return (div.textContent || div.innerText || '').replace(/\n{3,}/g, '\n\n').trim();
    }

    function loadLang(lang) {
        currentLang = lang;
        langPills.forEach(p => p.classList.toggle('is-active', p.getAttribute('data-tr-lang') === lang));
        const rec = translations[lang] || null;
        titleInput.value = rec ? (rec.title || '') : '';
        bodyInput.value = rec ? htmlToEditableText(rec.description || '') : '';

        if (!rec) {
            statusBadge.textContent = 'Not started';
            statusBadge.className = 'bdg';
            btnUnpublish.style.display = 'none';
        } else if (rec.status === 'published') {
            statusBadge.textContent = 'Published · Live';
            statusBadge.className = 'bdg ok';
            btnUnpublish.style.display = '';
        } else {
            statusBadge.textContent = 'Draft saved';
            statusBadge.className = 'bdg wr';
            btnUnpublish.style.display = 'none';
        }
    }

    function updateLangPillDot(lang, status) {
        const pill = langPills.find(p => p.getAttribute('data-tr-lang') === lang);
        if (!pill) return;
        const name = pill.querySelector('span')?.textContent || lang.toUpperCase();
        const dot = status === 'published'
            ? '<span style="color:#22c55e">●</span>'
            : (status === 'draft' ? '<span style="color:#f59e0b">●</span>' : '');
        pill.innerHTML = '<span>' + name + '</span>' + dot;
    }

    langPills.forEach(p => {
        p.addEventListener('click', () => loadLang(p.getAttribute('data-tr-lang')));
    });

    async function submitTranslation(action, btn) {
        const title = titleInput.value.trim();
        const description = bodyInput.value.trim();
        if (!title || !description) {
            if (window.Swal) Swal.fire({ icon: 'warning', title: 'Missing fields', text: 'Please enter both the translated chapter title and text.' });
            return;
        }
        btn.disabled = true;
        btn.classList.add('is-busy');
        try {
            const res = await fetch(saveTransUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({
                    language: currentLang,
                    title: title,
                    description: description,
                    action: action
                })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'Could not save translation.');

            translations[currentLang] = data.translation;
            updateLangPillDot(currentLang, data.translation.status);
            loadLang(currentLang);
            refreshAudioUI();

            if (window.Swal) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 2800 });
            }
        } catch (err) {
            if (window.Swal) Swal.fire({ icon: 'error', title: 'Error', text: err.message });
        } finally {
            btn.disabled = false;
            btn.classList.remove('is-busy');
        }
    }

    [btnDraft, btnPublish, btnUnpublish].forEach(btn => {
        if (!btn) return;
        btn.addEventListener('click', () => submitTranslation(btn.getAttribute('data-tr-action'), btn));
    });

    // ---- Chapter Audio Studio (Generate, Live Sync Preview, Publish) ----
    const audioLangSel = document.getElementById('trAudioLang');
    const audioBadge = document.getElementById('trAudioStatusBadge');
    const audioHint = document.getElementById('trAudioHint');
    const btnGenAudio = document.getElementById('btnGenerateAudio');
    const btnPubAudio = document.getElementById('btnPublishAudio');
    const btnUnpubAudio = document.getElementById('btnUnpublishAudio');
    const previewBox = document.getElementById('trAudioPreviewBox');
    const audioEl = document.getElementById('trPreviewAudio');
    const playBtn = document.getElementById('trPreviewPlayBtn');
    const playIcon = document.getElementById('trPreviewPlayIcon');
    const scrubEl = document.getElementById('trPreviewScrub');
    const curEl = document.getElementById('trPreviewCur');
    const durEl = document.getElementById('trPreviewDur');
    const syncTextEl = document.getElementById('trSyncPreviewText');

    let activeCues = [];
    let rafId = null;
    let litIdx = -1;

    function fmtTime(sec) {
        sec = Math.max(0, Math.floor(sec || 0));
        const m = Math.floor(sec / 60);
        const s = sec % 60;
        return m + ':' + (s < 10 ? '0' : '') + s;
    }

    function stopPreviewAudio() {
        if (!audioEl.paused) audioEl.pause();
        if (rafId) { cancelAnimationFrame(rafId); rafId = null; }
        playIcon.textContent = '▶';
    }

    function renderSyncWords(cues) {
        activeCues = Array.isArray(cues) ? cues : [];
        litIdx = -1;
        syncTextEl.innerHTML = '';
        const frag = document.createDocumentFragment();
        activeCues.forEach((c, idx) => {
            const sp = document.createElement('span');
            sp.className = 'tr-w';
            sp.dataset.wi = String(idx);
            sp.textContent = c.w;
            sp.addEventListener('click', () => {
                if (audioEl.src) {
                    audioEl.currentTime = Number(c.s || 0);
                    if (audioEl.paused) audioEl.play().catch(() => {});
                }
            });
            frag.appendChild(sp);
            frag.appendChild(document.createTextNode(' '));
        });
        syncTextEl.appendChild(frag);
    }

    function tickHighlight() {
        const t = audioEl.currentTime || 0;
        const dur = audioEl.duration || (activeCues.length ? activeCues[activeCues.length - 1].e : 0);
        curEl.textContent = fmtTime(t);
        if (dur > 0) {
            scrubEl.max = dur;
            scrubEl.value = t;
            durEl.textContent = fmtTime(dur);
        }

        // Scale cue time slightly if browser decoded MP3 duration differs by a fraction
        const cueTotal = activeCues.length ? Number(activeCues[activeCues.length - 1].e || 0) : 0;
        const scale = (dur > 0 && cueTotal > 0) ? (cueTotal / dur) : 1;
        const scaledT = t * scale;

        let found = -1;
        for (let i = 0; i < activeCues.length; i++) {
            if (scaledT >= activeCues[i].s && scaledT <= activeCues[i].e) {
                found = i;
                break;
            }
            if (scaledT > activeCues[i].e) found = i;
        }
        if (found !== litIdx) {
            if (litIdx >= 0) {
                const prev = syncTextEl.querySelector('[data-wi="' + litIdx + '"]');
                if (prev) prev.classList.remove('is-lit');
            }
            litIdx = found;
            if (litIdx >= 0) {
                const cur = syncTextEl.querySelector('[data-wi="' + litIdx + '"]');
                if (cur) {
                    cur.classList.add('is-lit');
                    cur.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                }
            }
        }
        if (!audioEl.paused) {
            rafId = requestAnimationFrame(tickHighlight);
        }
    }

    function refreshAudioUI() {
        stopPreviewAudio();
        const lang = audioLangSel.value;
        const hasText = (lang === origLang) || Boolean(translations[lang]);
        const rec = audios[lang] || null;

        if (!hasText) {
            audioHint.textContent = 'Save a ' + (lang === 'sw' ? 'Kiswahili' : 'English') + ' translation above first to generate audio in that language.';
        } else if (lang === origLang) {
            audioHint.textContent = 'Audio will be generated from the original ' + (lang === 'sw' ? 'Kiswahili' : 'English') + ' chapter text.';
        } else {
            audioHint.textContent = 'Audio will be generated from your ' + (lang === 'sw' ? 'Kiswahili' : 'English') + ' chapter translation.';
        }

        if (!rec) {
            audioBadge.textContent = 'No audio yet';
            audioBadge.className = 'bdg';
            previewBox.style.display = 'none';
            btnPubAudio.style.display = 'none';
            btnUnpubAudio.style.display = 'none';
        } else {
            audioBadge.textContent = rec.status === 'published' ? 'Audio Published · Live' : 'Audio Draft · Ready to Test';
            audioBadge.className = rec.status === 'published' ? 'bdg ok' : 'bdg wr';
            previewBox.style.display = '';
            audioEl.src = rec.url;
            audioEl.load();
            curEl.textContent = '0:00';
            durEl.textContent = fmtTime(rec.duration);
            scrubEl.value = 0;
            renderSyncWords(rec.cues || []);
            btnPubAudio.style.display = rec.status === 'published' ? 'none' : '';
            btnUnpubAudio.style.display = rec.status === 'published' ? '' : 'none';
        }
    }

    audioLangSel.addEventListener('change', refreshAudioUI);

    playBtn.addEventListener('click', () => {
        if (!audioEl.src) return;
        if (audioEl.paused) {
            audioEl.play().catch(() => {});
        } else {
            audioEl.pause();
        }
    });
    audioEl.addEventListener('play', () => {
        playIcon.textContent = '❚❚';
        rafId = requestAnimationFrame(tickHighlight);
    });
    audioEl.addEventListener('pause', () => {
        playIcon.textContent = '▶';
        if (rafId) { cancelAnimationFrame(rafId); rafId = null; }
    });
    audioEl.addEventListener('ended', () => {
        playIcon.textContent = '▶';
        if (rafId) { cancelAnimationFrame(rafId); rafId = null; }
    });
    audioEl.addEventListener('loadedmetadata', () => {
        durEl.textContent = fmtTime(audioEl.duration);
        scrubEl.max = audioEl.duration || 100;
    });
    scrubEl.addEventListener('input', () => {
        audioEl.currentTime = Number(scrubEl.value || 0);
        tickHighlight();
    });

    btnGenAudio.addEventListener('click', async () => {
        const lang = audioLangSel.value;
        btnGenAudio.disabled = true;
        btnGenAudio.classList.add('is-busy');
        try {
            const res = await fetch(genAudioUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({ language: lang })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'Audio generation failed.');

            audios[lang] = data.audio;
            refreshAudioUI();
            if (window.Swal) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 3000 });
            }
        } catch (err) {
            if (window.Swal) Swal.fire({ icon: 'error', title: 'Audio Generation Failed', text: err.message });
        } finally {
            btnGenAudio.disabled = false;
            btnGenAudio.classList.remove('is-busy');
        }
    });

    async function toggleAudioPublish(publish, btn) {
        const lang = audioLangSel.value;
        btn.disabled = true;
        btn.classList.add('is-busy');
        try {
            const res = await fetch(pubAudioUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({ language: lang, publish: publish })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'Could not update audio status.');

            audios[lang] = data.audio;
            refreshAudioUI();
            if (window.Swal) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 3000 });
            }
        } catch (err) {
            if (window.Swal) Swal.fire({ icon: 'error', title: 'Error', text: err.message });
        } finally {
            btn.disabled = false;
            btn.classList.remove('is-busy');
        }
    }

    btnPubAudio.addEventListener('click', () => toggleAudioPublish(true, btnPubAudio));
    btnUnpubAudio.addEventListener('click', () => toggleAudioPublish(false, btnUnpubAudio));

    loadLang(currentLang);
    refreshAudioUI();
})();
</script>
@endpush

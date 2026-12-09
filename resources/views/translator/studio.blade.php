@extends('nahau-admin.layout')
@section('title', 'Translate: ' . $bookTitle)
@section('content')
@php
    use App\Nahau\Icons;
    use App\Models\NahauLanguage;
    $origLangLabel = NahauLanguage::label($origLang);
    $readerUrl = $activeChapter->slug ? nroute('read', ['slug' => $activeChapter->slug]) : null;
@endphp

<style>
/* Fully responsive Translation & Audio Studio across Desktop, Laptop, Tablet & Phone */
.tr-studio-root{width:100%;max-width:100%;overflow-x:clip}
.tr-head-card{display:flex;align-items:center;gap:16px;flex-wrap:wrap;padding:18px 20px;margin-bottom:18px;min-width:0;max-width:100%;overflow:hidden}
.tr-cover{width:54px;height:74px;border-radius:8px;object-fit:cover;border:1px solid var(--bd);flex:none}
.tr-ch-bar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px;max-width:100%}
.tr-ch-pill{display:inline-flex;align-items:center;gap:7px;padding:8px 14px;border-radius:999px;border:1px solid var(--bd);background:var(--card);color:var(--ink);font-weight:700;font-size:13px;text-decoration:none;transition:all .15s ease;max-width:100%;white-space:nowrap}
.tr-ch-pill:hover{border-color:var(--pri);color:var(--pri)}
.tr-ch-pill.is-active{background:var(--pri);border-color:var(--pri);color:#fff}
.tr-ch-dot{width:7px;height:7px;border-radius:50%;background:#16a34a;display:inline-block;flex:none}
.tr-ch-pill.is-active .tr-ch-dot{background:#bbf7d0}

/* Strict minmax(0, 1fr) + min-width:0 prevents wide chapter images from ever crushing the right pane */
.tr-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:18px;margin-bottom:20px;width:100%;max-width:100%}
.tr-grid > .card{min-width:0;max-width:100%;overflow:hidden;box-sizing:border-box;padding:20px}
.tr-orig-title{font-weight:800;font-size:16px;margin-bottom:10px;padding:10px 14px;border-radius:10px;background:var(--bg);border:1px solid var(--bd);overflow-wrap:anywhere}
.tr-orig-body{width:100%;max-width:100%;max-height:460px;overflow-x:hidden;overflow-y:auto;padding:16px;border-radius:10px;background:var(--bg);border:1px solid var(--bd);font-size:14.5px;line-height:1.75;color:var(--ink);overflow-wrap:anywhere;word-break:break-word;box-sizing:border-box}
.tr-orig-body p{margin:0 0 12px}
.tr-orig-body img,.tr-orig-body figure,.tr-orig-body video,.tr-orig-body iframe{max-width:100% !important;width:auto !important;height:auto !important;display:block;margin:12px auto;border-radius:10px}
.tr-orig-body figure.nx-story-img-block{margin:14px auto;text-align:center}
.tr-orig-body figcaption{font-size:12.5px;color:var(--mut);margin-top:6px;font-style:italic}

.tr-input{width:100%;max-width:100%;box-sizing:border-box;padding:10px 14px;border:1px solid var(--bd);border-radius:10px;background:var(--bg);color:var(--ink);font:inherit;font-size:15px}
.tr-input:focus{outline:none;border-color:var(--pri);box-shadow:0 0 0 3px rgba(56,116,255,.15)}
.tr-textarea{width:100%;max-width:100%;box-sizing:border-box;min-height:360px;padding:14px;border:1px solid var(--bd);border-radius:10px;background:var(--bg);color:var(--ink);font:inherit;font-size:14.5px;line-height:1.7;resize:vertical}
.tr-textarea:focus{outline:none;border-color:var(--pri);box-shadow:0 0 0 3px rgba(56,116,255,.15)}

.tr-lang-pills{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:center}
.tr-lang-pill{display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:999px;border:1px solid var(--bd);background:var(--bg);color:var(--ink);font-weight:700;font-size:12.5px;cursor:pointer;transition:all .15s ease}
.tr-lang-pill.is-active{background:#111827;border-color:#111827;color:#fff}
[data-theme="dark"] .tr-lang-pill.is-active{background:var(--pri);border-color:var(--pri)}
.tr-lang-add{border-style:dashed;color:var(--pri);border-color:var(--pri);background:var(--pri-soft)}
.tr-lang-add:hover{background:var(--pri);color:#fff}

/* Audio Studio Card (AI Generate + Custom Upload + Link & Sync Text) */
.tr-audio-card{padding:22px 24px;min-width:0;max-width:100%;overflow:hidden;box-sizing:border-box}
.tr-audio-tabs{display:inline-flex;gap:4px;padding:4px;border-radius:12px;background:var(--bg);border:1px solid var(--bd);margin-top:14px;flex-wrap:wrap}
.tr-audio-tab{border:none;background:transparent;color:var(--mut);font:700 13px inherit;padding:8px 14px;border-radius:9px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;transition:all .15s ease}
.tr-audio-tab.is-active{background:var(--card);color:var(--ink);box-shadow:0 2px 8px rgba(0,0,0,.08)}

.tr-audio-controls{display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-top:16px}
.tr-upload-zone{margin-top:14px;padding:18px;border:1.5px dashed var(--bd);border-radius:12px;background:var(--bg);display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.tr-upload-zone.is-over{border-color:var(--pri);background:var(--pri-soft)}
.tr-sync-panel{margin-top:14px;padding:16px 18px;border-radius:12px;background:linear-gradient(135deg,rgba(220,38,38,.06),rgba(56,116,255,.06));border:1px solid rgba(220,38,38,.22);display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.tr-sync-offsets{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:8px}
.tr-sync-offsets label{font-size:12px;font-weight:700;color:var(--mut);display:inline-flex;align-items:center;gap:6px}
.tr-sync-offsets input{width:76px;padding:5px 8px;border:1px solid var(--bd);border-radius:7px;background:var(--card);color:var(--ink);font:600 12.5px inherit}

.tr-preview-box{margin-top:16px;padding:16px 18px;border-radius:12px;background:var(--bg);border:1px solid var(--bd)}
.tr-preview-player{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:14px}
.tr-play-btn{width:44px;height:44px;border-radius:50%;border:none;background:#dc2626;color:#fff;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;flex:none;box-shadow:0 4px 12px rgba(220,38,38,.28);transition:transform .15s ease,background .15s ease}
.tr-play-btn:hover{transform:scale(1.05);background:#b91c1c}
.tr-scrub-wrap{flex:1;min-width:160px;display:flex;flex-direction:column;gap:5px}
.tr-scrub{width:100%;accent-color:#dc2626;cursor:pointer}
.tr-time-row{display:flex;justify-content:space-between;gap:8px;font-size:12px;color:var(--mut);font-weight:600;flex-wrap:wrap}
.tr-sync-text{max-height:200px;overflow-y:auto;padding:14px;border-radius:10px;background:var(--card);border:1px solid var(--bd);font-size:15px;line-height:1.8;color:var(--ink);overflow-wrap:anywhere}
.tr-w{border-radius:4px;padding:0 1px;transition:background-color .12s ease,color .12s ease;cursor:pointer}
.tr-w.is-lit{background-color:rgba(220,38,38,.15);color:#b85450;box-shadow:0 0 0 2px rgba(220,38,38,.08)}
.tr-btn-spin{display:none;width:15px;height:15px;border-radius:50%;border:2px solid rgba(255,255,255,.35);border-top-color:#fff;animation:trSpin .7s linear infinite}
.btn.sec .tr-btn-spin{border-color:rgba(56,116,255,.25);border-top-color:var(--pri)}
.btn.dng .tr-btn-spin{border-color:rgba(255,255,255,.35);border-top-color:#fff}
.btn.is-busy .tr-btn-lbl{display:none}
.btn.is-busy .tr-btn-spin{display:inline-block}
@keyframes trSpin{to{transform:rotate(360deg)}}

/* Add Language modal */
.tr-modal-backdrop{position:fixed;inset:0;z-index:999;background:rgba(15,23,42,.55);backdrop-filter:blur(3px);display:none;align-items:center;justify-content:center;padding:16px}
.tr-modal-backdrop.is-open{display:flex}
.tr-modal-box{width:100%;max-width:500px;background:var(--card);color:var(--ink);border:1px solid var(--bd);border-radius:16px;box-shadow:0 24px 60px rgba(0,0,0,.28);overflow:hidden}
.tr-modal-hd{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid var(--bd)}
.tr-modal-hd h3{margin:0;font-size:17px;font-weight:800}
.tr-modal-bd{padding:18px 20px;display:flex;flex-direction:column;gap:14px;max-height:74vh;overflow-y:auto}
.tr-modal-ft{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 20px;border-top:1px solid var(--bd);background:var(--bg)}
.tr-preset-grid{display:flex;flex-wrap:wrap;gap:7px}
.tr-preset-btn{border:1px solid var(--bd);background:var(--bg);color:var(--ink);border-radius:999px;padding:5px 12px;font-size:12.5px;font-weight:700;cursor:pointer}
.tr-preset-btn:hover,.tr-preset-btn.is-picked{background:var(--pri);border-color:var(--pri);color:#fff}
.tr-form-row2{display:grid;grid-template-columns:1fr 1fr;gap:12px}

/* Responsive Breakpoints */
@media (max-width: 1120px){
  .tr-grid{grid-template-columns:minmax(0,1fr)}
  .tr-orig-body{max-height:340px}
  .tr-textarea{min-height:260px}
}
@media (max-width: 680px){
  .tr-head-card{padding:14px;gap:12px}
  .tr-grid > .card,.tr-audio-card{padding:15px}
  .tr-ch-bar{flex-wrap:nowrap;overflow-x:auto;padding-bottom:6px;-webkit-overflow-scrolling:touch}
  .tr-audio-controls{flex-direction:column;align-items:stretch}
  .tr-audio-controls > div{width:100%}
  .tr-form-row2{grid-template-columns:1fr}
  .tr-sync-panel{padding:14px}
}
</style>

<div class="tr-studio-root">
<div class="ph rise">
    <div>
        <h2>Translation &amp; Audio Studio</h2>
        <p>Translate each chapter and generate or upload synchronized chapter audio.</p>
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
        <h3 style="margin:0;font-size:20px;font-weight:800;overflow-wrap:anywhere">{{ $bookTitle }}</h3>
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
                <i class="fas fa-headphones" title="Published audio" style="font-size:12px" aria-hidden="true"></i>
            @endif
        </a>
    @endforeach
</div>

{{-- Responsive Side-by-Side Chapter Translation Workspace --}}
<div class="tr-grid rise">
    {{-- Original Chapter Reference --}}
    <div class="card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px">
            <div style="min-width:0">
                <h4 style="margin:0">Original Chapter ({{ $origLangLabel }})</h4>
                <p class="sub-t" style="margin:2px 0 0">Read-only source text for reference</p>
            </div>
            <span class="bdg {{ $origLang === 'sw' ? 'sw' : 'en' }}">{{ strtoupper($origLang) }}</span>
        </div>
        <div class="tr-orig-title">{{ $activeChapter->title }}</div>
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
    <div class="card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px">
            <div style="min-width:0">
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
            <button type="button" class="tr-lang-pill tr-lang-add" id="btnStudioAddLang">+ Add Language</button>
        </div>

        <form id="trTranslationForm">
            <div id="trHiddenBanner" style="display:none;margin-bottom:12px;padding:11px 14px;border-radius:10px;background:var(--red-bg);border:1px solid rgba(220,38,38,.35);color:var(--red);font-size:13px;font-weight:700">
                <i class="fas fa-eye-slash" aria-hidden="true"></i>
                <span id="trHiddenBannerText">This translation is currently hidden by Administrator.</span>
            </div>
            @if(!empty($origImagesCount))
                <div style="margin-bottom:12px;padding:9px 12px;border-radius:9px;background:var(--pri-soft);color:var(--pri);font-size:12.5px;font-weight:700;display:flex;align-items:center;gap:8px">
                    <i class="fas fa-images" aria-hidden="true"></i>
                    <span>{{ $origImagesCount }} original chapter {{ $origImagesCount === 1 ? 'image' : 'images' }} will automatically stay in {{ $origImagesCount === 1 ? 'its' : 'their' }} exact position when you publish.</span>
                </div>
            @endif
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
            <div id="trTransFeedback" style="display:none;margin-top:12px;padding:10px 14px;border-radius:9px;font-size:13px;font-weight:700"></div>
        </form>
    </div>
</div>

{{-- Chapter Audio Studio: AI Generate OR Upload Custom Audio + Link & Sync with Chapter Text --}}
<div class="card tr-audio-card rise" id="trAudioSection">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
        <div style="min-width:0">
            <h4 style="margin:0;display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                {!! Icons::svg('headphones') !!}
                <span>Chapter Audio Studio (Generate, Upload, Sync &amp; Publish)</span>
            </h4>
            <p class="sub-t" style="margin:4px 0 0">Generate AI voice audio or upload your own recorded narration, link &amp; sync it with the chapter words for faded-red reading highlight, test it, then publish.</p>
        </div>
        <span id="trAudioStatusBadge" class="bdg">No audio yet</span>
    </div>

    <div id="trAudioHiddenBanner" style="display:none;margin-top:12px;padding:11px 14px;border-radius:10px;background:var(--red-bg);border:1px solid rgba(220,38,38,.35);color:var(--red);font-size:13px;font-weight:700">
        <i class="fas fa-eye-slash" aria-hidden="true"></i>
        <span id="trAudioHiddenBannerText">This chapter audio is currently hidden by Administrator.</span>
    </div>

    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
        <div class="tr-audio-tabs" role="tablist">
            <button type="button" class="tr-audio-tab is-active" data-audio-mode="generate">
                {!! Icons::svg('volume', 'sm') !!}Generate Audio
            </button>
            <button type="button" class="tr-audio-tab" data-audio-mode="upload">
                {!! Icons::svg('download', 'sm') !!}Upload Audio &amp; Sync Text
            </button>
        </div>

        <div style="margin-top:14px;min-width:190px">
            <label for="trAudioLang" style="display:block;font-size:11.5px;font-weight:700;margin-bottom:4px;color:var(--mut)">Audio Language</label>
            <select id="trAudioLang" class="tr-input" style="padding:8px 12px;font-size:14px">
                @foreach($languages as $lcode => $lmeta)
                    <option value="{{ $lcode }}" @selected($lcode === $origLang)>{{ $lmeta['name'] }} ({{ strtoupper($lcode) }})</option>
                @endforeach
            </select>
        </div>
    </div>

    <p id="trAudioHint" style="margin:10px 0 0;font-size:13px;color:var(--mut)"></p>
    <div id="trAudioFeedback" style="display:none;margin-top:10px;padding:10px 14px;border-radius:9px;font-size:13px;font-weight:700"></div>

    {{-- Mode 1: Fast Parallel AI Audio Generation (Publish/Unpublish/Delete live cleanly in the Sync/Action bar below) --}}
    <div id="trAudioModeGenerate" class="tr-audio-controls">
        <button type="button" class="btn" id="btnGenerateAudio">
            <span class="tr-btn-lbl"><i class="fas fa-volume-up" aria-hidden="true"></i> Generate Audio</span>
            <span class="tr-btn-spin" aria-hidden="true"></span>
        </button>
    </div>

    {{-- Mode 2: Upload Custom Audio File --}}
    <div id="trAudioModeUpload" style="display:none">
        <div class="tr-upload-zone" id="trUploadZone">
            <div style="min-width:0;flex:1">
                <div style="font-weight:700;font-size:14.5px;margin-bottom:3px">Upload Chapter Audio File</div>
                <div id="trUploadFileName" style="font-size:12.5px;color:var(--mut)">Choose an MP3, WAV, M4A, OGG, or WebM narration file (max 30 MB).</div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                <input type="file" id="trAudioFileInput" accept=".mp3,.wav,.m4a,.ogg,.aac,.webm,audio/*" style="display:none">
                <button type="button" class="btn sec sm" id="btnPickAudioFile">Choose File</button>
                <button type="button" class="btn sm" id="btnUploadAudio">
                    <span class="tr-btn-lbl">Upload Audio</span>
                    <span class="tr-btn-spin" aria-hidden="true"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Link & Sync Uploaded Audio with Chapter Text Bar (visible whenever audio exists) --}}
    <div class="tr-sync-panel" id="trSyncPanel" style="display:none">
        <div style="min-width:0;flex:1">
            <div style="font-weight:800;font-size:14px;display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <span>Link Audio &amp; Chapter Text (Word Highlight Sync)</span>
                <span id="trSyncBadge" class="bdg wr">Not synced yet</span>
            </div>
            <div style="font-size:12.5px;color:var(--mut);margin-top:2px">Connect your audio with the chapter words so readers see faded-red word highlighting as the audio plays.</div>
            <div class="tr-sync-offsets">
                <label>Start offset (sec): <input type="number" id="trSyncLeadIn" min="0" max="120" step="0.2" value="0"></label>
                <label>End trim (sec): <input type="number" id="trSyncLeadOut" min="0" max="120" step="0.2" value="0"></label>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <button type="button" class="btn" id="btnSyncAudio" style="background:#dc2626;border-color:#dc2626">
                <span class="tr-btn-lbl"><i class="fas fa-link" aria-hidden="true"></i> Link &amp; Sync Audio with Chapter Text</span>
                <span class="tr-btn-spin" aria-hidden="true"></span>
            </button>
            <button type="button" class="btn" id="btnPublishAudio2" style="display:none;background:#16a34a;border-color:#16a34a">
                <span class="tr-btn-lbl"><i class="fas fa-check" aria-hidden="true"></i> Publish Audio</span>
                <span class="tr-btn-spin" aria-hidden="true"></span>
            </button>
            <button type="button" class="btn sec" id="btnUnpublishAudio2" style="display:none">
                <span class="tr-btn-lbl"><i class="fas fa-eye-slash" aria-hidden="true"></i> Unpublish Audio</span>
                <span class="tr-btn-spin" aria-hidden="true"></span>
            </button>
            <button type="button" class="btn dng" id="btnDeleteAudio" style="display:none">
                <span class="tr-btn-lbl"><i class="fas fa-trash-alt" aria-hidden="true"></i> Delete Audio</span>
                <span class="tr-btn-spin" aria-hidden="true"></span>
            </button>
        </div>
    </div>

    {{-- Live Test Audio Player + Synced Highlight Preview --}}
    <div class="tr-preview-box" id="trAudioPreviewBox" style="display:none">
        <div class="tr-preview-player">
            <button type="button" class="tr-play-btn" id="trPreviewPlayBtn" aria-label="Play / Pause test audio">
                <i class="fas fa-play" id="trPreviewPlayIcon" aria-hidden="true"></i>
            </button>
            <div class="tr-scrub-wrap">
                <input type="range" id="trPreviewScrub" class="tr-scrub" min="0" max="100" step="0.1" value="0">
                <div class="tr-time-row">
                    <span id="trPreviewCur">0:00</span>
                    <span id="trPreviewMeta" style="color:var(--ink)">Test narration &amp; word sync before publishing</span>
                    <span id="trPreviewDur">0:00</span>
                </div>
            </div>
            <audio id="trPreviewAudio" preload="none"></audio>
        </div>

        <div style="font-size:12px;font-weight:700;color:var(--mut);margin-bottom:6px">LIVE HIGHLIGHT PREVIEW (click any word to jump)</div>
        <div class="tr-sync-text" id="trSyncPreviewText"></div>
    </div>
</div>
</div>

{{-- Studio Add Language Modal --}}
<div class="tr-modal-backdrop" id="trStudioAddLangModal" role="dialog" aria-modal="true" aria-labelledby="trStudioLangTitle">
    <div class="tr-modal-box">
        <div class="tr-modal-hd">
            <h3 id="trStudioLangTitle">Add Translation Language</h3>
            <button type="button" class="x" id="trStudioLangClose" aria-label="Close">✕</button>
        </div>
        <form id="trStudioAddLangForm">
            <div class="tr-modal-bd">
                @if(!empty($availablePresets))
                    <div>
                        <div style="font-size:12px;font-weight:700;color:var(--mut);margin-bottom:7px;text-transform:uppercase">Quick Select</div>
                        <div class="tr-preset-grid">
                            @foreach($availablePresets as $pr)
                                <button type="button" class="tr-preset-btn"
                                        data-sp-code="{{ $pr['code'] }}"
                                        data-sp-name="{{ $pr['name'] }}"
                                        data-sp-native="{{ $pr['native'] }}"
                                        data-sp-audio="{{ $pr['audio'] ? '1' : '0' }}">
                                    {{ $pr['name'] }} ({{ strtoupper($pr['code']) }})
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
                <div class="tr-form-row2">
                    <div>
                        <label for="slName" style="display:block;font-size:12.5px;font-weight:700;margin-bottom:5px">Language Name</label>
                        <input id="slName" type="text" class="tr-input" required maxlength="80" placeholder="e.g. French">
                    </div>
                    <div>
                        <label for="slCode" style="display:block;font-size:12.5px;font-weight:700;margin-bottom:5px">Code (ISO)</label>
                        <input id="slCode" type="text" class="tr-input" required maxlength="10" placeholder="e.g. fr">
                    </div>
                </div>
                <div>
                    <label for="slNative" style="display:block;font-size:12.5px;font-weight:700;margin-bottom:5px">Native Name</label>
                    <input id="slNative" type="text" class="tr-input" maxlength="80" placeholder="e.g. Français">
                </div>
                <label class="ck" style="font-size:13.5px">
                    <input id="slAudio" type="checkbox" value="1" checked>
                    Enable chapter audio for this language
                </label>
            </div>
            <div class="tr-modal-ft">
                <button type="button" class="btn sec" id="trStudioLangCancel">Cancel</button>
                <button type="submit" class="btn" id="trStudioLangSubmit">
                    <span class="tr-btn-lbl">Add Language</span>
                    <span class="tr-btn-spin" aria-hidden="true"></span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const origLang = @json($origLang);
    const languagesMap = @json($languages);
    const saveTransUrl = @json(route('translator.chapters.translation.save', $activeChapter->id));
    const genAudioUrl = @json(route('translator.chapters.audio.generate', $activeChapter->id));
    const uploadAudioUrl = @json(route('translator.chapters.audio.upload', $activeChapter->id));
    const syncAudioUrl = @json(route('translator.chapters.audio.sync', $activeChapter->id));
    const pubAudioUrl = @json(route('translator.chapters.audio.publish', $activeChapter->id));
    const delAudioUrl = @json(route('translator.chapters.audio.destroy', $activeChapter->id));
    const storeLangUrl = @json(route('translator.languages.store'));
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

    function langName(code) {
        return (languagesMap[code] && languagesMap[code].name) ? languagesMap[code].name : String(code || '').toUpperCase();
    }

    const transFeedback = document.getElementById('trTransFeedback');
    const audioFeedback = document.getElementById('trAudioFeedback');

    function showFeedback(el, msg, kind) {
        if (!el) return;
        el.style.display = 'block';
        el.textContent = msg;
        if (kind === 'err') {
            el.style.background = 'rgba(220,38,38,.1)';
            el.style.color = '#b91c1c';
        } else if (kind === 'info') {
            el.style.background = 'var(--pri-soft)';
            el.style.color = 'var(--pri)';
        } else {
            el.style.background = 'rgba(22,163,74,.12)';
            el.style.color = '#15803d';
        }
    }

    function htmlToEditableText(html) {
        if (!html) return '';
        const div = document.createElement('div');
        div.innerHTML = html.replace(/<\/p>/gi, '\n\n').replace(/<br\s*\/?>/gi, '\n');
        // Exclude preserved figures/images from plain text editing so original images re-merge cleanly on save
        div.querySelectorAll('figure,img').forEach(el => el.remove());
        return (div.textContent || div.innerText || '').replace(/\n{3,}/g, '\n\n').trim();
    }

    function loadLang(lang) {
        currentLang = lang;
        langPills.forEach(p => p.classList.toggle('is-active', p.getAttribute('data-tr-lang') === lang));
        const rec = translations[lang] || null;
        titleInput.value = rec ? (rec.title || '') : '';
        bodyInput.value = rec ? htmlToEditableText(rec.description || '') : '';

        const trHiddenBanner = document.getElementById('trHiddenBanner');
        const trHiddenBannerText = document.getElementById('trHiddenBannerText');

        if (!rec) {
            statusBadge.textContent = 'Not started';
            statusBadge.className = 'bdg';
            btnUnpublish.style.display = 'none';
            if (trHiddenBanner) trHiddenBanner.style.display = 'none';
        } else if (rec.admin_hidden) {
            statusBadge.textContent = 'Hidden by Admin';
            statusBadge.className = 'bdg er';
            btnUnpublish.style.display = rec.status === 'published' ? '' : 'none';
            if (trHiddenBanner && trHiddenBannerText) {
                trHiddenBannerText.textContent = 'This ' + langName(lang) + ' translation was hidden by Administrator.' + (rec.admin_hidden_reason ? ' Note: ' + rec.admin_hidden_reason : ' Please revise and save your updates.');
                trHiddenBanner.style.display = '';
            }
        } else if (rec.status === 'published') {
            statusBadge.textContent = 'Published · Live';
            statusBadge.className = 'bdg ok';
            btnUnpublish.style.display = '';
            if (trHiddenBanner) trHiddenBanner.style.display = 'none';
        } else {
            statusBadge.textContent = 'Draft saved';
            statusBadge.className = 'bdg wr';
            btnUnpublish.style.display = 'none';
            if (trHiddenBanner) trHiddenBanner.style.display = 'none';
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
        showFeedback(transFeedback, action === 'publish' ? 'Publishing translation…' : 'Saving draft…', 'info');
        try {
            const res = await fetch(saveTransUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ language: currentLang, title, description, action })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'Could not save translation.');

            translations[currentLang] = data.translation;
            updateLangPillDot(currentLang, data.translation.status);
            loadLang(currentLang);
            refreshAudioUI();
            showFeedback(transFeedback, '✓ ' + data.message, 'ok');

            if (window.Swal) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 2500 });
            }
        } catch (err) {
            showFeedback(transFeedback, '✕ ' + err.message, 'err');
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

    // ---- Add Language Modal inside Studio ----
    const slModal = document.getElementById('trStudioAddLangModal');
    const slForm = document.getElementById('trStudioAddLangForm');
    const slSubmit = document.getElementById('trStudioLangSubmit');
    const slName = document.getElementById('slName');
    const slCode = document.getElementById('slCode');
    const slNative = document.getElementById('slNative');
    const slAudio = document.getElementById('slAudio');

    const openSl = () => { if (slModal) slModal.classList.add('is-open'); if (slName) slName.focus(); };
    const closeSl = () => { if (slModal) slModal.classList.remove('is-open'); };
    document.getElementById('btnStudioAddLang')?.addEventListener('click', openSl);
    document.getElementById('trStudioLangClose')?.addEventListener('click', closeSl);
    document.getElementById('trStudioLangCancel')?.addEventListener('click', closeSl);
    slModal?.addEventListener('click', e => { if (e.target === slModal) closeSl(); });

    document.querySelectorAll('[data-sp-code]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-sp-code]').forEach(b => b.classList.remove('is-picked'));
            btn.classList.add('is-picked');
            slName.value = btn.getAttribute('data-sp-name') || '';
            slCode.value = btn.getAttribute('data-sp-code') || '';
            slNative.value = btn.getAttribute('data-sp-native') || '';
            slAudio.checked = btn.getAttribute('data-sp-audio') === '1';
        });
    });

    slForm?.addEventListener('submit', async function (e) {
        e.preventDefault();
        slSubmit.disabled = true;
        slSubmit.classList.add('is-busy');
        try {
            const code = slCode.value.trim().toLowerCase();
            const res = await fetch(storeLangUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({
                    name: slName.value.trim(),
                    code: code,
                    native_name: slNative.value.trim(),
                    audio_supported: slAudio.checked ? 1 : 0
                })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'Could not add language.');
            closeSl();
            const u = new URL(window.location.href);
            u.searchParams.set('lang', code);
            window.location.href = u.toString();
        } catch (err) {
            if (window.Swal) Swal.fire({ icon: 'error', title: 'Error', text: err.message });
        } finally {
            slSubmit.disabled = false;
            slSubmit.classList.remove('is-busy');
        }
    });

    // ---- Chapter Audio Studio (AI Generate + Upload Custom Audio + Link & Sync Text + Publish) ----
    const audioTabs = Array.from(document.querySelectorAll('[data-audio-mode]'));
    const modeGenEl = document.getElementById('trAudioModeGenerate');
    const modeUpEl = document.getElementById('trAudioModeUpload');
    const audioLangSel = document.getElementById('trAudioLang');
    const audioBadge = document.getElementById('trAudioStatusBadge');
    const audioHint = document.getElementById('trAudioHint');
    const btnGenAudio = document.getElementById('btnGenerateAudio');
    const btnPubAudio2 = document.getElementById('btnPublishAudio2');
    const btnUnpubAudio2 = document.getElementById('btnUnpublishAudio2');
    const btnDelAudio = document.getElementById('btnDeleteAudio');

    const fileInput = document.getElementById('trAudioFileInput');
    const btnPickFile = document.getElementById('btnPickAudioFile');
    const btnUploadAudio = document.getElementById('btnUploadAudio');
    const uploadZone = document.getElementById('trUploadZone');
    const uploadFileName = document.getElementById('trUploadFileName');

    const syncPanel = document.getElementById('trSyncPanel');
    const syncBadge = document.getElementById('trSyncBadge');
    const btnSyncAudio = document.getElementById('btnSyncAudio');
    const leadInEl = document.getElementById('trSyncLeadIn');
    const leadOutEl = document.getElementById('trSyncLeadOut');

    const previewBox = document.getElementById('trAudioPreviewBox');
    const audioEl = document.getElementById('trPreviewAudio');
    const playBtn = document.getElementById('trPreviewPlayBtn');
    const playIcon = document.getElementById('trPreviewPlayIcon');
    const scrubEl = document.getElementById('trPreviewScrub');
    const curEl = document.getElementById('trPreviewCur');
    const durEl = document.getElementById('trPreviewDur');
    const syncTextEl = document.getElementById('trSyncPreviewText');

    let selectedFile = null;
    let selectedFileDuration = 0;
    let activeCues = [];
    let rafId = null;
    let litIdx = -1;

    audioTabs.forEach(tb => {
        tb.addEventListener('click', () => {
            const m = tb.getAttribute('data-audio-mode');
            audioTabs.forEach(x => x.classList.toggle('is-active', x === tb));
            modeGenEl.style.display = m === 'generate' ? '' : 'none';
            modeUpEl.style.display = m === 'upload' ? '' : 'none';
        });
    });

    function fmtTime(sec) {
        sec = Math.max(0, Math.floor(sec || 0));
        const m = Math.floor(sec / 60);
        const s = sec % 60;
        return m + ':' + (s < 10 ? '0' : '') + s;
    }

    function stopPreviewAudio() {
        if (!audioEl.paused) audioEl.pause();
        if (rafId) { cancelAnimationFrame(rafId); rafId = null; }
        if (playIcon) playIcon.className = 'fas fa-play';
    }

    function renderSyncWords(cues) {
        activeCues = Array.isArray(cues) ? cues : [];
        litIdx = -1;
        syncTextEl.innerHTML = '';
        if (!activeCues.length) {
            syncTextEl.innerHTML = '<span style="color:var(--mut);font-size:13.5px">Audio uploaded! Click <b>Link &amp; Sync Audio with Chapter Text</b> above to align words for live faded-red highlighting.</span>';
            return;
        }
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

        if (activeCues.length) {
            const cueTotal = Number(activeCues[activeCues.length - 1].e || 0);
            const scale = (dur > 0 && cueTotal > 0) ? (cueTotal / dur) : 1;
            const scaledT = Math.max(0, (t - 0.14) * scale);

            let lo = 0, hi = activeCues.length - 1, found = 0;
            while (lo <= hi) {
                const mid = (lo + hi) >> 1;
                if (scaledT < activeCues[mid].s) {
                    hi = mid - 1;
                } else {
                    found = mid;
                    lo = mid + 1;
                }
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
            audioHint.textContent = 'Save a ' + langName(lang) + ' translation above first to generate or sync audio with ' + langName(lang) + ' text.';
        } else if (lang === origLang) {
            audioHint.textContent = 'Audio will link with the original ' + langName(lang) + ' chapter text.';
        } else {
            audioHint.textContent = 'Audio will link with your ' + langName(lang) + ' chapter translation.';
        }

        const auHiddenBanner = document.getElementById('trAudioHiddenBanner');
        const auHiddenBannerText = document.getElementById('trAudioHiddenBannerText');

        if (!rec) {
            audioBadge.textContent = 'No audio yet';
            audioBadge.className = 'bdg';
            syncPanel.style.display = 'none';
            previewBox.style.display = 'none';
            audioEl.removeAttribute('src');
            audioEl.removeAttribute('data-url');
            if (btnPubAudio2) btnPubAudio2.style.display = 'none';
            if (btnUnpubAudio2) btnUnpubAudio2.style.display = 'none';
            if (btnDelAudio) btnDelAudio.style.display = 'none';
            if (auHiddenBanner) auHiddenBanner.style.display = 'none';
        } else {
            const isPub = rec.status === 'published';
            const isSynced = Boolean(rec.synced || (rec.cues && rec.cues.length > 0));
            if (auHiddenBanner && auHiddenBannerText) {
                if (rec.admin_hidden) {
                    auHiddenBannerText.textContent = 'This ' + langName(lang) + ' chapter audio was hidden by Administrator.' + (rec.admin_hidden_reason ? ' Note: ' + rec.admin_hidden_reason : ' Please review, regenerate, or upload improved audio.');
                    auHiddenBanner.style.display = '';
                } else {
                    auHiddenBanner.style.display = 'none';
                }
            }
            audioBadge.textContent = isPub ? 'Audio Published · Live' : 'Audio Draft · Ready to Test';
            audioBadge.className = isPub ? 'bdg ok' : 'bdg wr';
            syncPanel.style.display = '';
            syncBadge.textContent = isSynced ? ('Synced · ' + (rec.cues ? rec.cues.length : 0) + ' words') : 'Not synced yet';
            syncBadge.className = isSynced ? 'bdg ok' : 'bdg wr';

            previewBox.style.display = '';
            // Avoid redundant audio.load() calls when URL is unchanged (keeps single-threaded PHP dev server snappy!)
            if (audioEl.getAttribute('data-url') !== rec.url) {
                audioEl.setAttribute('data-url', rec.url);
                audioEl.src = rec.url;
            }
            curEl.textContent = '0:00';
            durEl.textContent = fmtTime(rec.duration);
            scrubEl.value = 0;
            renderSyncWords(rec.cues || []);

            if (btnPubAudio2) btnPubAudio2.style.display = isPub ? 'none' : '';
            if (btnUnpubAudio2) btnUnpubAudio2.style.display = isPub ? '' : 'none';
            if (btnDelAudio) btnDelAudio.style.display = '';
        }
    }

    audioLangSel.addEventListener('change', refreshAudioUI);

    playBtn.addEventListener('click', () => {
        if (!audioEl.src) return;
        if (audioEl.paused) audioEl.play().catch(() => {});
        else audioEl.pause();
    });
    audioEl.addEventListener('play', () => { if (playIcon) playIcon.className = 'fas fa-pause'; rafId = requestAnimationFrame(tickHighlight); });
    audioEl.addEventListener('pause', () => { if (playIcon) playIcon.className = 'fas fa-play'; if (rafId) { cancelAnimationFrame(rafId); rafId = null; } });
    audioEl.addEventListener('ended', () => { if (playIcon) playIcon.className = 'fas fa-play'; if (rafId) { cancelAnimationFrame(rafId); rafId = null; } });
    audioEl.addEventListener('loadedmetadata', () => {
        if (audioEl.duration && isFinite(audioEl.duration)) {
            durEl.textContent = fmtTime(audioEl.duration);
            scrubEl.max = audioEl.duration;
        }
    });
    scrubEl.addEventListener('input', () => { audioEl.currentTime = Number(scrubEl.value || 0); tickHighlight(); });

    // Generate Audio (Fast Parallel Batches)
    btnGenAudio.addEventListener('click', async () => {
        const lang = audioLangSel.value;
        btnGenAudio.disabled = true;
        btnGenAudio.classList.add('is-busy');
        showFeedback(audioFeedback, 'Generating ' + langName(lang) + ' audio in parallel… please wait a few seconds.', 'info');
        try {
            const res = await fetch(genAudioUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ language: lang })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'Audio generation failed.');

            audios[lang] = data.audio;
            refreshAudioUI();
            showFeedback(audioFeedback, '✓ ' + data.message, 'ok');
            if (window.Swal) Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 2800 });
        } catch (err) {
            showFeedback(audioFeedback, '✕ ' + err.message, 'err');
            if (window.Swal) Swal.fire({ icon: 'error', title: 'Audio Generation Failed', text: err.message });
        } finally {
            btnGenAudio.disabled = false;
            btnGenAudio.classList.remove('is-busy');
        }
    });

    // Pick / Drop Custom Audio File & Read Exact Browser Duration
    function handleSelectedFile(file) {
        if (!file) return;
        selectedFile = file;
        selectedFileDuration = 0;
        uploadFileName.textContent = 'Selected: ' + file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
        try {
            const probe = document.createElement('audio');
            const objUrl = URL.createObjectURL(file);
            probe.preload = 'metadata';
            probe.src = objUrl;
            probe.onloadedmetadata = () => {
                if (probe.duration && isFinite(probe.duration)) {
                    selectedFileDuration = Number(probe.duration.toFixed(2));
                    uploadFileName.textContent = 'Selected: ' + file.name + ' · ' + fmtTime(selectedFileDuration);
                }
                URL.revokeObjectURL(objUrl);
            };
        } catch (e) {}
    }

    btnPickFile?.addEventListener('click', () => fileInput?.click());
    fileInput?.addEventListener('change', () => { if (fileInput.files && fileInput.files[0]) handleSelectedFile(fileInput.files[0]); });
    uploadZone?.addEventListener('dragover', e => { e.preventDefault(); uploadZone.classList.add('is-over'); });
    uploadZone?.addEventListener('dragleave', () => uploadZone.classList.remove('is-over'));
    uploadZone?.addEventListener('drop', e => {
        e.preventDefault();
        uploadZone.classList.remove('is-over');
        if (e.dataTransfer?.files?.[0]) handleSelectedFile(e.dataTransfer.files[0]);
    });

    // Upload Custom Audio
    btnUploadAudio?.addEventListener('click', async () => {
        if (!selectedFile) {
            if (window.Swal) Swal.fire({ icon: 'warning', title: 'Select an audio file', text: 'Choose an MP3, WAV, M4A, or OGG file first.' });
            return;
        }
        const lang = audioLangSel.value;
        btnUploadAudio.disabled = true;
        btnUploadAudio.classList.add('is-busy');
        try {
            const fd = new FormData();
            fd.append('language', lang);
            fd.append('audio_file', selectedFile);
            if (selectedFileDuration > 0) fd.append('duration_seconds', String(selectedFileDuration));

            const res = await fetch(uploadAudioUrl, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: fd
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'Upload failed.');

            audios[lang] = data.audio;
            selectedFile = null;
            if (fileInput) fileInput.value = '';
            uploadFileName.textContent = 'Uploaded! Click "Link & Sync Audio with Chapter Text" below.';
            refreshAudioUI();
            if (window.Swal) Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 3200 });
        } catch (err) {
            if (window.Swal) Swal.fire({ icon: 'error', title: 'Upload Failed', text: err.message });
        } finally {
            btnUploadAudio.disabled = false;
            btnUploadAudio.classList.remove('is-busy');
        }
    });

    // Link & Sync Audio with Chapter Text (instant word-level highlight alignment!)
    btnSyncAudio?.addEventListener('click', async () => {
        const lang = audioLangSel.value;
        btnSyncAudio.disabled = true;
        btnSyncAudio.classList.add('is-busy');
        showFeedback(audioFeedback, 'Linking & syncing audio with chapter words…', 'info');
        try {
            const liveDur = (audioEl.duration && isFinite(audioEl.duration)) ? audioEl.duration : ((audios[lang] && audios[lang].duration) || 0);
            const payload = {
                language: lang,
                lead_in_seconds: Number(leadInEl?.value || 0),
                lead_out_seconds: Number(leadOutEl?.value || 0)
            };
            if (liveDur > 0.2) payload.duration_seconds = Number(liveDur.toFixed(2));

            const res = await fetch(syncAudioUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'Sync failed.');

            audios[lang] = data.audio;
            refreshAudioUI();
            showFeedback(audioFeedback, '✓ ' + data.message, 'ok');
            if (window.Swal) Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 2800 });
        } catch (err) {
            showFeedback(audioFeedback, '✕ ' + err.message, 'err');
            if (window.Swal) Swal.fire({ icon: 'error', title: 'Sync Failed', text: err.message });
        } finally {
            btnSyncAudio.disabled = false;
            btnSyncAudio.classList.remove('is-busy');
        }
    });

    // Publish / Unpublish Audio
    async function toggleAudioPublish(publish, btn) {
        const lang = audioLangSel.value;
        btn.disabled = true;
        btn.classList.add('is-busy');
        try {
            const res = await fetch(pubAudioUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ language: lang, publish })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'Could not update audio status.');

            audios[lang] = data.audio;
            refreshAudioUI();
            showFeedback(audioFeedback, '✓ ' + data.message, 'ok');
            if (window.Swal) Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 2800 });
        } catch (err) {
            showFeedback(audioFeedback, '✕ ' + err.message, 'err');
            if (window.Swal) Swal.fire({ icon: 'error', title: 'Error', text: err.message });
        } finally {
            btn.disabled = false;
            btn.classList.remove('is-busy');
        }
    }

    btnPubAudio2?.addEventListener('click', () => toggleAudioPublish(true, btnPubAudio2));
    btnUnpubAudio2?.addEventListener('click', () => toggleAudioPublish(false, btnUnpubAudio2));

    // Delete Generated or Uploaded Chapter Audio
    btnDelAudio?.addEventListener('click', async () => {
        const lang = audioLangSel.value;
        if (window.Swal) {
            const ask = await Swal.fire({
                icon: 'warning',
                title: 'Delete ' + langName(lang) + ' audio?',
                text: 'This will remove the audio file from this chapter and hide the player for readers.',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete',
                confirmButtonColor: '#dc2626'
            });
            if (!ask.isConfirmed) return;
        }
        btnDelAudio.disabled = true;
        btnDelAudio.classList.add('is-busy');
        showFeedback(audioFeedback, 'Deleting ' + langName(lang) + ' audio…', 'info');
        try {
            const res = await fetch(delAudioUrl, {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ language: lang })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'Could not delete audio.');

            delete audios[lang];
            refreshAudioUI();
            showFeedback(audioFeedback, '✓ ' + data.message, 'ok');
            if (window.Swal) Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 2500 });
        } catch (err) {
            showFeedback(audioFeedback, '✕ ' + err.message, 'err');
            if (window.Swal) Swal.fire({ icon: 'error', title: 'Error', text: err.message });
        } finally {
            btnDelAudio.disabled = false;
            btnDelAudio.classList.remove('is-busy');
        }
    });

    loadLang(currentLang);
    refreshAudioUI();
})();
</script>
@endpush

@extends('nahau-admin.layout')
@section('title', 'Translator Dashboard')
@section('content')
@php
    use App\Nahau\Icons;
@endphp

<style>
/* Clean, uncluttered Translator Dashboard — zero horizontal overflow across all screens */
.tr-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin:0 0 20px}
.tr-graphs{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.35fr);gap:18px;margin-bottom:20px}
.tr-graphs > .card{min-width:0;overflow:hidden}
.tr-sec-pills{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;padding-top:12px;border-top:1px solid var(--bd)}
.tr-sec-pill{font-size:12px;font-weight:700;padding:4px 10px;border-radius:999px;background:var(--bg);border:1px solid var(--bd);color:var(--ink);white-space:nowrap}

/* Compact, responsive Language List Table (min-width:0 overrides global table min-width:680px!) */
.tr-lang-table{width:100%;min-width:0 !important;border-collapse:collapse;table-layout:auto}
.tr-kpis,.tr-graphs,.card{min-width:0;max-width:100%;box-sizing:border-box}
.card{overflow:hidden}
.tr-lang-table th,.tr-lang-table td{padding:12px 10px;vertical-align:middle}
.tr-lang-act{display:inline-flex;align-items:center;justify-content:flex-end;gap:6px;flex-wrap:nowrap;white-space:nowrap}
.tr-lang-btn{display:inline-flex;align-items:center;gap:6px;white-space:nowrap;flex-shrink:0;padding:7px 13px;font-size:12.5px;font-weight:700}

@media (max-width: 960px){
  .tr-graphs{grid-template-columns:minmax(0,1fr)}
}
@media (max-width: 720px){
  .tr-kpis{grid-template-columns:minmax(0,1fr);gap:12px}
  .tr-lang-table thead{display:none}
  .tr-lang-table,.tr-lang-table tbody,.tr-lang-table tr,.tr-lang-table td{display:block;width:100%;box-sizing:border-box}
  .tr-lang-table tr{padding:14px;margin-bottom:12px;border:1px solid var(--bd);border-radius:12px;background:var(--bg)}
  .tr-lang-table td{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:6px 0;border:none !important;text-align:right !important}
  .tr-lang-table td::before{content:attr(data-label);font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--mut);text-align:left}
  .tr-lang-table td:last-child{padding-top:10px;margin-top:6px;border-top:1px solid var(--bd) !important;justify-content:flex-end}
  .tr-lang-table td:last-child::before{display:none}
}

/* Add Language Modal */
.tr-modal-backdrop{position:fixed;inset:0;z-index:999;background:rgba(15,23,42,.55);backdrop-filter:blur(3px);display:none;align-items:center;justify-content:center;padding:16px}
.tr-modal-backdrop.is-open{display:flex}
.tr-modal-box{width:100%;max-width:500px;background:var(--card);color:var(--ink);border:1px solid var(--bd);border-radius:16px;box-shadow:0 24px 60px rgba(0,0,0,.28);overflow:hidden}
.tr-modal-hd{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid var(--bd)}
.tr-modal-hd h3{margin:0;font-size:17px;font-weight:800}
.tr-modal-bd{padding:18px 20px;display:flex;flex-direction:column;gap:14px;max-height:74vh;overflow-y:auto}
.tr-modal-ft{display:flex;align-items:center;justify-content:flex-end;gap:10px;padding:14px 20px;border-top:1px solid var(--bd);background:var(--bg)}
.tr-preset-grid{display:flex;flex-wrap:wrap;gap:7px}
.tr-preset-btn{border:1px solid var(--bd);background:var(--bg);color:var(--ink);border-radius:999px;padding:5px 12px;font-size:12.5px;font-weight:700;cursor:pointer;transition:all .15s ease}
.tr-preset-btn:hover,.tr-preset-btn.is-picked{background:var(--pri);border-color:var(--pri);color:#fff}
.tr-form-row2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
@media (max-width:520px){.tr-form-row2{grid-template-columns:1fr}}
.tr-field label{display:block;font-size:12.5px;font-weight:700;margin-bottom:5px}
.tr-field input[type="text"]{width:100%;padding:9px 12px;border:1px solid var(--bd);border-radius:9px;background:var(--bg);color:var(--ink);font:inherit;box-sizing:border-box}
.tr-field input[type="text"]:focus{outline:none;border-color:var(--pri)}
.tr-spin{display:none;width:15px;height:15px;border-radius:50%;border:2px solid rgba(255,255,255,.35);border-top-color:#fff;animation:trSp .7s linear infinite}
.btn.is-busy .tr-lbl{display:none}
.btn.is-busy .tr-spin{display:inline-block}
@keyframes trSp{to{transform:rotate(360deg)}}
</style>

<div class="ph rise">
    <div>
        <h2>Hello, {{ $u->first_name ?: 'Translator' }}</h2>
        <p>Overview of translated stories, untranslated stories, and active translation languages.</p>
    </div>
    <div class="sp"></div>
    <button type="button" class="btn sec" id="btnOpenAddLangTop">{!! Icons::svg('plus') !!}Add Language</button>
    <a class="btn" href="{{ route('translator.stories.index') }}">{!! Icons::svg('book') !!}All Stories</a>
</div>

{{-- Focused 3-Card KPI Strip (clean, uncluttered) --}}
<div class="tr-kpis rise">
    <div class="chip2">
        <div class="bl" style="background:var(--pri-soft);color:var(--pri)">{!! Icons::svg('book') !!}</div>
        <div>
            <b>{{ number_format($totalStories) }}</b>
            <span>Total Stories</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--grn-bg);color:var(--grn)">{!! Icons::svg('check') !!}</div>
        <div>
            <b>{{ number_format($translatedStories) }}</b>
            <span>Translated ({{ $completionPct }}%)</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--org-bg);color:var(--org)">{!! Icons::svg('clock') !!}</div>
        <div>
            <b>{{ number_format($untranslatedStories) }}</b>
            <span>Not Translated</span>
        </div>
    </div>
</div>

{{-- Clean 2-Graph Row: Translated vs Not Translated + Stories by Language --}}
<div class="tr-graphs rise">
    <div class="card">
        <h4>Translated vs Not Translated</h4>
        <p class="sub-t">Stories that have a published translation vs those awaiting translation</p>
        <div id="trStatusDonut"></div>
        <div class="lg-row"><i style="background:var(--pri)"></i>Translated Stories<span>{{ $translatedStories }}</span></div>
        <div class="lg-row"><i style="background:#9DB6FF"></i>Not Translated<span>{{ $untranslatedStories }}</span></div>
        <div class="tr-sec-pills">
            @foreach($sectionLabels as $idx => $sLbl)
                <span class="tr-sec-pill">{{ $sLbl }}: {{ $sectionTranslated[$idx] ?? 0 }}/{{ ($sectionTranslated[$idx] ?? 0) + ($sectionUntranslated[$idx] ?? 0) }}</span>
            @endforeach
        </div>
    </div>

    <div class="card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
            <div>
                <h4 style="margin:0">Stories by Language</h4>
                <p class="sub-t" style="margin:2px 0 0">Live tracking of Kiswahili, English &amp; added languages</p>
            </div>
            <span class="bdg pr">{{ $publishedAudiosCount }} live audio</span>
        </div>
        <div style="margin-top:16px" id="trLangBars"></div>
    </div>
</div>

{{-- Compact, Responsive Languages List Card --}}
<div class="card rise">
    <div class="sechd" style="flex-wrap:wrap;gap:10px;margin-bottom:10px">
        <div>
            <h4>Languages Available for Translation ({{ count($languageRows) }})</h4>
            <p class="sub-t">Default languages are Kiswahili &amp; English. Add any new language to track it live.</p>
        </div>
        <div class="sp"></div>
        <button type="button" class="btn sm" id="btnOpenAddLang">{!! Icons::svg('plus', 'sm') !!}Add Language</button>
    </div>

    <table class="tr-lang-table">
        <thead>
            <tr>
                <th>Language</th>
                <th>Original</th>
                <th>Translated</th>
                <th>Awaiting</th>
                <th>Audio</th>
                <th style="text-align:right">Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach($languageRows as $lr)
                <tr>
                    <td data-label="Language">
                        <div style="display:inline-flex;align-items:center;gap:8px;flex-wrap:wrap">
                            <span class="bdg {{ $lr['code'] === 'sw' ? 'sw' : ($lr['code'] === 'en' ? 'en' : 'pr') }}">{{ strtoupper($lr['code']) }}</span>
                            <span style="font-weight:700">{{ $lr['name'] }}</span>
                            @if($lr['is_default'])
                                <span style="font-size:11px;color:var(--mut)">(Default)</span>
                            @endif
                        </div>
                    </td>
                    <td data-label="Original"><b>{{ $lr['original_stories'] }}</b></td>
                    <td data-label="Translated"><span class="bdg ok">{{ $lr['translated_stories'] }}</span></td>
                    <td data-label="Awaiting"><span class="bdg {{ $lr['needs_translation'] > 0 ? 'wr' : '' }}">{{ $lr['needs_translation'] }}</span></td>
                    <td data-label="Audio"><span class="bdg pr">{{ $lr['published_audios'] }} live</span></td>
                    <td data-label="Action" style="text-align:right">
                        <div class="tr-lang-act">
                            <a class="btn sm soft tr-lang-btn" href="{{ route('translator.stories.index', ['lang' => $lr['code']]) }}">
                                {!! Icons::svg('edit', 'sm') !!}<span>Translate {{ strtoupper($lr['code']) }}</span>
                            </a>
                            @if(!$lr['is_default'])
                                <button type="button" class="btn sm dng ico" data-del-lang="{{ route('translator.languages.destroy', $lr['code']) }}" data-lang-name="{{ $lr['name'] }}" title="Remove {{ $lr['name'] }}" aria-label="Remove {{ $lr['name'] }}">
                                    {!! Icons::svg('trash', 'sm') !!}
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- Add Language Modal --}}
<div class="tr-modal-backdrop" id="trAddLangModal" role="dialog" aria-modal="true" aria-labelledby="trAddLangTitle">
    <div class="tr-modal-box">
        <div class="tr-modal-hd">
            <h3 id="trAddLangTitle">Add Translation Language</h3>
            <button type="button" class="x" id="trAddLangClose" aria-label="Close">✕</button>
        </div>
        <form id="trAddLangForm">
            <div class="tr-modal-bd">
                @if(!empty($availablePresets))
                    <div>
                        <div style="font-size:12px;font-weight:700;color:var(--mut);margin-bottom:7px;text-transform:uppercase;letter-spacing:.04em">Quick Select</div>
                        <div class="tr-preset-grid" id="trPresetGrid">
                            @foreach($availablePresets as $pr)
                                <button type="button" class="tr-preset-btn"
                                        data-preset-code="{{ $pr['code'] }}"
                                        data-preset-name="{{ $pr['name'] }}"
                                        data-preset-native="{{ $pr['native'] }}"
                                        data-preset-audio="{{ $pr['audio'] ? '1' : '0' }}">
                                    {{ $pr['name'] }} ({{ strtoupper($pr['code']) }})
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="tr-form-row2">
                    <div class="tr-field">
                        <label for="nlName">Language Name (English)</label>
                        <input id="nlName" name="name" type="text" required maxlength="80" placeholder="e.g. French">
                    </div>
                    <div class="tr-field">
                        <label for="nlCode">Language Code (ISO)</label>
                        <input id="nlCode" name="code" type="text" required maxlength="10" placeholder="e.g. fr">
                    </div>
                </div>
                <div class="tr-field">
                    <label for="nlNative">Native Name</label>
                    <input id="nlNative" name="native_name" type="text" maxlength="80" placeholder="e.g. Français">
                </div>
                <label class="ck" style="font-size:13.5px">
                    <input id="nlAudio" type="checkbox" name="audio_supported" value="1" checked>
                    Enable chapter audio generation &amp; upload for this language
                </label>
            </div>
            <div class="tr-modal-ft">
                <button type="button" class="btn sec" id="trAddLangCancel">Cancel</button>
                <button type="submit" class="btn" id="trAddLangSubmit">
                    <span class="tr-lbl">Add Language</span>
                    <span class="tr-spin" aria-hidden="true"></span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    if (window.NH) {
        NH.donut(
            document.getElementById('trStatusDonut'),
            @json($statusDonut)
        );
        NH.bars(
            document.getElementById('trLangBars'),
            @json($langChartRows)
        );
    }

    const modal = document.getElementById('trAddLangModal');
    const form = document.getElementById('trAddLangForm');
    const submitBtn = document.getElementById('trAddLangSubmit');
    const nameIn = document.getElementById('nlName');
    const codeIn = document.getElementById('nlCode');
    const nativeIn = document.getElementById('nlNative');
    const audioIn = document.getElementById('nlAudio');
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const storeLangUrl = @json(route('translator.languages.store'));

    function openModal() { if (modal) modal.classList.add('is-open'); if (nameIn) nameIn.focus(); }
    function closeModal() { if (modal) modal.classList.remove('is-open'); }

    ['btnOpenAddLang', 'btnOpenAddLangTop'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('click', openModal);
    });
    ['trAddLangClose', 'trAddLangCancel'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('click', closeModal);
    });
    modal?.addEventListener('click', e => { if (e.target === modal) closeModal(); });

    document.querySelectorAll('[data-preset-code]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-preset-code]').forEach(b => b.classList.remove('is-picked'));
            btn.classList.add('is-picked');
            nameIn.value = btn.getAttribute('data-preset-name') || '';
            codeIn.value = btn.getAttribute('data-preset-code') || '';
            nativeIn.value = btn.getAttribute('data-preset-native') || '';
            audioIn.checked = btn.getAttribute('data-preset-audio') === '1';
        });
    });

    form?.addEventListener('submit', async function (e) {
        e.preventDefault();
        submitBtn.disabled = true;
        submitBtn.classList.add('is-busy');
        try {
            const res = await fetch(storeLangUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({
                    name: nameIn.value.trim(),
                    code: codeIn.value.trim().toLowerCase(),
                    native_name: nativeIn.value.trim(),
                    audio_supported: audioIn.checked ? 1 : 0
                })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'Could not add language.');
            closeModal();
            if (window.Swal) {
                await Swal.fire({ icon: 'success', title: 'Language Added!', text: data.message, timer: 1400, showConfirmButton: false });
            }
            window.location.reload();
        } catch (err) {
            if (window.Swal) Swal.fire({ icon: 'error', title: 'Could not add language', text: err.message });
        } finally {
            submitBtn.disabled = false;
            submitBtn.classList.remove('is-busy');
        }
    });

    document.querySelectorAll('[data-del-lang]').forEach(btn => {
        btn.addEventListener('click', async function () {
            const name = btn.getAttribute('data-lang-name') || 'this language';
            if (window.Swal) {
                const ask = await Swal.fire({
                    icon: 'warning',
                    title: 'Remove ' + name + '?',
                    text: 'This language will be removed from the translation list.',
                    showCancelButton: true,
                    confirmButtonText: 'Remove',
                    confirmButtonColor: '#dc2626'
                });
                if (!ask.isConfirmed) return;
            }
            try {
                const res = await fetch(btn.getAttribute('data-del-lang'), {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
                });
                const data = await res.json();
                if (!res.ok || !data.ok) throw new Error(data.message || 'Could not remove language.');
                window.location.reload();
            } catch (err) {
                if (window.Swal) Swal.fire({ icon: 'error', title: 'Cannot remove', text: err.message });
            }
        });
    });
})();
</script>
@endpush

@extends('nahau-admin.layout')
@section('title', 'Translations & Audio')
@section('content')
@php
    use App\Models\NahauLanguage;
    use App\Nahau\Icons;
    use Illuminate\Support\Str;
    $tab = $filters['tab'] ?? 'all';
    $fmtDur = static function ($sec): string {
        $s = max(0, (int) round((float) $sec));
        return sprintf('%d:%02d', intdiv($s, 60), $s % 60);
    };
@endphp

<style>
.adm-tr-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
.adm-tr-kpi{display:flex;align-items:center;gap:14px;padding:16px 18px}
.adm-tr-kpi-ic{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;font-size:18px;flex:none}
.adm-tr-kpi-val{font-size:24px;font-weight:800;line-height:1.1}
.adm-tr-kpi-lbl{font-size:12px;color:var(--mut);font-weight:700;margin-top:2px}
.adm-tr-kpi-sub{font-size:11.5px;color:var(--mut);margin-top:4px;display:flex;gap:8px;flex-wrap:wrap}

.adm-tr-tabs{display:inline-flex;gap:4px;padding:4px;border-radius:10px;background:var(--hov);border:1px solid var(--bd);flex-wrap:wrap}
.adm-tr-tab{padding:7px 14px;border-radius:7px;font-size:12.5px;font-weight:700;color:var(--mut);text-decoration:none;display:inline-flex;align-items:center;gap:7px;transition:all .15s ease}
.adm-tr-tab:hover{color:var(--tx)}
.adm-tr-tab.on{background:var(--card);color:var(--pri);box-shadow:0 1px 3px rgba(15,23,42,.08)}
.adm-tr-tab .cnt-pill{font-size:11px;padding:1px 7px;border-radius:999px;background:var(--hov);color:var(--mut)}
.adm-tr-tab.on .cnt-pill{background:var(--pri-soft);color:var(--pri)}

.adm-tr-filters{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.adm-tr-filters input[type="search"]{flex:1;min-width:210px;height:36px;padding:0 12px;border:1px solid var(--bd);border-radius:8px;background:var(--card);color:var(--tx);font-size:13px}
.adm-tr-filters select{height:36px;padding:0 10px;border:1px solid var(--bd);border-radius:8px;background:var(--card);color:var(--tx);font-size:13px}

.adm-tr-table{width:100%;min-width:0 !important;border-collapse:collapse}
.adm-tr-table th,.adm-tr-table td{padding:12px 10px;vertical-align:middle}
.adm-tr-cover{width:40px;height:54px;border-radius:6px;object-fit:cover;flex:none;border:1px solid var(--bd)}
.adm-tr-audio-player{width:210px;max-width:100%;height:34px;display:block}
.adm-tr-reason{margin-top:4px;font-size:11.5px;color:var(--red);background:var(--red-bg);padding:3px 8px;border-radius:6px;display:inline-block;max-width:100%;overflow-wrap:anywhere}
.adm-tr-btn-prev{white-space:nowrap !important;display:inline-flex;align-items:center;gap:6px}

@media (max-width: 1120px){
  .adm-tr-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media (max-width: 960px){
  .adm-tr-table thead{display:none}
  .adm-tr-table,.adm-tr-table tbody,.adm-tr-table tr,.adm-tr-table td{display:block;width:100%;box-sizing:border-box}
  .adm-tr-table tr{padding:14px;margin-bottom:12px;border:1px solid var(--bd);border-radius:12px;background:var(--bg)}
  .adm-tr-table td{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:7px 0;border:none !important;text-align:right !important}
  .adm-tr-table td:first-child{display:block;text-align:left !important;padding-bottom:10px;margin-bottom:6px;border-bottom:1px solid var(--bd) !important}
  .adm-tr-table td:not(:first-child):not(:last-child)::before{content:attr(data-label);font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:var(--mut);text-align:left;flex-shrink:0}
  .adm-tr-table td:last-child{padding-top:10px;margin-top:6px;border-top:1px solid var(--bd) !important;justify-content:flex-end}
  .adm-tr-audio-player{width:100%;max-width:260px}
}
@media (max-width: 600px){
  .adm-tr-kpis{grid-template-columns:minmax(0,1fr)}
  .adm-tr-filters input[type="search"],.adm-tr-filters select{width:100%;flex:1 1 100%}
}
</style>

<div class="ph rise">
    <div>
        <h2>Translations &amp; Chapter Audio</h2>
        <p>Review all translated stories and chapter audios submitted by translators. Preview directly on the site or hide items that need revision — the translator is notified automatically.</p>
    </div>
    <div class="sp"></div>
    <a class="btn sec" href="{{ route('admin.dashboard') }}">{!! Icons::svg('home', 'sm') !!}Dashboard</a>
</div>

{{-- Exact Live KPI Summary Cards --}}
<div class="adm-tr-kpis rise">
    <div class="card adm-tr-kpi">
        <div class="adm-tr-kpi-ic" style="background:var(--pri-soft);color:var(--pri)"><i class="fas fa-language" aria-hidden="true"></i></div>
        <div style="min-width:0">
            <div class="adm-tr-kpi-val">{{ number_format($stats['translations_total']) }}</div>
            <div class="adm-tr-kpi-lbl">Translated Chapters</div>
            <div class="adm-tr-kpi-sub">
                <span style="color:var(--grn)">{{ $stats['translations_visible'] }} visible</span>
                <span>·</span>
                <span style="color:var(--red)">{{ $stats['translations_hidden'] }} hidden</span>
            </div>
        </div>
    </div>
    <div class="card adm-tr-kpi">
        <div class="adm-tr-kpi-ic" style="background:var(--cy-bg);color:var(--cy)"><i class="fas fa-headphones" aria-hidden="true"></i></div>
        <div style="min-width:0">
            <div class="adm-tr-kpi-val">{{ number_format($stats['audios_total']) }}</div>
            <div class="adm-tr-kpi-lbl">Chapter Audios</div>
            <div class="adm-tr-kpi-sub">
                <span style="color:var(--grn)">{{ $stats['audios_visible'] }} visible</span>
                <span>·</span>
                <span style="color:var(--red)">{{ $stats['audios_hidden'] }} hidden</span>
            </div>
        </div>
    </div>
    <div class="card adm-tr-kpi">
        <div class="adm-tr-kpi-ic" style="background:var(--red-bg);color:var(--red)"><i class="fas fa-eye-slash" aria-hidden="true"></i></div>
        <div style="min-width:0">
            <div class="adm-tr-kpi-val">{{ number_format($stats['translations_hidden'] + $stats['audios_hidden']) }}</div>
            <div class="adm-tr-kpi-lbl">Hidden by Admin</div>
            <div class="adm-tr-kpi-sub">
                <span>Awaiting translator updates</span>
            </div>
        </div>
    </div>
    <div class="card adm-tr-kpi">
        <div class="adm-tr-kpi-ic" style="background:var(--grn-bg);color:var(--grn)"><i class="fas fa-globe" aria-hidden="true"></i></div>
        <div style="min-width:0">
            <div class="adm-tr-kpi-val">{{ number_format($stats['languages_count']) }}</div>
            <div class="adm-tr-kpi-lbl">Active Languages</div>
            <div class="adm-tr-kpi-sub">
                <span>Tracked across site &amp; audio</span>
            </div>
        </div>
    </div>
</div>

{{-- Tabs + Search & Filter Bar --}}
<div class="card rise" style="padding:14px 16px;display:flex;flex-direction:column;gap:12px">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
        <div class="adm-tr-tabs" role="tablist">
            <a class="adm-tr-tab {{ $tab === 'all' ? 'on' : '' }}" href="{{ route('admin.translations.index', array_merge(request()->except('tp', 'ap'), ['tab' => 'all'])) }}">
                <span>All</span>
                <span class="cnt-pill">{{ $stats['translations_total'] + $stats['audios_total'] }}</span>
            </a>
            <a class="adm-tr-tab {{ $tab === 'translations' ? 'on' : '' }}" href="{{ route('admin.translations.index', array_merge(request()->except('tp', 'ap'), ['tab' => 'translations'])) }}">
                <i class="fas fa-language" aria-hidden="true"></i>
                <span>Translated Stories</span>
                <span class="cnt-pill">{{ $translations->total() }}</span>
            </a>
            <a class="adm-tr-tab {{ $tab === 'audios' ? 'on' : '' }}" href="{{ route('admin.translations.index', array_merge(request()->except('tp', 'ap'), ['tab' => 'audios'])) }}">
                <i class="fas fa-headphones" aria-hidden="true"></i>
                <span>Chapter Audios</span>
                <span class="cnt-pill">{{ $audios->total() }}</span>
            </a>
        </div>
    </div>

    <form class="adm-tr-filters" method="get" action="{{ route('admin.translations.index') }}">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search story, chapter, or translator…" aria-label="Search">
        <select name="lang" onchange="this.form.submit()" aria-label="Language">
            <option value="">All languages</option>
            @foreach($languages as $code => $meta)
                <option value="{{ $code }}" @selected($filters['lang'] === $code)>{{ $meta['name'] }} ({{ strtoupper($code) }})</option>
            @endforeach
        </select>
        <select name="visibility" onchange="this.form.submit()" aria-label="Visibility">
            <option value="all" @selected($filters['visibility'] === 'all')>All statuses</option>
            <option value="visible" @selected($filters['visibility'] === 'visible')>Visible on site</option>
            <option value="hidden" @selected($filters['visibility'] === 'hidden')>Hidden by Admin</option>
            <option value="draft" @selected($filters['visibility'] === 'draft')>Translator Draft</option>
        </select>
        <button type="submit" class="btn sm" style="white-space:nowrap">Filter</button>
        @if($filters['q'] !== '' || $filters['lang'] !== '' || $filters['visibility'] !== 'all')
            <a class="btn sm sec" href="{{ route('admin.translations.index', ['tab' => $tab]) }}" style="white-space:nowrap">Reset</a>
        @endif
    </form>
</div>

{{-- Section 1: Translated Stories & Chapters --}}
@if($tab === 'all' || $tab === 'translations')
<div class="card rise">
    <div class="sechd" style="margin-bottom:14px">
        <div>
            <h4><i class="fas fa-language" style="color:var(--pri);margin-right:6px" aria-hidden="true"></i>Translated Stories &amp; Chapters</h4>
            <p class="sub-t">{{ $translations->total() }} {{ $translations->total() === 1 ? 'translated chapter' : 'translated chapters' }} · Toggle off to hide from readers and notify translator.</p>
        </div>
    </div>

    @if($translations->isEmpty())
        <div class="empty">
            <b>No translated stories match your filter.</b><br>
            Translations saved or published by translators will appear here automatically.
        </div>
    @else
        <div class="tw" style="overflow-x:auto">
            <table class="adm-tr-table">
                <thead>
                    <tr>
                        <th>Story &amp; Translated Chapter</th>
                        <th>Language</th>
                        <th>Translator</th>
                        <th>Status</th>
                        <th>Visibility</th>
                        <th style="text-align:right">Preview</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($translations as $tr)
                        @php
                            $bookTitle = $tr->series_title ?: $tr->chapter_title;
                            $cover = $tr->series_cover ? media_url($tr->series_cover) : ($tr->chapter_image ? media_url($tr->chapter_image) : null);
                            $isHidden = (bool) $tr->admin_hidden;
                            $isPublished = $tr->status === 'published';
                            $statusLabel = $isHidden ? 'Hidden by Admin' : ($isPublished ? 'Visible' : 'Draft');
                            $statusTone = $isHidden ? 'er' : ($isPublished ? 'ok' : 'wr');
                            $langLabel = NahauLanguage::label((string) $tr->language);
                            $previewUrl = route('admin.translations.preview', ['news' => $tr->news_id, 'lang' => $tr->language]);
                        @endphp
                        <tr>
                            <td>
                                <div class="cell">
                                    @if($cover)
                                        <img src="{{ $cover }}" alt="" class="adm-tr-cover">
                                    @else
                                        <span class="thumb" style="width:40px;height:54px">{{ strtoupper(mb_substr((string) $bookTitle, 0, 1)) }}</span>
                                    @endif
                                    <div style="min-width:0">
                                        <div class="t" style="overflow-wrap:anywhere">{{ Str::limit((string) $tr->title, 58) }}</div>
                                        <div class="s" style="overflow-wrap:anywhere">
                                            {{ Str::limit((string) $bookTitle, 44) }}
                                            @if($tr->chapter_no) · Ch {{ $tr->chapter_no }} @endif
                                        </div>
                                        <div class="adm-tr-reason" id="tr-reason-{{ $tr->id }}" @if(!$isHidden || !$tr->admin_hidden_reason) style="display:none" @endif>
                                            <i class="fas fa-info-circle" aria-hidden="true"></i>
                                            <span>{{ $tr->admin_hidden_reason }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Language">
                                <span class="bdg {{ $tr->language === 'sw' ? 'sw' : 'en' }}">{{ $langLabel }} ({{ strtoupper($tr->language) }})</span>
                            </td>
                            <td data-label="Translator">
                                <div class="t" style="font-size:12.5px">{{ $tr->translator_name ?: ($tr->translator_email ?: 'Translator') }}</div>
                                <div class="s">{{ $tr->updated_at ? $tr->updated_at->format('d M Y, H:i') : '—' }}</div>
                            </td>
                            <td data-label="Status">
                                <span id="tr-status-{{ $tr->id }}" class="bdg {{ $statusTone }}">{{ $statusLabel }}</span>
                            </td>
                            <td data-label="Visibility">
                                <div class="nh-tog-wrap">
                                    <label class="swt tg" title="Visible / Hidden">
                                        <input type="checkbox"
                                            data-mod-toggle="{{ route('admin.translations.visibility', $tr->id) }}"
                                            data-mod-type="translation"
                                            data-mod-title="{{ $tr->title }}"
                                            data-status-id="tr-status-{{ $tr->id }}"
                                            data-reason-id="tr-reason-{{ $tr->id }}"
                                            @checked(!$isHidden)>
                                        <span></span>
                                    </label>
                                    <small class="tgl">{{ $isHidden ? 'Hidden' : 'Visible' }}</small>
                                </div>
                            </td>
                            <td data-label="Preview" style="text-align:right">
                                <div class="act">
                                    <a class="btn sm soft adm-tr-btn-prev" href="{{ $previewUrl }}" target="_blank" rel="noopener">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                        <span>Preview</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($translations->total() > 0)
            <div class="pgn">
                <span style="margin-right:auto;color:var(--mut);border:0">
                    Showing {{ $translations->firstItem() }}–{{ $translations->lastItem() }} of {{ $translations->total() }}
                </span>
                @if($translations->currentPage() > 1)
                    <a href="{{ $translations->previousPageUrl() }}" aria-label="Previous">&lsaquo;</a>
                @endif
                @foreach(range(max(1, $translations->currentPage() - 2), min($translations->lastPage(), $translations->currentPage() + 2)) as $pg)
                    @if($pg == $translations->currentPage())
                        <span class="on">{{ $pg }}</span>
                    @else
                        <a href="{{ $translations->url($pg) }}">{{ $pg }}</a>
                    @endif
                @endforeach
                @if($translations->hasMorePages())
                    <a href="{{ $translations->nextPageUrl() }}" aria-label="Next">&rsaquo;</a>
                @endif
            </div>
        @endif
    @endif
</div>
@endif

{{-- Section 2: Chapter Audios --}}
@if($tab === 'all' || $tab === 'audios')
<div class="card rise">
    <div class="sechd" style="margin-bottom:14px">
        <div>
            <h4><i class="fas fa-headphones" style="color:var(--cy);margin-right:6px" aria-hidden="true"></i>Chapter Audios</h4>
            <p class="sub-t">{{ $audios->total() }} {{ $audios->total() === 1 ? 'chapter audio' : 'chapter audios' }} · Listen directly, preview in the story, or hide poor audio so the translator can fix it.</p>
        </div>
    </div>

    @if($audios->isEmpty())
        <div class="empty">
            <b>No chapter audios match your filter.</b><br>
            Generated or uploaded chapter audios from translators will appear here automatically.
        </div>
    @else
        <div class="tw" style="overflow-x:auto">
            <table class="adm-tr-table">
                <thead>
                    <tr>
                        <th>Story &amp; Chapter</th>
                        <th>Language</th>
                        <th>Listen / Audio</th>
                        <th>Translator</th>
                        <th>Status</th>
                        <th>Visibility</th>
                        <th style="text-align:right">Preview</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($audios as $au)
                        @php
                            $bookTitle = $au->series_title ?: $au->chapter_title;
                            $cover = $au->series_cover ? media_url($au->series_cover) : ($au->chapter_image ? media_url($au->chapter_image) : null);
                            $isHidden = (bool) $au->admin_hidden;
                            $isPublished = $au->status === 'published';
                            $statusLabel = $isHidden ? 'Hidden by Admin' : ($isPublished ? 'Visible' : 'Draft');
                            $statusTone = $isHidden ? 'er' : ($isPublished ? 'ok' : 'wr');
                            $langLabel = NahauLanguage::label((string) $au->language);
                            $cuesCount = count($au->cues());
                            $previewUrl = route('admin.translations.preview', ['news' => $au->news_id, 'lang' => $au->language]);
                        @endphp
                        <tr>
                            <td>
                                <div class="cell">
                                    @if($cover)
                                        <img src="{{ $cover }}" alt="" class="adm-tr-cover">
                                    @else
                                        <span class="thumb" style="width:40px;height:54px">{{ strtoupper(mb_substr((string) $bookTitle, 0, 1)) }}</span>
                                    @endif
                                    <div style="min-width:0">
                                        <div class="t" style="overflow-wrap:anywhere">{{ Str::limit((string) $bookTitle, 48) }}</div>
                                        <div class="s" style="overflow-wrap:anywhere">
                                            {{ Str::limit((string) $au->chapter_title, 48) }}
                                            @if($au->chapter_no) · Ch {{ $au->chapter_no }} @endif
                                        </div>
                                        <div class="adm-tr-reason" id="au-reason-{{ $au->id }}" @if(!$isHidden || !$au->admin_hidden_reason) style="display:none" @endif>
                                            <i class="fas fa-info-circle" aria-hidden="true"></i>
                                            <span>{{ $au->admin_hidden_reason }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Language">
                                <span class="bdg {{ $au->language === 'sw' ? 'sw' : 'en' }}">{{ $langLabel }} ({{ strtoupper($au->language) }})</span>
                                <div class="s" style="margin-top:4px">{{ $fmtDur($au->duration_seconds) }} · {{ $cuesCount }} words synced</div>
                            </td>
                            <td data-label="Audio">
                                <audio class="adm-tr-audio-player" controls preload="none" src="{{ $au->url() }}?v={{ $au->updated_at?->timestamp ?? time() }}"></audio>
                            </td>
                            <td data-label="Translator">
                                <div class="t" style="font-size:12.5px">{{ $au->creator_name ?: ($au->creator_email ?: 'Translator') }}</div>
                                <div class="s">{{ $au->updated_at ? $au->updated_at->format('d M Y, H:i') : '—' }}</div>
                            </td>
                            <td data-label="Status">
                                <span id="au-status-{{ $au->id }}" class="bdg {{ $statusTone }}">{{ $statusLabel }}</span>
                            </td>
                            <td data-label="Visibility">
                                <div class="nh-tog-wrap">
                                    <label class="swt tg" title="Visible / Hidden">
                                        <input type="checkbox"
                                            data-mod-toggle="{{ route('admin.translations.audios.visibility', $au->id) }}"
                                            data-mod-type="audio"
                                            data-mod-title="{{ $bookTitle }} ({{ strtoupper($au->language) }} Audio)"
                                            data-status-id="au-status-{{ $au->id }}"
                                            data-reason-id="au-reason-{{ $au->id }}"
                                            @checked(!$isHidden)>
                                        <span></span>
                                    </label>
                                    <small class="tgl">{{ $isHidden ? 'Hidden' : 'Visible' }}</small>
                                </div>
                            </td>
                            <td data-label="Preview" style="text-align:right">
                                <div class="act">
                                    <a class="btn sm soft adm-tr-btn-prev" href="{{ $previewUrl }}" target="_blank" rel="noopener">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                        <span>Preview</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($audios->total() > 0)
            <div class="pgn">
                <span style="margin-right:auto;color:var(--mut);border:0">
                    Showing {{ $audios->firstItem() }}–{{ $audios->lastItem() }} of {{ $audios->total() }}
                </span>
                @if($audios->currentPage() > 1)
                    <a href="{{ $audios->previousPageUrl() }}" aria-label="Previous">&lsaquo;</a>
                @endif
                @foreach(range(max(1, $audios->currentPage() - 2), min($audios->lastPage(), $audios->currentPage() + 2)) as $pg)
                    @if($pg == $audios->currentPage())
                        <span class="on">{{ $pg }}</span>
                    @else
                        <a href="{{ $audios->url($pg) }}">{{ $pg }}</a>
                    @endif
                @endforeach
                @if($audios->hasMorePages())
                    <a href="{{ $audios->nextPageUrl() }}" aria-label="Next">&rsaquo;</a>
                @endif
            </div>
        @endif
    @endif
</div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    async function submitToggle(inp, makeVisible, reason) {
        var url = inp.getAttribute('data-mod-toggle');
        var wrap = inp.closest('.nh-tog-wrap');
        var lbl = wrap ? wrap.querySelector('.tgl') : null;
        var statusEl = document.getElementById(inp.getAttribute('data-status-id'));
        var reasonEl = document.getElementById(inp.getAttribute('data-reason-id'));

        inp.disabled = true;
        if (wrap) wrap.classList.add('is-busy');

        try {
            var res = await fetch(url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': NH.csrf
                },
                credentials: 'same-origin',
                body: JSON.stringify({ visible: makeVisible, reason: reason || '' })
            });
            var data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error((data && data.message) || 'Could not update visibility.');
            }
            if (lbl) lbl.textContent = data.visible ? 'Visible' : 'Hidden';
            if (statusEl && data.status_label) {
                statusEl.textContent = data.status_label;
                statusEl.className = 'bdg' + (data.status_tone ? ' ' + data.status_tone : '');
            }
            if (reasonEl) {
                if (data.admin_hidden && data.reason) {
                    reasonEl.style.display = 'inline-block';
                    var sp = reasonEl.querySelector('span');
                    if (sp) sp.textContent = data.reason;
                } else {
                    reasonEl.style.display = 'none';
                }
            }
            if (window.Swal) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: data.message || 'Updated',
                    showConfirmButton: false,
                    timer: 2400
                });
            }
        } catch (err) {
            inp.checked = !makeVisible;
            if (lbl) lbl.textContent = inp.checked ? 'Visible' : 'Hidden';
            if (window.Swal) {
                Swal.fire({ icon: 'error', title: 'Update Failed', text: err.message || 'Please try again.' });
            }
        } finally {
            inp.disabled = false;
            if (wrap) wrap.classList.remove('is-busy');
        }
    }

    document.querySelectorAll('input[data-mod-toggle]').forEach(function (inp) {
        inp.addEventListener('change', async function () {
            var makeVisible = inp.checked;
            var modType = inp.getAttribute('data-mod-type') === 'audio' ? 'Chapter Audio' : 'Translation';
            var title = inp.getAttribute('data-mod-title') || '';

            if (!makeVisible && window.Swal) {
                var result = await Swal.fire({
                    title: 'Hide ' + modType + '?',
                    html: '<div style="font-size:13.5px;color:#475569;margin-bottom:8px">Hiding <b>' + title.replace(/</g, '&lt;') + '</b> removes it from readers and notifies the translator immediately.</div>',
                    input: 'textarea',
                    inputPlaceholder: 'Optional note for translator (e.g., fix grammar in paragraph 2, audio cuts off early)...',
                    inputAttributes: { maxlength: 450, rows: 3 },
                    showCancelButton: true,
                    confirmButtonText: 'Hide & Notify Translator',
                    confirmButtonColor: '#dc2626',
                    cancelButtonText: 'Cancel'
                });
                if (!result.isConfirmed) {
                    inp.checked = true;
                    return;
                }
                await submitToggle(inp, false, result.value || '');
            } else {
                await submitToggle(inp, makeVisible, '');
            }
        });
    });
})();
</script>
@endpush

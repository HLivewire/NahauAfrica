@extends('nahau-admin.layout')
@section('title', 'All Stories — Translator')
@section('content')
@php
    use App\Nahau\Icons;
    use App\Models\NahauLanguage;
@endphp

<style>
.tr-filter-bar{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.tr-filter-search{flex:1;min-width:200px;padding:9px 14px;border:1px solid var(--bd);border-radius:9px;background:var(--bg);color:var(--ink);font:inherit;box-sizing:border-box}
.tr-filter-sel{padding:9px 12px;border:1px solid var(--bd);border-radius:9px;background:var(--bg);color:var(--ink);font:inherit;box-sizing:border-box}
.tr-stories-table{width:100%;min-width:0 !important;border-collapse:collapse;table-layout:auto}
.tr-stories-table th,.tr-stories-table td{padding:13px 10px;vertical-align:middle}
.tr-st-action{display:inline-flex;align-items:center;gap:6px;white-space:nowrap !important;flex-shrink:0;padding:8px 14px;font-size:12.5px;font-weight:700}

@media (max-width: 960px){
  .tr-filter-search,.tr-filter-sel{width:100%;flex:1 1 180px}
  .tr-stories-table thead{display:none}
  .tr-stories-table,.tr-stories-table tbody,.tr-stories-table tr,.tr-stories-table td{display:block;width:100%;box-sizing:border-box}
  .tr-stories-table tr{padding:14px;margin-bottom:12px;border:1px solid var(--bd);border-radius:12px;background:var(--bg)}
  .tr-stories-table td{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:6px 0;border:none !important;text-align:right !important}
  .tr-stories-table td:first-child{display:block;text-align:left !important;padding-bottom:10px;margin-bottom:6px;border-bottom:1px solid var(--bd) !important}
  .tr-stories-table td:not(:first-child):not(:last-child)::before{content:attr(data-label);font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--mut);text-align:left}
  .tr-stories-table td:last-child{padding-top:10px;margin-top:6px;border-top:1px solid var(--bd) !important;justify-content:flex-end}
}
</style>

<div class="ph rise">
    <div>
        <h2>All Stories</h2>
        <p>Pick any story across Fiction, Relationships, or African Heroes to translate chapters and manage chapter audio.</p>
    </div>
    <div class="sp"></div>
    <a class="btn sec" href="{{ route('translator.dashboard') }}">{!! Icons::svg('home') !!}Dashboard</a>
</div>

{{-- Responsive Filter Bar --}}
<form class="card rise" method="get" action="{{ route('translator.stories.index') }}" style="margin-bottom:20px;padding:16px 18px">
    <div class="tr-filter-bar">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search title, contributor, or section…" class="tr-filter-search">

        <select name="section" onchange="this.form.submit()" class="tr-filter-sel">
            <option value="all" @selected($filters['section'] === 'all')>All Sections</option>
            @foreach($sections as $sk => $sv)
                <option value="{{ $sk }}" @selected($filters['section'] === $sk)>{{ $sv }}</option>
            @endforeach
        </select>

        <select name="status" onchange="this.form.submit()" class="tr-filter-sel">
            <option value="all" @selected($filters['status'] === 'all')>All Statuses ({{ $totalAll }})</option>
            <option value="translated" @selected($filters['status'] === 'translated')>Translated ({{ $translatedAll }})</option>
            <option value="untranslated" @selected($filters['status'] === 'untranslated')>Not Translated ({{ $untranslatedAll }})</option>
        </select>

        <select name="lang" onchange="this.form.submit()" class="tr-filter-sel">
            <option value="">Any Target Language</option>
            @foreach($languages as $code => $lm)
                <option value="{{ $code }}" @selected($filters['lang'] === $code)>Translate to {{ $lm['name'] }}</option>
            @endforeach
        </select>

        <button type="submit" class="btn sm" style="white-space:nowrap">Filter</button>
        @if($filters['q'] !== '' || $filters['section'] !== 'all' || $filters['status'] !== 'all' || $filters['lang'] !== '')
            <a href="{{ route('translator.stories.index') }}" class="btn sm sec" style="white-space:nowrap">Reset</a>
        @endif
    </div>
</form>

<div class="card rise" style="overflow:hidden">
    @if($stories->isEmpty())
        <div class="empty"><b>No matching stories found.</b><br>Try clearing your filters to view all Fiction, Relationships, and African Heroes stories.</div>
    @else
        <table class="tr-stories-table">
            <thead>
                <tr>
                    <th>Story</th>
                    <th>Section</th>
                    <th>Original</th>
                    <th>Chapters</th>
                    <th>Translations</th>
                    <th>Audio</th>
                    <th style="text-align:right">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($stories as $b)
                    <tr>
                        <td>
                            <div class="cell">
                                @if($b['cover'])
                                    <img src="{{ $b['cover'] }}" alt="" style="width:38px;height:52px;border-radius:6px;object-fit:cover;flex:none;border:1px solid var(--bd)">
                                @else
                                    <span class="mini" style="width:38px;height:52px;border-radius:6px">{{ strtoupper(mb_substr($b['title'], 0, 1)) }}</span>
                                @endif
                                <div style="min-width:0">
                                    <div class="t" style="font-weight:700;overflow-wrap:anywhere">{{ $b['title'] }}</div>
                                    <div class="s">by {{ $b['author_name'] }}</div>
                                </div>
                            </div>
                        </td>
                        <td data-label="Section"><span class="bdg">{{ $b['section_name'] }}</span></td>
                        <td data-label="Original">
                            <span class="bdg {{ $b['orig_lang'] === 'sw' ? 'sw' : 'en' }}">
                                {{ NahauLanguage::label($b['orig_lang']) }}
                            </span>
                        </td>
                        <td data-label="Chapters">
                            <span><b>{{ $b['chapters_count'] }}</b> <span style="color:var(--mut);font-size:12px">{{ $b['chapters_count'] === 1 ? 'ch' : 'chs' }}</span></span>
                        </td>
                        <td data-label="Translations">
                            <div style="display:flex;gap:5px;flex-wrap:wrap;justify-content:flex-end">
                                @forelse($b['published_langs'] as $pl)
                                    <span class="bdg ok">{{ strtoupper($pl) }} <i class="fas fa-check" aria-hidden="true"></i></span>
                                @empty
                                    @if(!empty($b['draft_langs']))
                                        @foreach($b['draft_langs'] as $dl)
                                            <span class="bdg wr">{{ strtoupper($dl) }} Draft</span>
                                        @endforeach
                                    @else
                                        <span class="bdg">Not translated</span>
                                    @endif
                                @endforelse
                            </div>
                        </td>
                        <td data-label="Audio">
                            <div style="display:flex;gap:5px;flex-wrap:wrap;justify-content:flex-end">
                                @forelse($b['published_audio_langs'] as $al)
                                    <span class="bdg pr"><i class="fas fa-headphones" aria-hidden="true"></i> {{ strtoupper($al) }}</span>
                                @empty
                                    @if(!empty($b['draft_audio_langs']))
                                        @foreach($b['draft_audio_langs'] as $dal)
                                            <span class="bdg wr">{{ strtoupper($dal) }} Draft</span>
                                        @endforeach
                                    @else
                                        <span style="color:var(--mut);font-size:12px">—</span>
                                    @endif
                                @endforelse
                            </div>
                        </td>
                        <td data-label="Action" style="text-align:right">
                            <a class="btn sm tr-st-action" href="{{ route('translator.stories.show', ['news' => $b['book_id'], 'lang' => $filters['lang'] ?: null]) }}">
                                <i class="fas fa-pen" aria-hidden="true"></i>
                                <span>Translate &amp; Audio</span>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if($stories->total() > 0)
            <div class="pgn">
                <span style="margin-right:auto;color:var(--mut);border:0">
                    Showing {{ $stories->firstItem() }}–{{ $stories->lastItem() }} of {{ $stories->total() }}
                </span>
                @if($stories->currentPage() > 1)
                    <a href="{{ $stories->previousPageUrl() }}" aria-label="Previous">&lsaquo;</a>
                @endif
                @foreach(range(max(1, $stories->currentPage() - 2), min($stories->lastPage(), $stories->currentPage() + 2)) as $pg)
                    @if($pg == $stories->currentPage())
                        <span class="on">{{ $pg }}</span>
                    @else
                        <a href="{{ $stories->url($pg) }}">{{ $pg }}</a>
                    @endif
                @endforeach
                @if($stories->hasMorePages())
                    <a href="{{ $stories->nextPageUrl() }}" aria-label="Next">&rsaquo;</a>
                @endif
            </div>
        @endif
    @endif
</div>
@endsection

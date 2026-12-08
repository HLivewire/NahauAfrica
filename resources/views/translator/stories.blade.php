@extends('nahau-admin.layout')
@section('title', 'All Stories — Translator')
@section('content')
@php
    use App\Nahau\Icons;
    use App\Models\NahauChapterTranslation;
@endphp

<div class="ph rise">
    <div>
        <h2>All Stories</h2>
        <p>Pick any story across Fiction, Relationships, or African Heroes to translate chapters and generate chapter audio.</p>
    </div>
    <div class="sp"></div>
    <a class="btn sec" href="{{ route('translator.dashboard') }}">{!! Icons::svg('home') !!}Dashboard</a>
</div>

{{-- Quick Filter Bar --}}
<form class="card rise" method="get" action="{{ route('translator.stories.index') }}" style="margin-bottom:20px;padding:16px 18px">
    <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search title, contributor, or section…" style="flex:1;min-width:220px;padding:9px 14px;border:1px solid var(--bd);border-radius:9px;background:var(--bg);color:var(--ink);font:inherit">

        <select name="section" onchange="this.form.submit()" style="padding:9px 12px;border:1px solid var(--bd);border-radius:9px;background:var(--bg);color:var(--ink);font:inherit">
            <option value="all" @selected($filters['section'] === 'all')>All Sections</option>
            @foreach($sections as $sk => $sv)
                <option value="{{ $sk }}" @selected($filters['section'] === $sk)>{{ $sv }}</option>
            @endforeach
        </select>

        <select name="status" onchange="this.form.submit()" style="padding:9px 12px;border:1px solid var(--bd);border-radius:9px;background:var(--bg);color:var(--ink);font:inherit">
            <option value="all" @selected($filters['status'] === 'all')>All Statuses ({{ $totalAll }})</option>
            <option value="translated" @selected($filters['status'] === 'translated')>Translated ({{ $translatedAll }})</option>
            <option value="untranslated" @selected($filters['status'] === 'untranslated')>Not Translated ({{ $untranslatedAll }})</option>
        </select>

        <select name="lang" onchange="this.form.submit()" style="padding:9px 12px;border:1px solid var(--bd);border-radius:9px;background:var(--bg);color:var(--ink);font:inherit">
            <option value="">Any Target Language</option>
            @foreach($languages as $code => $lm)
                <option value="{{ $code }}" @selected($filters['lang'] === $code)>Translate to {{ $lm['name'] }}</option>
            @endforeach
        </select>

        <button type="submit" class="btn sm">Filter</button>
        @if($filters['q'] !== '' || $filters['section'] !== 'all' || $filters['status'] !== 'all' || $filters['lang'] !== '')
            <a href="{{ route('translator.stories.index') }}" class="btn sm sec">Reset</a>
        @endif
    </div>
</form>

<div class="card rise">
    @if($stories->isEmpty())
        <div class="empty"><b>No matching stories found.</b><br>Try clearing your filters to view all Fiction, Relationships, and African Heroes stories.</div>
    @else
        <div class="tw">
            <table>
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
                                    <div>
                                        <div class="t" style="font-weight:700">{{ $b['title'] }}</div>
                                        <div class="s">by {{ $b['author_name'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="bdg">{{ $b['section_name'] }}</span></td>
                            <td>
                                <span class="bdg {{ $b['orig_lang'] === 'sw' ? 'sw' : 'en' }}">
                                    {{ NahauChapterTranslation::languageLabel($b['orig_lang']) }}
                                </span>
                            </td>
                            <td>
                                <b>{{ $b['chapters_count'] }}</b>
                                <span style="color:var(--mut);font-size:12px">{{ $b['chapters_count'] === 1 ? 'chapter' : 'chapters' }}</span>
                            </td>
                            <td>
                                <div style="display:flex;gap:5px;flex-wrap:wrap">
                                    @forelse($b['published_langs'] as $pl)
                                        <span class="bdg ok">{{ strtoupper($pl) }} ✓</span>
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
                            <td>
                                <div style="display:flex;gap:5px;flex-wrap:wrap">
                                    @forelse($b['published_audio_langs'] as $al)
                                        <span class="bdg pr">{{ strtoupper($al) }} Audio</span>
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
                            <td style="text-align:right">
                                <a class="btn sm" href="{{ route('translator.stories.show', ['news' => $b['book_id'], 'lang' => $filters['lang'] ?: null]) }}">
                                    {!! Icons::svg('edit', 'sm') !!}Translate &amp; Audio
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

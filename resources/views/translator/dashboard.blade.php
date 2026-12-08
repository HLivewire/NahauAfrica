@extends('nahau-admin.layout')
@section('title', 'Translator Dashboard')
@section('content')
@php
    use App\Nahau\Icons;
    use App\Models\NahauChapterTranslation;
    use Illuminate\Support\Str;
@endphp

<div class="ph rise">
    <div>
        <h2>Hello, {{ $u->first_name ?: 'Translator' }}</h2>
        <p>Track story translation coverage across languages, translate chapters, and generate synchronized chapter audio for Nahau Africa readers.</p>
    </div>
    <div class="sp"></div>
    <a class="btn" href="{{ route('translator.stories.index') }}">{!! Icons::svg('book') !!}All Stories</a>
    <a class="btn sec" href="{{ route('translator.stories.index', ['status' => 'untranslated']) }}">{!! Icons::svg('globe') !!}Untranslated Queue</a>
</div>

{{-- KPI Summary Banners --}}
<div class="chips rise" style="margin:0 0 20px">
    <div class="chip2">
        <div class="bl" style="background:var(--pri-soft);color:var(--pri)">{!! Icons::svg('book') !!}</div>
        <div>
            <b>{{ number_format($totalStories) }}</b>
            <span>Total Published Stories</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--grn-bg);color:var(--grn)">{!! Icons::svg('check') !!}</div>
        <div>
            <b>{{ number_format($translatedStories) }}</b>
            <span>Stories With Translation ({{ $publishedTranslationsCount }} chapters)</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--org-bg);color:var(--org)">{!! Icons::svg('clock') !!}</div>
        <div>
            <b>{{ number_format($untranslatedStories) }}</b>
            <span>Stories Without Translation</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--cy-bg);color:var(--cy)">{!! Icons::svg('headphones') !!}</div>
        <div>
            <b>{{ number_format($publishedAudiosCount) }}</b>
            <span>Published Chapter Audios ({{ $draftAudiosCount }} draft)</span>
        </div>
    </div>
</div>

{{-- Graphs Grid: Translated vs Not Translated, Section Breakdown, Completion Gauge --}}
<div class="dgrid rise" style="margin-bottom:20px">
    <div class="card">
        <h4>Translated vs Not Translated by Section</h4>
        <p class="sub-t">Stories with published translations compared against stories awaiting translation across Fiction, Relationships &amp; African Heroes</p>
        <div class="cwrap" id="trSectionChart" style="margin-top:12px"></div>
    </div>

    <div class="card">
        <h4>Stories Translation Status</h4>
        <p class="sub-t">Number of stories that have a translation vs stories that do not yet have a translation</p>
        <div id="trStatusDonut"></div>
        <div class="lg-row"><i style="background:var(--pri)"></i>Translated Stories<span>{{ $translatedStories }}</span></div>
        <div class="lg-row"><i style="background:#9DB6FF"></i>Not Translated<span>{{ $untranslatedStories }}</span></div>
    </div>

    <div class="card">
        <h4>Translation Coverage</h4>
        <p class="sub-t">Percentage of published stories available in multiple languages</p>
        <div id="trCompletionGauge"></div>
        <div class="lg-row"><i style="background:var(--pri)"></i>Translated<span>{{ $completionPct }}%</span></div>
        <div class="lg-row"><i style="background:var(--hov)"></i>Draft Chapters<span>{{ $draftTranslationsCount }}</span></div>
    </div>
</div>

{{-- Language List for Translation (Chart + Table) --}}
<div class="card rise" style="margin-bottom:20px">
    <div class="sechd">
        <div>
            <h4>Languages Available for Translation</h4>
            <p class="sub-t">Manage translation &amp; audio coverage across Nahau Africa's supported reading languages</p>
        </div>
        <div class="sp"></div>
        <a class="btn sm sec" href="{{ route('translator.stories.index') }}">Open All Stories</a>
    </div>

    <div style="margin:12px 0 22px" id="trLangBars"></div>

    <div class="tw">
        <table>
            <thead>
                <tr>
                    <th>Language</th>
                    <th>Code</th>
                    <th>Original Stories</th>
                    <th>Translated Stories</th>
                    <th>Awaiting Translation</th>
                    <th>Published Chapters</th>
                    <th>Audio Chapters</th>
                    <th style="text-align:right">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($languageRows as $lr)
                    <tr>
                        <td>
                            <div class="t" style="font-weight:700">{{ $lr['name'] }}</div>
                            <div class="s">{{ $lr['native'] }}</div>
                        </td>
                        <td><span class="bdg {{ $lr['code'] === 'sw' ? 'sw' : ($lr['code'] === 'en' ? 'en' : '') }}">{{ strtoupper($lr['code']) }}</span></td>
                        <td><b>{{ $lr['original_stories'] }}</b></td>
                        <td><span class="bdg ok">{{ $lr['translated_stories'] }}</span></td>
                        <td><span class="bdg {{ $lr['needs_translation'] > 0 ? 'wr' : '' }}">{{ $lr['needs_translation'] }}</span></td>
                        <td>{{ $lr['published_chapters'] }} @if($lr['draft_chapters'])<small style="color:var(--mut)">({{ $lr['draft_chapters'] }} draft)</small>@endif</td>
                        <td>
                            @if($lr['audio_supported'])
                                <span class="bdg pr">{{ $lr['published_audios'] }} live</span>
                            @else
                                <span style="color:var(--mut);font-size:12px">Text only</span>
                            @endif
                        </td>
                        <td style="text-align:right">
                            <a class="btn sm soft" href="{{ route('translator.stories.index', ['lang' => $lr['code']]) }}">
                                {!! Icons::svg('edit', 'sm') !!}Translate to {{ strtoupper($lr['code']) }}
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Recent Translation Updates --}}
<div class="card rise">
    <div class="sechd">
        <div>
            <h4>Recent Translation Activity</h4>
            <p class="sub-t">Latest chapter translations saved or published by the translation team</p>
        </div>
    </div>
    @if($recentTranslations->isEmpty())
        <div class="empty">No chapter translations created yet. Open <b>My Stories → All Stories</b> to pick a story and start translating!</div>
    @else
        <div class="tw">
            <table>
                <thead>
                    <tr>
                        <th>Translated Chapter</th>
                        <th>Language</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th style="text-align:right">Studio</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentTranslations as $rt)
                        <tr>
                            <td>
                                <div class="t">{{ Str::limit($rt->title, 58) }}</div>
                                @if($rt->chapter)
                                    <div class="s">Original: {{ Str::limit($rt->chapter->title, 52) }}</div>
                                @endif
                            </td>
                            <td><span class="bdg {{ $rt->language === 'sw' ? 'sw' : 'en' }}">{{ NahauChapterTranslation::languageLabel($rt->language) }}</span></td>
                            <td><span class="bdg {{ $rt->status === 'published' ? 'ok' : 'wr' }}">{{ ucfirst($rt->status) }}</span></td>
                            <td>{{ $rt->updated_at?->diffForHumans() }}</td>
                            <td style="text-align:right">
                                <a class="btn sm sec" href="{{ route('translator.stories.show', ['news' => $rt->news_id, 'chapter' => $rt->news_id, 'lang' => $rt->language]) }}">Open</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    if (window.NH) {
        NH.multi(
            document.getElementById('trSectionChart'),
            @json($sectionLabels),
            [
                { name: 'Translated', vals: @json($sectionTranslated) },
                { name: 'Not Translated', vals: @json($sectionUntranslated) }
            ]
        );
        NH.donut(
            document.getElementById('trStatusDonut'),
            @json($statusDonut)
        );
        NH.gauge(
            document.getElementById('trCompletionGauge'),
            {{ $completionPct }}
        );
        NH.bars(
            document.getElementById('trLangBars'),
            @json($langChartRows)
        );
    }
})();
</script>
@endpush

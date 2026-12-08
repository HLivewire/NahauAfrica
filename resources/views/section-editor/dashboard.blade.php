@extends('nahau-admin.layout')
@section('title', 'Section Editor Dashboard')
@section('content')
@php
    use App\Nahau\Icons;
@endphp

<div class="ph rise">
    <div>
        <h2>Hello, {{ $u->first_name ?: 'Section Editor' }}</h2>
        <p>Manage Nahau Africa's public sections, policies, team, editorial standards, and opportunities. All metrics reflect live site records.</p>
    </div>
    <div class="sp"></div>
    <a class="btn" href="{{ route('sectioneditor.write.index') }}">{!! Icons::svg('edit') !!}Write for Us</a>
    <a class="btn sec" href="{{ route('sectioneditor.pages.index') }}">{!! Icons::svg('file') !!}Policy Pages</a>
</div>

<form class="rangebar rise" method="get" action="{{ route('sectioneditor.dashboard') }}">
    <b style="font-size:13px">Period</b>
    <select name="range" onchange="this.form.submit()">
        @foreach([7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days', 365 => 'Last 1 year'] as $k => $v)
            <option value="{{ $k }}" @selected($range == $k)>{{ $v }}</option>
        @endforeach
    </select>
    <span class="sub-t" style="margin:0">{{ $from->format('M j') }} – {{ $to->format('M j, Y') }}</span>
</form>

{{-- Real-Data Readership Activity Graph --}}
<div class="card rise" style="margin-bottom:20px">
    <div class="kpi">
        <div>
            <h4>Site Readership &amp; Activity</h4>
            <p class="sub-t">Page reads and unique visitors per day over the selected period</p>
        </div>
        <b>{{ number_format($readsTotal) }}</b>
    </div>
    <div class="cwrap" id="seReadsChart" style="margin-top:10px"></div>
    @unless($hasReads && $readsTotal)
        <div class="empty">Live reader traffic metrics will populate automatically as readers open stories on Nahau Africa.</div>
    @endunless
</div>

{{-- Real-Data KPI Summary Banners --}}
<div class="chips rise" style="margin:0 0 20px">
    <div class="chip2">
        <div class="bl" style="background:var(--pri-soft);color:var(--pri)">{!! Icons::svg('file') !!}</div>
        <div>
            <b>{{ number_format($pagesTotal) }}</b>
            <span>Policy Pages ({{ $pagesVisible }} visible)</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--cy-bg);color:var(--cy)">{!! Icons::svg('users') !!}</div>
        <div>
            <b>{{ number_format($teamTotal) }}</b>
            <span>Team Members ({{ $teamVisible }} visible)</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--org-bg);color:var(--org)">{!! Icons::svg('globe') !!}</div>
        <div>
            <b>{{ number_format($cmsBlocksTotal) }}</b>
            <span>Site CMS Cards &amp; Standards</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--grn-bg);color:var(--grn)">{!! Icons::svg('briefcase') !!}</div>
        <div>
            <b>{{ number_format($oppOpen) }}</b>
            <span>Open Opportunities ({{ $oppsTotal }} total)</span>
        </div>
    </div>
</div>

{{-- Real-Data Graphs Grid --}}
<div class="dgrid rise" style="margin-bottom:20px">
    <div class="card">
        <h4>Managed Site Content Blocks</h4>
        <p class="sub-t">Live counts across policies, team, values, write-for-us &amp; standards</p>
        <div class="cwrap" id="seContentChart" style="margin-top:12px"></div>
    </div>
    <div class="card">
        <h4>Site Visibility Status</h4>
        <p class="sub-t">Visible vs hidden records across Policy Pages &amp; Team</p>
        <div id="seVisDonut"></div>
        <div class="lg-row"><i style="background:var(--pri)"></i>Visible<span>{{ $pagesVisible + $teamVisible }}</span></div>
        <div class="lg-row"><i style="background:#9DB6FF"></i>Hidden<span>{{ $pagesHidden + $teamHidden }}</span></div>
    </div>
    <div class="card">
        <h4>Opportunities Status</h4>
        <p class="sub-t">Open opportunities vs closed listings</p>
        <div id="seOppGauge"></div>
        <div class="lg-row"><i style="background:var(--pri)"></i>Open<span>{{ $oppOpen }}</span></div>
        <div class="lg-row"><i style="background:var(--hov)"></i>Closed<span>{{ $oppClosed }}</span></div>
    </div>
</div>

{{-- Managed Site Sections Quick Access Table --}}
<div class="card rise">
    <div class="sechd">
        <div>
            <h4>Managed Website Sections</h4>
            <p class="sub-t">Direct access to edit and preview every section under Section Editor control</p>
        </div>
    </div>
    <div class="tw">
        <table>
            <thead>
                <tr>
                    <th>Section</th>
                    <th>Content Summary</th>
                    <th>Last Updated</th>
                    <th style="text-align:right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sectionsOverview as $sec)
                    <tr>
                        <td><div class="t">{{ $sec['name'] }}</div></td>
                        <td><span class="bdg ok">{{ $sec['count'] }}</span></td>
                        <td>{{ $sec['updated'] ? \Illuminate\Support\Carbon::parse($sec['updated'])->format('d M Y, H:i') : 'Default copy' }}</td>
                        <td>
                            <div class="act">
                                <a class="btn sm soft ico" href="{{ $sec['preview_url'] }}" target="_blank" rel="noopener" title="Preview live section" aria-label="Preview {{ $sec['name'] }}">
                                    {!! Icons::svg('eye', 'sm') !!}
                                </a>
                                <a class="btn sm sec" href="{{ $sec['edit_url'] }}">
                                    {!! Icons::svg('edit', 'sm') !!}Edit
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    if (window.NH) {
        NH.multi(
            document.getElementById('seReadsChart'),
            @json($rLabels),
            [
                { name: 'Page reads', vals: @json($rReads) },
                { name: 'Unique visitors', vals: @json($rUniq) }
            ]
        );
        NH.line(
            document.getElementById('seContentChart'),
            @json($contentChartLabels),
            @json($contentChartVals)
        );
        NH.donut(
            document.getElementById('seVisDonut'),
            @json($visibilityDonut)
        );
        NH.gauge(
            document.getElementById('seOppGauge'),
            {{ ($oppOpen + $oppClosed) > 0 ? round(($oppOpen / ($oppOpen + $oppClosed)) * 100) : 0 }}
        );
    }
})();
</script>
@endpush

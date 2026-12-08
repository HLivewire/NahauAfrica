@extends('nahau-admin.layout')
@section('title', 'Opportunities')
@section('content')
@php
    use App\Nahau\Icons;
@endphp

<div class="ph rise">
    <div>
        <h2>Jobs &amp; Opportunities</h2>
        <p>{{ $rows->total() }} {{ $rows->total() === 1 ? 'listing' : 'listings' }} · Full job creation workflow coming in the next step.</p>
    </div>
    <div class="sp"></div>
    <div class="tools">
        <input type="search" id="tf" placeholder="Search opportunities…" aria-label="Search opportunities">
    </div>
</div>

<div class="card rise">
@if($rows->isEmpty())
    <div class="empty"><b>No opportunities listed yet.</b></div>
@else
    <div class="tw">
        <table id="tt">
            <thead>
                <tr>
                    <th>Job / Opportunity</th>
                    <th>Type</th>
                    <th>Employer</th>
                    <th>Closing Date</th>
                    <th>Status</th>
                    <th style="text-align:right">Preview</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $r)
                    @php $isPub = strtolower((string) $r->status) === 'published'; @endphp
                    <tr>
                        <td><div class="t">{{ $r->title }}</div></td>
                        <td><span class="bdg">{{ ucfirst((string) $r->type) }}</span></td>
                        <td>{{ $r->employer }}</td>
                        <td>{{ $r->closing_date ? \Illuminate\Support\Carbon::parse($r->closing_date)->format('d M Y') : '—' }}</td>
                        <td><span class="bdg {{ $isPub ? 'ok' : '' }}">{{ ucfirst((string) $r->status) }}</span></td>
                        <td>
                            <div class="act">
                                @if($isPub && $r->slug)
                                    <a class="btn sm soft ico" href="{{ nroute('opportunity', ['slug' => $r->slug]) }}" target="_blank" rel="noopener" title="Preview opportunity">
                                        {!! Icons::svg('eye', 'sm') !!}
                                    </a>
                                @else
                                    <span style="color:var(--mut2)">—</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($rows->hasPages())
        <div class="pgn">
            @foreach($rows->getUrlRange(1, $rows->lastPage()) as $p => $url)
                @if($p == $rows->currentPage())
                    <span class="on">{{ $p }}</span>
                @else
                    <a href="{{ $url }}">{{ $p }}</a>
                @endif
            @endforeach
        </div>
    @endif
@endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    var f = document.getElementById('tf'), t = document.getElementById('tt');
    if (!f || !t) return;
    f.addEventListener('input', function () {
        var q = f.value.toLowerCase();
        t.querySelectorAll('tbody tr').forEach(function (r) {
            r.style.display = r.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
        });
    });
})();
</script>
@endpush

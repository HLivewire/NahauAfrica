@extends('nahau-admin.layout')
@section('title', 'Opportunities')
@section('content')
@php
    use App\Nahau\Icons;
    use Illuminate\Support\Str;
    $types = config('nahau.opportunity_types', []);
@endphp
<div class="ph rise">
    <div>
        <h2>Opportunities</h2>
        <p>{{ $rows->total() }} {{ $rows->total() === 1 ? 'opportunity' : 'opportunities' }}</p>
    </div>
    <div class="sp"></div>
    <div class="tools">
        <input type="search" id="tf" placeholder="Search opportunities…" aria-label="Search opportunities">
    </div>
</div>

<div class="card rise">
@if($rows->isEmpty())
    <div class="empty"><b>No opportunities yet.</b><br>Opportunities reviewed by Section Editors will appear here.</div>
@else
    <div class="tw">
        <table id="tt">
            <thead>
                <tr>
                    <th>Jobs</th>
                    <th>Type</th>
                    <th>Employer</th>
                    <th>Opening date</th>
                    <th>Closing date</th>
                    <th>Status</th>
                    <th>Visibility</th>
                    <th style="text-align:right">Preview</th>
                </tr>
            </thead>
            <tbody>
            @foreach($rows as $r)
                @php
                    $isPublished = $r->status === 'published';
                    $isRejected = $r->status === 'rejected';
                    $statusLabel = $isPublished ? 'Published' : ($isRejected ? 'Rejected' : ucfirst((string) ($r->status ?: 'Draft')));
                    $statusTone = $isPublished ? 'ok' : ($isRejected ? 'er' : '');
                    $openingDate = $r->opening_date ?: ($r->published_at ?: $r->created_at);
                    $isVisible = (int) ($r->visible ?? 1) === 1;
                    $typeLabel = $types[$r->type] ?? ucfirst((string) $r->type);
                @endphp
                <tr>
                    <td><div class="t">{{ Str::limit($r->title, 56) }}</div></td>
                    <td><span class="bdg in">{{ $typeLabel }}</span></td>
                    <td>{{ Str::limit((string) $r->employer, 40) }}</td>
                    <td style="white-space:nowrap">{{ $openingDate ? $openingDate->format('d M Y') : '—' }}</td>
                    <td style="white-space:nowrap">{{ $r->closing_date ? $r->closing_date->format('d M Y') : '—' }}</td>
                    <td><span class="bdg {{ $statusTone }}">{{ $statusLabel }}</span></td>
                    <td>
                        <div class="nh-vis-radio" data-vis-url="{{ route('admin.nahau.toggle', ['opportunities', $r->id, 'visible']) }}">
                            <label class="nh-vr-opt nh-vr-vis">
                                <input type="radio" name="vis_opp_{{ $r->id }}" value="1" @checked($isVisible)>
                                <span>Visible</span>
                            </label>
                            <label class="nh-vr-opt nh-vr-hid">
                                <input type="radio" name="vis_opp_{{ $r->id }}" value="0" @checked(! $isVisible)>
                                <span>Hidden</span>
                            </label>
                        </div>
                    </td>
                    <td>
                        <div class="act">
                            @if($isPublished)
                                <a class="btn sm soft ico" href="{{ nroute('opportunity', ['slug' => $r->slug]) }}" target="_blank" rel="noopener" title="Preview job" aria-label="Preview {{ $r->title }}">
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
    document.querySelectorAll('.nh-vis-radio[data-vis-url]').forEach(function (group) {
        var url = group.getAttribute('data-vis-url');
        var radios = group.querySelectorAll('input[type="radio"]');
        radios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                if (!radio.checked) return;
                var val = radio.value;
                var fd = new FormData();
                fd.append('_method', 'PATCH');
                fd.append('_token', NH.csrf);
                fd.append('value', val);
                radios.forEach(function (r) { r.disabled = true; });
                group.classList.add('is-busy');
                fetch(url, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': NH.csrf },
                    credentials: 'same-origin'
                })
                .then(function (res) { if (!res.ok) throw res; return res.json(); })
                .then(function (data) {
                    if (window.Swal) {
                        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message || 'Updated', showConfirmButton: false, timer: 1600 });
                    }
                })
                .catch(function () {
                    var other = group.querySelector('input[value="' + (val === '1' ? '0' : '1') + '"]');
                    if (other) other.checked = true;
                    if (window.Swal) Swal.fire({ icon: 'error', title: 'Could not update visibility' });
                })
                .finally(function () {
                    radios.forEach(function (r) { r.disabled = false; });
                    group.classList.remove('is-busy');
                });
            });
        });
    });

    var f = document.getElementById('tf'), t = document.getElementById('tt');
    if (f && t) {
        f.addEventListener('input', function () {
            var q = f.value.toLowerCase();
            t.querySelectorAll('tbody tr').forEach(function (r) {
                r.style.display = r.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
            });
        });
    }
})();
</script>
@endpush

@extends('nahau-admin.layout')
@section('title', 'Policy pages')
@section('content')
@php
    use App\Nahau\Icons;
@endphp
<div class="ph rise">
    <div>
        <h2>Policy pages</h2>
        <p>{{ $rows->total() }} {{ $rows->total() === 1 ? 'page' : 'pages' }}</p>
    </div>
    <div class="sp"></div>
    <div class="tools">
        <input type="search" id="tf" placeholder="Search pages…" aria-label="Search pages">
    </div>
</div>

<div class="card rise">
@if($rows->isEmpty())
    <div class="empty"><b>No policy pages found.</b></div>
@else
    <div class="tw">
        <table id="tt">
            <thead>
                <tr>
                    <th>Page</th>
                    <th>Status</th>
                    <th>Visibility</th>
                    <th style="text-align:right">Preview</th>
                </tr>
            </thead>
            <tbody>
            @foreach($rows as $r)
                @php
                    $isVisible = (int) ($r->visible ?? 1) === 1;
                    $previewUrl = match($r->slug) {
                        'privacy' => nroute('privacy'),
                        'terms' => nroute('terms'),
                        'copyright' => nroute('copyright'),
                        'editorial-standards' => nroute('standards'),
                        default => nroute('policy', ['page' => $r->slug]),
                    };
                @endphp
                <tr>
                    <td><div class="t">{{ $r->title_en ?: ucfirst(str_replace('-', ' ', $r->slug)) }}</div></td>
                    <td>
                        <span id="page-status-{{ $r->id }}" class="bdg {{ $isVisible ? 'ok' : '' }}">
                            {{ $isVisible ? 'Visible' : 'Hidden' }}
                        </span>
                    </td>
                    <td>
                        <div class="nh-vis-radio" data-vis-url="{{ route('admin.nahau.toggle', ['pages', $r->id, 'visible']) }}" data-status-target="page-status-{{ $r->id }}">
                            <label class="nh-vr-opt nh-vr-vis">
                                <input type="radio" name="vis_page_{{ $r->id }}" value="1" @checked($isVisible)>
                                <span>Visible</span>
                            </label>
                            <label class="nh-vr-opt nh-vr-hid">
                                <input type="radio" name="vis_page_{{ $r->id }}" value="0" @checked(! $isVisible)>
                                <span>Hidden</span>
                            </label>
                        </div>
                    </td>
                    <td>
                        <div class="act">
                            <a class="btn sm soft ico" href="{{ $previewUrl }}" target="_blank" rel="noopener" title="Preview page" aria-label="Preview {{ $r->title_en ?: $r->slug }}">
                                {!! Icons::svg('eye', 'sm') !!}
                            </a>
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
        var statusEl = document.getElementById(group.getAttribute('data-status-target'));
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
                    if (statusEl && data.status_label) {
                        statusEl.textContent = data.status_label;
                        statusEl.className = 'bdg' + (data.status_tone ? ' ' + data.status_tone : '');
                    }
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

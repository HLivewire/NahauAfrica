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
                        <div class="nh-tog-wrap">
                            <label class="swt tg" title="Visible / Hidden">
                                <input type="checkbox" data-vis-toggle="{{ route('admin.nahau.toggle', ['pages', $r->id, 'visible']) }}" data-status-target="page-status-{{ $r->id }}" @checked($isVisible)>
                                <span></span>
                            </label>
                            <small class="tgl">{{ $isVisible ? 'Visible' : 'Hidden' }}</small>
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
    document.querySelectorAll('input[data-vis-toggle]').forEach(function (inp) {
        var url = inp.getAttribute('data-vis-toggle');
        var wrap = inp.closest('.nh-tog-wrap');
        var lbl = wrap ? wrap.querySelector('.tgl') : null;
        var statusEl = document.getElementById(inp.getAttribute('data-status-target'));
        inp.addEventListener('change', function () {
            var on = inp.checked;
            var fd = new FormData();
            fd.append('_method', 'PATCH');
            fd.append('_token', NH.csrf);
            fd.append('value', on ? '1' : '0');
            inp.disabled = true;
            if (wrap) wrap.classList.add('is-busy');
            fetch(url, {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': NH.csrf },
                credentials: 'same-origin'
            })
            .then(function (res) { if (!res.ok) throw res; return res.json(); })
            .then(function (data) {
                if (lbl) lbl.textContent = data.value ? 'Visible' : 'Hidden';
                if (statusEl && data.status_label) {
                    statusEl.textContent = data.status_label;
                    statusEl.className = 'bdg' + (data.status_tone ? ' ' + data.status_tone : '');
                }
                if (window.Swal) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message || 'Updated', showConfirmButton: false, timer: 1600 });
                }
            })
            .catch(function () {
                inp.checked = !on;
                if (lbl) lbl.textContent = inp.checked ? 'Visible' : 'Hidden';
                if (window.Swal) Swal.fire({ icon: 'error', title: 'Could not update visibility' });
            })
            .finally(function () {
                inp.disabled = false;
                if (wrap) wrap.classList.remove('is-busy');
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

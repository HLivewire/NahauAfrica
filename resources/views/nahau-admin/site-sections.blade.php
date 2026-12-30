@extends('nahau-admin.layout')
@section('title', 'Site Sections Control')
@section('content')
@php
    use App\Nahau\Icons;
@endphp

<div class="ph rise">
    <div>
        <h2>Site Sections Control</h2>
        <p>Preview every public section edited by the Section Editor and control whether it is visible or hidden across Nahau Africa.</p>
    </div>
    <div class="sp"></div>
    <a class="btn sm sec" href="{{ route('admin.nahau.index', 'pages') }}">Policy Pages</a>
    <a class="btn sm sec" href="{{ route('admin.nahau.index', 'team') }}">Our Team</a>
</div>

<div class="card rise">
    <div class="tw">
        <table>
            <thead>
                <tr>
                    <th>Section</th>
                    <th>Placement</th>
                    <th>Status</th>
                    <th>Visibility</th>
                    <th style="text-align:right">Preview</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sections as $s)
                    <tr>
                        <td>
                            <div class="t">{{ $s['label'] }}</div>
                            <div class="s">{{ $s['description'] }}</div>
                        </td>
                        <td><span class="bdg in">{{ $s['group'] }}</span></td>
                        <td>
                            <span id="ss-badge-{{ $s['key'] }}" class="bdg {{ $s['visible'] ? 'ok' : 'er' }}">
                                {{ $s['visible'] ? 'Visible on Site' : 'Hidden by Admin' }}
                            </span>
                        </td>
                        <td>
                            <div class="nh-tog-wrap">
                                <label class="swt tg" title="Show / Hide section">
                                    <input type="checkbox"
                                           data-ss-toggle="{{ route('admin.site-sections.toggle', $s['key']) }}"
                                           data-badge="ss-badge-{{ $s['key'] }}"
                                           @checked($s['visible'])>
                                    <span></span>
                                </label>
                                <small class="tgl">{{ $s['visible'] ? 'Visible' : 'Hidden' }}</small>
                            </div>
                        </td>
                        <td style="text-align:right">
                            <a class="btn sm soft" href="{{ $s['preview_url'] }}" target="_blank" rel="noopener">
                                {!! Icons::svg('eye', 'sm') !!}Preview
                            </a>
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
    document.querySelectorAll('input[data-ss-toggle]').forEach(function (inp) {
        var url = inp.getAttribute('data-ss-toggle');
        var wrap = inp.closest('.nh-tog-wrap');
        var lbl = wrap ? wrap.querySelector('.tgl') : null;
        var bdg = document.getElementById(inp.getAttribute('data-badge'));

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
            .then(function (r) { if (!r.ok) throw r; return r.json(); })
            .then(function (data) {
                if (lbl) lbl.textContent = data.visible ? 'Visible' : 'Hidden';
                if (bdg) {
                    bdg.textContent = data.visible ? 'Visible on Site' : 'Hidden by Admin';
                    bdg.className = 'bdg ' + (data.visible ? 'ok' : 'er');
                }
                if (window.Swal) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message || 'Updated', showConfirmButton: false, timer: 1800 });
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
})();
</script>
@endpush

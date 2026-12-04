@extends('nahau-admin.layout')
@section('title', 'Team')
@section('content')
@php
    use App\Nahau\Icons;
@endphp
<div class="ph rise">
    <div>
        <h2>Team</h2>
        <p>{{ $rows->total() }} {{ $rows->total() === 1 ? 'member' : 'members' }}</p>
    </div>
    <div class="sp"></div>
    <div class="tools">
        <input type="search" id="tf" placeholder="Search team…" aria-label="Search team">
    </div>
</div>

<div class="card rise">
@if($rows->isEmpty())
    <div class="empty"><b>No team members yet.</b></div>
@else
    <div class="tw">
        <table id="tt">
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Visibility</th>
                    <th style="text-align:right">Preview</th>
                </tr>
            </thead>
            <tbody>
            @foreach($rows as $r)
                @php
                    $isVisible = (int) ($r->visible ?? 1) === 1;
                    $photo = $r->photo ? media_url($r->photo) : null;
                @endphp
                <tr>
                    <td>
                        <div class="cell">
                            @if($photo)
                                <img src="{{ $photo }}" alt="" style="width:34px;height:34px;border-radius:50%;object-fit:cover;flex:none;border:1px solid var(--bd)">
                            @else
                                <span class="mini">{{ strtoupper(mb_substr((string) $r->name, 0, 1)) ?: 'T' }}</span>
                            @endif
                            <div class="t">{{ $r->name }}</div>
                        </div>
                    </td>
                    <td>{{ $r->role }}</td>
                    <td>
                        <span id="team-status-{{ $r->id }}" class="bdg {{ $isVisible ? 'ok' : '' }}">
                            {{ $isVisible ? 'Visible' : 'Hidden' }}
                        </span>
                    </td>
                    <td>
                        <div class="nh-vis-radio" data-vis-url="{{ route('admin.nahau.toggle', ['team', $r->id, 'visible']) }}" data-status-target="team-status-{{ $r->id }}">
                            <label class="nh-vr-opt nh-vr-vis">
                                <input type="radio" name="vis_team_{{ $r->id }}" value="1" @checked($isVisible)>
                                <span>Visible</span>
                            </label>
                            <label class="nh-vr-opt nh-vr-hid">
                                <input type="radio" name="vis_team_{{ $r->id }}" value="0" @checked(! $isVisible)>
                                <span>Hidden</span>
                            </label>
                        </div>
                    </td>
                    <td>
                        <div class="act">
                            <a class="btn sm soft ico" href="{{ nroute('about') }}#team" target="_blank" rel="noopener" title="Preview on About page" aria-label="Preview {{ $r->name }}">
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

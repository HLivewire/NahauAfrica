@extends('nahau-admin.layout')
@section('title', 'Contributors')
@section('content')
@php
    use App\Nahau\Icons;
    use Illuminate\Support\Str;
@endphp
<div class="ph rise">
    <div>
        <h2>Contributors</h2>
        <p>{{ $rows->total() }} {{ $rows->total() === 1 ? 'contributor' : 'contributors' }}</p>
    </div>
    <div class="sp"></div>
    <div class="tools">
        <input type="search" id="tf" placeholder="Search contributors…" aria-label="Search contributors">
        <button class="btn" data-modal="{{ route('admin.nahau.authors.inviteForm') }}">{!! Icons::svg('plus') !!}Add</button>
    </div>
</div>

<div class="card rise">
@if($rows->isEmpty())
    <div class="empty"><b>No contributors yet.</b><br>Click <b>Add</b> to invite a Contributor.</div>
@else
    <div class="tw">
        <table id="tt">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Role</th>
                    <th>City</th>
                    <th>Visibility</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            @foreach($rows as $r)
                @php
                    $isVisible = (bool) $r->show_on_home;
                    $pendingInvite = ($r->invitation_status === 'invited') || ! empty($r->user_invitation_token);
                    $statusLabel = $pendingInvite ? 'Invitation sent' : ($isVisible ? 'Active' : 'Inactive');
                    $statusTone = $pendingInvite ? 'wr' : ($isVisible ? 'ok' : '');
                    $photo = $r->photo ? nimage($r->photo) : null;
                    $profileUrl = $r->slug ? nroute('author', ['slug' => $r->slug]) : null;
                @endphp
                <tr>
                    <td>
                        <div class="cell">
                            @if($photo)
                                <img src="{{ $photo }}" alt="" style="width:34px;height:34px;border-radius:50%;object-fit:cover;flex:none;border:1px solid var(--bd)">
                            @else
                                <span class="mini">{{ strtoupper(mb_substr((string) $r->name, 0, 1)) ?: 'A' }}</span>
                            @endif
                            <div>
                                @if($profileUrl)
                                    <a class="nh-author-link-cell" href="{{ $profileUrl }}" target="_blank" rel="noopener">{{ $r->name }}</a>
                                @else
                                    <div class="t">{{ $r->name }}</div>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>{{ $r->role ?: 'Contributor (Author)' }}</td>
                    <td>{{ $r->city ?: '—' }}</td>
                    <td>
                        <div class="nh-tog-wrap">
                            <label class="swt tg" title="Visible / Hidden">
                                <input type="checkbox" data-vis-toggle="{{ route('admin.nahau.toggle', ['authors', $r->id, 'show_on_home']) }}" data-status-target="author-status-{{ $r->id }}" @checked($isVisible)>
                                <span></span>
                            </label>
                            <small class="tgl">{{ $isVisible ? 'Visible' : 'Hidden' }}</small>
                        </div>
                    </td>
                    <td>
                        <span id="author-status-{{ $r->id }}" class="bdg {{ $statusTone }}">{{ $statusLabel }}</span>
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

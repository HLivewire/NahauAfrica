@extends('nahau-admin.layout')
@section('title', 'Contributors')
@section('content')
@php
    use App\Nahau\Icons;
    use App\Nahau\Panel;
    use Illuminate\Support\Str;
    $isAdmin = Panel::isAdmin();
@endphp
<div class="ph rise">
    <div>
        <h2>Contributors</h2>
        <p>{{ $rows->total() }} {{ $rows->total() === 1 ? 'contributor' : 'contributors' }}{{ $isAdmin ? '' : ' · Read-only directory' }}</p>
    </div>
    <div class="sp"></div>
    <div class="tools">
        <input type="search" id="tf" placeholder="Search contributors…" aria-label="Search contributors">
        @if($isAdmin)
            <button class="btn" data-modal="{{ route('admin.nahau.authors.inviteForm') }}">{!! Icons::svg('plus') !!}Add</button>
        @endif
    </div>
</div>

<div class="card rise">
@if($rows->isEmpty())
    <div class="empty"><b>No contributors yet.</b>@if($isAdmin)<br>Click <b>Add</b> to invite a Contributor.@endif</div>
@else
    <div class="tw">
        <table id="tt">
            <thead>
                <tr>
                    <th>Contributor</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>City</th>
                    @if($isAdmin)
                        <th>Visibility</th>
                        <th>Status</th>
                        <th style="text-align:right">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody>
            @foreach($rows as $r)
                @php
                    $isVisible = (bool) $r->show_on_home;
                    $isBlocked = (bool) ($r->is_blocked ?? false) || (isset($r->user_is_active) && (int) $r->user_is_active === 0);
                    $pendingInvite = ($r->invitation_status === 'invited') || ! empty($r->user_invitation_token);
                    $statusLabel = $isBlocked ? 'Blocked' : ($pendingInvite ? 'Invitation sent' : ($isVisible ? 'Active' : 'Inactive'));
                    $statusTone = $isBlocked ? 'er' : ($pendingInvite ? 'wr' : ($isVisible ? 'ok' : ''));
                    $photo = $r->photo ? nimage($r->photo) : null;
                    $profileUrl = ($isAdmin && $r->slug) ? nroute('author', ['slug' => $r->slug]) : null;
                @endphp
                <tr>
                    <td>
                        <div class="cell">
                            @if($photo)
                                <img src="{{ $photo }}" alt="{{ $r->name }}" style="width:38px;height:38px;border-radius:50%;object-fit:cover;flex:none;border:1px solid var(--bd)">
                            @else
                                <span class="mini" style="width:38px;height:38px">{{ strtoupper(mb_substr((string) $r->name, 0, 1)) ?: 'A' }}</span>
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
                    <td style="font-size:12.5px;color:var(--mut)">{{ $r->email ?: '—' }}</td>
                    <td>{{ $r->role ?: 'Contributor (Author)' }}</td>
                    <td>{{ $r->city ?: '—' }}</td>
                    @if($isAdmin)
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
                        <td style="text-align:right;white-space:nowrap">
                            <div class="act" style="justify-content:flex-end">
                                <button type="button"
                                        class="btn sm {{ $isBlocked ? 'sec' : 'soft' }}"
                                        data-block-toggle="{{ route('admin.nahau.authors.block', $r->id) }}"
                                        data-blocked="{{ $isBlocked ? '1' : '0' }}"
                                        data-name="{{ $r->name }}"
                                        style="{{ $isBlocked ? 'color:#16a34a;border-color:#bbf7d0' : 'color:#b45309' }}">
                                    <i class="fas {{ $isBlocked ? 'fa-unlock' : 'fa-ban' }}" style="margin-right:4px"></i>{{ $isBlocked ? 'Unblock' : 'Block' }}
                                </button>
                                <button type="button"
                                        class="btn sm dng ico"
                                        title="Delete contributor"
                                        aria-label="Delete {{ $r->name }}"
                                        data-author-del="{{ route('admin.nahau.authors.destroy', $r->id) }}"
                                        data-name="{{ $r->name }}">
                                    {!! Icons::svg('trash', 'sm') !!}
                                </button>
                            </div>
                        </td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @if($rows->hasPages())
        <div class="pgn">
            <span style="margin-right:auto;color:var(--mut)">Showing {{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ $rows->total() }}</span>
            @if($rows->currentPage() > 1)<a href="{{ $rows->previousPageUrl() }}">&lsaquo;</a>@endif
            @foreach(range(max(1, $rows->currentPage() - 2), min($rows->lastPage(), $rows->currentPage() + 2)) as $p)
                @if($p == $rows->currentPage())
                    <span class="on">{{ $p }}</span>
                @else
                    <a href="{{ $rows->url($p) }}">{{ $p }}</a>
                @endif
            @endforeach
            @if($rows->hasMorePages())<a href="{{ $rows->nextPageUrl() }}">&rsaquo;</a>@endif
        </div>
    @endif
@endif
</div>
@endsection
@push('scripts')
<script>
(function () {
    @if($isAdmin)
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
                if (statusEl && data.status_label && statusEl.textContent !== 'Blocked') {
                    statusEl.textContent = data.status_label;
                    statusEl.className = 'bdg' + (data.status_tone ? ' ' + data.status_tone : '');
                }
                if (window.Swal) Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message || 'Updated', showConfirmButton: false, timer: 1600 });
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

    // Block / Unblock Contributor (SweetAlert confirmation)
    document.querySelectorAll('[data-block-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-block-toggle');
            var currentlyBlocked = btn.getAttribute('data-blocked') === '1';
            var nextBlock = !currentlyBlocked;
            var name = btn.getAttribute('data-name') || 'this contributor';

            var proceed = function () {
                var fd = new FormData();
                fd.append('_method', 'PATCH');
                fd.append('_token', NH.csrf);
                fd.append('block', nextBlock ? '1' : '0');
                btn.disabled = true;
                fetch(url, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': NH.csrf },
                    credentials: 'same-origin'
                })
                .then(function (res) { if (!res.ok) throw res; return res.json(); })
                .then(function (data) {
                    if (window.Swal) {
                        Swal.fire({ icon: 'success', title: data.message || 'Updated', timer: 1400, showConfirmButton: false }).then(function () { location.reload(); });
                    } else {
                        location.reload();
                    }
                })
                .catch(function () {
                    btn.disabled = false;
                    if (window.Swal) Swal.fire({ icon: 'error', title: 'Action failed. Please try again.' });
                });
            };

            if (window.Swal) {
                Swal.fire({
                    icon: nextBlock ? 'warning' : 'question',
                    title: nextBlock ? ('Block ' + name + '?') : ('Unblock ' + name + '?'),
                    text: nextBlock
                        ? 'They will be blocked from signing in via password and Google OAuth until unblocked.'
                        : 'They will be able to sign in to Nahau Africa again.',
                    showCancelButton: true,
                    confirmButtonText: nextBlock ? 'Yes, Block' : 'Yes, Unblock',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: nextBlock ? '#dc2626' : '#16a34a'
                }).then(function (r) { if (r.isConfirmed) proceed(); });
            } else {
                proceed();
            }
        });
    });

    // Delete Contributor (SweetAlert confirmation)
    document.querySelectorAll('[data-author-del]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-author-del');
            var name = btn.getAttribute('data-name') || 'this contributor';
            var runDel = function () {
                var fd = new FormData();
                fd.append('_method', 'DELETE');
                fd.append('_token', NH.csrf);
                btn.disabled = true;
                fetch(url, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': NH.csrf },
                    credentials: 'same-origin'
                })
                .then(function (res) { if (!res.ok) throw res; return res.json(); })
                .then(function (data) {
                    if (window.Swal) {
                        Swal.fire({ icon: 'success', title: data.message || 'Deleted', timer: 1400, showConfirmButton: false }).then(function () { location.reload(); });
                    } else {
                        location.reload();
                    }
                })
                .catch(function () {
                    btn.disabled = false;
                    if (window.Swal) Swal.fire({ icon: 'error', title: 'Could not delete contributor.' });
                });
            };

            if (window.Swal) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Delete "' + name + '"?',
                    text: 'This permanently removes the contributor profile. This action cannot be undone.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Delete',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#dc2626'
                }).then(function (r) { if (r.isConfirmed) runDel(); });
            } else {
                runDel();
            }
        });
    });
    @endif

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

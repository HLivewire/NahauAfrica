@extends('nahau-admin.layout')
@section('title', 'Our Team')
@section('content')
@php
    use App\Nahau\Icons;
@endphp

<div class="ph rise">
    <div>
        <h2>Our Team</h2>
        <p>Add, edit, reorder, or remove team members displayed inside the About Us page.</p>
    </div>
    <div class="sp"></div>
    <div class="tools">
        <input type="search" id="tf" placeholder="Search team…" aria-label="Search team">
        <a class="btn sec" href="{{ nroute('about') }}#team" target="_blank" rel="noopener">{!! Icons::svg('eye', 'sm') !!}Preview About Us</a>
        <button type="button" class="btn" id="btnAddMember">{!! Icons::svg('plus') !!}Add Team Member</button>
    </div>
</div>

{{-- Add New Team Member Card (Collapsible) --}}
<div class="card rise" id="addMemberCard" style="display:none;margin-bottom:20px;border:1.5px solid var(--pri)">
    <div class="sechd" style="margin-bottom:14px">
        <div>
            <h4>Add New Team Member</h4>
            <p class="sub-t">Appears in the "Our team" section of About Us</p>
        </div>
        <div class="sp"></div>
        <button type="button" class="btn sm sec" id="btnCancelAddMember">Cancel</button>
    </div>
    <form method="post" action="{{ route('sectioneditor.team.store') }}" enctype="multipart/form-data" class="f">
        @csrf
        <div class="row2">
            <div class="fg">
                <label for="new_name">Full Name *</label>
                <input id="new_name" name="name" type="text" required placeholder="e.g. Amina Hassan">
            </div>
            <div class="fg">
                <label for="new_role">Role / Title *</label>
                <input id="new_role" name="role" type="text" required placeholder="e.g. Managing Editor">
            </div>
        </div>
        <div class="row2">
            <div class="fg">
                <label for="new_sort">Display Order</label>
                <input id="new_sort" name="sort" type="number" min="0" value="{{ ($rows->total() ?? 0) + 1 }}">
            </div>
            <div class="fg">
                <label for="new_photo">Photo (optional, max 4MB)</label>
                <input id="new_photo" name="photo" type="file" accept="image/*">
            </div>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:12px">
            <button type="submit" class="btn" data-busy>{!! Icons::svg('check') !!}Save Member</button>
        </div>
    </form>
</div>

<div class="card rise">
@if($rows->isEmpty())
    <div class="empty"><b>No team members yet.</b><br>Click <b>Add Team Member</b> above to add your first member.</div>
@else
    <div class="tw">
        <table id="tt">
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Role</th>
                    <th>Order</th>
                    <th>Visibility</th>
                    <th style="text-align:right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $r)
                    @php
                        $isVisible = (int) ($r->visible ?? 1) === 1;
                        $photo = $r->photo ? media_url($r->photo) : null;
                        $editPayload = [
                            'id' => $r->id,
                            'name' => $r->name,
                            'role' => $r->role,
                            'sort' => (int) ($r->sort ?? 0),
                            'url' => route('sectioneditor.team.update', $r->id),
                        ];
                    @endphp
                    <tr>
                        <td>
                            <div class="cell">
                                @if($photo)
                                    <img src="{{ $photo }}" alt="" style="width:36px;height:36px;border-radius:50%;object-fit:cover;flex:none;border:1px solid var(--bd)">
                                @else
                                    <span class="mini">{{ strtoupper(mb_substr((string) $r->name, 0, 1)) ?: 'T' }}</span>
                                @endif
                                <div class="t">{{ $r->name }}</div>
                            </div>
                        </td>
                        <td>{{ $r->role }}</td>
                        <td>{{ (int) ($r->sort ?? 0) }}</td>
                        <td><span class="bdg {{ $isVisible ? 'ok' : '' }}">{{ $isVisible ? 'Visible' : 'Hidden' }}</span></td>
                        <td>
                            <div class="act">
                                <button type="button" class="btn sm sec" data-edit-member="{{ json_encode($editPayload) }}">
                                    {!! Icons::svg('edit', 'sm') !!}Edit
                                </button>
                                <form method="post" action="{{ route('sectioneditor.team.destroy', $r->id) }}" onsubmit="return confirm('Remove {{ addslashes($r->name) }} from Our Team?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn sm dng ico" title="Delete member" aria-label="Delete {{ $r->name }}">
                                        {!! Icons::svg('trash', 'sm') !!}
                                    </button>
                                </form>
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

{{-- Edit Member Card --}}
<div class="card rise" id="editMemberCard" style="display:none;margin-top:20px;border:1.5px solid var(--pri)">
    <div class="sechd" style="margin-bottom:14px">
        <div>
            <h4 id="editMemberHeading">Edit Team Member</h4>
            <p class="sub-t">Update member name, role, order, or photo</p>
        </div>
        <div class="sp"></div>
        <button type="button" class="btn sm sec" id="btnCancelEditMember">Cancel</button>
    </div>
    <form method="post" id="editMemberForm" enctype="multipart/form-data" class="f">
        @csrf @method('PUT')
        <div class="row2">
            <div class="fg">
                <label for="edit_name">Full Name *</label>
                <input id="edit_name" name="name" type="text" required>
            </div>
            <div class="fg">
                <label for="edit_role">Role / Title *</label>
                <input id="edit_role" name="role" type="text" required>
            </div>
        </div>
        <div class="row2">
            <div class="fg">
                <label for="edit_sort">Display Order</label>
                <input id="edit_sort" name="sort" type="number" min="0">
            </div>
            <div class="fg">
                <label for="edit_photo">Replace Photo (optional)</label>
                <input id="edit_photo" name="photo" type="file" accept="image/*">
            </div>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:12px">
            <button type="submit" class="btn" data-busy>{!! Icons::svg('check') !!}Update Member</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var addBtn = document.getElementById('btnAddMember');
    var addCard = document.getElementById('addMemberCard');
    var cancelAdd = document.getElementById('btnCancelAddMember');
    var editCard = document.getElementById('editMemberCard');
    var editForm = document.getElementById('editMemberForm');
    var cancelEdit = document.getElementById('btnCancelEditMember');

    if (addBtn && addCard) {
        addBtn.addEventListener('click', function () {
            addCard.style.display = 'block';
            if (editCard) editCard.style.display = 'none';
            document.getElementById('new_name').focus();
        });
    }
    if (cancelAdd && addCard) {
        cancelAdd.addEventListener('click', function () { addCard.style.display = 'none'; });
    }
    if (cancelEdit && editCard) {
        cancelEdit.addEventListener('click', function () { editCard.style.display = 'none'; });
    }

    document.querySelectorAll('[data-edit-member]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var d = JSON.parse(btn.getAttribute('data-edit-member'));
            editForm.action = d.url;
            document.getElementById('edit_name').value = d.name || '';
            document.getElementById('edit_role').value = d.role || '';
            document.getElementById('edit_sort').value = d.sort || 0;
            document.getElementById('editMemberHeading').textContent = 'Edit: ' + (d.name || 'Team Member');
            if (addCard) addCard.style.display = 'none';
            editCard.style.display = 'block';
            editCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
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

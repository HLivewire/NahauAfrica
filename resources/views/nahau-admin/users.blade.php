@extends('nahau-admin.layout')
@section('title', 'Users na Roles')
@section('content')
<div class="ph"><div><h2>Users na Roles</h2><p>Watu wanaoweza kuingia admin, na wanachoweza kufanya.</p></div><div class="sp"></div>
  <button class="btn" data-modal="{{ route('admin.panel.users.create') }}">{!! \App\Nahau\Icons::svg('userplus') !!}Alika mtumiaji</button></div>
<div class="card"><div class="tw"><table>
  <thead><tr><th>Mtumiaji</th><th>Role</th><th>Hali</th><th></th></tr></thead><tbody>
  @foreach($users as $x)
    <tr><td><div class="cell"><span class="mini">{{ strtoupper(mb_substr($x->first_name,0,1)) }}</span><div><div class="t">{{ trim($x->first_name.' '.$x->last_name) }}</div><div class="s">{{ $x->email }}</div></div></div></td>
      <td><span class="bdg pr">{{ \App\Nahau\Panel::roleName($x) }}</span></td>
      <td>@if(!$x->is_active)<span class="bdg er">Amezimwa</span>@elseif($x->invitation_token)<span class="bdg wr">Mwaliko umetumwa</span>@elseif($x->must_change_password)<span class="bdg wr">Anasubiri kubadilisha nenosiri</span>@else<span class="bdg ok">Yuko hai</span>@endif</td>
      <td><div class="act">
        @if($x->invitation_token)
          <button type="button" class="btn sm soft" data-resend-invite="{{ route('admin.panel.users.resend', $x) }}" data-email="{{ $x->email }}">{!! \App\Nahau\Icons::svg('send','sm') !!}Resend</button>
        @endif
        <button class="btn sm sec" data-modal="{{ route('admin.panel.users.edit', $x) }}">{!! \App\Nahau\Icons::svg('edit','sm') !!}Role</button>
        @if($x->id !== auth()->id())<button class="btn sm dng ico" aria-label="Futa" data-del="{{ route('admin.panel.users.destroy', $x) }}" data-name="{{ trim($x->first_name.' '.$x->last_name) }}">{!! \App\Nahau\Icons::svg('trash','sm') !!}</button>@endif</div></td></tr>
  @endforeach
  </tbody></table></div></div>
<div class="card"><h4>Ruhusa za kila role</h4>
<div class="tw" style="margin-top:10px"><table class="matrix"><thead><tr><th>Kazi</th><th>Administrator</th><th>Editor-in-Chief</th><th>Section editor</th><th>Translator</th><th>Contributor (Author)</th></tr></thead><tbody>
@foreach([['Stories & Series','AEW'],['Translations & Chapter Audio','AET'],['Site Sections, Policies, Team & Opportunities','AES'],['Contributors','AE'],['Inbox (submissions & messages)','AEW'],['Subscribers, Settings, Audit, Users','A']] as [$l,$p])
  @php $p = str_replace(' ','',$p); @endphp
  <tr><td>{{ $l }}</td>@foreach(['A','E','S','T','W'] as $k)<td>@if(str_contains($p,$k))<span class="y">✓</span>@else<span class="n">–</span>@endif</td>@endforeach</tr>
@endforeach
</tbody></table></div></div>
@push('scripts')
<script>
document.querySelectorAll('[data-resend-invite]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        if (btn.disabled) return;
        btn.disabled = true;
        btn.style.opacity = '0.6';
        fetch(btn.getAttribute('data-resend-invite'), {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': NH.csrf
            },
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, json: j }; }); })
        .then(function (res) {
            if (res.ok && window.Swal) {
                Swal.fire({ icon: 'success', title: res.json.message || 'Invitation Re-sent!', text: res.json.text || '', timer: 2400, showConfirmButton: false });
            } else if (window.Swal) {
                Swal.fire({ icon: 'error', title: 'Could not send email', text: (res.json && res.json.message) || 'Check Gmail SMTP settings.' });
            }
        })
        .catch(function () {
            if (window.Swal) Swal.fire({ icon: 'error', title: 'Network error' });
        })
        .finally(function () {
            btn.disabled = false;
            btn.style.opacity = '';
        });
    });
});
</script>
@endpush
@endsection

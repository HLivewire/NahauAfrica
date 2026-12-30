@extends('nahau-admin.layout')
@section('title', 'Home carousel')
@section('content')
@php
    use App\Nahau\Icons;
    use App\Nahau\Panel;
    use Illuminate\Support\Str;
    $isAdminVisOnly = Panel::isAdmin();
@endphp
<div class="ph rise">
    <div>
        <h2>Home carousel</h2>
        <p>{{ $rows->total() }} {{ $rows->total() === 1 ? 'slide' : 'slides' }} · Up to {{ \App\Models\NahauSlide::MAX_ACTIVE }} slides can be visible on Home at once{{ $isAdminVisOnly ? ' · Admin visibility control only' : '' }}</p>
    </div>
    <div class="sp"></div>
    <div class="tools">
        <input type="search" id="tf" placeholder="Search carousel…" aria-label="Search carousel">
        @unless($isAdminVisOnly)
            <a class="btn" href="{{ route('admin.nahau.create', 'carousel') }}">{!! Icons::svg('plus') !!}Add</a>
        @endunless
    </div>
</div>

<div class="card rise">
@if($rows->isEmpty())
    <div class="empty">
        <b>No carousel slides yet.</b>@unless($isAdminVisOnly)<br>Click <b>Add</b> to feature a Story or African Hero on the Home carousel.@endunless
    </div>
@else
    <div class="tw">
        <table id="tt">
            <thead>
                <tr>
                    <th>Cover image</th>
                    <th>Category</th>
                    <th>Title</th>
                    <th>Time left</th>
                    <th>Status</th>
                    <th>Preview</th>
                    @unless($isAdminVisOnly)
                        <th style="text-align:right">Action</th>
                    @endunless
                </tr>
            </thead>
            <tbody>
            @foreach($rows as $r)
                @php
                    $cover = $r->resolvedCover();
                    $title = $r->title ?: 'Untitled slide';
                    $isHero = $r->kind === 'hero';
                    $isVisible = (bool) $r->active;
                    $timeTone = ! $isVisible ? '' : ($r->expired() ? 'er' : ($r->daysLeft() <= \App\Models\NahauSlide::WARN_DAYS ? 'wr' : 'ok'));
                @endphp
                <tr>
                    <td>
                        @if($cover)
                            <img src="{{ $cover }}" alt="{{ $title }}" style="width:68px;height:44px;border-radius:6px;object-fit:cover;display:block;border:1px solid var(--bd)">
                        @else
                            <span class="thumb" style="width:68px;height:44px">{{ strtoupper(mb_substr($title, 0, 1)) }}</span>
                        @endif
                    </td>
                    <td>
                        <span class="bdg {{ $isHero ? 'in' : 'pr' }}">
                            {{ $r->category_label }}
                        </span>
                    </td>
                    <td><div class="t">{{ Str::limit($title, 54) }}</div></td>
                    <td>
                        <span id="slide-time-{{ $r->id }}" class="bdg {{ $timeTone }}">{{ $r->days_left }}</span>
                    </td>
                    <td>
                        <div class="nh-tog-wrap">
                            <label class="swt tg" title="Visible / Hidden">
                                <input type="checkbox" data-vis-toggle="{{ route('admin.nahau.toggle', ['carousel', $r->id, 'active']) }}" data-time-target="slide-time-{{ $r->id }}" @checked($isVisible)>
                                <span></span>
                            </label>
                            <small class="tgl">{{ $isVisible ? 'Visible' : 'Hidden' }}</small>
                        </div>
                    </td>
                    <td>
                        <a class="btn sm soft ico" href="{{ route('home') }}" target="_blank" rel="noopener" title="Preview on homepage" aria-label="Preview {{ $title }} on homepage">
                            {!! Icons::svg('eye', 'sm') !!}
                        </a>
                    </td>
                    @unless($isAdminVisOnly)
                        <td>
                            <div class="act">
                                <a class="btn sm sec" href="{{ route('admin.nahau.edit', ['carousel', $r->id]) }}">
                                    {!! Icons::svg('edit', 'sm') !!}Edit
                                </a>
                                <button type="button" class="btn sm dng ico" aria-label="Delete" data-del="{{ route('admin.nahau.destroy', ['carousel', $r->id]) }}" data-name="{{ Str::limit($title, 40) }}">
                                    {!! Icons::svg('trash', 'sm') !!}
                                </button>
                            </div>
                        </td>
                    @endunless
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
        var timeEl = document.getElementById(inp.getAttribute('data-time-target'));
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
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (data) {
                    if (!res.ok) throw new Error(data.message || 'Could not update status');
                    return data;
                });
            })
            .then(function (data) {
                if (lbl) lbl.textContent = data.value ? 'Visible' : 'Hidden';
                if (timeEl && data.days_left !== undefined) {
                    timeEl.textContent = data.days_left;
                    timeEl.className = 'bdg' + (data.days_tone ? ' ' + data.days_tone : '');
                }
                if (window.Swal) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message || 'Updated', showConfirmButton: false, timer: 1600 });
                }
            })
            .catch(function (err) {
                inp.checked = !on;
                if (lbl) lbl.textContent = inp.checked ? 'Visible' : 'Hidden';
                if (window.Swal) Swal.fire({ icon: 'error', title: err.message || 'Could not update status' });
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

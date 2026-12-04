@extends('nahau-admin.layout')
@section('title', 'Home carousel')
@section('content')
@php
    use App\Nahau\Icons;
    use Illuminate\Support\Str;
@endphp
<div class="ph rise">
    <div>
        <h2>Home carousel</h2>
        <p>{{ $rows->total() }} {{ $rows->total() === 1 ? 'slide' : 'slides' }} · Up to {{ \App\Models\NahauSlide::MAX_ACTIVE }} slides can be visible on Home at once</p>
    </div>
    <div class="sp"></div>
    <div class="tools">
        <input type="search" id="tf" placeholder="Search carousel…" aria-label="Search carousel">
        <a class="btn" href="{{ route('admin.nahau.create', 'carousel') }}">{!! Icons::svg('plus') !!}Add</a>
    </div>
</div>

<div class="card rise">
@if($rows->isEmpty())
    <div class="empty">
        <b>No carousel slides yet.</b><br>
        Click <b>Add</b> to feature a Story or African Hero on the Home carousel.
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
                    <th style="text-align:right">Action</th>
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
                        <div class="nh-vis-radio" data-vis-url="{{ route('admin.nahau.toggle', ['carousel', $r->id, 'active']) }}" data-time-target="slide-time-{{ $r->id }}">
                            <label class="nh-vr-opt nh-vr-vis">
                                <input type="radio" name="vis_slide_{{ $r->id }}" value="1" @checked($isVisible)>
                                <span>Visible</span>
                            </label>
                            <label class="nh-vr-opt nh-vr-hid">
                                <input type="radio" name="vis_slide_{{ $r->id }}" value="0" @checked(! $isVisible)>
                                <span>Hidden</span>
                            </label>
                        </div>
                    </td>
                    <td>
                        <a class="btn sm soft ico" href="{{ url('/?slide=' . $r->id) }}#nahau-carousel" target="_blank" rel="noopener" title="Preview on carousel" aria-label="Preview {{ $title }} on carousel">
                            {!! Icons::svg('eye', 'sm') !!}
                        </a>
                    </td>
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
        var timeEl = document.getElementById(group.getAttribute('data-time-target'));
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
                .then(function (res) {
                    return res.json().catch(function () { return {}; }).then(function (data) {
                        if (!res.ok) throw new Error(data.message || 'Could not update status');
                        return data;
                    });
                })
                .then(function (data) {
                    if (timeEl && data.days_left !== undefined) {
                        timeEl.textContent = data.days_left;
                        timeEl.className = 'bdg' + (data.days_tone ? ' ' + data.days_tone : '');
                    }
                    if (window.Swal) {
                        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message || 'Updated', showConfirmButton: false, timer: 1600 });
                    }
                })
                .catch(function (err) {
                    var other = group.querySelector('input[value="' + (val === '1' ? '0' : '1') + '"]');
                    if (other) other.checked = true;
                    if (window.Swal) Swal.fire({ icon: 'error', title: err.message || 'Could not update status' });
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

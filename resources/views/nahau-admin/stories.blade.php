@extends('nahau-admin.layout')
@section('title', 'All stories')
@section('content')
@php
    use App\Nahau\Icons;
    use App\Nahau\Panel;
    use Illuminate\Support\Str;
    $isAdmin = Panel::isAdmin();
    $canControlVis = in_array(Panel::letter(), ['A', 'E'], true);
@endphp
<div class="ph rise">
    <div>
        <h2>All stories</h2>
        <p>{{ $rows->total() }} {{ $rows->total() === 1 ? 'story' : 'stories' }}</p>
    </div>
    <div class="sp"></div>
    <a class="btn" href="{{ route('admin.stories.studio.mine') }}">{!! Icons::svg('plus') !!}New story</a>
</div>

<form class="tools rise" method="GET" action="{{ route('admin.stories') }}">
    <input type="search" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Search title or author…" aria-label="Search">
    <select name="section" onchange="this.form.submit()">
        <option value="">All sections</option>
        @foreach($sections as $k => $v)
            <option value="{{ $k }}" @selected(($f['section'] ?? '') === $k)>{{ $v }}</option>
        @endforeach
    </select>
    <select name="lang" onchange="this.form.submit()">
        <option value="">All languages</option>
        <option value="sw" @selected(($f['lang'] ?? '') === 'sw')>Kiswahili</option>
        <option value="en" @selected(($f['lang'] ?? '') === 'en')>English</option>
    </select>
    <select name="status" onchange="this.form.submit()">
        <option value="">All status</option>
        <option value="1" @selected(($f['status'] ?? '') === '1')>Published</option>
        <option value="0" @selected(($f['status'] ?? '') === '0')>Waiting approval</option>
    </select>
</form>

<div class="card rise">
@if($rows->isEmpty())
    <div class="empty"><b>No stories found.</b><br>Click <b>New story</b> to create your first story.</div>
@else
    <div class="tw">
        <table>
            <thead>
                <tr>
                    <th>Stories</th>
                    <th>Section</th>
                    <th>Language</th>
                    <th>Author</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Views</th>
                    <th>Visibility</th>
                    <th style="text-align:right">Preview</th>
                </tr>
            </thead>
            <tbody>
            @foreach($rows as $r)
                @php
                    $displayTitle = $r->series_title ?: $r->title;
                    $cover = $r->series_cover ? media_url($r->series_cover) : nimage($r);
                    $isPublished = (int) ($r->effective_status ?? $r->status) === 1;
                    $isVisible = (int) ($r->visible ?? 1) === 1;
                    $pubDate = $r->series_published_at ?: $r->date;
                    $viewsCount = (int) ($r->total_viewers ?? $r->viewers ?? 0);
                @endphp
                <tr>
                    <td>
                        <div class="cell">
                            @if($cover)
                                <img src="{{ $cover }}" alt="" style="width:40px;height:52px;border-radius:6px;object-fit:cover;flex:none;border:1px solid var(--bd)">
                            @else
                                <span class="thumb" style="width:40px;height:52px">{{ strtoupper(mb_substr($displayTitle, 0, 1)) }}</span>
                            @endif
                            <div>
                                <div class="t">{{ Str::limit($displayTitle, 54) }}</div>
                                @if($r->featured)<span class="bdg ok" style="margin-top:3px">Featured</span>@endif
                            </div>
                        </div>
                    </td>
                    <td>{{ $sections[$r->section_slug] ?? $r->section }}</td>
                    <td>
                        @if($r->language)
                            <span class="bdg {{ $r->language === 'sw' ? 'sw' : 'en' }}">{{ $r->language === 'sw' ? 'Kiswahili' : 'English' }}</span>
                        @else
                            <span style="color:var(--mut2)">—</span>
                        @endif
                    </td>
                    <td>{{ $r->author_name ?: '—' }}</td>
                    <td>
                        <span class="bdg {{ $isPublished ? 'ok' : 'wr' }}">
                            {{ $isPublished ? 'Published' : 'Waiting approval' }}
                        </span>
                    </td>
                    <td style="white-space:nowrap">{{ $pubDate ? \Illuminate\Support\Carbon::parse($pubDate)->format('d M Y') : '—' }}</td>
                    <td>{{ number_format($viewsCount) }}</td>
                    <td>
                        @if($canControlVis)
                            <div class="nh-vis-radio" data-vis-url="{{ route('admin.stories.visibility', $r->id) }}">
                                <label class="nh-vr-opt nh-vr-vis">
                                    <input type="radio" name="vis_story_{{ $r->id }}" value="1" @checked($isVisible)>
                                    <span>Visible</span>
                                </label>
                                <label class="nh-vr-opt nh-vr-hid">
                                    <input type="radio" name="vis_story_{{ $r->id }}" value="0" @checked(! $isVisible)>
                                    <span>Hidden</span>
                                </label>
                            </div>
                        @else
                            <span class="bdg {{ $isVisible ? 'ok' : '' }}">{{ $isVisible ? 'Visible' : 'Hidden' }}</span>
                        @endif
                    </td>
                    <td>
                        <div class="act">
                            <a class="btn sm soft ico" href="{{ route('admin.stories.preview', $r->id) }}" target="_blank" rel="noopener" title="Preview story" aria-label="Preview {{ $displayTitle }}">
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
})();
</script>
@endpush

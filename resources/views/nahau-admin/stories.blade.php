@extends('nahau-admin.layout')
@section('title', 'All stories')
@section('content')
@php
    use App\Nahau\Icons;
    use App\Nahau\Panel;
    use Illuminate\Support\Str;
    $isAdmin = Panel::isAdmin();
    $isEic = Panel::letter() === 'E';
    $canControlVis = in_array(Panel::letter(), ['A', 'E'], true);
@endphp
<div class="ph rise">
    <div>
        <h2>All stories</h2>
        <p>{{ $rows->total() }} {{ $rows->total() === 1 ? 'story' : 'stories' }}</p>
    </div>
    <div class="sp"></div>
    @if(Panel::canRes('story'))
        <a class="btn" href="{{ route('admin.stories.studio.mine') }}">{!! Icons::svg('plus') !!}New story</a>
    @endif
</div>

<form class="tools rise" method="GET" action="{{ $isEic ? route('editor.stories') : route('admin.stories') }}">
    <input type="search" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Search title or contributor…" aria-label="Search">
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
                    <th>Contributor</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Views</th>
                    <th>Visibility</th>
                    <th style="text-align:right">Actions</th>
                </tr>
            </thead>
            <tbody>
            @foreach($rows as $r)
                @php
                    $displayTitle = $r->series_title ?: $r->title;
                    $cover = $r->series_cover ? media_url($r->series_cover) : nimage($r);
                    $isPublished = (int) ($r->effective_status ?? $r->status) === 1;
                    $isRejected = !$isPublished && ($r->editorial_status === 'rejected');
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
                                @if(!$isVisible && !empty($r->admin_hidden_reason))
                                    <div style="font-size:11.5px;color:var(--red);margin-top:3px;max-width:260px">
                                        <b>Hidden reason:</b> {{ Str::limit($r->admin_hidden_reason, 90) }}
                                    </div>
                                @endif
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
                        @if(!$isVisible)
                            <span class="bdg er" data-story-status-badge data-pub="{{ $isPublished ? '1' : '0' }}" data-rej="{{ $isRejected ? '1' : '0' }}">Hidden</span>
                        @elseif($isPublished)
                            <span class="bdg ok" data-story-status-badge data-pub="1" data-rej="0">Approved &amp; Live</span>
                        @elseif($isRejected)
                            <span class="bdg er" data-story-status-badge data-pub="0" data-rej="1">Revisions Requested</span>
                        @else
                            <span class="bdg wr" data-story-status-badge data-pub="0" data-rej="0">Waiting Approval</span>
                        @endif
                    </td>
                    <td style="white-space:nowrap">{{ $pubDate ? \Illuminate\Support\Carbon::parse($pubDate)->format('d M Y') : '—' }}</td>
                    <td>{{ number_format($viewsCount) }}</td>
                    <td>
                        @if($canControlVis)
                            <div class="nh-tog-wrap">
                                <label class="swt tg" title="Visible / Hidden">
                                    <input type="checkbox"
                                           data-vis-toggle="{{ route('admin.stories.visibility', $r->id) }}"
                                           data-story-title="{{ $displayTitle }}"
                                           @checked($isVisible)>
                                    <span></span>
                                </label>
                                <small class="tgl">{{ $isVisible ? 'Visible' : 'Hidden' }}</small>
                            </div>
                        @else
                            <span class="bdg {{ $isVisible ? 'ok' : '' }}">{{ $isVisible ? 'Visible' : 'Hidden' }}</span>
                        @endif
                    </td>
                    <td>
                        <div class="act" style="gap:6px;flex-wrap:nowrap">
                            @if($isEic && !$isPublished)
                                <button type="button" class="btn sm" style="background:var(--grn);color:#fff"
                                        data-eic-approve="{{ route('admin.stories.approve', $r->id) }}"
                                        data-story-title="{{ $displayTitle }}">
                                    Approve
                                </button>
                                <button type="button" class="btn sm dng"
                                        data-eic-reject="{{ route('admin.stories.reject', $r->id) }}"
                                        data-story-title="{{ $displayTitle }}">
                                    Reject
                                </button>
                            @endif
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
    function sendToggle(inp, on, reason) {
        var url = inp.getAttribute('data-vis-toggle');
        var wrap = inp.closest('.nh-tog-wrap');
        var lbl = wrap ? wrap.querySelector('.tgl') : null;
        var fd = new FormData();
        fd.append('_method', 'PATCH');
        fd.append('_token', NH.csrf);
        fd.append('value', on ? '1' : '0');
        if (reason) fd.append('reason', reason);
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
            if (lbl) lbl.textContent = data.visible ? 'Visible' : 'Hidden';
            var tr = inp.closest('tr');
            var sBdg = tr ? tr.querySelector('[data-story-status-badge]') : null;
            if (sBdg) {
                if (!data.visible) {
                    sBdg.className = 'bdg er';
                    sBdg.textContent = 'Hidden';
                } else if (sBdg.getAttribute('data-pub') === '1') {
                    sBdg.className = 'bdg ok';
                    sBdg.textContent = 'Approved & Live';
                } else if (sBdg.getAttribute('data-rej') === '1') {
                    sBdg.className = 'bdg er';
                    sBdg.textContent = 'Revisions Requested';
                } else {
                    sBdg.className = 'bdg wr';
                    sBdg.textContent = 'Waiting Approval';
                }
            }
            if (window.Swal) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message || 'Updated', showConfirmButton: false, timer: 2200 });
            }
            if (!on) { setTimeout(function () { window.location.reload(); }, 900); }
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
    }

    document.querySelectorAll('input[data-vis-toggle]').forEach(function (inp) {
        inp.addEventListener('change', function () {
            var on = inp.checked;
            var title = inp.getAttribute('data-story-title') || 'this story';
            if (!on && window.Swal) {
                Swal.fire({
                    title: 'Hide story from public site?',
                    html: '<p style="font-size:13.5px;color:#4B5563;margin:0 0 10px">Enter the reason for hiding <strong>' + title.replace(/</g, '&lt;') + '</strong>. This reason will be sent immediately to the Editor-in-Chief.</p>',
                    input: 'textarea',
                    inputPlaceholder: 'Explain why this story is being hidden so the Editor-in-Chief can notify the author...',
                    inputAttributes: { 'aria-label': 'Reason for hiding' },
                    showCancelButton: true,
                    confirmButtonText: 'Hide & Notify Editor-in-Chief',
                    confirmButtonColor: '#E60000',
                    cancelButtonText: 'Cancel',
                    inputValidator: function (val) {
                        if (!val || !val.trim()) return 'Please enter a short reason for the Editor-in-Chief.';
                    }
                }).then(function (result) {
                    if (result.isConfirmed) {
                        sendToggle(inp, false, result.value.trim());
                    } else {
                        inp.checked = true;
                        var wrap = inp.closest('.nh-tog-wrap');
                        var lbl = wrap ? wrap.querySelector('.tgl') : null;
                        if (lbl) lbl.textContent = 'Visible';
                    }
                });
            } else {
                sendToggle(inp, on, '');
            }
        });
    });

    // Editor-in-Chief Approve button
    document.querySelectorAll('[data-eic-approve]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-eic-approve');
            var title = btn.getAttribute('data-story-title') || 'this story';
            btn.disabled = true;
            fetch(url, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': NH.csrf },
                credentials: 'same-origin'
            })
            .then(function (r) { if (!r.ok) throw r; return r.json(); })
            .then(function (d) {
                if (window.Swal) Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: d.message || 'Approved!', showConfirmButton: false, timer: 1800 });
                setTimeout(function () { window.location.reload(); }, 700);
            })
            .catch(function () {
                btn.disabled = false;
                if (window.Swal) Swal.fire({ icon: 'error', title: 'Could not approve ' + title });
            });
        });
    });

    // Editor-in-Chief Reject button (with reason)
    document.querySelectorAll('[data-eic-reject]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-eic-reject');
            var title = btn.getAttribute('data-story-title') || 'this story';
            if (!window.Swal) return;
            Swal.fire({
                title: 'Request changes / Reject story',
                html: '<p style="font-size:13.5px;color:#4B5563;margin:0 0 10px">Tell the author what needs to be fixed in <strong>' + title.replace(/</g, '&lt;') + '</strong>:</p>',
                input: 'textarea',
                inputPlaceholder: 'Write clear feedback for the author...',
                showCancelButton: true,
                confirmButtonText: 'Send Feedback to Author',
                confirmButtonColor: '#E60000',
                inputValidator: function (val) {
                    if (!val || !val.trim()) return 'Please provide feedback for the author.';
                }
            }).then(function (res) {
                if (!res.isConfirmed) return;
                var fd = new FormData();
                fd.append('_token', NH.csrf);
                fd.append('reason', res.value.trim());
                fetch(url, {
                    method: 'POST',
                    body: fd,
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': NH.csrf },
                    credentials: 'same-origin'
                })
                .then(function (r) { if (!r.ok) throw r; return r.json(); })
                .then(function (d) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: d.message || 'Feedback sent!', showConfirmButton: false, timer: 1800 });
                    setTimeout(function () { window.location.reload(); }, 700);
                })
                .catch(function () {
                    Swal.fire({ icon: 'error', title: 'Could not send feedback' });
                });
            });
        });
    });
})();
</script>
@endpush

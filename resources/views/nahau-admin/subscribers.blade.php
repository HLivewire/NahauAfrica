@extends('nahau-admin.layout')
@section('title', 'Subscribers & Newsletters')
@section('content')
@php
    use App\Models\NahauSubscriber;
    use App\Nahau\Icons;
@endphp

<div class="ph rise">
    <div>
        <h2>Subscribers &amp; Story Alerts</h2>
        <p>Manage confirmed readers, filter by story interests (Fiction, Relationships, African Heroes), and dispatch newsletters.</p>
    </div>
</div>

{{-- Live Summary Chips --}}
<div class="chips rise" style="margin-bottom:20px">
    <div class="chip2"><div class="bl" style="background:var(--pri-soft);color:var(--pri)"><i class="fas fa-users"></i></div><div><b>{{ number_format($counts['total']) }}</b><span>Total Subscribers</span></div></div>
    <div class="chip2"><div class="bl" style="background:var(--grn-bg);color:var(--grn)"><i class="fas fa-circle-check"></i></div><div><b>{{ number_format($counts['confirmed']) }}</b><span>Confirmed Active</span></div></div>
    <div class="chip2"><div class="bl" style="background:var(--org-bg);color:var(--org)"><i class="fas fa-hourglass-half"></i></div><div><b>{{ number_format($counts['pending']) }}</b><span>Pending Confirmation</span></div></div>
    <div class="chip2"><div class="bl" style="background:var(--red-bg);color:var(--red)"><i class="fas fa-user-slash"></i></div><div><b>{{ number_format($counts['unsubscribed']) }}</b><span>Unsubscribed</span></div></div>
</div>

{{-- Stage 2: Newsletter & New Story Alert Composer --}}
<div class="card rise" style="margin-bottom:20px">
    <div class="sechd" style="margin-bottom:14px">
        <div>
            <h4><i class="fas fa-paper-plane" style="color:var(--pri);margin-right:6px"></i>Send New Story Alert / Newsletter</h4>
            <p class="sub-t">Sends only to confirmed subscribers whose selected interests match the target audience. Replies go to <b>{{ config('nahau.contact_email', 'nahauafrica@gmail.com') }}</b>.</p>
        </div>
    </div>

    <form method="post" action="{{ route('admin.subscribers.send') }}" class="f" id="nlComposerForm">
        @csrf
        <div class="row2">
            <div class="fg">
                <label for="nl_story">Auto-fill from Published Story (optional)</label>
                <select id="nl_story" name="story_id">
                    <option value="">— Custom Newsletter / Announcement —</option>
                    @foreach($publishedStories as $ps)
                        <option value="{{ $ps['id'] }}"
                                data-title="{{ $ps['title'] }}"
                                data-section="{{ $ps['section'] }}"
                                data-excerpt="{{ $ps['excerpt'] }}">
                            {{ $ps['title'] }} ({{ ucfirst(str_replace('-', ' ', $ps['section'])) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="fg">
                <label for="nl_section">Target Reader Interest *</label>
                <select id="nl_section" name="section" required>
                    <option value="all">All Confirmed Subscribers ({{ $counts['confirmed'] }})</option>
                    @foreach(NahauSubscriber::INTEREST_OPTIONS as $k => $lbl)
                        <option value="{{ $k }}">{{ $lbl }} Subscribers Only</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="fg">
            <label for="nl_subject">Email Subject *</label>
            <input id="nl_subject" name="subject" type="text" required placeholder="e.g. New Story on Nahau Africa: …" value="{{ old('subject') }}">
            @error('subject')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="fg">
            <label for="nl_body">Message Body *</label>
            <textarea id="nl_body" name="body" rows="5" required placeholder="Write a compelling invitation for readers to open the new story…">{{ old('body') }}</textarea>
            @error('body')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:12px">
            <button type="submit" class="btn" data-busy><i class="fas fa-paper-plane" style="margin-right:6px"></i>Send Newsletter</button>
        </div>
    </form>
</div>

{{-- Subscribers Directory --}}
<div class="card rise" style="margin-bottom:20px">
    <div class="sechd" style="margin-bottom:12px;flex-wrap:wrap;gap:10px">
        <div><h4>Subscribers Directory</h4><p class="sub-t">{{ $rows->total() }} matching record(s)</p></div>
        <div class="sp"></div>
        <form method="get" action="{{ route('admin.subscribers.index') }}" class="tools" style="margin:0">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search email…">
            <select name="status" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="confirmed" @selected($status === 'confirmed')>Confirmed</option>
                <option value="pending" @selected($status === 'pending')>Pending</option>
                <option value="unsubscribed" @selected($status === 'unsubscribed')>Unsubscribed</option>
            </select>
            <select name="interest" onchange="this.form.submit()">
                <option value="">All Interests</option>
                @foreach(NahauSubscriber::INTEREST_OPTIONS as $k => $lbl)
                    <option value="{{ $k }}" @selected($interest === $k)>{{ $lbl }}</option>
                @endforeach
            </select>
        </form>
    </div>
    @if($rows->isEmpty())
        <div class="empty">No subscribers match this filter yet.</div>
    @else
        <div class="tw">
            <table>
                <thead>
                    <tr>
                        <th>Email</th>
                        <th>Interests</th>
                        <th>Language</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th style="text-align:right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $s)
                        @php
                            $stLbl = $s->unsubscribed_at ? 'Unsubscribed' : ($s->confirmed_at ? 'Confirmed' : 'Pending');
                            $stTone = $s->unsubscribed_at ? 'er' : ($s->confirmed_at ? 'ok' : 'wr');
                            $ints = $s->activeInterests();
                        @endphp
                        <tr>
                            <td><div class="t">{{ $s->email }}</div></td>
                            <td>
                                @foreach($ints as $ik)
                                    <span class="bdg in" style="margin-right:4px">{{ NahauSubscriber::INTEREST_OPTIONS[$ik] ?? $ik }}</span>
                                @endforeach
                            </td>
                            <td>{{ strtoupper((string) ($s->language ?: 'EN')) }}</td>
                            <td><span class="bdg {{ $stTone }}">{{ $stLbl }}</span></td>
                            <td style="font-size:12px;color:var(--mut)">{{ $s->created_at?->format('d M Y') }}</td>
                            <td style="text-align:right">
                                <form method="post" action="{{ route('admin.subscribers.destroy', $s->id) }}" data-swal-confirm="Remove {{ $s->email }} from subscribers?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn sm dng ico" title="Remove subscriber">{!! Icons::svg('trash', 'sm') !!}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($rows->hasPages())
            <div class="pgn">
                <span style="margin-right:auto;color:var(--mut)">{{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ $rows->total() }}</span>
                @if($rows->currentPage() > 1)<a href="{{ $rows->previousPageUrl() }}">&lsaquo;</a>@endif
                @foreach(range(max(1, $rows->currentPage() - 2), min($rows->lastPage(), $rows->currentPage() + 2)) as $p)
                    @if($p == $rows->currentPage())<span class="on">{{ $p }}</span>@else<a href="{{ $rows->url($p) }}">{{ $p }}</a>@endif
                @endforeach
                @if($rows->hasMorePages())<a href="{{ $rows->nextPageUrl() }}">&rsaquo;</a>@endif
            </div>
        @endif
    @endif
</div>

{{-- Recent Sent Campaigns --}}
<div class="card rise">
    <h4>Recent Sent Campaigns</h4>
    <p class="sub-t">Delivery log of newsletters and story alerts dispatched from Nahau Africa</p>
    @if($campaigns->isEmpty())
        <div class="empty" style="padding:16px 10px">No newsletters sent yet.</div>
    @else
        <div class="tw" style="margin-top:10px">
            <table>
                <thead><tr><th>Subject</th><th>Audience</th><th>Sent / Total</th><th>Date</th></tr></thead>
                <tbody>
                    @foreach($campaigns as $c)
                        <tr>
                            <td><div class="t">{{ $c->subject }}</div></td>
                            <td><span class="bdg in">{{ $c->section === 'all' ? 'All Subscribers' : (NahauSubscriber::INTEREST_OPTIONS[$c->section] ?? ucfirst((string) $c->section)) }}</span></td>
                            <td><b>{{ $c->sent_count }}</b> / {{ $c->recipients_count }} @if($c->failed_count)<small style="color:var(--red)">({{ $c->failed_count }} failed)</small>@endif</td>
                            <td style="font-size:12px;color:var(--mut)">{{ $c->sent_at ? \Illuminate\Support\Carbon::parse($c->sent_at)->format('d M Y, H:i') : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    var sel = document.getElementById('nl_story');
    var sec = document.getElementById('nl_section');
    var sub = document.getElementById('nl_subject');
    var body = document.getElementById('nl_body');
    if (!sel) return;
    sel.addEventListener('change', function () {
        var opt = sel.options[sel.selectedIndex];
        if (!opt || !opt.value) return;
        var title = opt.getAttribute('data-title') || '';
        var s = opt.getAttribute('data-section') || 'all';
        var ex = opt.getAttribute('data-excerpt') || '';
        if (sec && ['fiction', 'relationships', 'african-heroes'].indexOf(s) !== -1) sec.value = s;
        if (sub && title) sub.value = 'New Story on Nahau Africa: ' + title;
        if (body && ex) body.value = 'A brand new story "' + title + '" has just been published on Nahau Africa.\n\n' + ex + '\n\nClick the button below to start reading now.';
    });
})();
</script>
@endpush

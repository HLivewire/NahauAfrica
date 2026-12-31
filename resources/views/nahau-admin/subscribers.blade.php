@extends('nahau-admin.layout')
@section('title', 'Subscribers & Story Alerts')
@section('content')
@php
    use App\Models\NahauSubscriber;
    use App\Nahau\Icons;
    use App\Nahau\Panel;
    $isSE = Panel::isSectionEditor();
    $listRoute = $isSE ? route('sectioneditor.subscribers.index') : route('admin.subscribers.index');
    $delRouteName = $isSE ? 'sectioneditor.subscribers.destroy' : 'admin.subscribers.destroy';
    $S = $subAnalytics ?? [];
@endphp

<div class="ph rise">
    <div>
        <h2>Subscribers &amp; Story Alerts</h2>
        <p>
            @if($canCompose)
                Track live subscriber growth &amp; newsletter performance, manage readers by interest, and dispatch branded New Story Alerts with cover art.
            @else
                View confirmed readers, filter by story interests, and review campaign logs. Sending new story alerts is managed by the Section Editor.
            @endif
        </p>
    </div>
    <div class="sp"></div>
    @if(!$isSE)
        <a class="btn sm sec" href="{{ route('admin.analytics', 'subscribers') }}"><i class="fas fa-chart-line" style="margin-right:6px"></i>Subscriber &amp; Newsletter Analytics</a>
    @endif
</div>

{{-- Live Subscriber & Newsletter Analytics KPIs (Visible to both Section Editor & Admin) --}}
<div class="chips rise" style="margin-bottom:16px">
    <div class="chip2"><div class="bl" style="background:var(--pri-soft);color:var(--pri)"><i class="fas fa-users"></i></div><div><b>{{ number_format($S['total_subscribers'] ?? $counts['total']) }}</b><span>Total Subscribers</span></div></div>
    <div class="chip2"><div class="bl" style="background:var(--grn-bg);color:var(--grn)"><i class="fas fa-circle-check"></i></div><div><b>{{ number_format($S['active_subscribers'] ?? $counts['confirmed']) }}</b><span>Active Confirmed</span></div></div>
    <div class="chip2"><div class="bl" style="background:rgba(37,99,235,.12);color:#2563eb"><i class="fas fa-user-plus"></i></div><div><b>{{ number_format($S['new_subscribers'] ?? 0) }}</b><span>New ({{ $rangeDays ?? 30 }}d) · +{{ number_format($S['growth_pct'] ?? 0, 1) }}%</span></div></div>
    <div class="chip2"><div class="bl" style="background:var(--red-bg);color:var(--red)"><i class="fas fa-user-slash"></i></div><div><b>{{ number_format($S['unsubscribed_users'] ?? $counts['unsubscribed']) }}</b><span>Unsubscribed</span></div></div>
    <div class="chip2"><div class="bl" style="background:rgba(124,58,237,.12);color:#7c3aed"><i class="fas fa-envelope-open-text"></i></div><div><b>{{ number_format($S['open_rate'] ?? 0, 1) }}%</b><span>Newsletter Open Rate</span></div></div>
    <div class="chip2"><div class="bl" style="background:rgba(8,145,178,.12);color:#0891b2"><i class="fas fa-arrow-pointer"></i></div><div><b>{{ number_format($S['click_rate'] ?? 0, 1) }}%</b><span>Newsletter Click Rate</span></div></div>
    <div class="chip2"><div class="bl" style="background:var(--org-bg);color:var(--org)"><i class="fas fa-book-open-reader"></i></div><div><b>{{ number_format($S['subscriber_story_views'] ?? 0) }}</b><span>Subscriber Story Views</span></div></div>
</div>

@if($isSE)
{{-- Subscription Growth Trend Chart for Section Editor --}}
<div class="card rise" style="margin-bottom:20px">
    <div class="sechd" style="margin-bottom:10px">
        <div>
            <h4><i class="fas fa-chart-line" style="color:var(--pri);margin-right:6px"></i>Subscription Growth &amp; Engagement</h4>
            <p class="sub-t">Cumulative subscriber growth and daily signups over the last {{ $rangeDays ?? 30 }} days</p>
        </div>
    </div>
    <div class="cwrap" id="chSeSubGrowth" style="margin-top:8px;max-width:860px"></div>
</div>
@endif

{{-- Stage 2: Newsletter & New Story Alert Composer (Section Editor ONLY) --}}
@if($canCompose)
<div class="card rise" style="margin-bottom:20px">
    <div class="sechd" style="margin-bottom:14px">
        <div>
            <h4><i class="fas fa-paper-plane" style="color:var(--pri);margin-right:6px"></i>Send New Story Alert / Newsletter</h4>
            <p class="sub-t">Sends a clean cover-image story alert ONLY to confirmed subscribers whose interests match. Replies go to <b>{{ config('nahau.contact_email', 'nahauafrica@gmail.com') }}</b>.</p>
        </div>
    </div>

    <form method="post" action="{{ route('sectioneditor.subscribers.send') }}" class="f" id="nlComposerForm">
        @csrf
        <div class="row2">
            <div class="fg">
                <label for="nl_story">Choose Published Story (includes Cover Image in email)</label>
                <select id="nl_story" name="story_id">
                    <option value="">— Custom Newsletter / Announcement —</option>
                    @foreach($publishedStories as $ps)
                        <option value="{{ $ps['id'] }}"
                                data-title="{{ $ps['title'] }}"
                                data-section="{{ $ps['section'] }}"
                                data-excerpt="{{ $ps['excerpt'] }}"
                                data-cover="{{ $ps['cover'] }}">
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

        {{-- Live Cover Preview when a story is picked --}}
        <div id="nlCoverPreview" style="display:none;align-items:center;gap:14px;padding:12px 14px;border-radius:12px;background:var(--bg);border:1px solid var(--bd);margin-bottom:14px">
            <img id="nlCoverImg" src="" alt="" style="width:54px;height:74px;object-fit:cover;border-radius:8px;border:1px solid var(--bd);flex:none">
            <div style="min-width:0">
                <div style="font-size:11px;font-weight:800;color:var(--pri);text-transform:uppercase;letter-spacing:.06em">Story Cover Included in Email</div>
                <b id="nlCoverTitle" style="font-size:14px;color:var(--tx);display:block;margin-top:2px"></b>
                <small style="color:var(--mut)">Subscribers will see this cover image with a clean summary and Start Reading button.</small>
            </div>
        </div>

        <div class="fg">
            <label for="nl_subject">Email Subject *</label>
            <input id="nl_subject" name="subject" type="text" required placeholder="e.g. New Story on Nahau Africa: …" value="{{ old('subject') }}">
            @error('subject')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="fg">
            <label for="nl_body">Short Attractive Message *</label>
            <textarea id="nl_body" name="body" rows="4" required placeholder="Keep it crisp and inviting — 2 to 3 engaging sentences that entice readers to start reading…">{{ old('body') }}</textarea>
            @error('body')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:12px">
            <button type="submit" class="btn" data-busy><i class="fas fa-paper-plane" style="margin-right:6px"></i>Send Story Alert</button>
        </div>
    </form>
</div>
@endif

{{-- Subscribers Directory --}}
<div class="card rise" style="margin-bottom:20px">
    <div class="sechd" style="margin-bottom:12px;flex-wrap:wrap;gap:10px">
        <div><h4>Subscribers Directory</h4><p class="sub-t">{{ $rows->total() }} matching record(s)</p></div>
        <div class="sp"></div>
        <form method="get" action="{{ $listRoute }}" class="tools" style="margin:0">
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
                                <form method="post" action="{{ route($delRouteName, $s->id) }}" data-swal-confirm="Remove {{ $s->email }} from subscribers?">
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

{{-- Recent Sent Campaigns with Live Open / Click / Story Views --}}
<div class="card rise">
    <h4>Recent Sent Campaigns</h4>
    <p class="sub-t">Delivery &amp; reader engagement log of newsletters dispatched from Nahau Africa</p>
    @php $perfList = $S['campaign_performance'] ?? []; @endphp
    @if(empty($perfList))
        <div class="empty" style="padding:16px 10px">No newsletters sent yet.</div>
    @else
        <div class="tw" style="margin-top:10px">
            <table>
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Audience</th>
                        <th>Delivered</th>
                        <th>Open Rate</th>
                        <th>Click Rate</th>
                        <th>Story Views</th>
                        <th>Sent At</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($perfList as $c)
                        <tr>
                            <td><div class="t">{{ $c['subject'] }}</div></td>
                            <td><span class="bdg in">{{ ucfirst(str_replace('-', ' ', $c['section'])) }}</span></td>
                            <td><b>{{ number_format($c['sent']) }}</b></td>
                            <td><span class="bdg ok">{{ number_format($c['open_rate'], 1) }}%</span> <small style="color:var(--mut)">({{ $c['opens'] }})</small></td>
                            <td><span class="bdg pr">{{ number_format($c['click_rate'], 1) }}%</span> <small style="color:var(--mut)">({{ $c['clicks'] }})</small></td>
                            <td><b>{{ number_format($c['story_views']) }}</b></td>
                            <td style="font-size:12px;color:var(--mut)">{{ $c['sent_at'] }}</td>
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
document.addEventListener('DOMContentLoaded', function () {
    var sel = document.getElementById('nl_story');
    var sec = document.getElementById('nl_section');
    var subj = document.getElementById('nl_subject');
    var body = document.getElementById('nl_body');
    var prevBox = document.getElementById('nlCoverPreview');
    var prevImg = document.getElementById('nlCoverImg');
    var prevTitle = document.getElementById('nlCoverTitle');

    if (sel) {
        sel.addEventListener('change', function () {
            var opt = sel.options[sel.selectedIndex];
            if (!opt || !opt.value) {
                if (prevBox) prevBox.style.display = 'none';
                return;
            }
            var t = opt.getAttribute('data-title') || '';
            var s = opt.getAttribute('data-section') || '';
            var ex = opt.getAttribute('data-excerpt') || '';
            var cov = opt.getAttribute('data-cover') || '';
            if (sec && ['fiction', 'relationships', 'african-heroes'].indexOf(s) !== -1) sec.value = s;
            if (subj) subj.value = 'New Story on Nahau Africa: ' + t;
            if (body) body.value = ex ? ex : ('Discover "' + t + '" — freshly published on Nahau Africa.');
            if (prevBox && prevImg && prevTitle) {
                if (cov) {
                    prevImg.src = cov;
                    prevTitle.textContent = t;
                    prevBox.style.display = 'flex';
                } else {
                    prevBox.style.display = 'none';
                }
            }
        });
    }

    @if($isSE)
    var gEl = document.getElementById('chSeSubGrowth');
    if (gEl && window.NH && NH.multi) {
        NH.multi(gEl, @json($S['day_labels'] ?? []), [
            { name: 'Total Subscribers', vals: @json($S['cumulative_growth'] ?? []), color: '#2563eb' },
            { name: 'Daily Signups', vals: @json($S['daily_new'] ?? []), color: '#16a34a' }
        ], { h: 220, dots: @json(count($S['day_labels'] ?? []) <= 15) });
    }
    @endif
});
</script>
@endpush

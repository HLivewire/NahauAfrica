@php
    use App\Nahau\Icons;
    use Illuminate\Support\Str;
    $en = \App\Nahau\AdminLang::current() === 'en';
@endphp

<div class="ph rise">
    <div>
        <h2>{{ $en ? 'Editor-in-Chief Studio' : 'Ofisi ya Mhariri Mkuu' }}: {{ $u->first_name ?: 'Karibu' }}</h2>
        <p>{{ $en ? 'Submissions review queue, unverified opportunities, carousel slides and editorial approvals.' : 'Foleni ya mapitio ya hadithi (submissions), uhakiki wa fursa, na uidhinishaji wa machapisho.' }}</p>
    </div>
    <div class="sp"></div>
    <a href="{{ route('editor.nahau.index', 'submissions') }}" class="btn sec">
        {!! Icons::svg('inbox') !!}{{ $en ? 'All Submissions' : 'Submissions Zote' }}
    </a>
    <button class="btn sec" data-modal="{{ route('editor.nahau.create', 'opportunities') }}">
        {!! Icons::svg('briefcase') !!}{{ $en ? 'New Opportunity' : 'Fursa Mpya' }}
    </button>
</div>

<!-- Expiring Slides Notice -->
@foreach($expiringSlides as $sl)
<div class="alert-soft rise" style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-bottom:12px;border-color:var(--org)">
    <div style="flex:1;min-width:220px">
        <b>{{ $sl->kind === 'hero' ? 'Hero' : 'Book' }} slide: {{ $sl->title }}</b><br>
        @if($en)
            {{ $sl->expired() ? 'Time is up and the slide was removed from Home.' : $sl->daysLeft().' day(s) left on Home.' }} Add days or remove it.
        @else
            {{ $sl->expired() ? 'Muda umeisha na slide imeondolewa kwenye Home.' : 'Siku '.$sl->daysLeft().' zimebaki kwenye Home.' }} Ongeza siku au iondoe uweke nyingine.
        @endif
    </div>
    <form method="post" action="{{ route('admin.nahau.carousel.extend', $sl->id) }}" style="display:flex;gap:6px;align-items:center">
        @csrf
        <select name="days" style="height:34px">
            <option value="7" selected>Siku 7</option>
            <option value="14">Siku 14</option>
            <option value="30">Siku 30</option>
        </select>
        <button class="btn sm" type="submit" data-busy>Ongeza siku</button>
    </form>
</div>
@endforeach

<!-- Telemetry Chips -->
<div class="chips rise" style="margin-bottom:20px">
    <div class="chip2">
        <div class="bl" style="background:var(--org-bg);color:var(--org)">
            {!! Icons::svg('clock') !!}
        </div>
        <div>
            <b>{{ number_format(isset($pendingStories) ? $pendingStories->count() : $allDrafts) }}</b>
            <span>{{ $en ? 'Stories Awaiting Approval' : 'Hadithi Zinazosubiri Idhini' }}</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--red-bg);color:var(--red)">
            {!! Icons::svg('alert') !!}
        </div>
        <div>
            <b>{{ number_format(isset($adminHiddenAlerts) ? $adminHiddenAlerts->count() : 0) }}</b>
            <span>{{ $en ? 'Hidden by Admin (Alerts)' : 'Zilizofichwa na Admin' }}</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--pri-soft);color:var(--pri)">
            {!! Icons::svg('file') !!}
        </div>
        <div>
            <b>{{ number_format($allPublished) }}</b>
            <span>{{ $en ? 'Live Published Stories' : 'Hadithi Zilizoko Hewani' }}</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--cy-bg);color:var(--cy)">
            {!! Icons::svg('inbox') !!}
        </div>
        <div>
            <b>{{ number_format($pendingSubmissions->count()) }}</b>
            <span>{{ $en ? 'Submissions to Review' : 'Submissions za Kukagua' }}</span>
        </div>
    </div>
</div>

<!-- Admin Hidden Story Alerts (Notify Authors with Reason) -->
@if(isset($adminHiddenAlerts) && $adminHiddenAlerts->isNotEmpty())
<div class="card rise" style="margin-bottom:24px;border-left:4px solid var(--red)">
    <div class="sechd">
        <div>
            <h4 style="color:var(--red)">{{ $en ? 'Stories Hidden by Administrator' : 'Hadithi Zilizofichwa na Administrator' }}</h4>
            <p class="sub-t">{{ $en ? 'Review the administrator\'s reason and notify the author or contributor so they can fix and edit their story.' : 'Kagua sababu ya Administrator kisha mtumie mwandishi taarifa ili afanye marekebisho.' }}</p>
        </div>
    </div>
    <div class="tw" style="margin-top:12px">
        <table>
            <thead>
                <tr>
                    <th>{{ $en ? 'Story' : 'Hadithi' }}</th>
                    <th>{{ $en ? 'Author Email' : 'Barua Pepe ya Mwandishi' }}</th>
                    <th>{{ $en ? 'Admin Reason' : 'Sababu ya Kuficha' }}</th>
                    <th>{{ $en ? 'Date' : 'Tarehe' }}</th>
                    <th style="text-align:right">{{ $en ? 'Action' : 'Kitendo' }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($adminHiddenAlerts as $al)
                    <tr>
                        <td><div class="t">{{ Str::limit($al->story_title, 48) }}</div></td>
                        <td><span style="font-size:12.5px;color:var(--mut)">{{ $al->recipient_email ?: '—' }}</span></td>
                        <td style="max-width:340px"><span style="font-size:13px">{{ $al->reason }}</span></td>
                        <td style="white-space:nowrap">{{ $al->created_at?->diffForHumans() }}</td>
                        <td style="text-align:right;white-space:nowrap">
                            <button type="button" class="btn sm" style="background:var(--pri);color:#fff"
                                    data-eic-forward="{{ route('admin.stories.alerts.notifyAuthor', $al->id) }}"
                                    data-story-title="{{ $al->story_title }}"
                                    data-default-reason="{{ $al->reason }}">
                                {{ $en ? 'Notify Author' : 'Mtumie Mwandishi' }}
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<!-- Stories Awaiting Editor-in-Chief Approval -->
<div class="card rise" style="margin-bottom:24px">
    <div class="sechd">
        <div>
            <h4>{{ $en ? 'Stories Awaiting Approval' : 'Hadithi Zinazosubiri Idhini ya Mhariri Mkuu' }}</h4>
            <p class="sub-t">{{ $en ? 'Every story published by users, contributors, or admins appears here first. Approve to publish live on the site, or reject with feedback.' : 'Kila hadithi inayochapishwa inaingia hapa kwanza. Idhinisha ili ionekane hewani au tuma maelekezo ya marekebisho.' }}</p>
        </div>
        <div class="sp"></div>
        <a class="btn sm sec" href="{{ route('admin.stories', ['status' => '0']) }}">{{ $en ? 'View all' : 'Zote' }}</a>
    </div>

    @if(!isset($pendingStories) || $pendingStories->isEmpty())
        <div class="empty">{{ $en ? 'No stories waiting for approval right now. All clear!' : 'Hakuna hadithi inayosubiri idhini hivi sasa.' }}</div>
    @else
        <div class="tw" style="margin-top:12px">
            <table>
                <thead>
                    <tr>
                        <th>{{ $en ? 'Story Title' : 'Kichwa cha Hadithi' }}</th>
                        <th>{{ $en ? 'Contributor / User' : 'Mwandishi' }}</th>
                        <th>{{ $en ? 'Section' : 'Sehemu' }}</th>
                        <th>{{ $en ? 'Status' : 'Hali' }}</th>
                        <th style="text-align:right">{{ $en ? 'Review & Decide' : 'Kagua & Amua' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pendingStories as $ps)
                        @php
                            $pTitle = $ps->series_title ?: $ps->title;
                            $chapBadge = !empty($ps->series_id)
                                ? ('Ch ' . ((int) ($ps->chapter_no ?: 1)) . ': ' . Str::limit($ps->title, 42))
                                : null;
                        @endphp
                        <tr>
                            <td>
                                <div class="t">{{ Str::limit($pTitle, 52) }}</div>
                                @if($chapBadge)
                                    <div style="font-size:12px;font-weight:700;color:var(--pri);margin-top:2px">{{ $chapBadge }}</div>
                                @endif
                                <small style="color:var(--mut)">{{ $ps->updated_at ? \Illuminate\Support\Carbon::parse($ps->updated_at)->diffForHumans() : '' }}</small>
                            </td>
                            <td>
                                <div style="font-weight:700;font-size:13px">{{ $ps->author_name ?: 'Writer' }}</div>
                                @if($ps->author_email)<small style="color:var(--mut)">{{ $ps->author_email }}</small>@endif
                            </td>
                            <td><span class="bdg">{{ $ps->section_name }}</span></td>
                            <td>
                                <span class="bdg {{ $ps->editorial_status === 'rejected' ? 'er' : 'wr' }}">
                                    {{ $ps->editorial_status === 'rejected' ? 'Revisions Requested' : 'Waiting Approval' }}
                                </span>
                            </td>
                            <td style="text-align:right;white-space:nowrap">
                                <div class="act" style="justify-content:flex-end;gap:6px">
                                    <a href="{{ route('editor.stories.preview', $ps->id) }}" target="_blank" class="btn sm sec">Preview</a>
                                    <button type="button" class="btn sm" style="background:var(--grn);color:#fff"
                                            data-eic-approve="{{ route('editor.stories.approve', $ps->id) }}"
                                            data-story-title="{{ $chapBadge ? ($pTitle . ' — ' . $chapBadge) : $pTitle }}">
                                        Approve
                                    </button>
                                    <button type="button" class="btn sm dng"
                                            data-eic-reject="{{ route('editor.stories.reject', $ps->id) }}"
                                            data-story-title="{{ $chapBadge ? ($pTitle . ' — ' . $chapBadge) : $pTitle }}">
                                        Reject
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- Submissions Review Queue -->
<div class="card rise" style="margin-bottom:24px">
    <div class="sechd">
        <div>
            <h4>{{ $en ? 'Submissions Review Queue' : 'Foleni ya Kukagua Submissions za Hadithi' }}</h4>
            <p class="sub-t">{{ $en ? 'Pitches and drafts submitted by writers and contributors for editorial approval.' : 'Hadithi zilizowasilishwa na waandishi kwa ajili ya kufanyiwa mapitio na idhini ya uchapishaji.' }}</p>
        </div>
        <div class="sp"></div>
        <a class="btn sm sec" href="{{ route('admin.nahau.index', 'submissions') }}">{{ $en ? 'View all' : 'Zote' }}</a>
    </div>

    @if($pendingSubmissions->isEmpty())
        <div class="empty">{{ $en ? 'No pending submissions in queue. All clear!' : 'Hakuna submission mpya inayongoja ukaguzi hivi sasa.' }}</div>
    @else
        <div class="tw">
            <table>
                <thead>
                    <tr>
                        <th>{{ $en ? 'Writer / Submitter' : 'Mwandishi' }}</th>
                        <th>{{ $en ? 'Story Title' : 'Kichwa cha Hadithi' }}</th>
                        <th>{{ $en ? 'Section' : 'Sehemu' }}</th>
                        <th>{{ $en ? 'Language' : 'Lugha' }}</th>
                        <th>{{ $en ? 'Date' : 'Tarehe' }}</th>
                        <th>{{ $en ? 'Status' : 'Hali' }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pendingSubmissions as $sub)
                        <tr>
                            <td>
                                <div class="t" style="font-weight:700">{{ $sub->name }}</div>
                                <div style="font-size:12px;color:var(--mut)">{{ $sub->email }}</div>
                            </td>
                            <td>{{ Str::limit($sub->title, 48) }}</td>
                            <td><span style="font-size:12px;font-weight:600">{{ $sub->section ?: 'Hadithi' }}</span></td>
                            <td>
                                <span class="bdg {{ $sub->language === 'sw' ? 'sw' : 'en' }}">
                                    {{ $sub->language === 'sw' ? 'Kiswahili' : 'English' }}
                                </span>
                            </td>
                            <td>{{ $sub->created_at?->format('d M Y') }}</td>
                            <td>
                                <span class="tag {{ $sub->status === 'under_review' ? 'o' : 'b' }}">
                                    {{ $sub->status === 'under_review' ? ($en ? 'Under Review' : 'Inakaguliwa') : ($en ? 'New' : 'Mpya') }}
                                </span>
                            </td>
                            <td>
                                <button class="btn sm soft" data-modal="{{ route('admin.nahau.edit', ['submissions', $sub->id]) }}">
                                    {{ $en ? 'Review / Decide' : 'Kagua & Fanya Uamuzi' }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- Unverified Opportunities -->
<div class="card rise" style="margin-bottom:24px">
    <div class="sechd">
        <div>
            <h4>{{ $en ? 'Unverified Opportunities' : 'Fursa Zinazohitaji Uhakiki wa Kihariri' }}</h4>
            <p class="sub-t">{{ $en ? 'Verify grants, fellowships, and calls for submissions before they go live on the public site.' : 'Thibitisha fursa kabla ya kuonekana hadharani kwenye tovuti kwa ajili ya waandishi na wasomaji.' }}</p>
        </div>
        <div class="sp"></div>
        <a class="btn sm sec" href="{{ route('admin.nahau.index', 'opportunities') }}">{{ $en ? 'All Opportunities' : 'Fursa Zote' }}</a>
    </div>

    @if($unverifiedOpps->isEmpty())
        <div class="empty">{{ $en ? 'All opportunities are verified and live!' : 'Fursa zote zimeshahakikiwa na ziko hewani.' }}</div>
    @else
        <div class="tw">
            <table>
                <thead>
                    <tr>
                        <th>{{ $en ? 'Opportunity Title' : 'Jina la Fursa' }}</th>
                        <th>{{ $en ? 'Organization' : 'Shirika' }}</th>
                        <th>{{ $en ? 'Location' : 'Eneo' }}</th>
                        <th>{{ $en ? 'Deadline' : 'Tarehe ya Mwisho' }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($unverifiedOpps as $opp)
                        <tr>
                            <td><div class="t" style="font-weight:700">{{ Str::limit($opp->title, 50) }}</div></td>
                            <td>{{ $opp->org ?: '—' }}</td>
                            <td>{{ $opp->location ?: '—' }}</td>
                            <td>{{ $opp->deadline ? \Illuminate\Support\Carbon::parse($opp->deadline)->format('d M Y') : 'Wazi' }}</td>
                            <td>
                                <button class="btn sm soft" data-modal="{{ route('admin.nahau.edit', ['opportunities', $opp->id]) }}">
                                    {{ $en ? 'Verify & Publish' : 'Hakiki & Idhinisha' }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@push('scripts')
<script>
(function () {
    document.querySelectorAll('[data-eic-approve]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-eic-approve');
            btn.disabled = true;
            fetch(url, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': NH.csrf },
                credentials: 'same-origin'
            })
            .then(function (r) { if (!r.ok) throw r; return r.json(); })
            .then(function (d) {
                if (window.Swal) Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: d.message || 'Story approved!', showConfirmButton: false, timer: 1800 });
                setTimeout(function () { window.location.reload(); }, 700);
            })
            .catch(function () { btn.disabled = false; if (window.Swal) Swal.fire({ icon: 'error', title: 'Could not approve story' }); });
        });
    });

    document.querySelectorAll('[data-eic-reject]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-eic-reject');
            var title = btn.getAttribute('data-story-title') || 'this story';
            if (!window.Swal) return;
            Swal.fire({
                title: 'Reject / Request Revisions',
                html: '<p style="font-size:13.5px;color:#4B5563;margin:0 0 10px">Explain what the author should update in <strong>' + title.replace(/</g, '&lt;') + '</strong>:</p>',
                input: 'textarea',
                inputPlaceholder: 'Write clear editorial feedback for the author...',
                showCancelButton: true,
                confirmButtonText: 'Send Feedback to Author',
                confirmButtonColor: '#E60000',
                inputValidator: function (val) { if (!val || !val.trim()) return 'Please write a reason for the author.'; }
            }).then(function (res) {
                if (!res.isConfirmed) return;
                var fd = new FormData();
                fd.append('_token', NH.csrf);
                fd.append('reason', res.value.trim());
                fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': NH.csrf }, credentials: 'same-origin' })
                    .then(function (r) { if (!r.ok) throw r; return r.json(); })
                    .then(function (d) {
                        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: d.message || 'Sent!', showConfirmButton: false, timer: 1800 });
                        setTimeout(function () { window.location.reload(); }, 700);
                    })
                    .catch(function () { Swal.fire({ icon: 'error', title: 'Could not send feedback' }); });
            });
        });
    });

    document.querySelectorAll('[data-eic-forward]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-eic-forward');
            var title = btn.getAttribute('data-story-title') || 'this story';
            var defReason = btn.getAttribute('data-default-reason') || '';
            if (!window.Swal) return;
            Swal.fire({
                title: 'Notify Author Why Story Is Hidden',
                html: '<p style="font-size:13.5px;color:#4B5563;margin:0 0 10px">Send this message to the author of <strong>' + title.replace(/</g, '&lt;') + '</strong> so they can edit and fix their story:</p>',
                input: 'textarea',
                inputValue: defReason,
                showCancelButton: true,
                confirmButtonText: 'Send Notification to Author',
                confirmButtonColor: '#3874FF',
                inputValidator: function (val) { if (!val || !val.trim()) return 'Please provide a reason for the author.'; }
            }).then(function (res) {
                if (!res.isConfirmed) return;
                var fd = new FormData();
                fd.append('_token', NH.csrf);
                fd.append('reason', res.value.trim());
                fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': NH.csrf }, credentials: 'same-origin' })
                    .then(function (r) { if (!r.ok) throw r; return r.json(); })
                    .then(function (d) {
                        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: d.message || 'Author notified!', showConfirmButton: false, timer: 1800 });
                        setTimeout(function () { window.location.reload(); }, 700);
                    })
                    .catch(function () { Swal.fire({ icon: 'error', title: 'Could not notify author' }); });
            });
        });
    });
})();
</script>
@endpush

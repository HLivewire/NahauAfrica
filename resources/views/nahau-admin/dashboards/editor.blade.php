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
    <a href="{{ route('admin.nahau.index', 'submissions') }}" class="btn sec">
        {!! Icons::svg('inbox') !!}{{ $en ? 'All Submissions' : 'Submissions Zote' }}
    </a>
    <button class="btn sec" data-modal="{{ route('admin.nahau.create', 'opportunities') }}">
        {!! Icons::svg('briefcase') !!}{{ $en ? 'New Opportunity' : 'Fursa Mpya' }}
    </button>
    <button class="btn" data-modal="{{ route('admin.stories.create') }}">
        {!! Icons::svg('plus') !!}{{ $en ? 'New Story' : 'Hadithi Mpya' }}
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
        <div class="bl" style="background:var(--cy-bg);color:var(--cy)">
            {!! Icons::svg('inbox') !!}
        </div>
        <div>
            <b>{{ number_format($pendingSubmissions->count()) }}</b>
            <span>{{ $en ? 'Submissions to Review' : 'Submissions Zinazosubiri Ukaguzi' }}</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--org-bg);color:var(--org)">
            {!! Icons::svg('briefcase') !!}
        </div>
        <div>
            <b>{{ number_format($unverifiedOpps->count()) }}</b>
            <span>{{ $en ? 'Opportunities to Verify' : 'Fursa Zinazosubiri Uhakiki' }}</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--pri-soft);color:var(--pri)">
            {!! Icons::svg('file') !!}
        </div>
        <div>
            <b>{{ number_format($allPublished) }}</b>
            <span>{{ $en ? 'Published Stories' : 'Hadithi Zilizochapishwa' }}</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--grn-bg);color:var(--grn)">
            {!! Icons::svg('clock') !!}
        </div>
        <div>
            <b>{{ number_format($allDrafts) }}</b>
            <span>{{ $en ? 'Drafts in Pipeline' : 'Drafts Zilizopo' }}</span>
        </div>
    </div>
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

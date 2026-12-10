@php
    use App\Nahau\Icons;
    use Illuminate\Support\Str;
    $authorName = $author->name ?: ($u->first_name . ' ' . $u->last_name);
    $authorUrl = nroute('author', ['slug' => $author->slug]);
@endphp

<!-- Contributor Studio Header -->
<div class="ph rise">
    <div>
        <h2>Contributor Studio: {{ $u->first_name ?: $authorName }}</h2>
        <p>Manage your novels (serials), chapters, reader telemetry, and editorial feedback.</p>
    </div>
    <div class="sp"></div>
    <a href="{{ $authorUrl }}" target="_blank" class="btn sec" title="{{ __('Fungua wasifu wako wa umma') }}">
        {!! Icons::svg('user') !!}Wasifu wa Umma (/profile/{{ $author->slug }}) ↗
    </a>
    <button class="btn sec" data-modal="{{ route('admin.nahau.create', 'series') }}">
        {!! Icons::svg('file') !!}Anzisha Riwaya / Series
    </button>
    <button class="btn" data-modal="{{ route('admin.stories.create') }}">
        {!! Icons::svg('plus') !!}Andika Hadithi / Sura Mpya
    </button>
</div>

<!-- Editorial Alerts from Editor-in-Chief (Hidden Story Reasons / Revisions / Approvals) -->
@if(isset($editorialAlerts) && $editorialAlerts->isNotEmpty())
<div class="card rise" style="margin-bottom:20px;border-left:4px solid var(--red)">
    <div class="sechd" style="margin-bottom:10px">
        <div>
            <h4 style="color:var(--red)">Editorial Notifications ({{ $editorialAlerts->count() }})</h4>
            <p class="sub-t">Messages from the Editor-in-Chief about your stories — review and update as needed.</p>
        </div>
    </div>
    <div style="display:flex;flex-direction:column;gap:10px">
        @foreach($editorialAlerts as $al)
            @php
                $editHref = $al->series_id
                    ? route('admin.stories.studio.edit', ['id' => $al->series_id, 'tab' => 'contents'])
                    : route('admin.stories.studio.mine');
            @endphp
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:12px;padding:12px 14px;border:1px solid var(--bd);border-radius:10px;background:var(--hov)">
                <div style="flex:1;min-width:220px">
                    <div style="font-weight:800;font-size:14px;color:var(--tx)">{{ $al->story_title }}</div>
                    <div style="font-size:13px;color:var(--mut);margin-top:3px">{{ $al->reason }}</div>
                    <small style="color:var(--mut2)">{{ $al->created_at?->diffForHumans() }}</small>
                </div>
                <div style="display:flex;gap:8px;align-items:center">
                    <a href="{{ $editHref }}" class="btn sm" style="background:var(--pri);color:#fff">Edit &amp; Fix Story</a>
                    <form method="post" action="{{ route('admin.stories.alerts.dismiss', $al->id) }}">@csrf<button type="submit" class="btn sm sec">Dismiss</button></form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

<!-- Telemetry KPI Chips -->
<div class="chips rise" style="margin-bottom:20px">
    <div class="chip2">
        <div class="bl" style="background:var(--grn-bg);color:var(--grn)">
            {!! Icons::svg('users') !!}
        </div>
        <div>
            <b>{{ number_format($followersCount) }}</b>
            <span>Wasomaji Wanaokufuata</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--pri-soft);color:var(--pri)">
            {!! Icons::svg('file') !!}
        </div>
        <div>
            <b>{{ number_format($totalViews) }}</b>
            <span>Wasomaji wa Hadithi (Views)</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--cy-bg);color:var(--cy)">
            {!! Icons::svg('star') !!}
        </div>
        <div>
            <b>{{ number_format($liveStories->count()) }}</b>
            <span>Zilizoidhinishwa (Live)</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--org-bg);color:var(--org)">
            {!! Icons::svg('clock') !!}
        </div>
        <div>
            <b>{{ number_format($pendingStories->count() + $revisionStories->count()) }}</b>
            <span>Kwenye Pipeline (Mapitio)</span>
        </div>
    </div>
</div>

<!-- 3-Stage Story Pipeline (Status Tracker) -->
<div class="card rise" style="margin-bottom:24px">
    <div class="sechd">
        <div>
            <h4>Pipeline ya Hadithi (Hatua za Uchapishaji)</h4>
            <p class="sub-t">Fuatilia hadithi zilizochapishwa, zinazosubiri ukaguzi, na zinazohitaji marekebisho ya mhariri.</p>
        </div>
        <div class="sp"></div>
        <div style="display:flex;gap:6px" id="pipelineTabs">
            <button type="button" class="btn sm" data-tab="live" style="background:var(--pri);color:#fff">
                Zilizoidhinishwa ({{ $liveStories->count() }})
            </button>
            <button type="button" class="btn sm sec" data-tab="pending">
                Zinazosubiri Ukaguzi ({{ $pendingStories->count() }})
            </button>
            <button type="button" class="btn sm sec" data-tab="revisions">
                Zinazohitaji Marekebisho ({{ $revisionStories->count() }})
            </button>
        </div>
    </div>

    <!-- Tab 1: Live & Approved Stories -->
    <div class="pipeline-pane" id="pane-live">
        @if($liveStories->isEmpty())
            <div class="empty">Bado huna hadithi iliyoidhinishwa na kuchapishwa hewani. Anza kwa kuandika hadithi mpya!</div>
        @else
            <div class="tw">
                <table>
                    <thead>
                        <tr>
                            <th>Kichwa cha Hadithi</th>
                            <th>Mfululizo (Series)</th>
                            <th>Lugha</th>
                            <th>Wasomaji</th>
                            <th>Tarehe</th>
                            <th>Hali</th>
                            <th>Kitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($liveStories as $st)
                            <tr>
                                <td>
                                    <div class="t" style="font-weight:700">{{ Str::limit($st->title, 48) }}</div>
                                    @if($st->chapter_no)
                                        <small style="color:var(--mut)">Sura ya {{ $st->chapter_no }}</small>
                                    @endif
                                </td>
                                <td>{{ $st->series_id ? 'Riwaya' : 'Hadithi Binafsi' }}</td>
                                <td>
                                    <span class="bdg {{ $st->language === 'en' ? 'en' : 'sw' }}">
                                        {{ $st->language === 'en' ? 'English' : 'Kiswahili' }}
                                    </span>
                                </td>
                                <td><b>{{ number_format($st->viewers) }}</b></td>
                                <td>{{ \Illuminate\Support\Carbon::parse($st->date)->format('d M Y') }}</td>
                                <td><span class="tag g">Imechapishwa</span></td>
                                <td>
                                    <button class="btn sm soft" data-modal="{{ route('admin.stories.edit', $st->id) }}">
                                        Hariri
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Tab 2: Waiting for Approval / Pending Review -->
    <div class="pipeline-pane" id="pane-pending" style="display:none">
        @if($pendingStories->isEmpty())
            <div class="empty">Hakuna hadithi inayongoja ukaguzi hivi sasa. Kazi zako zote zimeshughulikiwa!</div>
        @else
            <div class="tw">
                <table>
                    <thead>
                        <tr>
                            <th>Kichwa cha Hadithi</th>
                            <th>Mfululizo</th>
                            <th>Lugha</th>
                            <th>Tarehe ya Kutuma</th>
                            <th>Hali ya Ukaguzi</th>
                            <th>Kitendo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pendingStories as $st)
                            <tr>
                                <td>
                                    <div class="t" style="font-weight:700">{{ Str::limit($st->title, 48) }}</div>
                                </td>
                                <td>{{ $st->series_id ? 'Riwaya' : 'Hadithi Binafsi' }}</td>
                                <td>
                                    <span class="bdg {{ $st->language === 'en' ? 'en' : 'sw' }}">
                                        {{ $st->language === 'en' ? 'English' : 'Kiswahili' }}
                                    </span>
                                </td>
                                <td>{{ \Illuminate\Support\Carbon::parse($st->created_at)->format('d M Y, H:i') }}</td>
                                <td><span class="tag o">Inakaguliwa na Mhariri</span></td>
                                <td>
                                    <button class="btn sm soft" data-modal="{{ route('admin.stories.edit', $st->id) }}">
                                        Kagua Draft
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Tab 3: Revisions Requested (Editorial Notes) -->
    <div class="pipeline-pane" id="pane-revisions" style="display:none">
        @if($revisionStories->isEmpty())
            <div class="empty">Safi sana! Hakuna hadithi yenye marekebisho yanayosubiri kutoka kwa mhariri.</div>
        @else
            <div style="display:grid;gap:14px;padding:4px 0">
                @foreach($revisionStories as $rev)
                    <div class="alert-soft" style="border-left:4px solid var(--org);background:#FFFBEB;padding:16px;border-radius:8px">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:8px">
                            <div>
                                <b style="font-size:15px;color:#92400E">{{ $rev->title }}</b>
                                <span class="tag o" style="margin-left:8px">Inahitaji Marekebisho</span>
                            </div>
                            <small style="color:#B45309">{{ $rev->updated_at?->diffForHumans() }}</small>
                        </div>
                        <div style="background:#FFFFFF;border:1px solid #FDE68A;border-radius:6px;padding:12px;margin:8px 0;font-size:13.5px;color:#451A03;line-height:1.5">
                            <b>📝 Ujumbe wa Mhariri (Editor's Feedback):</b>
                            <p style="margin:4px 0 0 0">{{ $rev->notes ?: 'Tafadhali fanya marekebisho kidogo ya mtiririko kabla ya uchapishaji rasmi.' }}</p>
                        </div>
                        <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:10px">
                            <a class="btn sm" href="{{ route('account.submission', $rev->id) }}" style="background:var(--pri);color:#fff">
                                Rekebisha & Tuma Tena
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<!-- Novel & Series Management Shelf -->
<div class="card rise" style="margin-bottom:24px">
    <div class="sechd">
        <div>
            <h4>Riwaya za Mfululizo (NahauSeries)</h4>
            <p class="sub-t">Panga sura kwa mfuatano (Chapter 1, Chapter 2...) na uweke rhythm ya utoaji (mf. Kila wiki, kila mwezi).</p>
        </div>
        <div class="sp"></div>
        <button class="btn sm" data-modal="{{ route('admin.nahau.create', 'series') }}">
            {!! Icons::svg('plus') !!}Anzisha Riwaya Mpya
        </button>
    </div>

    @if($mySeries->isEmpty())
        <div class="empty">
            Bado hujaanzisha riwaya yoyote ya mfululizo. Riwaya humwezesha msomaji kufuata sura mpya kila zinapotoka!
        </div>
    @else
        <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(320px, 1fr));gap:16px;margin-top:10px">
            @foreach($mySeries as $s)
                <div style="background:var(--card-bg, #fff);border:1px solid var(--border-col, #E5E7EB);border-radius:10px;padding:16px;display:flex;flex-direction:column;gap:10px">
                    <div style="display:flex;align-items:center;gap:12px">
                        @if($s->cover)
                            <img src="{{ media_url($s->cover) }}" alt="" style="width:48px;height:64px;object-fit:cover;border-radius:4px">
                        @else
                            <div style="width:48px;height:64px;background:#E5E7EB;border-radius:4px;display:grid;place-items:center;color:#6B7280;font-size:20px font-weight:800">📖</div>
                        @endif
                        <div style="overflow:hidden">
                            <b style="font-size:15px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $s->titleFor() }}</b>
                            <span style="font-size:12px;color:var(--mut)">Rhythm: <b>{{ $s->rhythm ?: 'Kila Wiki' }}</b></span>
                        </div>
                    </div>
                    <p style="font-size:12.5px;color:var(--mut);margin:0;line-height:1.4">
                        {{ Str::limit($s->description, 90) ?: 'Riwaya ya kuvutia kwenye Nahau Africa.' }}
                    </p>
                    <div style="margin-top:auto;display:flex;justify-content:space-between;align-items:center;padding-top:10px;border-top:1px solid var(--border-col, #F3F4F6)">
                        <a href="{{ nroute('series', ['slug' => $s->slug]) }}" target="_blank" style="font-size:12.5px;font-weight:700;color:var(--pri);text-decoration:none">
                            Tazama Riwaya ↗
                        </a>
                        <div style="display:flex;gap:6px">
                            <button class="btn sm soft" data-modal="{{ route('admin.stories.create') }}">
                                + Sura Mpya
                            </button>
                            <button class="btn sm soft" data-modal="{{ route('admin.nahau.edit', ['series', $s->id]) }}">
                                Hariri
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<!-- Two-Column Section: Editorial Inbox & Public Author Profile -->
<div class="dgrid rise" style="margin-bottom:20px">
    <!-- Column 1: Editorial Inbox & Two-Way Feedback -->
    <div class="card">
        <div class="sechd">
            <div>
                <h4>Ujumbe wa Wahariri (Editorial Inbox)</h4>
                <p class="sub-t">Mawasiliano ya moja kwa moja kati yako na Mhariri Mkuu au Msimamizi.</p>
            </div>
            <div class="sp"></div>
        </div>
        @if($editorialNotes->isEmpty())
            <div class="empty">Hakuna ujumbe mpya kutoka kwa mhariri mkuu kwa sasa.</div>
        @else
            <div style="display:grid;gap:10px">
                @foreach($editorialNotes as $msg)
                    <div style="background:#F9FAFB;border:1px solid #E5E7EB;border-radius:8px;padding:12px">
                        <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--mut);margin-bottom:4px">
                            <b>{{ $msg->name ?: 'Mhariri Mkuu' }}</b>
                            <span>{{ $msg->created_at?->diffForHumans() }}</span>
                        </div>
                        <p style="font-size:13px;color:#1F2937;margin:0;line-height:1.4">{{ $msg->message }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Column 2: Official Public Author Page Card -->
    <div class="card">
        <div class="sechd">
            <div>
                <h4>Wasifu Wako Rasmi wa Umma</h4>
                <p class="sub-t">Ukurasa unaoonekana kwa wasomaji wote wa Nahau Africa.</p>
            </div>
            <div class="sp"></div>
            <button class="btn sm soft" data-modal="{{ route('admin.nahau.edit', ['authors', $author->id]) }}">
                Hariri Wasifu
            </button>
        </div>

        <div style="display:flex;gap:14px;align-items:center;margin-top:6px">
            <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#111827,#374151);color:#fff;display:grid;place-items:center;font-size:22px;font-weight:800;flex-shrink:0;overflow:hidden">
                @if($author->photo)
                    <img src="{{ media_url($author->photo) }}" alt="" style="width:100%;height:100%;object-fit:cover">
                @else
                    {{ strtoupper(mb_substr($authorName, 0, 1)) }}
                @endif
            </div>
            <div>
                <b style="font-size:16px;display:block">{{ $authorName }}</b>
                <span style="font-size:12.5px;color:var(--mut)">{{ $author->city ?: 'Dar es Salaam, Tanzania' }} · {{ $author->role ?: 'Author' }}</span>
                <div style="margin-top:4px">
                    <a href="{{ $authorUrl }}" target="_blank" style="font-size:12px;font-weight:700;color:var(--pri)">
                        nahau.africa/author/{{ $author->slug }} ↗
                    </a>
                </div>
            </div>
        </div>

        <p style="font-size:13px;color:#4B5563;margin:14px 0 6px;line-height:1.5">
            {{ $author->bio ?: 'Mwandishi mbunifu anayeshiriki masimulizi na riwaya halisi kwenye Nahau Africa.' }}
        </p>
    </div>
</div>

@push('scripts')
<script>
(function() {
    var tabs = document.querySelectorAll('#pipelineTabs [data-tab]');
    tabs.forEach(function(btn) {
        btn.addEventListener('click', function() {
            var tab = this.getAttribute('data-tab');
            tabs.forEach(function(b) {
                b.className = 'btn sm sec';
                b.style.background = '';
                b.style.color = '';
            });
            this.className = 'btn sm';
            this.style.background = 'var(--pri)';
            this.style.color = '#fff';

            document.querySelectorAll('.pipeline-pane').forEach(function(p) {
                p.style.display = 'none';
            });
            var target = document.getElementById('pane-' + tab);
            if (target) target.style.display = 'block';
        });
    });
})();
</script>
@endpush

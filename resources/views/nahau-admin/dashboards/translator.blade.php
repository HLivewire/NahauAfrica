@php
    use App\Nahau\Icons;
    use Illuminate\Support\Str;
    $en = \App\Nahau\AdminLang::current() === 'en';
@endphp

<div class="ph rise">
    <div>
        <h2>{{ $en ? 'Translation Studio' : 'Dawati la Utafsiri' }}: {{ $u->first_name ?: 'Mtafsiri' }}</h2>
        <p>{{ $en ? 'Bilingual synchronization worklist: Kiswahili ⟷ English story counterparts.' : 'Orodha ya kazi za kutafsiri: linganisha hadithi zote kati ya Kiswahili na Kiingereza.' }}</p>
    </div>
    <div class="sp"></div>
    <button class="btn" data-modal="{{ route('admin.stories.create') }}">
        {!! Icons::svg('plus') !!}{{ $en ? 'New Translation' : 'Tafsiri Mpya' }}
    </button>
</div>

<!-- Telemetry Chips -->
<div class="chips rise" style="margin-bottom:20px">
    <div class="chip2">
        <div class="bl" style="background:var(--grn-bg);color:var(--grn)">
            {!! Icons::svg('globe') !!}
        </div>
        <div>
            <b>{{ number_format($swStories->count()) }}</b>
            <span>{{ $en ? 'Swahili stories needing English' : 'Hadithi za SW zinazohitaji EN' }}</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--cy-bg);color:var(--cy)">
            {!! Icons::svg('globe') !!}
        </div>
        <div>
            <b>{{ number_format($enStories->count()) }}</b>
            <span>{{ $en ? 'English stories needing Swahili' : 'Hadithi za EN zinazohitaji SW' }}</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--pri-soft);color:var(--pri)">
            {!! Icons::svg('check') !!}
        </div>
        <div>
            <b>{{ number_format($totalTranslated) }}</b>
            <span>{{ $en ? 'Completed Translations' : 'Tafsiri Zilizokamilika' }}</span>
        </div>
    </div>
</div>

<!-- Translation Worklist (Swahili Stories needing English Translation) -->
<div class="card rise" style="margin-bottom:24px">
    <div class="sechd">
        <div>
            <h4>{{ $en ? 'Swahili Stories Pending English Translation' : 'Hadithi za Kiswahili Zinazongoja Tafsiri ya Kiingereza' }}</h4>
            <p class="sub-t">{{ $en ? 'Published original stories in Kiswahili that do not have an English translation counterpart yet.' : 'Hadithi halisi zilizochapishwa kwa Kiswahili ambazo hazina mwenzake wa Kiingereza bado.' }}</p>
        </div>
        <div class="sp"></div>
    </div>

    @if($swStories->isEmpty())
        <div class="empty">{{ $en ? 'Great job! All Swahili stories have English translations.' : 'Safi sana! Hadithi zote za Kiswahili zina tafsiri ya Kiingereza.' }}</div>
    @else
        <div class="tw">
            <table>
                <thead>
                    <tr>
                        <th>{{ $en ? 'Original Story Title' : 'Kichwa cha Asili (SW)' }}</th>
                        <th>{{ $en ? 'Published Date' : 'Tarehe ya Uchapishaji' }}</th>
                        <th>{{ $en ? 'Original Lang' : 'Lugha Asili' }}</th>
                        <th>{{ $en ? 'Action' : 'Kitendo' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($swStories as $st)
                        <tr>
                            <td><div class="t" style="font-weight:700">{{ Str::limit($st->title, 55) }}</div></td>
                            <td>{{ \Illuminate\Support\Carbon::parse($st->date)->format('d M Y') }}</td>
                            <td><span class="bdg sw">Kiswahili</span></td>
                            <td>
                                <button class="btn sm soft" data-modal="{{ route('admin.stories.create', ['translation_of' => $st->id, 'lang' => 'en']) }}">
                                    {!! Icons::svg('plus') !!}{{ $en ? 'Translate to EN' : 'Tafsiri kwa Kiingereza' }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- English Stories needing Swahili Translation -->
<div class="card rise" style="margin-bottom:24px">
    <div class="sechd">
        <div>
            <h4>{{ $en ? 'English Stories Pending Swahili Translation' : 'Hadithi za Kiingereza Zinazongoja Tafsiri ya Kiswahili' }}</h4>
            <p class="sub-t">{{ $en ? 'Published stories in English that need a Kiswahili translation counterpart.' : 'Hadithi zilizochapishwa kwa Kiingereza zinazohitaji tafsiri ya Kiswahili.' }}</p>
        </div>
        <div class="sp"></div>
    </div>

    @if($enStories->isEmpty())
        <div class="empty">{{ $en ? 'All English stories have Swahili counterparts.' : 'Hadithi zote za Kiingereza zina mwenzake wa Kiswahili.' }}</div>
    @else
        <div class="tw">
            <table>
                <thead>
                    <tr>
                        <th>{{ $en ? 'Original Story Title' : 'Kichwa cha Asili (EN)' }}</th>
                        <th>{{ $en ? 'Published Date' : 'Tarehe' }}</th>
                        <th>{{ $en ? 'Original Lang' : 'Lugha Asili' }}</th>
                        <th>{{ $en ? 'Action' : 'Kitendo' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($enStories as $st)
                        <tr>
                            <td><div class="t" style="font-weight:700">{{ Str::limit($st->title, 55) }}</div></td>
                            <td>{{ \Illuminate\Support\Carbon::parse($st->date)->format('d M Y') }}</td>
                            <td><span class="bdg en">English</span></td>
                            <td>
                                <button class="btn sm soft" data-modal="{{ route('admin.stories.create', ['translation_of' => $st->id, 'lang' => 'sw']) }}">
                                    {!! Icons::svg('plus') !!}{{ $en ? 'Translate to SW' : 'Tafsiri kwa Kiswahili' }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

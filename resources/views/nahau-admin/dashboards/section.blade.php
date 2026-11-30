@php
    use App\Nahau\Icons;
    use Illuminate\Support\Str;
    $en = \App\Nahau\AdminLang::current() === 'en';
@endphp

<div class="ph rise">
    <div>
        <h2>{{ $en ? 'Section Desk' : 'Dawati la Sehemu' }}: {{ $u->first_name ?: 'Mhariri' }}</h2>
        <p>{{ $en ? 'Manage stories, series, and incoming pitches scoped to your assigned editorial section.' : 'Dhibiti hadithi, mfululizo wa riwaya, na mapitio ya kazi zilizowasilishwa kwenye dawati lako.' }}</p>
    </div>
    <div class="sp"></div>
    <button class="btn" data-modal="{{ route('admin.stories.create') }}">
        {!! Icons::svg('plus') !!}{{ $en ? 'New Story in Section' : 'Hadithi Mpya ya Dawati' }}
    </button>
</div>

<!-- Telemetry Chips -->
<div class="chips rise" style="margin-bottom:20px">
    <div class="chip2">
        <div class="bl" style="background:var(--pri-soft);color:var(--pri)">
            {!! Icons::svg('file') !!}
        </div>
        <div>
            <b>{{ number_format($sectionStories->count()) }}</b>
            <span>{{ $en ? 'Section Stories' : 'Hadithi za Sehemu Hii' }}</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--cy-bg);color:var(--cy)">
            {!! Icons::svg('inbox') !!}
        </div>
        <div>
            <b>{{ number_format($sectionSubmissions->count()) }}</b>
            <span>{{ $en ? 'Section Pitches / Submissions' : 'Submissions za Sehemu Hii' }}</span>
        </div>
    </div>
</div>

<!-- Section Content Table -->
<div class="card rise" style="margin-bottom:24px">
    <div class="sechd">
        <div>
            <h4>{{ $en ? 'Stories in Assigned Desk' : 'Hadithi za Dawati Lako' }}</h4>
            <p class="sub-t">{{ $en ? 'Latest stories published or in draft under your editorial supervision.' : 'Hadithi zilizochapishwa au zilizopo kwenye maandalizi chini ya usimamizi wako wa kihariri.' }}</p>
        </div>
        <div class="sp"></div>
        <a class="btn sm sec" href="{{ route('admin.stories') }}">{{ $en ? 'All Stories' : 'Hadithi Zote' }}</a>
    </div>

    @if($sectionStories->isEmpty())
        <div class="empty">{{ $en ? 'No stories found in this section yet.' : 'Bado hakuna hadithi kwenye sehemu hii.' }}</div>
    @else
        <div class="tw">
            <table>
                <thead>
                    <tr>
                        <th>{{ $en ? 'Title' : 'Kichwa cha Hadithi' }}</th>
                        <th>{{ $en ? 'Section' : 'Sehemu' }}</th>
                        <th>{{ $en ? 'Date' : 'Tarehe' }}</th>
                        <th>{{ $en ? 'Status' : 'Hali' }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sectionStories as $st)
                        <tr>
                            <td><div class="t" style="font-weight:700">{{ Str::limit($st->title, 50) }}</div></td>
                            <td><span style="font-size:12px;font-weight:600">{{ $st->section_name ?: 'Dawati' }}</span></td>
                            <td>{{ \Illuminate\Support\Carbon::parse($st->date)->format('d M Y') }}</td>
                            <td><span class="tag {{ $st->status ? 'g' : 'o' }}">{{ $st->status ? ($en ? 'Published' : 'Imechapishwa') : 'Draft' }}</span></td>
                            <td>
                                <button class="btn sm soft" data-modal="{{ route('admin.stories.edit', $st->id) }}">
                                    {{ $en ? 'Edit' : 'Hariri' }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

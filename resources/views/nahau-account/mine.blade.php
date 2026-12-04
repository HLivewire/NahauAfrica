@extends($studioLayout ?? 'nahau-account.layout')
@section('title', 'My Stories')
@section('content')
@php
    use App\Nahau\Icons;
    use Illuminate\Support\Str;
    $rPrefix = $studioPrefix ?? 'account.story';
    $deleteBase = $studioDeleteBaseUrl ?? url('account/story');

    // Aggregate all stories
    $seriesCount = $mySeries->count();
    $subsCount = $subs->count();
    $liveCount = $liveStories->count();
    $totalStoriesCount = $seriesCount + $subsCount + $liveCount;

    $publishedCount = $mySeries->whereNotNull('published_at')->count()
                    + $liveStories->where('status', 1)->count()
                    + $subs->where('status', 'accepted')->count();

    $pendingCount = $subs->whereIn('status', ['new', 'under_review'])->count()
                  + $liveStories->where('status', 0)->count()
                  + $mySeries->whereNull('published_at')->count();

    $ongoingCount = $mySeries->where('progression', 'ongoing')->count()
                  + $subs->where('progression', 'ongoing')->count();
@endphp

{{-- Header --}}
<div class="ph rise">
    <div style="display:flex;align-items:center;gap:14px">
        @if(!empty($studioBackUrl))
            <a href="{{ $studioBackUrl }}" class="btn sm sec" style="border-radius:9999px;padding:6px 12px" title="Back to {{ $studioBackLabel ?? 'All Stories' }}">
                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            </a>
        @endif
        <div>
            <h2>Writing: My Stories</h2>
            <p>Manage your novels, series chapters, editorial status, and publishing pipeline.</p>
        </div>
    </div>
    <div class="sp"></div>
    <a class="btn" href="{{ route($rPrefix . '.create') }}" style="background:var(--pri);color:#fff;display:inline-flex;align-items:center;gap:8px;border-radius:9999px;padding:9px 22px;font-weight:700">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
        <span>Add New Story</span>
    </a>
</div>

{{-- KPI Summary Chips --}}
<div class="chips rise" style="margin:0 0 24px 0">
    <div class="chip2">
        <div class="bl" style="background:var(--pri-soft);color:var(--pri)">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        </div>
        <div>
            <b>{{ $totalStoriesCount }}</b>
            <span>Total Works</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--grn-bg);color:var(--grn)">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <div>
            <b>{{ $publishedCount }}</b>
            <span>Published</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--org-bg);color:var(--org)">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <div>
            <b>{{ $pendingCount }}</b>
            <span>Draft / In Progress</span>
        </div>
    </div>
    <div class="chip2">
        <div class="bl" style="background:var(--cy-bg);color:var(--cy)">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
        </div>
        <div>
            <b>{{ $ongoingCount }}</b>
            <span>Ongoing Stories</span>
        </div>
    </div>
</div>

{{-- Stories List --}}
<div class="card rise" style="padding:0;overflow:hidden;border-radius:14px">
    <div class="sechd" style="padding:16px 20px;border-bottom:1px solid var(--border-col, #E5E7EB)">
        <div>
            <h4>Story Pipeline & Works ({{ $totalStoriesCount }})</h4>
            <p class="sub-t">All stories, novels, and series you have authored or submitted on Nahau Africa.</p>
        </div>
    </div>

    @if($mySeries->isEmpty() && $subs->isEmpty() && $liveStories->isEmpty())
        <div class="empty" style="padding:60px 20px;text-align:center">
            <div style="width:60px;height:60px;border-radius:50%;background:#F3F4F6;color:#6B7280;display:grid;place-items:center;margin:0 auto 16px">
                <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
            </div>
            <h4 style="font-size:17px;color:var(--fg, #111827);margin:0 0 8px 0">You haven't written any stories yet</h4>
            <p style="font-size:13.5px;color:var(--mut);max-width:440px;margin:0 auto 20px auto;line-height:1.5">
                Start your first novel or short story and share your authentic voice with readers across Africa and beyond.
            </p>
            <a class="btn" href="{{ route($rPrefix . '.create') }}" style="background:var(--pri);color:#fff;display:inline-flex;align-items:center;gap:6px;border-radius:9999px;padding:9px 24px">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>Add New Story</span>
            </a>
        </div>
    @else
        <div style="display:flex;flex-direction:column">
            {{-- 1. Display Series / Novels created by this author --}}
            @foreach($mySeries as $ser)
                @php
                    $isPublished = (bool) $ser->published_at;
                    $progression = $ser->progression ?: 'ongoing';
                    $isOngoing = ($progression === 'ongoing');
                    $serCover = $ser->cover ? media_url($ser->cover) : null;
                    $storyTypeLabel = match($ser->story_type) {
                        'relationships' => 'Relationships',
                        'african-heroes' => 'African Heroes',
                        default => 'Fiction',
                    };
                    $lastEditedDate = $ser->updated_at ? $ser->updated_at->format('M d, Y · h:i A') : ($ser->created_at ? $ser->created_at->format('M d, Y · h:i A') : 'Recently');
                    $publishedDate = $ser->published_at ? \Illuminate\Support\Carbon::parse($ser->published_at)->format('M d, Y · h:i A') : null;
                    $chaptersCount = $ser->chapters_count ?? 0;
                @endphp

                <div class="nx-pipe-card">
                    {{-- Cover & Metadata --}}
                    <div class="nx-pipe-body">
                        <div class="nx-pipe-cover">
                            @if($serCover)
                                <img src="{{ $serCover }}" alt="{{ $ser->title }}">
                            @else
                                <div style="display:grid;place-items:center;height:100%;color:#9CA3AF">
                                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                                </div>
                            @endif
                        </div>

                        <div class="nx-pipe-info">
                            {{-- Badges --}}
                            <div class="nx-pipe-badges">
                                <span class="bdg org" style="font-weight:700">
                                    {{ $storyTypeLabel }}
                                </span>

                                @if($ser->genre)
                                    <span class="bdg cy" style="font-weight:700">
                                        {{ $ser->genre }}
                                    </span>
                                @endif

                                @if($ser->language)
                                    <span class="bdg {{ $ser->language === 'en' ? 'en' : 'sw' }}">
                                        {{ $ser->language === 'en' ? 'English' : 'Kiswahili' }}
                                    </span>
                                @endif

                                {{-- Editorial / Publication Status --}}
                                @if($isPublished)
                                    <span class="tag g" style="font-weight:700">● Published</span>
                                @else
                                    <span class="tag o" style="font-weight:700">● Draft</span>
                                @endif

                                {{-- Story Progression State --}}
                                @if($isOngoing)
                                    <span class="tag" style="background:#EFF6FF;color:#1E40AF;border:1px solid #BFDBFE;font-weight:700">
                                        Ongoing Story
                                    </span>
                                @else
                                    <span class="tag" style="background:#F0FDF4;color:#166534;border:1px solid #BBF7D0;font-weight:700">
                                        Complete Story
                                    </span>
                                @endif

                                <span style="font-size:12px;color:var(--mut);font-weight:700">
                                    {{ $chaptersCount }} {{ Str::plural('Part', $chaptersCount) }}
                                </span>
                            </div>

                            <a href="{{ route($rPrefix . '.edit', ['id' => $ser->id, 'tab' => 'contents']) }}" class="nx-pipe-title">
                                {{ $ser->title }}
                            </a>

                            @if($ser->description)
                                <p class="nx-pipe-desc">
                                    {{ $ser->description }}
                                </p>
                            @endif

                            {{-- Automatic Full Dates --}}
                            <div class="nx-pipe-dates">
                                <span>
                                    <b>Last Edited:</b> {{ $lastEditedDate }}
                                </span>
                                <span>
                                    <b>Published Date:</b> 
                                    @if($publishedDate)
                                        <b style="color:var(--grn)">{{ $publishedDate }}</b>
                                    @else
                                        <i>Draft / In progress</i>
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="nx-pipe-actions">
                        @if($isOngoing)
                            <a href="{{ route($rPrefix . '.edit', ['id' => $ser->id, 'tab' => 'contents']) }}" class="btn sm" style="background:var(--pri);color:#fff;display:inline-flex;align-items:center;gap:6px;border-radius:9999px;padding:7px 16px">
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                <span>Continue Edit</span>
                            </a>
                        @else
                            <a href="{{ route($rPrefix . '.edit', ['id' => $ser->id, 'tab' => 'contents']) }}" class="btn sm soft" style="display:inline-flex;align-items:center;gap:6px;border-radius:9999px;padding:7px 16px">
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                <span>Edit</span>
                            </a>
                        @endif

                        <a href="{{ route($rPrefix . '.readerPreview', $ser->id) }}" target="_blank" class="btn sm sec" style="border-radius:9999px;padding:7px 14px" title="View as reader">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <span>Preview</span>
                        </a>

                        <button type="button" class="btn sm" onclick="confirmDeleteStory({{ $ser->id }}, '{{ addslashes($ser->title) }}')" style="border-radius:9999px;padding:7px 14px;background:#FEF2F2;color:#DC2626;border:1px solid #FCA5A5;display:inline-flex;align-items:center;gap:6px" title="Delete book">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                            <span>Delete</span>
                        </button>
                    </div>
                </div>
            @endforeach

            {{-- 2. Display Submissions if any --}}
            @foreach($subs as $s)
                @php
                    $isPublished = ($s->status === 'accepted');
                    $isRejected = in_array($s->status, ['declined', 'revisions'], true);
                    $isPending = in_array($s->status, ['new', 'under_review'], true);
                    $progression = $s->progression ?: ($isPublished ? 'completed' : 'ongoing');
                    $isOngoing = ($progression === 'ongoing');

                    $categoryName = nsection($s->section, 'name') ?: ($s->section ? ucfirst(str_replace('-', ' ', $s->section)) : 'Fiction');
                    $lastEditedDate = $s->updated_at ? $s->updated_at->format('M d, Y · h:i A') : ($s->created_at ? $s->created_at->format('M d, Y · h:i A') : 'Recently');
                    $publishedDate = $s->published_at ? $s->published_at->format('M d, Y · h:i A') : ($isPublished && $s->decided_at ? \Illuminate\Support\Carbon::parse($s->decided_at)->format('M d, Y · h:i A') : null);
                @endphp

                <div class="nx-pipe-card">
                    <div class="nx-pipe-body">
                        <div class="nx-pipe-cover" style="background:linear-gradient(135deg,#374151,#111827);color:#fff;display:grid;place-items:center">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        </div>

                        <div class="nx-pipe-info">
                            <div class="nx-pipe-badges">
                                <span class="bdg org" style="font-weight:700">
                                    {{ $categoryName }}
                                </span>

                                @if($s->language)
                                    <span class="bdg {{ $s->language === 'Kiswahili' || $s->language === 'sw' ? 'sw' : 'en' }}">
                                        {{ $s->language }}
                                    </span>
                                @endif

                                @if($isPublished)
                                    <span class="tag g" style="font-weight:700">● Published</span>
                                @elseif($isRejected)
                                    <span class="tag" style="background:#FEE2E2;color:#991B1B;border:1px solid #FCA5A5;font-weight:700">
                                        ● Rejected
                                    </span>
                                @else
                                    <span class="tag o" style="font-weight:700">● Pending Review</span>
                                @endif

                                @if($isOngoing)
                                    <span class="tag" style="background:#EFF6FF;color:#1E40AF;border:1px solid #BFDBFE;font-weight:700">
                                        Ongoing Story
                                    </span>
                                @else
                                    <span class="tag" style="background:#F0FDF4;color:#166534;border:1px solid #BBF7D0;font-weight:700">
                                        Complete Story
                                    </span>
                                @endif
                            </div>

                            <b class="nx-pipe-title">
                                {{ $s->title }}
                            </b>

                            @if($s->summary)
                                <p class="nx-pipe-desc">
                                    {{ $s->summary }}
                                </p>
                            @endif

                            <div class="nx-pipe-dates">
                                <span>
                                    <b>Last Edited:</b> {{ $lastEditedDate }}
                                </span>
                                <span>
                                    <b>Published Date:</b> 
                                    @if($publishedDate)
                                        <b style="color:var(--grn)">{{ $publishedDate }}</b>
                                    @else
                                        <i>Pending review</i>
                                    @endif
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="nx-pipe-actions">
                        @if($isOngoing)
                            <a href="{{ $s->status === 'revisions' ? nroute('write') : route('account.submission', $s->id) }}" class="btn sm" style="background:var(--pri);color:#fff;display:inline-flex;align-items:center;gap:6px;border-radius:9999px;padding:7px 16px">
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                <span>Continue Edit</span>
                            </a>
                        @else
                            <a href="{{ route('account.submission', $s->id) }}" class="btn sm soft" style="display:inline-flex;align-items:center;gap:6px;border-radius:9999px;padding:7px 16px">
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                <span>Edit</span>
                            </a>
                        @endif

                        <a href="{{ route('account.submission', $s->id) }}" class="btn sm sec" style="border-radius:9999px;padding:7px 14px">
                            View
                        </a>
                    </div>
                </div>
            @endforeach

            {{-- 3. Display Platform Stories authored by this user --}}
            @foreach($liveStories as $ls)
                @php
                    $isPublished = ($ls->status == 1);
                    $categoryName = nsection($ls->section, 'name') ?: ($ls->section ? ucfirst(str_replace('-', ' ', $ls->section)) : 'Fiction');
                    $lsCover = nimage($ls);
                    $lastEditedDate = $ls->updated_at ? \Illuminate\Support\Carbon::parse($ls->updated_at)->format('M d, Y · h:i A') : \Illuminate\Support\Carbon::parse($ls->date)->format('M d, Y · h:i A');
                    $publishedDate = $isPublished ? \Illuminate\Support\Carbon::parse($ls->date)->format('M d, Y · h:i A') : null;
                    $storyLiveUrl = \App\Nahau\Stories::url($ls);
                @endphp

                <div class="nx-pipe-card">
                    <div class="nx-pipe-body">
                        <div class="nx-pipe-cover">
                            @if($lsCover)
                                <img src="{{ $lsCover }}" alt="">
                            @else
                                <div style="display:grid;place-items:center;height:100%;color:#9CA3AF">
                                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                                </div>
                            @endif
                        </div>

                        <div class="nx-pipe-info">
                            <div class="nx-pipe-badges">
                                <span class="bdg org" style="font-weight:700">
                                    {{ $categoryName }}
                                </span>

                                @if($ls->language)
                                    <span class="bdg {{ $ls->language === 'en' ? 'en' : 'sw' }}">
                                        {{ $ls->language === 'en' ? 'English' : 'Kiswahili' }}
                                    </span>
                                @endif

                                @if($isPublished)
                                    <span class="tag g" style="font-weight:700">● Published</span>
                                    <span class="tag" style="background:#F0FDF4;color:#166534;border:1px solid #BBF7D0;font-weight:700">
                                        Complete Story
                                    </span>
                                @else
                                    <span class="tag o" style="font-weight:700">● Pending</span>
                                    <span class="tag" style="background:#EFF6FF;color:#1E40AF;border:1px solid #BFDBFE;font-weight:700">
                                        Ongoing Story
                                    </span>
                                @endif
                            </div>

                            <b class="nx-pipe-title">
                                {{ $ls->title }}
                            </b>

                            <div class="nx-pipe-dates">
                                <span>
                                    <b>Last Edited:</b> {{ $lastEditedDate }}
                                </span>
                                <span>
                                    <b>Published Date:</b> 
                                    @if($publishedDate)
                                        <b style="color:var(--grn)">{{ $publishedDate }}</b>
                                    @else
                                        <i>Pending review</i>
                                    @endif
                                </span>
                                <span>
                                    <b>{{ number_format((int)($ls->viewers ?? 0)) }}</b> views
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="nx-pipe-actions">
                        @if($isPublished)
                            <a href="{{ $storyLiveUrl }}" target="_blank" class="btn sm" style="background:var(--pri);color:#fff;border-radius:9999px;padding:7px 16px">
                                <span>View Live ↗</span>
                            </a>
                        @endif

                        <button type="button" class="btn sm" onclick="confirmDeleteStory({{ $ls->id }}, '{{ addslashes($ls->title) }}')" style="border-radius:9999px;padding:7px 14px;background:#FEF2F2;color:#DC2626;border:1px solid #FCA5A5;display:inline-flex;align-items:center;gap:6px" title="Delete story">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                            <span>Delete</span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

@push('scripts')
<script>
function confirmDeleteStory(id, title) {
    if (typeof Swal === 'undefined') {
        if (confirm('Are you sure you want to delete "' + title + '"?')) {
            submitDelete(id);
        }
        return;
    }

    Swal.fire({
        title: 'Delete Story?',
        html: 'Are you sure you want to delete <b>"' + title + '"</b>?<br><span style="color:#6B7280;font-size:13px">All chapters and content will be permanently removed.</span>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#DC2626',
        cancelButtonColor: '#6B7280',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            submitDelete(id);
        }
    });
}

function submitDelete(id) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Deleting...',
            text: 'Please wait while the story is removed.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
    }

    fetch('{{ $deleteBase }}/' + id, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            _method: 'DELETE'
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Deleted!',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    window.location.reload();
                });
            } else {
                window.location.reload();
            }
        } else {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message || 'Could not delete story.'
                });
            } else {
                alert(data.message || 'Error deleting story.');
            }
        }
    })
    .catch(err => {
        console.error(err);
        window.location.reload();
    });
}
</script>
@endpush
@endsection

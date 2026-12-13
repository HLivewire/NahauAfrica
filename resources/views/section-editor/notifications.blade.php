@extends('nahau-admin.layout')
@section('title', 'Chapter Notifications')
@section('content')
@php
    use App\Nahau\Icons;
@endphp

<div class="ph rise">
    <div>
        <h2>Chapter Notifications</h2>
        <p>New published chapters across all stories. Click a story to expand its chapters, then click <strong>Publish</strong> to feature it on the homepage (reviewed notifications disappear automatically).</p>
    </div>
    <div class="sp"></div>
    @if($totalUnread > 0)
        <form method="post" action="{{ route('sectioneditor.notifications.clearAll') }}" id="seClearAllForm">
            @csrf
            <button type="button" id="seClearAllBtn" class="btn sec">{!! Icons::svg('check', 'sm') !!}Clear All ({{ $totalUnread }})</button>
        </form>
    @endif
    <a class="btn" href="{{ route('sectioneditor.newchapters.edit') }}">{!! Icons::svg('book', 'sm') !!}New Story Chapters</a>
</div>

@if(session('success'))
    <div class="alert-soft rise" style="border-color:var(--grn);background:var(--grn-bg);color:var(--grn);font-weight:700">{{ session('success') }}</div>
@endif

@if(empty($groups))
    <div class="card rise">
        <div class="empty" style="padding:44px 20px;text-align:center">
            <div style="width:52px;height:52px;border-radius:14px;background:rgba(16,185,129,.1);color:#059669;display:grid;place-items:center;margin:0 auto 14px">
                {!! Icons::svg('check') !!}
            </div>
            <b style="display:block;font-size:16px;margin-bottom:6px">You are all caught up!</b>
            <p style="margin:0 0 16px;color:var(--mut);max-width:460px;margin-inline:auto">
                There are no unreviewed published chapters right now. Whenever a new chapter is approved and published by the Editor-in-Chief, it will appear here.
            </p>
            <a class="btn sec" href="{{ route('sectioneditor.newchapters.edit') }}">Manage New Story Chapters</a>
        </div>
    </div>
@else
    <div class="sen-list rise" id="seNotifList">
        @foreach($groups as $gIdx => $group)
            @php $cnt = count($group['chapters']); @endphp
            <div class="card sen-story" data-se-story-accordion>
                <button type="button" class="sen-story-head" aria-expanded="false" aria-controls="sen-body-{{ $gIdx }}">
                    <div class="sen-thumb">
                        @if(!empty($group['cover']))
                            <img src="{{ $group['cover'] }}" alt="{{ $group['title'] }}" loading="lazy">
                        @else
                            <span>{{ strtoupper(mb_substr($group['title'], 0, 2)) }}</span>
                        @endif
                    </div>
                    <div class="sen-story-meta">
                        <div class="sen-story-title">{{ $group['title'] }}</div>
                        <div class="sen-story-sub">
                            <span class="sen-sec-pill">{{ $group['section'] }}</span>
                            <span>By {{ $group['author'] }}</span>
                            @if(!empty($group['latest_date']))
                                <span>· Latest {{ $group['latest_date'] }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="sen-story-right">
                        <span class="sen-count-pill">{{ $cnt }} {{ $cnt === 1 ? 'New Chapter' : 'New Chapters' }}</span>
                        <span class="sen-chev" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                        </span>
                    </div>
                </button>

                <div class="sen-story-body" id="sen-body-{{ $gIdx }}" hidden>
                    <div class="sen-ch-list">
                        @foreach($group['chapters'] as $ch)
                            <div class="sen-ch-row">
                                <span class="sen-ch-badge">Ch {{ $ch['chapter_no'] }}</span>
                                <div class="sen-ch-info">
                                    <div class="sen-ch-title">{{ $ch['title'] }}</div>
                                    <div class="sen-ch-date">
                                        Published {{ $ch['date'] ?: 'Recently' }}
                                        @if(!empty($ch['human_date']))
                                            <span>· {{ $ch['human_date'] }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="sen-ch-actions">
                                    <a href="{{ $ch['read_url'] }}" target="_blank" rel="noopener" class="btn sm sec" title="Read chapter on site">
                                        {!! Icons::svg('eye', 'sm') !!}View
                                    </a>
                                    <form method="post" action="{{ route('sectioneditor.notifications.review', $ch['id']) }}" style="display:inline">
                                        @csrf
                                        <input type="hidden" name="publish" value="1">
                                        <button type="submit" class="btn sm sen-pub-btn" data-busy>
                                            {!! Icons::svg('check', 'sm') !!}Publish
                                        </button>
                                    </form>
                                    <form method="post" action="{{ route('sectioneditor.notifications.review', $ch['id']) }}" style="display:inline">
                                        @csrf
                                        <input type="hidden" name="publish" value="0">
                                        <button type="submit" class="btn sm sec" title="Mark reviewed &amp; dismiss">
                                            Dismiss
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif

<style>
.sen-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.sen-story {
    padding: 0 !important;
    overflow: hidden;
    transition: border-color .18s ease, box-shadow .18s ease;
}
.sen-story.is-open {
    border-color: rgba(230, 0, 0, .35);
    box-shadow: 0 8px 24px rgba(15, 23, 42, .06);
}
.sen-story-head {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 18px;
    border: 0;
    background: transparent;
    color: inherit;
    text-align: left;
    cursor: pointer;
    font: inherit;
    transition: background .15s ease;
}
.sen-story-head:hover {
    background: var(--hov);
}
.sen-thumb {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    overflow: hidden;
    background: rgba(230, 0, 0, .09);
    color: #DC2626;
    display: grid;
    place-items: center;
    font-weight: 800;
    font-size: 14px;
    flex-shrink: 0;
}
.sen-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.sen-story-meta {
    flex: 1;
    min-width: 0;
}
.sen-story-title {
    font-size: 15.5px;
    font-weight: 800;
    color: var(--tx);
    line-height: 1.3;
    margin-bottom: 4px;
}
.sen-story-sub {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    font-size: 12.5px;
    color: var(--mut);
}
.sen-sec-pill {
    padding: 2px 8px;
    border-radius: 999px;
    background: var(--hov);
    color: var(--tx);
    font-weight: 700;
    font-size: 11px;
}
.sen-story-right {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-shrink: 0;
}
.sen-count-pill {
    padding: 4px 10px;
    border-radius: 999px;
    background: rgba(230, 0, 0, .1);
    color: #DC2626;
    font-size: 11.5px;
    font-weight: 800;
    white-space: nowrap;
}
.sen-chev {
    display: inline-flex;
    color: var(--mut);
    transition: transform .2s ease;
}
.sen-story.is-open .sen-chev {
    transform: rotate(180deg);
    color: #DC2626;
}
.sen-story-body {
    border-top: 1px solid var(--bd);
    background: var(--bg);
    padding: 12px 18px 16px;
}
.sen-ch-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.sen-ch-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 10px;
    background: var(--card);
    border: 1px solid var(--bd);
}
.sen-ch-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 52px;
    height: 30px;
    padding: 0 10px;
    border-radius: 8px;
    background: #FEF2F2;
    color: #DC2626;
    font-size: 12px;
    font-weight: 800;
    flex-shrink: 0;
}
.sen-ch-info {
    flex: 1;
    min-width: 0;
}
.sen-ch-title {
    font-size: 14px;
    font-weight: 700;
    color: var(--tx);
    line-height: 1.35;
}
.sen-ch-date {
    font-size: 12px;
    color: var(--mut);
    margin-top: 2px;
}
.sen-ch-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
    flex-wrap: wrap;
}
.sen-pub-btn {
    background: #E60000 !important;
    border-color: #E60000 !important;
    color: #ffffff !important;
}
.sen-pub-btn:hover {
    background: #C80000 !important;
    border-color: #C80000 !important;
}
@media (max-width: 720px) {
    .sen-story-head {
        flex-wrap: wrap;
        gap: 10px;
    }
    .sen-story-right {
        width: 100%;
        justify-content: space-between;
        padding-top: 6px;
        border-top: 1px dashed var(--bd);
    }
    .sen-ch-row {
        flex-direction: column;
        align-items: flex-start;
    }
    .sen-ch-actions {
        width: 100%;
        justify-content: flex-start;
        padding-top: 6px;
    }
}
</style>

@push('scripts')
<script>
(function () {
    document.querySelectorAll('[data-se-story-accordion]').forEach(function (card) {
        var btn = card.querySelector('.sen-story-head');
        var body = card.querySelector('.sen-story-body');
        if (!btn || !body) return;
        btn.addEventListener('click', function () {
            var opening = body.hidden;
            body.hidden = !opening;
            card.classList.toggle('is-open', opening);
            btn.setAttribute('aria-expanded', opening ? 'true' : 'false');
        });
    });
    var clearAllBtn = document.getElementById('seClearAllBtn');
    var clearAllForm = document.getElementById('seClearAllForm');
    if (clearAllBtn && clearAllForm) {
        clearAllBtn.addEventListener('click', function () {
            if (typeof window.Swal !== 'undefined') {
                Swal.fire({
                    title: 'Clear all notifications?',
                    text: 'All unread chapter notifications will be marked as reviewed and cleared.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Clear All',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#DC2626',
                    cancelButtonColor: '#6B7280',
                    reverseButtons: true,
                    focusCancel: true
                }).then(function (res) {
                    if (res.isConfirmed) clearAllForm.submit();
                });
            } else {
                clearAllForm.submit();
            }
        });
    }
})();
</script>
@endpush
@endsection

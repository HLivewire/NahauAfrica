@extends('nahau-admin.layout')
@section('title', 'Notifications — Translator')
@section('content')
@php
    use App\Models\NahauLanguage;
@endphp

<style>
.tr-notif-list{display:flex;flex-direction:column;gap:12px}
.tr-notif-card{display:flex;align-items:center;gap:14px;padding:16px 18px;border:1px solid var(--bd);border-radius:12px;background:var(--card);transition:border-color .15s ease,transform .15s ease;min-width:0}
.tr-notif-card:hover{border-color:var(--pri)}
.tr-notif-card.is-alert{border-color:rgba(220,38,38,.42);border-left:4px solid var(--red);background:linear-gradient(90deg,rgba(220,38,38,.04),var(--card) 22%)}
.tr-notif-cover{width:46px;height:62px;border-radius:8px;object-fit:cover;flex:none;border:1px solid var(--bd)}
.tr-notif-fallback{width:46px;height:62px;border-radius:8px;flex:none;background:var(--pri-soft);color:var(--pri);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:17px}
.tr-notif-fallback.is-alert{background:var(--red-bg);color:var(--red)}
.tr-notif-info{flex:1;min-width:0}
.tr-notif-title{font-weight:800;font-size:15.5px;margin:4px 0;color:var(--tx);overflow-wrap:anywhere}
.tr-notif-msg{font-size:13px;color:var(--tx);margin:3px 0 4px;line-height:1.45;overflow-wrap:anywhere}
.tr-notif-reason{font-size:12.5px;color:var(--red);background:var(--red-bg);padding:5px 10px;border-radius:7px;margin-top:5px;display:inline-block;max-width:100%;overflow-wrap:anywhere}
.tr-notif-meta{font-size:12.5px;color:var(--mut);display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.tr-notif-acts{display:flex;align-items:center;gap:8px;flex-shrink:0}
.tr-notif-btn{white-space:nowrap;display:inline-flex;align-items:center;gap:6px}
@media (max-width: 720px){
  .tr-notif-card{flex-direction:column;align-items:stretch;padding:14px}
  .tr-notif-acts{width:100%;justify-content:flex-end;padding-top:10px;border-top:1px solid var(--bd)}
}
</style>

<div class="ph rise">
    <div>
        <h2>Notifications</h2>
        <p>Admin revision alerts for hidden translations or audios, plus newly published Fiction, Relationships, and African Heroes stories ready for translation.</p>
    </div>
    <div class="sp"></div>
    @if($items->total() > 0)
        <button type="button" class="btn sec" id="btnClearAllNotifs">
            <i class="fas fa-check-double" aria-hidden="true"></i>
            <span>Clear All</span>
        </button>
    @endif
</div>

<div id="trNotifContainer" class="tr-notif-list rise">
    @forelse($items as $it)
        @if(($it['type'] ?? 'new_story') === 'admin_alert')
            @php
                $isAudio = ($it['kind'] ?? '') === 'audio_hidden';
                $cardKey = 'alert-' . $it['alert_id'];
            @endphp
            <div class="tr-notif-card is-alert" data-notif-card="{{ $cardKey }}">
                <div style="display:flex;align-items:flex-start;gap:14px;flex:1;min-width:0">
                    @if(!empty($it['cover']))
                        <img src="{{ $it['cover'] }}" alt="" class="tr-notif-cover">
                    @else
                        <div class="tr-notif-fallback is-alert">
                            <i class="fas {{ $isAudio ? 'fa-volume-mute' : 'fa-eye-slash' }}" aria-hidden="true"></i>
                        </div>
                    @endif
                    <div class="tr-notif-info">
                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                            <span class="bdg er">
                                <i class="fas {{ $isAudio ? 'fa-headphones' : 'fa-eye-slash' }}" aria-hidden="true"></i>
                                {{ $isAudio ? 'Audio Hidden by Admin' : 'Translation Hidden by Admin' }}
                            </span>
                            <span class="bdg {{ $it['language'] === 'sw' ? 'sw' : 'en' }}">{{ $it['language_label'] }} ({{ strtoupper($it['language']) }})</span>
                            <span class="bdg">{{ $it['section_name'] }}</span>
                        </div>
                        <div class="tr-notif-title">{{ $it['title'] }}</div>
                        <div class="tr-notif-msg">{{ $it['message'] }}</div>
                        @if(!empty($it['reason']))
                            <div class="tr-notif-reason">
                                <strong>Admin note:</strong> {{ $it['reason'] }}
                            </div>
                        @endif
                        <div class="tr-notif-meta" style="margin-top:6px">
                            @if(!empty($it['chapter_no']))
                                <span>Chapter {{ $it['chapter_no'] }}</span>
                                <span>·</span>
                            @endif
                            @if(!empty($it['exact_datetime']))
                                <span><i class="far fa-clock" aria-hidden="true" style="margin-right:4px"></i>{{ $it['exact_datetime'] }}</span>
                            @endif
                            @if(!empty($it['days_label']))
                                <span class="bdg wr" style="font-size:11px">{{ $it['days_label'] }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="tr-notif-acts">
                    <a class="btn sm tr-notif-btn" href="{{ $it['studio_url'] }}">
                        <i class="fas fa-wrench" aria-hidden="true"></i>
                        <span>Fix in Studio</span>
                    </a>
                    <button type="button" class="btn sm sec tr-notif-btn" data-clear-notif="{{ route('translator.notifications.alerts.clear', $it['alert_id']) }}" data-card-id="{{ $cardKey }}">
                        <i class="fas fa-times" aria-hidden="true"></i>
                        <span>Clear</span>
                    </button>
                </div>
            </div>
        @else
            @php $cardKey = 'story-' . $it['book_id']; @endphp
            <div class="tr-notif-card" data-notif-card="{{ $cardKey }}">
                <div style="display:flex;align-items:center;gap:14px;flex:1;min-width:0">
                    @if($it['cover'])
                        <img src="{{ $it['cover'] }}" alt="" class="tr-notif-cover">
                    @else
                        <div class="tr-notif-fallback">{{ strtoupper(mb_substr($it['title'], 0, 1)) }}</div>
                    @endif
                    <div class="tr-notif-info">
                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                            <span class="bdg pr">{{ $it['section_name'] }}</span>
                            <span class="bdg {{ $it['orig_lang'] === 'sw' ? 'sw' : 'en' }}">{{ NahauLanguage::label($it['orig_lang']) }}</span>
                            <span class="bdg ok">New Release</span>
                        </div>
                        <div class="tr-notif-title">{{ $it['title'] }}</div>
                        <div class="tr-notif-meta">
                            <span>by {{ $it['author_name'] }}</span>
                            <span>·</span>
                            <span>{{ $it['chapters_count'] }} {{ $it['chapters_count'] === 1 ? 'chapter' : 'chapters' }}</span>
                            @if(!empty($it['exact_datetime']))
                                <span>·</span>
                                <span><i class="far fa-calendar-alt" aria-hidden="true" style="margin-right:4px"></i>Released {{ $it['exact_datetime'] }}</span>
                            @endif
                            @if(!empty($it['days_label']))
                                <span class="bdg pr" style="font-size:11px">{{ $it['days_label'] }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="tr-notif-acts">
                    <a class="btn sm tr-notif-btn" href="{{ route('translator.stories.show', ['news' => $it['book_id']]) }}">
                        <i class="fas fa-language" aria-hidden="true"></i>
                        <span>View &amp; Translate</span>
                    </a>
                    <button type="button" class="btn sm sec tr-notif-btn" data-clear-notif="{{ route('translator.notifications.clear', $it['book_id']) }}" data-card-id="{{ $cardKey }}">
                        <i class="fas fa-times" aria-hidden="true"></i>
                        <span>Clear</span>
                    </button>
                </div>
            </div>
        @endif
    @empty
        <div class="card">
            <div class="empty">
                <i class="far fa-bell-slash" style="font-size:28px;color:var(--mut);margin-bottom:8px;display:block" aria-hidden="true"></i>
                <b>You're all caught up!</b><br>
                Admin moderation alerts and new published stories ready for translation will appear here automatically.
            </div>
        </div>
    @endforelse
</div>

@if($items->hasPages())
    <div class="pgn rise" style="margin-top:4px">
        <span style="margin-right:auto;color:var(--mut);border:0">
            Showing {{ $items->firstItem() }}–{{ $items->lastItem() }} of {{ $items->total() }}
        </span>
        @if($items->currentPage() > 1)
            <a href="{{ $items->previousPageUrl() }}" aria-label="Previous">&lsaquo;</a>
        @endif
        @foreach(range(max(1, $items->currentPage() - 2), min($items->lastPage(), $items->currentPage() + 2)) as $pg)
            @if($pg == $items->currentPage())
                <span class="on">{{ $pg }}</span>
            @else
                <a href="{{ $items->url($pg) }}">{{ $pg }}</a>
            @endif
        @endforeach
        @if($items->hasMorePages())
            <a href="{{ $items->nextPageUrl() }}" aria-label="Next">&rsaquo;</a>
        @endif
    </div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const container = document.getElementById('trNotifContainer');
    const clearAllBtn = document.getElementById('btnClearAllNotifs');
    const clearAllUrl = @json(route('translator.notifications.clearAll'));

    function updateNavBadge(count) {
        const badge = document.getElementById('nav-badge-tr-notifications');
        if (!badge) return;
        if (Number(count) <= 0) {
            badge.remove();
        } else {
            badge.textContent = String(count);
        }
    }

    function renderEmptyIfDone() {
        if (!container.querySelector('[data-notif-card]')) {
            container.innerHTML = '<div class="card"><div class="empty"><i class="far fa-bell-slash" style="font-size:28px;color:var(--mut);margin-bottom:8px;display:block" aria-hidden="true"></i><b>You\'re all caught up!</b><br>Admin moderation alerts and new published stories ready for translation will appear here automatically.</div></div>';
            if (clearAllBtn) clearAllBtn.style.display = 'none';
        }
    }

    document.querySelectorAll('[data-clear-notif]').forEach(btn => {
        btn.addEventListener('click', async function () {
            btn.disabled = true;
            const url = btn.getAttribute('data-clear-notif');
            const cid = btn.getAttribute('data-card-id');
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
                });
                const data = await res.json();
                if (res.ok && data.ok) {
                    const card = container.querySelector('[data-notif-card="' + cid + '"]');
                    if (card) card.remove();
                    updateNavBadge(data.remaining);
                    renderEmptyIfDone();
                } else {
                    btn.disabled = false;
                }
            } catch (e) {
                btn.disabled = false;
            }
        });
    });

    clearAllBtn?.addEventListener('click', async function () {
        clearAllBtn.disabled = true;
        try {
            const res = await fetch(clearAllUrl, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                container.querySelectorAll('[data-notif-card]').forEach(c => c.remove());
                updateNavBadge(0);
                renderEmptyIfDone();
            } else {
                clearAllBtn.disabled = false;
            }
        } catch (e) {
            clearAllBtn.disabled = false;
        }
    });
})();
</script>
@endpush

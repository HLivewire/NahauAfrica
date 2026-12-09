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
.tr-notif-cover{width:46px;height:62px;border-radius:8px;object-fit:cover;flex:none;border:1px solid var(--bd)}
.tr-notif-fallback{width:46px;height:62px;border-radius:8px;flex:none;background:var(--pri-soft);color:var(--pri);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:17px}
.tr-notif-info{flex:1;min-width:0}
.tr-notif-title{font-weight:800;font-size:15.5px;margin:3px 0;color:var(--ink);overflow-wrap:anywhere}
.tr-notif-meta{font-size:12.5px;color:var(--mut);display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.tr-notif-acts{display:flex;align-items:center;gap:8px;flex-shrink:0}
.tr-notif-btn{white-space:nowrap;display:inline-flex;align-items:center;gap:6px}
@media (max-width: 720px){
  .tr-notif-card{flex-direction:column;align-items:stretch;padding:14px}
  .tr-notif-top-row{display:flex;gap:12px;align-items:flex-start}
  .tr-notif-acts{width:100%;justify-content:flex-end;padding-top:10px;border-top:1px solid var(--bd)}
}
</style>

<div class="ph rise">
    <div>
        <h2>Notifications</h2>
        <p>Newly published Fiction, Relationships, and African Heroes stories approved for translation. Notifications disappear once you open or clear them.</p>
    </div>
    <div class="sp"></div>
    @if($items->isNotEmpty())
        <button type="button" class="btn sec" id="btnClearAllNotifs">
            <i class="fas fa-check-double" aria-hidden="true"></i>
            <span>Clear All</span>
        </button>
    @endif
</div>

<div id="trNotifContainer" class="tr-notif-list rise">
    @forelse($items as $it)
        <div class="tr-notif-card" data-notif-card="{{ $it['book_id'] }}">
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
                        @if($it['date'])
                            <span>·</span>
                            <span>{{ \Illuminate\Support\Carbon::parse($it['date'])->diffForHumans() }}</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="tr-notif-acts">
                <a class="btn sm tr-notif-btn" href="{{ route('translator.stories.show', ['news' => $it['book_id']]) }}">
                    <i class="fas fa-language" aria-hidden="true"></i>
                    <span>View &amp; Translate</span>
                </a>
                <button type="button" class="btn sm sec tr-notif-btn" data-clear-notif="{{ route('translator.notifications.clear', $it['book_id']) }}" data-card-id="{{ $it['book_id'] }}">
                    <i class="fas fa-times" aria-hidden="true"></i>
                    <span>Clear</span>
                </button>
            </div>
        </div>
    @empty
        <div class="card">
            <div class="empty">
                <i class="far fa-bell-slash" style="font-size:28px;color:var(--mut);margin-bottom:8px;display:block" aria-hidden="true"></i>
                <b>You're all caught up!</b><br>
                New stories approved and published by the Editor-in-Chief will appear here automatically.
            </div>
        </div>
    @endforelse
</div>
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
            container.innerHTML = '<div class="card"><div class="empty"><i class="far fa-bell-slash" style="font-size:28px;color:var(--mut);margin-bottom:8px;display:block" aria-hidden="true"></i><b>You\'re all caught up!</b><br>New stories approved and published by the Editor-in-Chief will appear here automatically.</div></div>';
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
            }
        } catch (e) {
            clearAllBtn.disabled = false;
        }
    });
})();
</script>
@endpush

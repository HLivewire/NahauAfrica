@extends('nahau-admin.layout')
@section('title', 'Contact messages')
@section('content')
@php
    use App\Nahau\Icons;
    use App\Nahau\Panel;
    $isEic = Panel::isEditorInChief();
    $viewRouteName = $isEic ? 'editor.nahau.messages.view' : 'admin.nahau.messages.view';
    $replyRouteName = $isEic ? 'editor.nahau.messages.reply' : 'admin.nahau.messages.reply';
    $delRouteName = $isEic ? 'editor.nahau.destroy' : 'admin.nahau.destroy';
@endphp

<div class="ph rise">
    <div>
        <h2>Contact messages</h2>
        <p>{{ $rows->total() }} {{ $rows->total() === 1 ? 'inquiry' : 'inquiries' }} received from readers &amp; partners</p>
    </div>
    <div class="sp"></div>
    @if(Panel::isAdmin())
        <a class="btn sm sec" href="{{ route('admin.analytics', 'inquiries') }}"><i class="fas fa-chart-pie" style="margin-right:6px"></i>Inquiries Analytics</a>
    @endif
</div>

<div class="card rise">
    @if($rows->isEmpty())
        <div class="empty"><b>No contact messages yet.</b><br>Reader inquiries sent via the Contact Us or About Us forms will appear here.</div>
    @else
        <div class="tw">
            <table>
                <thead>
                    <tr>
                        <th>Sender</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Received</th>
                        <th style="text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $m)
                        @php
                            $isAnswered = in_array(strtolower((string) $m->status), ['answered', 'closed', 'resolved'], true) || ! empty($m->replied_at);
                            $isUnread = ! $isAnswered && empty($m->viewed_at);
                        @endphp
                        <tr data-msg-row="{{ $m->id }}" style="{{ $isUnread ? 'background:rgba(220,38,38,.025)' : '' }}">
                            <td>
                                <div class="t" style="display:flex;align-items:center;gap:7px">
                                    @if($isUnread)<span class="msg-unread-dot" style="width:8px;height:8px;border-radius:50%;background:#dc2626;flex:none" title="New inquiry"></span>@endif
                                    <span>{{ $m->name }}</span>
                                </div>
                                <small style="color:var(--mut)">{{ $m->email }}</small>
                            </td>
                            <td>
                                <div style="font-weight:600;font-size:13px">{{ $m->reason ?: 'General inquiry' }}</div>
                                <small style="color:var(--mut)">{{ \Illuminate\Support\Str::limit($m->message, 64) }}</small>
                            </td>
                            <td>
                                <span class="bdg {{ $isAnswered ? 'ok' : 'wr' }}" data-msg-status="{{ $m->id }}">
                                    {{ $isAnswered ? 'Answered' : 'Unanswered' }}
                                </span>
                            </td>
                            <td style="white-space:nowrap;font-size:12.5px;color:var(--mut)">{{ $m->created_at?->format('d M Y, H:i') }}</td>
                            <td style="text-align:right;white-space:nowrap">
                                <div class="act" style="justify-content:flex-end;gap:6px">
                                    <button type="button" class="btn sm sec"
                                            data-msg-view="{{ route($viewRouteName, $m->id) }}"
                                            data-msg-id="{{ $m->id }}"
                                            data-reply-url="{{ route($replyRouteName, $m->id) }}">
                                        <i class="fas fa-eye" style="margin-right:4px"></i>View
                                    </button>
                                    <button type="button" class="btn sm"
                                            data-msg-reply="{{ route($replyRouteName, $m->id) }}"
                                            data-msg-id="{{ $m->id }}"
                                            data-msg-name="{{ $m->name }}"
                                            data-msg-email="{{ $m->email }}"
                                            data-msg-reason="{{ $m->reason ?: 'General inquiry' }}"
                                            data-msg-body="{{ $m->message }}">
                                        <i class="fas fa-reply" style="margin-right:4px"></i>Reply
                                    </button>
                                    <form method="post" action="{{ route($delRouteName, ['res' => 'messages', 'id' => $m->id]) }}" style="display:inline" data-swal-confirm="Delete message from {{ $m->name }}?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn sm dng ico" title="Delete message">{!! Icons::svg('trash', 'sm') !!}</button>
                                    </form>
                                </div>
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

{{-- View Message Modal --}}
<div id="nhMsgViewBackdrop" class="nh-msg-backdrop" hidden>
    <div class="nh-msg-dialog" role="dialog" aria-modal="true" aria-labelledby="nhMsgViewTitle">
        <div class="nh-msg-head">
            <div>
                <h3 id="nhMsgViewTitle" style="margin:0;font-size:17px;font-weight:800">Inquiry Details</h3>
                <small id="nhMsgViewMeta" style="color:var(--mut)"></small>
            </div>
            <button type="button" class="nh-msg-x" data-close-msg-modal>&times;</button>
        </div>
        <div class="nh-msg-body">
            <div class="nh-msg-grid">
                <div><span>Sender</span><b id="nhMvName">—</b></div>
                <div><span>Email</span><b id="nhMvEmail">—</b></div>
                <div><span>Reason</span><b id="nhMvReason">—</b></div>
                <div><span>Status</span><span id="nhMvStatus" class="bdg wr">Unanswered</span></div>
            </div>
            <div style="margin-top:16px">
                <div style="font-size:12px;font-weight:700;color:var(--mut);text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px">Message</div>
                <div id="nhMvBody" class="nh-msg-bubble"></div>
            </div>
            <div id="nhMvReplyWrap" style="margin-top:16px;display:none">
                <div style="font-size:12px;font-weight:700;color:#15803d;text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px"><i class="fas fa-check-circle" style="margin-right:4px"></i>Reply Sent <span id="nhMvReplyAt" style="font-weight:500;color:var(--mut);text-transform:none"></span></div>
                <div id="nhMvReplyBody" class="nh-msg-bubble is-reply"></div>
            </div>
        </div>
        <div class="nh-msg-foot">
            <button type="button" class="btn sec" data-close-msg-modal>Close</button>
            <button type="button" class="btn" id="nhMvOpenReplyBtn"><i class="fas fa-reply" style="margin-right:6px"></i>Reply to Sender</button>
        </div>
    </div>
</div>

{{-- Reply Message Modal --}}
<div id="nhMsgReplyBackdrop" class="nh-msg-backdrop" hidden>
    <div class="nh-msg-dialog" role="dialog" aria-modal="true" aria-labelledby="nhMsgReplyTitle">
        <div class="nh-msg-head">
            <div>
                <h3 id="nhMsgReplyTitle" style="margin:0;font-size:17px;font-weight:800">Reply to Inquiry</h3>
                <small id="nhMrTarget" style="color:var(--mut)"></small>
            </div>
            <button type="button" class="nh-msg-x" data-close-msg-modal>&times;</button>
        </div>
        <form id="nhMsgReplyForm" method="post" action="">
            @csrf
            <div class="nh-msg-body">
                <div style="padding:12px 14px;border-radius:10px;background:var(--bg);border:1px solid var(--bd);margin-bottom:14px;font-size:13px;color:var(--mut)">
                    <strong style="display:block;color:var(--tx);margin-bottom:4px" id="nhMrReasonLbl"></strong>
                    <span id="nhMrOrigText"></span>
                </div>
                <div class="fg">
                    <label for="nhMrTextarea" style="font-weight:700">Your Answer (emailed with Nahau Africa logo) *</label>
                    <textarea id="nhMrTextarea" name="reply_body" rows="5" required placeholder="Write a helpful, clear answer to the sender..." style="width:100%;margin-top:6px"></textarea>
                </div>
            </div>
            <div class="nh-msg-foot">
                <button type="button" class="btn sec" data-close-msg-modal>Cancel</button>
                <button type="submit" class="btn" id="nhMrSubmitBtn"><i class="fas fa-paper-plane" style="margin-right:6px"></i>Send Reply</button>
            </div>
        </form>
    </div>
</div>

<style>
.nh-msg-backdrop {
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(15, 23, 42, .55);
    backdrop-filter: blur(3px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 18px;
}
.nh-msg-backdrop[hidden] { display: none !important; }
.nh-msg-dialog {
    background: var(--card, #fff);
    color: var(--tx, #111827);
    border: 1px solid var(--bd, #e5e7eb);
    border-radius: 16px;
    width: 100%;
    max-width: 580px;
    box-shadow: 0 24px 60px rgba(15, 23, 42, .25);
    overflow: hidden;
}
.nh-msg-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    border-bottom: 1px solid var(--bd, #e5e7eb);
}
.nh-msg-x {
    border: 0;
    background: var(--hov, #f3f4f6);
    color: var(--tx, #111827);
    width: 32px;
    height: 32px;
    border-radius: 50%;
    font-size: 20px;
    line-height: 1;
    cursor: pointer;
}
.nh-msg-body { padding: 20px; max-height: 70vh; overflow-y: auto; }
.nh-msg-foot {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 14px 20px;
    border-top: 1px solid var(--bd, #e5e7eb);
    background: var(--bg, #f9fafb);
}
.nh-msg-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    background: var(--bg, #f9fafb);
    border: 1px solid var(--bd, #e5e7eb);
}
.nh-msg-grid span { display: block; font-size: 11px; font-weight: 700; color: var(--mut); text-transform: uppercase; letter-spacing: .04em; margin-bottom: 2px; }
.nh-msg-grid b { font-size: 13.5px; word-break: break-word; }
.nh-msg-bubble {
    padding: 14px 16px;
    border-radius: 12px;
    background: var(--bg, #f8fafc);
    border: 1px solid var(--bd, #e5e7eb);
    font-size: 14px;
    line-height: 1.65;
    white-space: pre-wrap;
    word-break: break-word;
}
.nh-msg-bubble.is-reply {
    border-left: 4px solid #16a34a;
    background: rgba(22, 163, 74, .05);
}
@media (max-width: 560px) { .nh-msg-grid { grid-template-columns: 1fr; } }
</style>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var viewBd = document.getElementById('nhMsgViewBackdrop');
    var replyBd = document.getElementById('nhMsgReplyBackdrop');
    var replyForm = document.getElementById('nhMsgReplyForm');
    var activeMsg = null;

    function closeAll() {
        if (viewBd) viewBd.hidden = true;
        if (replyBd) replyBd.hidden = true;
    }

    document.querySelectorAll('[data-close-msg-modal]').forEach(function (btn) {
        btn.addEventListener('click', closeAll);
    });
    [viewBd, replyBd].forEach(function (bd) {
        if (bd) bd.addEventListener('click', function (e) { if (e.target === bd) closeAll(); });
    });

    function openReplyModal(data) {
        closeAll();
        activeMsg = data;
        replyForm.action = data.replyUrl;
        document.getElementById('nhMrTarget').textContent = 'To: ' + data.name + ' <' + data.email + '>';
        document.getElementById('nhMrReasonLbl').textContent = data.reason;
        document.getElementById('nhMrOrigText').textContent = data.body;
        document.getElementById('nhMrTextarea').value = '';
        replyBd.hidden = false;
        setTimeout(function () { document.getElementById('nhMrTextarea').focus(); }, 60);
    }

    document.querySelectorAll('[data-msg-view]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-msg-view');
            var replyUrl = btn.getAttribute('data-reply-url');
            var id = btn.getAttribute('data-msg-id');
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (!res || !res.ok) return;
                    var m = res.message;
                    activeMsg = { id: m.id, name: m.name, email: m.email, reason: m.reason, body: m.body, replyUrl: replyUrl };
                    document.getElementById('nhMsgViewMeta').textContent = 'Received ' + (m.created_at || '');
                    document.getElementById('nhMvName').textContent = m.name;
                    document.getElementById('nhMvEmail').textContent = m.email;
                    document.getElementById('nhMvReason').textContent = m.reason || 'General inquiry';
                    var stEl = document.getElementById('nhMvStatus');
                    stEl.textContent = m.status;
                    stEl.className = 'bdg ' + (m.is_answered ? 'ok' : 'wr');
                    document.getElementById('nhMvBody').textContent = m.body;
                    var rw = document.getElementById('nhMvReplyWrap');
                    if (m.reply_body) {
                        rw.style.display = 'block';
                        document.getElementById('nhMvReplyBody').textContent = m.reply_body;
                        document.getElementById('nhMvReplyAt').textContent = m.replied_at ? ('· ' + m.replied_at) : '';
                    } else {
                        rw.style.display = 'none';
                    }
                    // Clear unread dot in table row immediately
                    var row = document.querySelector('[data-msg-row="' + id + '"]');
                    if (row) {
                        row.style.background = '';
                        var dot = row.querySelector('.msg-unread-dot');
                        if (dot) dot.remove();
                    }
                    viewBd.hidden = false;
                });
        });
    });

    var mvReplyBtn = document.getElementById('nhMvOpenReplyBtn');
    if (mvReplyBtn) {
        mvReplyBtn.addEventListener('click', function () {
            if (activeMsg) openReplyModal(activeMsg);
        });
    }

    document.querySelectorAll('[data-msg-reply]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openReplyModal({
                id: btn.getAttribute('data-msg-id'),
                name: btn.getAttribute('data-msg-name'),
                email: btn.getAttribute('data-msg-email'),
                reason: btn.getAttribute('data-msg-reason'),
                body: btn.getAttribute('data-msg-body'),
                replyUrl: btn.getAttribute('data-msg-reply')
            });
        });
    });

    if (replyForm) {
        replyForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var submitBtn = document.getElementById('nhMrSubmitBtn');
            var bodyVal = (document.getElementById('nhMrTextarea').value || '').trim();
            if (!bodyVal) return;
            submitBtn.disabled = true;
            var fd = new FormData(replyForm);
            fetch(replyForm.action, {
                method: 'POST',
                body: fd,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': NH.csrf },
                credentials: 'same-origin'
            })
            .then(function (r) { if (!r.ok) throw r; return r.json(); })
            .then(function (data) {
                closeAll();
                if (activeMsg && activeMsg.id) {
                    var bdg = document.querySelector('[data-msg-status="' + activeMsg.id + '"]');
                    if (bdg) { bdg.textContent = 'Answered'; bdg.className = 'bdg ok'; }
                    var row = document.querySelector('[data-msg-row="' + activeMsg.id + '"]');
                    if (row) {
                        row.style.background = '';
                        var dot = row.querySelector('.msg-unread-dot');
                        if (dot) dot.remove();
                    }
                }
                if (window.Swal) {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message || 'Reply sent & marked Answered!', showConfirmButton: false, timer: 3000 });
                }
            })
            .catch(function () {
                if (window.Swal) Swal.fire({ icon: 'error', title: 'Could not send reply. Please try again.' });
            })
            .finally(function () { submitBtn.disabled = false; });
        });
    }
});
</script>
@endpush

<div class="nx-ai" data-nx-ai data-url="{{ route('nahau.assistant') }}" data-lang="{{ nlocale() }}">
    <div class="nx-ai-panel" role="dialog" aria-label="{{ __('Ask about Nahau Africa') }}" hidden>
        <div class="nx-ai-head"><b>{{ __('Ask about Nahau Africa') }}</b><span>{{ __('Live stories, new chapters & site guide') }}</span><button type="button" class="nx-ai-x" aria-label="{{ __('Close') }}">&times;</button></div>
        <div class="nx-ai-log" aria-live="polite"><p class="nx-ai-m bot">{{ __('Hi! I have real-time access to Nahau Africa\'s latest stories, new chapter releases, African Heroes, and open opportunities. How can I help you today?') }}</p></div>
        <div class="nx-ai-chips"><button type="button">{{ __('Latest stories') }}</button><button type="button">{{ __('New chapters') }}</button><button type="button">{{ __('How do I subscribe?') }}</button><button type="button">{{ __('Contact the team') }}</button></div>
        <form class="nx-ai-form"><input type="text" maxlength="500" placeholder="{{ __('Ask about stories, chapters, jobs…') }}" aria-label="{{ __('Your question') }}" required><button type="submit" aria-label="{{ __('Send') }}">&#10148;</button></form>
    </div>
    <span class="nx-ai-tip" aria-hidden="true">{{ __('Ask about Nahau Africa') }}</span>
    <button type="button" class="nx-ai-fab" aria-label="{{ __('Ask about Nahau Africa') }}" aria-expanded="false"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg></button>
</div>
<style>
.nx-ai{position:fixed;right:24px;bottom:24px;z-index:1500;font-family:'DM Sans','Jost',sans-serif;display:flex;align-items:center;gap:18px}
.nx-ai-tip{background:#fff;color:#111827;font:700 15px/1 'DM Sans','Jost',sans-serif;padding:14px 22px;border-radius:999px;box-shadow:0 8px 26px rgba(15,23,42,.14);border:1px solid #E5E7EB;white-space:nowrap;cursor:pointer;transition:transform .2s ease,box-shadow .2s ease}
.nx-ai-tip:hover{transform:translateY(-1px);box-shadow:0 10px 28px rgba(15,23,42,.18)}
.nx-ai-fab{position:relative;display:flex;align-items:center;justify-content:center;width:58px;height:58px;padding:0;border:0 !important;outline:0;border-radius:50%;background:#DC2626 !important;color:#ffffff !important;cursor:pointer;box-shadow:0 0 0 7px rgba(220,38,38,.28),0 0 0 16px rgba(220,38,38,.11),0 8px 20px rgba(220,38,38,.32);transition:transform .2s ease,background .2s ease,box-shadow .2s ease}
.nx-ai-fab:hover{background:#C81E1E !important;transform:scale(1.04);box-shadow:0 0 0 8px rgba(220,38,38,.32),0 0 0 18px rgba(220,38,38,.13),0 10px 24px rgba(220,38,38,.38)}
.nx-ai-fab:focus-visible{outline:3px solid #fff;outline-offset:3px;box-shadow:0 0 0 8px rgba(220,38,38,.45)}
.nx-ai-fab::before{content:"";position:absolute;inset:-6px;border-radius:50%;background:rgba(220,38,38,.26);z-index:-1;animation:nxAiPulse 2.6s ease-out infinite}
@keyframes nxAiPulse{0%{transform:scale(1);opacity:.65}100%{transform:scale(1.55);opacity:0}}
@media (prefers-reduced-motion:reduce){.nx-ai-fab::before{animation:none;opacity:0}}
.nx-ai-fab svg{width:28px !important;height:28px !important;display:block !important;flex:none;fill:none !important;stroke:#ffffff !important;color:#ffffff !important}
.nx-ai-fab svg path,.nx-ai-fab svg *{fill:none !important;stroke:#ffffff !important;stroke-width:2.2 !important}
.nx-ai-panel{height:auto;position:absolute;right:0;bottom:82px;width:368px;max-width:calc(100vw - 32px);background:#fff;border-radius:16px;box-shadow:0 18px 50px rgba(0,0,0,.25);overflow:hidden;display:flex;flex-direction:column;border:1px solid rgba(15,23,42,.08)}
.nx-ai-panel[hidden]{display:none}
.nx-ai-head{position:relative;background:#18191c;color:#fff;padding:14px 44px 14px 16px}
.nx-ai-head b{display:block;font-size:16px;font-weight:700}.nx-ai-head span{font-size:12.5px;opacity:.82}
.nx-ai-x{position:absolute;right:10px;top:8px;border:0;background:none;color:#fff;font-size:26px;cursor:pointer;line-height:1}
.nx-ai-log{padding:14px;height:275px;overflow:auto;display:flex;flex-direction:column;gap:10px;background:#F7F7F8}
.nx-ai-m{margin:0;padding:10px 13px;border-radius:14px;font-size:14.5px;line-height:1.5;max-width:88%;white-space:pre-line}
.nx-ai-m.bot{background:#fff;color:#1f2937;align-self:flex-start;border:1px solid rgba(15,23,42,.06);box-shadow:0 2px 6px rgba(15,23,42,.04)}
.nx-ai-m.me{background:#dc2626;color:#fff;align-self:flex-end}
.nx-ai-m a{display:block;margin-top:6px;color:#dc2626;font-weight:600;text-decoration:underline;text-decoration-color:rgba(220,38,38,.45)}
.nx-ai-m a:hover{text-decoration-color:#dc2626}
.nx-ai-dots{display:inline-flex;align-items:center;gap:5px;padding:4px 2px;min-height:18px}
.nx-ai-dots i{width:7px;height:7px;border-radius:50%;background:#dc2626;display:inline-block;animation:nxAiBounce 1.15s infinite ease-in-out both}
.nx-ai-dots i:nth-child(1){animation-delay:-0.32s}
.nx-ai-dots i:nth-child(2){animation-delay:-0.16s}
.nx-ai-dots i:nth-child(3){animation-delay:0s}
@keyframes nxAiBounce{0%,80%,100%{transform:translateY(0);opacity:.45}40%{transform:translateY(-6px);opacity:1}}
.nx-ai-chips{display:flex;flex-wrap:wrap;gap:6px;padding:8px 14px;background:#F7F7F8;border-top:1px solid #eceef2}
.nx-ai-chips button{border:1px solid #e2e5ea;background:#fff;color:#1f2937;border-radius:999px;padding:6px 11px;font:600 12.5px 'DM Sans','Jost',sans-serif;cursor:pointer;transition:border-color .15s,color .15s}
.nx-ai-chips button:hover{border-color:#dc2626;color:#dc2626}
.nx-ai-form{display:flex;gap:8px;padding:10px 12px;border-top:1px solid #eee;background:#fff}
.nx-ai-form input{letter-spacing:0;height:auto;flex:1;border:1px solid #ddd;border-radius:10px;padding:10px 12px;font:500 14.5px 'DM Sans','Jost',sans-serif;min-width:0}
.nx-ai-form input:focus{outline:none;border-color:#dc2626}
.nx-ai-form button{border:0;border-radius:10px;background:#DC2626;color:#fff;width:42px;cursor:pointer;font-size:16px}
.nx-ai-form button:disabled{opacity:.6;cursor:not-allowed}
@media (max-width:560px){.nx-ai{right:12px;bottom:12px}.nx-ai-tip{display:none}}
</style>
<script>
(function(){var w=document.querySelector('[data-nx-ai]');if(!w)return;var fab=w.querySelector('.nx-ai-fab'),pn=w.querySelector('.nx-ai-panel'),pill=w.querySelector('.nx-ai-tip'),log=w.querySelector('.nx-ai-log'),f=w.querySelector('form'),inp=f.querySelector('input'),btn=f.querySelector('button[type=submit]');
function open(o){pn.hidden=!o;pill.style.display=o?'none':'';fab.setAttribute('aria-expanded',o);if(o)inp.focus()}
fab.addEventListener('click',function(){open(pn.hidden)});pill.addEventListener('click',function(){open(true)});w.querySelector('.nx-ai-x').addEventListener('click',function(){open(false)});
document.addEventListener('keydown',function(e){if(e.key==='Escape')open(false)});
document.addEventListener('click',function(e){if(!pn.hidden&&!w.contains(e.target))open(false)});
function add(t,c,links){var p=document.createElement('p');p.className='nx-ai-m '+c;p.textContent=t;(links||[]).forEach(function(l){var a=document.createElement('a');a.href=l.url;a.textContent=l.title;p.appendChild(a)});log.appendChild(p);log.scrollTop=log.scrollHeight;return p}
function addLoader(){var p=document.createElement('div');p.className='nx-ai-m bot';p.setAttribute('role','status');p.setAttribute('aria-label','Loading answer');p.innerHTML='<span class="nx-ai-dots"><i></i><i></i><i></i></span>';log.appendChild(p);log.scrollTop=log.scrollHeight;return p}
function ask(q){add(q,'me');var wait=addLoader();if(btn)btn.disabled=true;var fd=new FormData();fd.append('message',q);fd.append('lang',w.dataset.lang);
fetch(w.dataset.url,{method:'POST',body:fd,headers:{'Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},credentials:'same-origin'}).then(function(r){if(!r.ok)throw 0;return r.json()}).then(function(j){wait.remove();add(j.reply,'bot',j.links)}).catch(function(){wait.remove();add(w.dataset.lang==='sw'?'Samahani, nimeshindwa kujibu sasa. Jaribu tena.':'Sorry, I could not answer just now. Please try again.','bot')}).finally(function(){if(btn)btn.disabled=false})}
f.addEventListener('submit',function(e){e.preventDefault();var q=inp.value.trim();if(q){inp.value='';ask(q)}});
w.querySelectorAll('.nx-ai-chips button').forEach(function(b){b.addEventListener('click',function(){ask(b.textContent)})});})();
</script>

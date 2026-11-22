@php
  $eid = $story->id;
  $es = \App\Nahau\Engage::stats($eid);
  $erv = \App\Nahau\Engage::reviews($eid);
  $me = auth('maanuser')->user();
  $mine = $me ? \App\Models\NahauReview::where('news_id', $eid)->where('maanuser_id', $me->id)->first() : null;
@endphp
<section class="nx-eng" id="nx-eng" data-beat="{{ route('engage.beat', $eid) }}" data-token="{{ csrf_token() }}" aria-label="{{ __('Ratings and reading') }}">
  <style>
    .nx-eng{margin:34px 0;padding:22px;border:1px solid #e5e5e5;border-radius:10px;background:#fafafa;font-family:Jost,sans-serif}
    .nx-eng h3{margin:0 0 6px;font-size:20px}
    .nx-eng .st{color:#E60000;font-size:22px;letter-spacing:2px}
    .nx-eng .nums{display:flex;flex-wrap:wrap;gap:8px 18px;margin:10px 0 16px;color:#4A4A4A;font-size:15px}
    .nx-eng .nums b{color:#232427}
    .nx-eng .pick{display:inline-flex;flex-direction:row-reverse;gap:2px}
    .nx-eng .pick input{position:absolute;opacity:0}
    .nx-eng .pick label{font-size:30px;line-height:1;color:#bbb;cursor:pointer}
    .nx-eng .pick input:checked~label,.nx-eng .pick label:hover,.nx-eng .pick label:hover~label{color:#E60000}
    .nx-eng .pick input:focus-visible+label{outline:2px solid #E60000}
    .nx-eng textarea{width:100%;min-height:80px;margin:10px 0;padding:10px;border:1px solid #ccc;border-radius:6px;font:inherit}
    .nx-eng .go{border:0;border-radius:999px;padding:10px 22px;background:#E60000;color:#fff;font-weight:700;cursor:pointer}
    .nx-eng .rv{padding:12px 0;border-top:1px solid #e5e5e5}.nx-eng .rv small{color:#777}
    .nx-eng .note{margin:8px 0 0;color:#555}
  </style>
  <h3>{{ __('Ratings and reviews') }}</h3>
  <div><span class="st" aria-hidden="true">{{ str_repeat('★', (int) round($es['avg'])) }}{{ str_repeat('☆', 5 - (int) round($es['avg'])) }}</span>
    <strong>{{ $es['count'] ? number_format($es['avg'], 1) : '–' }}</strong> <span class="nx-meta">({{ $es['count'] }} {{ $es['count'] === 1 ? __('rating') : __('ratings') }})</span></div>
  <div class="nums"><span><b data-k="now">{{ $es['now'] }}</b> {{ __('reading now') }}</span><span><b data-k="read">{{ $es['read'] }}</b> {{ __('have read') }}</span><span><b data-k="stopped">{{ $es['stopped'] }}</b> {{ __('stopped reading') }}</span></div>
  @if($me)
  <form method="post" action="{{ route('engage.review', $eid) }}">@csrf
    <p style="margin:0 0 4px;font-weight:600">{{ $mine ? __('Your rating') : __('Rate this story') }}</p>
    <div class="pick" role="radiogroup" aria-label="{{ __('Your rating') }}">
      @for($i=5;$i>=1;$i--)<input type="radio" id="nxs{{ $i }}" name="stars" value="{{ $i }}" @checked(($mine->stars ?? 0) === $i) required><label for="nxs{{ $i }}" title="{{ $i }}">★</label>@endfor
    </div>
    <textarea name="body" maxlength="1000" placeholder="{{ __('Write a short review (optional)') }}">{{ $mine->body ?? '' }}</textarea>
    <button class="go" type="submit">{{ $mine ? __('Update rating') : __('Send rating') }}</button>
    @if(session('nx_flash'))<p class="note" role="status">{{ session('nx_flash') }}</p>@endif
    @if($mine && $mine->hidden)<p class="note">{{ __('Your review is hidden by the editors.') }}</p>@endif
  </form>
  @else
  <p class="note"><a class="nx-link" href="{{ route('signin.page') }}">{{ __('Sign in') }}</a> {{ __('to rate this story and write a review.') }}</p>
  @endif
  @foreach($erv->filter(fn($x)=>trim((string)$x->body)!=='') as $x)
  <div class="rv"><span class="st" style="font-size:16px" aria-hidden="true">{{ $x->stars_label }}</span> <strong>{{ $x->reader }}</strong> <small>· {{ $x->created_at->diffForHumans() }}</small><p style="margin:4px 0 0">{{ $x->body }}</p></div>
  @endforeach
  <script>(function(){var s=document.getElementById('nx-eng');if(!s||!window.fetch)return;var max=0,last=0,url=s.dataset.beat,tok=s.dataset.token;
    function pct(){var d=document.documentElement,h=d.scrollHeight-window.innerHeight;return h<=0?100:Math.round(Math.min(100,(window.scrollY||d.scrollTop)/h*100));}
    function send(p){var fd=new FormData();fd.append('p',p);fd.append('_token',tok);try{if(navigator.sendBeacon&&p<0){}}catch(e){}
      fetch(url,{method:'POST',body:fd,credentials:'same-origin',keepalive:true,headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.json()}).then(function(j){['now','read','stopped'].forEach(function(k){var e=s.querySelector('[data-k='+k+']');if(e&&j[k]!=null)e.textContent=j[k]})}).catch(function(){});}
    window.addEventListener('scroll',function(){max=Math.max(max,pct())},{passive:true});
    max=pct();setTimeout(function(){send(max)},4000);
    setInterval(function(){if(document.visibilityState==='visible')send(max)},20000);
    document.addEventListener('visibilitychange',function(){if(document.visibilityState==='hidden')send(max)});
  })();</script>
</section>

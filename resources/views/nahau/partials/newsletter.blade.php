<div class="nx-sec nx-news" id="newsletter">
    <div class="nx-wrap">
        @if(session('nahau_subscribed'))
            <div role="status" style="max-width:560px;margin:0 auto">
                <h2 style="margin-bottom:10px">{{ __('Check your Gmail inbox to confirm!') }}</h2>
                <p style="margin:0;opacity:.95">{{ __('We have sent a confirmation link to your email address. Please open your Gmail inbox and click the link to confirm your subscription and start receiving Nahau Africa stories.') }}</p>
            </div>
        @else
            <h2>{{ $title ?? __('A good story is worth making time for.') }}</h2>
            <p>{{ $text ?? __('Receive selected stories, new chapters, and fresh voices from Nahau Africa in your inbox.') }}</p>
            <form method="POST" action="{{ route('nahau.newsletter') }}" data-nx-newsletter novalidate>
                @csrf
                <input type="hidden" name="language" value="{{ nlocale() }}">
                <div class="nx-hp" aria-hidden="true"><label>Website<input type="text" name="nx_website" tabindex="-1" autocomplete="off"></label></div>
                <label for="nl-email-{{ $uid ?? 'a' }}">{{ __('Email address') }}</label>
                <input id="nl-email-{{ $uid ?? 'a' }}" class="nx-input" type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com" required aria-describedby="nl-err-{{ $uid ?? 'a' }}">
                <button class="nx-btn" type="submit">{{ __('Subscribe for New Stories') }}</button>
                <div style="flex-basis:100%;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:10px 16px;margin-top:12px">
                    <span style="font-size:13px;font-weight:600;opacity:.92">{{ __('Your interests:') }}</span>
                    @foreach(\App\Models\NahauSubscriber::INTEREST_OPTIONS as $iKey => $iLabel)
                        <label style="display:inline-flex;align-items:center;gap:6px;font-size:13.5px;cursor:pointer;padding:4px 11px;border-radius:999px;background:rgba(255,255,255,.14);color:#fff">
                            <input type="checkbox" name="interests[]" value="{{ $iKey }}" checked style="accent-color:#fff;width:15px;height:15px;margin:0">
                            <span>{{ __($iLabel) }}</span>
                        </label>
                    @endforeach
                </div>
                <div style="flex-basis:100%"><p class="nx-err" id="nl-err-{{ $uid ?? 'a' }}" role="alert" style="margin:6px 0 0">@error('email'){{ $message }}@enderror{{ session('nahau_already_subscribed') }}</p></div>
            </form>
            <p style="margin:14px auto 0;font-size:14px">{{ __('We only use your email to send Nahau Africa stories you care about.') }} <a href="{{ nroute('privacy') }}" style="text-decoration:underline;color:#fff">{{ __('Privacy notice') }}</a></p>
        @endif
    </div>
</div>

@extends('nahau.layout')
@section('nx_title'){{ __('Manage Your Story Alerts') }}@endsection
@section('nx')
<div class="nx-sec" style="padding:112px 0 72px">
    <div class="nx-wrap" style="max-width:580px">
        <div class="nx-formbox">
            <p class="nx-eyebrow" style="color:var(--nx-red-text);margin-bottom:8px">{{ __('Nahau Africa Newsletter') }}</p>
            <h1 class="nx-h2" style="margin-bottom:10px">{{ __('Choose Your Story Interests') }}</h1>
            <p class="nx-meta" style="margin-bottom:24px">{{ __('Subscribed email:') }} <strong>{{ $sub->email }}</strong></p>

            @if(session('nahau_pref_saved'))
                <div class="nx-ok" role="status" style="margin-bottom:20px;line-height:1.6">{{ session('nahau_pref_saved') }}</div>
            @elseif(!$sub->confirmed_at)
                <div style="margin-bottom:20px;padding:14px 16px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:14px;line-height:1.55">
                    <strong>{{ __('Action required:') }}</strong> {{ __('Your email is not confirmed yet. After saving your interests, please return to your Gmail inbox and click the confirmation link so you can receive Nahau Africa stories.') }}
                </div>
            @endif

            <form method="POST" action="{{ route('nahau.newsletter.preferences.update', $sub->manage_token ?: $sub->token) }}" class="nx-form">
                @csrf
                <div class="nx-field">
                    <label>{{ __('Which stories would you like to receive?') }}</label>
                    <div style="display:flex;flex-direction:column;gap:12px;margin-top:8px">
                        @php $chosen = $sub->activeInterests(); @endphp
                        @foreach(\App\Models\NahauSubscriber::INTEREST_OPTIONS as $key => $label)
                            <label class="nx-check">
                                <input type="checkbox" name="interests[]" value="{{ $key }}" @checked(in_array($key, $chosen, true))>
                                <span><strong>{{ __($label) }}</strong></span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="nx-field">
                    <label for="pref-lang">{{ __('Preferred Language') }}</label>
                    <select id="pref-lang" name="language" class="nx-input">
                        <option value="both" @selected(($sub->language ?: 'both') === 'both')>{{ __('Both English & Kiswahili') }}</option>
                        <option value="en" @selected($sub->language === 'en')>English</option>
                        <option value="sw" @selected($sub->language === 'sw')>Kiswahili</option>
                    </select>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:10px">
                    <button type="submit" class="nx-btn">{{ __('Save Preferences') }}</button>
                    <a href="{{ route('nahau.newsletter.unsubscribe', $sub->token) }}" style="font-size:14px;color:#b91c1c;text-decoration:underline">{{ __('Unsubscribe completely') }}</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

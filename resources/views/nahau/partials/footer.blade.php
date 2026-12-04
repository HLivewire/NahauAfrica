<div class="nx nx-footer" role="contentinfo" lang="{{ nlocale() }}">
    <div class="nx-wrap">
        <div class="cols">
            <div class="nx-footer-brand">
                <a href="{{ nroute('home') }}"><img loading="lazy" decoding="async" src="{{ asset('uploads/images/logo/nahau_logo_light.png') }}" alt="{{ __('Nahau Africa home') }}"></a>
                <p class="brand">{{ __('Our Stories. Our Voices.') }}</p>
                <p class="nx-footer-desc">{{ __('Fiction, lived experiences, and remarkable lives from African perspectives.') }}</p>
            </div>
            <div class="nx-footer-col">
                <h4>{{ __('Sections') }}</h4>
                <ul>
                    @foreach(nsections() as $k => $s)<li><a href="{{ nroute($k) }}">{{ nsection($k,'name') }}</a></li>@endforeach
                </ul>
            </div>
            <div class="nx-footer-col">
                <h4>{{ __('Nahau Africa') }}</h4>
                <ul>
                    <li><a href="{{ nroute('about') }}">{{ __('About Us') }}</a></li>
                    <li><a href="{{ nroute('write') }}">{{ __('Write for Us') }}</a></li>
                    <li><a href="{{ nroute('contact') }}">{{ __('Contact') }}</a></li>
                    <li><a href="{{ route('nahau.favorites') }}">{{ __('My favourites') }}</a></li>
                </ul>
            </div>
        </div>
        @php
            $hiddenPages = \Illuminate\Support\Facades\Schema::hasColumn('nahau_pages', 'visible')
                ? \App\Models\NahauPage::where('visible', 0)->pluck('slug')->all()
                : [];
        @endphp
        <div class="bottom">
            <span class="nx-footer-copy">© {{ date('Y') }} Nahau Africa</span>
            <ul>
                @if(!in_array('privacy', $hiddenPages, true))<li><a href="{{ nroute('privacy') }}">{{ __('Privacy notice') }}</a></li>@endif
                @if(!in_array('terms', $hiddenPages, true))<li><a href="{{ nroute('terms') }}">{{ __('Terms of use') }}</a></li>@endif
                @if(!in_array('copyright', $hiddenPages, true))<li><a href="{{ nroute('copyright') }}">{{ __('Copyright') }}</a></li>@endif
                @foreach(($socials ?? []) as $social)<li><a href="{{ $social->url }}" rel="noopener" aria-label="{{ $social->name ?? 'Social' }}"><i class="{{ $social->icon_code }}"></i></a></li>@endforeach
            </ul>
        </div>
    </div>
</div>

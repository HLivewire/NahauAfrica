<div class="nx-banner nx-banner--{{ $section }}" 
    @if($section === 'fiction') 
        style="--nx-banner-bg: url('{{ asset('frontend/img/fiction-banner-bg.jpg') }}')" 
    @elseif($section === 'relationships') 
        style="--nx-banner-bg: url('{{ asset('frontend/img/relationship-banner-bg.jpg') }}')" 
    @elseif($section === 'jobs-careers' || $section === 'jobs') 
        style="--nx-banner-bg: url('{{ asset('frontend/img/jobs-banner-bg.jpg') }}')" 
    @elseif($section === 'african-heroes' || $section === 'heroes') 
        style="--nx-banner-bg: url('{{ asset('frontend/img/heroes-banner-bg.jpg') }}')" 
    @endif>
    <div class="nx-wrap">
        <nav class="nx-crumbs" aria-label="Breadcrumb"><a href="{{ nroute('home') }}">{{ __('Home') }}</a> / <span aria-current="page">{{ nsection($section,'name') }}</span></nav>
        <h1 class="nx-h1">{{ nsection($section,'name') }}</h1>
        <p class="nx-tag">{{ nsection($section,'tagline') }}</p>
        <p class="nx-lead">{{ nsection($section,'intro') }}</p>
    </div>
</div>

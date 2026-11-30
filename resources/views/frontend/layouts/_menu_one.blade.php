@php
    $coreSections = ['fiction', 'relationships', 'jobs-careers', 'african-heroes'];
    $dbCategories = newscategories();
    $rendered = [];
@endphp

@foreach($coreSections as $secKey)
    @php
        $rendered[] = $secKey;
        $isActive = request()->is($secKey) || 
                    request()->is($secKey . '/*') || 
                    request()->is(nsection($secKey, 'slug', 'sw')) || 
                    request()->is(nsection($secKey, 'slug', 'sw') . '/*') ||
                    (isset($section) && ($section === $secKey || ($secKey === 'jobs-careers' && $section === 'jobs') || ($secKey === 'african-heroes' && $section === 'heroes'))) ||
                    (isset($key) && ($key === $secKey || ($secKey === 'jobs-careers' && $key === 'jobs') || ($secKey === 'african-heroes' && $key === 'heroes')));
    @endphp
    <li class="{{ $isActive ? 'active' : '' }}">
        <a href="{{ nroute($secKey) }}" class="{{ $isActive ? 'nx-on' : '' }}">
            {{ nsection($secKey, 'name') }}
        </a>
    </li>
@endforeach

@foreach($dbCategories as $cat)
    @if($cat->menu_publish && !in_array($cat->slug, $rendered, true))
        @php
            $isCatActive = request()->is($cat->slug) || request()->is($cat->slug . '/*');
        @endphp
        <li class="{{ $isCatActive ? 'active' : '' }}">
            <a href="{{ route($cat->slug, strtolower($cat->name)) }}" class="{{ $isCatActive ? 'nx-on' : '' }}">
                {{ $cat->name }}
            </a>
        </li>
    @endif
@endforeach

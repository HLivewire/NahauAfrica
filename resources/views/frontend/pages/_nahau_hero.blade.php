@php
    $heroStory = isset($latestnews) && $latestnews instanceof \Illuminate\Support\Collection ? $latestnews->first() : null;
    $heroCat = collect(newscategories())->where('menu_publish', 1)->first();
    $heroExplore = $heroCat ? route($heroCat->slug, strtolower($heroCat->name)) : route('home');
    $heroUrl = null;
    $heroTitle = null;
    $heroCover = null;
    $heroDesc = null;
    $heroAuthor = null;

    if ($heroStory) {
        $meta = \App\Models\NahauStoryMeta::where('news_id', $heroStory->id)->first();
        $series = ($meta && $meta->series_id) ? \App\Models\NahauSeries::find($meta->series_id) : null;

        $heroTitle = ($series && !empty($series->title)) ? $series->title : $heroStory->title;
        $heroCover = ($series && !empty($series->cover)) ? media_url($series->cover) : ($heroStory->image ? media_url($heroStory->image) : null);
        $heroDesc = ($series && !empty($series->description)) ? $series->description : ($heroStory->summary ?: \Illuminate\Support\Str::limit(strip_tags((string)$heroStory->description), 180));
        
        $author = ($series && $series->author_id) ? \App\Models\NahauAuthor::find($series->author_id) : null;
        $heroAuthor = $author ? $author->name : (trim($heroStory->reporter_name ?? '') ?: 'Nahau Africa');

        if (!empty($heroStory->news_categoryslug)) {
            $catSlug = strtolower($heroStory->news_categoryslug);
            if ($meta && !empty($meta->slug) && Route::has('n.en.story')) {
                try {
                    $heroUrl = nroute('story', ['section' => $catSlug, 'slug' => $meta->slug]);
                } catch (\Throwable $e) {}
            }
            if (!$heroUrl && Route::has($catSlug.'.details')) {
                try {
                    $heroUrl = route($catSlug.'.details', ['id' => $heroStory->id, 'slug' => \Illuminate\Support\Str::slug($heroStory->title)]);
                } catch (\Throwable $e) {}
            }
        }
    }
@endphp
<section class="nahau-hero">
    <div class="container">
        <p class="nahau-eyebrow">{{ __('Our stories. Our voices.') }}</p>
        <h1>{{ __('African stories. Told in our voices.') }}</h1>
        <p class="nahau-hero-sub">{{ __('Discover fiction, lived experiences, relationship stories, working lives, and remarkable people from across Africa.') }}</p>
        <div class="nahau-hero-actions">
            <a class="nahau-btn nahau-btn--primary" href="{{ $heroExplore }}">{{ __('Explore Stories') }}</a>
            <a class="nahau-btn nahau-btn--ghost" href="{{ route('contactus') }}">{{ __('Write for Us') }}</a>
        </div>
        <hr class="nahau-hero-rule">
        <div class="nahau-featured">
            <div class="nahau-featured-media">
                @if ($heroCover)
                    <img src="{{ $heroCover }}" alt="{{ $heroTitle }}" loading="lazy" onerror="this.remove()">
                @elseif ($heroStory && $heroStory->image)
                    <img src="{{ media_url($heroStory->image) }}" alt="{{ $heroTitle }}" loading="lazy" onerror="this.remove()">
                @endif
                <span>{{ __('Featured story') }}</span>
            </div>
            <div class="nahau-featured-body">
                <p class="nahau-eyebrow">{{ __('Featured story') }}</p>
                @if ($heroStory)
                    <h2>@if($heroUrl)<a href="{{ $heroUrl }}">{{ $heroTitle }}</a>@else{{ $heroTitle }}@endif</h2>
                    @if($heroDesc)
                        <p class="nahau-featured-desc" style="font-size:15px;line-height:1.6;color:#4B5563;margin-top:6px;margin-bottom:10px">{{ \Illuminate\Support\Str::limit(strip_tags((string)$heroDesc), 180) }}</p>
                    @endif
                    <p class="nahau-featured-meta">{{ __('By') }} {{ $heroAuthor }} &middot; {{ $heroStory->news_category ?? '' }} &middot; {{ \Carbon\Carbon::parse($heroStory->date)->format('d M Y') }}</p>
                @else
                    <h2>{{ __('The Last Bus to Morogoro') }}</h2>
                    <p>{{ __('A bus conductor, a stranger with no ticket, and one night on the road that changes what both of them believe about home.') }}</p>
                    <p class="nahau-featured-meta">{{ __('Fiction · 12 min read · English and Kiswahili') }}</p>
                @endif
            </div>
        </div>
    </div>
</section>

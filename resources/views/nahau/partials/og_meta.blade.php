@php
    $og = is_array($og ?? null) ? $og : \App\Nahau\Seo::forPage('Nahau Africa');
    $ogIsHttps = str_starts_with(strtolower((string) ($og['image'] ?? '')), 'https://');
@endphp
<meta name="description" content="{{ $og['description'] }}">
<link rel="canonical" href="{{ $og['url'] }}">
<meta property="og:site_name" content="{{ $og['site_name'] }}">
<meta property="og:locale" content="{{ $og['locale'] }}">
<meta property="og:type" content="{{ $og['type'] }}">
<meta property="og:title" content="{{ $og['title'] }}">
<meta property="og:description" content="{{ $og['description'] }}">
<meta property="og:url" content="{{ $og['url'] }}">
<meta property="og:image" content="{{ $og['image'] }}">
@if($ogIsHttps)
<meta property="og:image:secure_url" content="{{ $og['image'] }}">
@endif
<meta property="og:image:alt" content="{{ $og['image_alt'] }}">
<meta property="og:image:type" content="{{ $og['image_type'] }}">
<meta property="og:image:width" content="{{ $og['image_width'] }}">
<meta property="og:image:height" content="{{ $og['image_height'] }}">
@if(($og['type'] ?? '') === 'article')
@if(!empty($og['author']))
<meta property="article:author" content="{{ $og['author'] }}">
@endif
@if(!empty($og['section']))
<meta property="article:section" content="{{ $og['section'] }}">
@endif
@if(!empty($og['published_time']))
<meta property="article:published_time" content="{{ $og['published_time'] }}">
@endif
@endif
<meta name="twitter:card" content="{{ $og['twitter_card'] }}">
<meta name="twitter:title" content="{{ $og['title'] }}">
<meta name="twitter:description" content="{{ $og['description'] }}">
<meta name="twitter:image" content="{{ $og['image'] }}">
<meta name="twitter:image:alt" content="{{ $og['image_alt'] }}">

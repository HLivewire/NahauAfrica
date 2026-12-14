@php
    $ogMeta = \App\Nahau\Seo::forStory($story, $nav['series'] ?? null, $hero ?? null, \App\Nahau\Stories::url($story));
@endphp
@extends('nahau.layout')
@section('nx_title'){{ $ogMeta['title'] }}@endsection
@section('nx_desc'){{ $ogMeta['description'] }}@endsection
@section('nx_image'){{ $ogMeta['image'] }}@endsection
@section('nx_class')nx-s-{{ $key }}@endsection
@section('nx_ld')
<script type="application/ld+json">{!! json_encode(array_filter(['@context'=>'https://schema.org','@type'=>$story->label==='Fiction'?'CreativeWork':'Article','headline'=>$ogMeta['title'],'description'=>$ogMeta['description'],'inLanguage'=>$story->language,'datePublished'=>\Illuminate\Support\Carbon::parse($story->date)->toDateString(),'dateModified'=>optional($story->updated_at)->toDateString(),'author'=>['@type'=>'Person','name'=>$ogMeta['author']],'image'=>$ogMeta['image'],'publisher'=>['@type'=>'Organization','name'=>'Nahau Africa']]), JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>nroute('home')],['@type'=>'ListItem','position'=>2,'name'=>nsection($key,'name'),'item'=>nroute($key)],['@type'=>'ListItem','position'=>3,'name'=>$ogMeta['title']]]], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
@section('nx')
@include(in_array($key, ['fiction', 'relationships', 'african-heroes'], true) ? 'nahau.partials.book_body' : 'nahau.partials.story_body')
@endsection

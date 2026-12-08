@extends('nahau.layout')
@section('nx_title'){{ __('Contact') }}@endsection
@section('nx_desc'){{ __('Enquiries, corrections, partnership proposals and reader feedback. We read every message.') }}@endsection
@section('nx')
@php $ct = $contact ?? \App\Nahau\SiteContent::contact(); @endphp
<div class="nx-sec"><div class="nx-wrap nx-split" id="contact">
    <div><nav class="nx-crumbs" aria-label="Breadcrumb"><a href="{{ nroute('home') }}">{{ __('Home') }}</a> / {{ __('Contact') }}</nav>
        <h1 class="nx-h1" style="font-size:clamp(34px,5vw,52px);margin-bottom:16px">{{ __($ct['title']) }}</h1>
        <p class="nx-lead" style="margin-bottom:16px">{{ __($ct['description']) }}</p>
        <p class="nx-meta" style="font-size:16px">{{ $ct['email'] }} · {{ $ct['location'] }}@if(!empty($ct['phone'])) · {{ $ct['phone'] }}@endif</p></div>
    <div>@include('nahau.contact_form')</div>
</div></div>
@endsection

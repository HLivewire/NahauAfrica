@extends('nahau-admin.layout')
@section('title', 'Contact Us')
@section('content')
@php
    use App\Nahau\Icons;
@endphp

<div class="ph rise">
    <div>
        <h2>Contact Us</h2>
        <p>Edit the Contact Us heading, description, email address, and location shown inside About Us and the Contact page.</p>
    </div>
    <div class="sp"></div>
    <a class="btn sec" href="{{ nroute('about') }}#contact" target="_blank" rel="noopener">{!! Icons::svg('eye', 'sm') !!}Preview on About Us</a>
</div>

<div class="card rise">
    <form method="post" action="{{ route('sectioneditor.contact.update') }}" class="f">
        @csrf @method('PUT')

        <div class="fg">
            <label for="title">Section Heading *</label>
            <input id="title" name="title" type="text" value="{{ old('title', $contact['title']) }}" required>
            @error('title')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="fg">
            <label for="description">Intro Text *</label>
            <textarea id="description" name="description" rows="4" required>{{ old('description', $contact['description']) }}</textarea>
            @error('description')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="row2">
            <div class="fg">
                <label for="email">Contact Email *</label>
                <input id="email" name="email" type="email" value="{{ old('email', $contact['email']) }}" required>
                @error('email')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="fg">
                <label for="location">City / Location *</label>
                <input id="location" name="location" type="text" value="{{ old('location', $contact['location']) }}" required placeholder="e.g. Dar es Salaam, Tanzania">
                @error('location')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="fg">
            <label for="phone">Phone Number (optional)</label>
            <input id="phone" name="phone" type="text" value="{{ old('phone', $contact['phone'] ?? '') }}" placeholder="e.g. +255 700 000 000">
            @error('phone')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px">
            <button type="submit" class="btn" data-busy>{!! Icons::svg('check') !!}Save Contact Us</button>
        </div>
    </form>
</div>
@endsection

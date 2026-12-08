@extends('nahau-admin.layout')
@section('title', 'Our Mission & Vision')
@section('content')
@php
    use App\Nahau\Icons;
@endphp

<div class="ph rise">
    <div>
        <h2>Our Mission &amp; Vision</h2>
        <p>Edit the Vision and Mission statements displayed inside the About Us section.</p>
    </div>
    <div class="sp"></div>
    <a class="btn sec" href="{{ nroute('about') }}#mission-vision" target="_blank" rel="noopener">{!! Icons::svg('eye', 'sm') !!}Preview on About Us</a>
</div>

<div class="card rise">
    <form method="post" action="{{ route('sectioneditor.mission.update') }}" class="f">
        @csrf @method('PUT')

        <div class="row2" style="gap:20px;align-items:start">
            <div style="background:var(--hov);border:1px solid var(--bd);border-radius:12px;padding:18px">
                <div class="fg">
                    <label for="vision_title">Vision Heading *</label>
                    <input id="vision_title" name="vision_title" type="text" value="{{ old('vision_title', $mv['vision_title']) }}" required>
                    @error('vision_title')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div class="fg">
                    <label for="vision_text">Vision Statement *</label>
                    <textarea id="vision_text" name="vision_text" rows="5" required>{{ old('vision_text', $mv['vision_text']) }}</textarea>
                    @error('vision_text')<div class="err">{{ $message }}</div>@enderror
                </div>
            </div>

            <div style="background:var(--hov);border:1px solid var(--bd);border-radius:12px;padding:18px">
                <div class="fg">
                    <label for="mission_title">Mission Heading *</label>
                    <input id="mission_title" name="mission_title" type="text" value="{{ old('mission_title', $mv['mission_title']) }}" required>
                    @error('mission_title')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div class="fg">
                    <label for="mission_text">Mission Statement *</label>
                    <textarea id="mission_text" name="mission_text" rows="5" required>{{ old('mission_text', $mv['mission_text']) }}</textarea>
                    @error('mission_text')<div class="err">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:18px">
            <button type="submit" class="btn" data-busy>{!! Icons::svg('check') !!}Save Mission &amp; Vision</button>
        </div>
    </form>
</div>
@endsection

@extends('nahau-admin.layout')
@section('title', $page->exists ? 'Edit Policy Page' : 'Add Policy Page')
@section('content')
@php
    use App\Nahau\Icons;
    $isEdit = $page->exists;
@endphp

<div class="ph rise">
    <div>
        <h2>{{ $isEdit ? 'Edit: ' . ($page->title_en ?: $page->slug) : 'Add Policy Page' }}</h2>
        <p>Changes appear immediately on the public policy page once saved.</p>
    </div>
    <div class="sp"></div>
    <a class="btn sec" href="{{ route('sectioneditor.pages.index') }}">← Back to Policy Pages</a>
</div>

<div class="card rise">
    <form method="post" action="{{ $isEdit ? route('sectioneditor.pages.update', $page->id) : route('sectioneditor.pages.store') }}" class="f">
        @csrf
        @if($isEdit) @method('PUT') @endif

        @if(! $isEdit)
            <div class="fg">
                <label for="slug">Page Slug * <small style="color:var(--mut)">(e.g. cookies, community-guidelines)</small></label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $page->slug) }}" required placeholder="e.g. community-guidelines">
                @error('slug')<div class="err">{{ $message }}</div>@enderror
            </div>
        @endif

        <div class="row2">
            <div class="fg">
                <label for="title_en">Title (English) *</label>
                <input id="title_en" name="title_en" type="text" value="{{ old('title_en', $page->title_en) }}" required>
                @error('title_en')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="fg">
                <label for="title_sw">Title (Kiswahili)</label>
                <input id="title_sw" name="title_sw" type="text" value="{{ old('title_sw', $page->title_sw) }}">
                @error('title_sw')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="fg">
            <label for="body_en">Content (English — HTML or clean paragraphs)</label>
            <textarea id="body_en" name="body_en" rows="12">{{ old('body_en', $page->body_en) }}</textarea>
            @error('body_en')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="fg">
            <label for="body_sw">Content (Kiswahili — optional)</label>
            <textarea id="body_sw" name="body_sw" rows="10">{{ old('body_sw', $page->body_sw) }}</textarea>
            @error('body_sw')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px">
            <a class="btn sec" href="{{ route('sectioneditor.pages.index') }}">Cancel</a>
            <button type="submit" class="btn" data-busy>{!! Icons::svg('check') !!}Save Policy Page</button>
        </div>
    </form>
</div>
@endsection

@extends('nahau-admin.layout')
@section('title', $page->exists ? 'Edit Policy Page' : 'Add Policy Page')
@section('content')
@php
    use App\Nahau\Icons;
    $isEdit = $page->exists;
    $rawBody = (string) old('body_en', $page->body_en ?? '');
    // Convert plain newline text into paragraphs for the clean visual editor if not already formatted
    $editorHtml = $rawBody !== '' && ! preg_match('/<\s*(p|h[1-6]|ul|ol|li|div|br)\b/i', $rawBody)
        ? '<p>' . implode('</p><p>', array_map('e', preg_split('/\R{2,}/', trim($rawBody)))) . '</p>'
        : $rawBody;
@endphp

<style>
.se-rte-wrap { border: 1.5px solid var(--bd); border-radius: 12px; overflow: hidden; background: var(--card); }
.se-rte-bar { display: flex; flex-wrap: wrap; gap: 4px; padding: 8px 10px; border-bottom: 1px solid var(--bd); background: var(--hov); }
.se-rte-btn { border: 1px solid transparent; background: transparent; color: var(--tx); border-radius: 7px; padding: 6px 10px; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; }
.se-rte-btn:hover { background: var(--card); border-color: var(--bd); color: var(--pri); }
.se-rte-canvas { min-height: 300px; padding: 18px 20px; font-size: 15px; line-height: 1.75; color: var(--tx); outline: none; }
.se-rte-canvas h2, .se-rte-canvas h3 { margin: 14px 0 8px; font-weight: 700; }
.se-rte-canvas p { margin: 0 0 12px; }
.se-rte-canvas ul, .se-rte-canvas ol { margin: 0 0 12px; padding-left: 24px; }
</style>

<div class="ph rise">
    <div>
        <h2>{{ $isEdit ? 'Edit: ' . ($page->title_en ?: $page->slug) : 'Add Policy Page' }}</h2>
        <p>Write clean English content below — changes appear immediately on the public policy page once saved.</p>
    </div>
    <div class="sp"></div>
    <a class="btn sec" href="{{ route('sectioneditor.pages.index') }}">← Back to Policy Pages</a>
</div>

<div class="card rise">
    <form method="post" action="{{ $isEdit ? route('sectioneditor.pages.update', $page->id) : route('sectioneditor.pages.store') }}" class="f" id="policyPageForm">
        @csrf
        @if($isEdit) @method('PUT') @endif

        @if(! $isEdit)
            <div class="fg">
                <label for="slug">Page Slug * <small style="color:var(--mut)">(e.g. cookies, community-guidelines)</small></label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $page->slug) }}" required placeholder="e.g. community-guidelines">
                @error('slug')<div class="err">{{ $message }}</div>@enderror
            </div>
        @endif

        <div class="fg">
            <label for="title_en">Page Title (English) *</label>
            <input id="title_en" name="title_en" type="text" value="{{ old('title_en', $page->title_en) }}" required placeholder="e.g. Privacy Notice">
            @error('title_en')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="fg">
            <label for="policyVisualEditor">Page Content (English) *</label>
            <div class="se-rte-wrap">
                <div class="se-rte-bar" role="toolbar" aria-label="Text formatting">
                    <button type="button" class="se-rte-btn" data-cmd="bold" title="Bold"><i class="fas fa-bold"></i></button>
                    <button type="button" class="se-rte-btn" data-cmd="italic" title="Italic"><i class="fas fa-italic"></i></button>
                    <button type="button" class="se-rte-btn" data-cmd="underline" title="Underline"><i class="fas fa-underline"></i></button>
                    <button type="button" class="se-rte-btn" data-block="H3" title="Section Heading"><i class="fas fa-heading"></i> Heading</button>
                    <button type="button" class="se-rte-btn" data-block="P" title="Normal Paragraph"><i class="fas fa-paragraph"></i> Paragraph</button>
                    <button type="button" class="se-rte-btn" data-cmd="insertUnorderedList" title="Bullet List"><i class="fas fa-list-ul"></i></button>
                    <button type="button" class="se-rte-btn" data-cmd="insertOrderedList" title="Numbered List"><i class="fas fa-list-ol"></i></button>
                    <button type="button" class="se-rte-btn" data-cmd="removeFormat" title="Clear formatting"><i class="fas fa-eraser"></i></button>
                </div>
                <div id="policyVisualEditor" class="se-rte-canvas" contenteditable="true" spellcheck="true">{!! $editorHtml !!}</div>
            </div>
            <textarea id="body_en" name="body_en" hidden>{{ $rawBody }}</textarea>
            @error('body_en')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px">
            <a class="btn sec" href="{{ route('sectioneditor.pages.index') }}">Cancel</a>
            <button type="submit" class="btn" data-busy>{!! Icons::svg('check') !!}Save Policy Page</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var canvas = document.getElementById('policyVisualEditor');
    var hidden = document.getElementById('body_en');
    var form = document.getElementById('policyPageForm');
    if (!canvas || !hidden) return;

    function sync() {
        hidden.value = canvas.innerHTML.trim();
    }

    document.querySelectorAll('.se-rte-btn[data-cmd]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            canvas.focus();
            document.execCommand(btn.getAttribute('data-cmd'), false, null);
            sync();
        });
    });

    document.querySelectorAll('.se-rte-btn[data-block]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            canvas.focus();
            document.execCommand('formatBlock', false, btn.getAttribute('data-block'));
            sync();
        });
    });

    canvas.addEventListener('input', sync);
    if (form) form.addEventListener('submit', sync);
    sync();
})();
</script>
@endpush

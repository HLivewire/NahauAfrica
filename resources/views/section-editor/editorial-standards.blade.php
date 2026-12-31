@extends('nahau-admin.layout')
@section('title', 'Editorial Standards')
@section('content')
@php
    use App\Nahau\Icons;
@endphp

<div class="ph rise">
    <div>
        <h2>Editorial Standards</h2>
        <p>Edit the Editorial Standards section inside About Us and the full Editorial Standards policy page.</p>
    </div>
    <div class="sp"></div>
    <div class="tools">
        <a class="btn sec" href="{{ nroute('about') }}#standards" target="_blank" rel="noopener">{!! Icons::svg('eye', 'sm') !!}Preview About Us</a>
        <a class="btn sec" href="{{ nroute('standards') }}" target="_blank" rel="noopener">{!! Icons::svg('eye', 'sm') !!}Preview Full Page</a>
    </div>
</div>

<div class="card rise">
    <form method="post" action="{{ route('sectioneditor.standards.update') }}" class="f">
        @csrf @method('PUT')

        <div class="fg">
            <label for="title">Section Title *</label>
            <input id="title" name="title" type="text" value="{{ old('title', $standards['title']) }}" required>
            @error('title')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="fg">
            <label for="intro">About Us Summary / Intro Paragraph *</label>
            <textarea id="intro" name="intro" rows="3" required>{{ old('intro', $standards['intro']) }}</textarea>
            @error('intro')<div class="err">{{ $message }}</div>@enderror
        </div>

        {{-- Dynamic Checklist Points --}}
        <div class="fg">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                <label style="margin:0">Editorial Standards Checklist Items (shown beside intro on About Us)</label>
                <button type="button" class="btn sm sec" id="btnAddPoint">{!! Icons::svg('plus', 'sm') !!}Add Point</button>
            </div>
            <div id="pointsList" style="display:flex;flex-direction:column;gap:8px">
                @foreach(old('points', $standards['points']) as $pt)
                    <div class="se-point-row" style="display:flex;gap:8px;align-items:center">
                        <input name="points[]" type="text" value="{{ $pt }}" placeholder="Write editorial standard statement…" style="flex:1">
                        <button type="button" class="btn sm dng ico se-rm-point" title="Remove point" aria-label="Remove point">{!! Icons::svg('trash', 'sm') !!}</button>
                    </div>
                @endforeach
            </div>
        </div>

        <hr style="border:0;border-top:1px solid var(--bd);margin:20px 0">

        @php
            $rawEn = (string) old('full_body_en', $standards['full_body_en'] ?? '');
            $plainEn = $rawEn;
            if (preg_match('/<\s*(p|ul|ol|li|br|div|h[1-6])\b/i', $plainEn)) {
                $plainEn = preg_replace('/<\s*br\s*\/?\s*>/i', "\n", $plainEn);
                $plainEn = preg_replace('/<\s*\/(p|div|h[1-6]|ul|ol)\s*>/i', "\n\n", $plainEn);
                $plainEn = preg_replace('/<\s*li[^>]*>/i', "• ", $plainEn);
                $plainEn = preg_replace('/<\s*\/li\s*>/i', "\n", $plainEn);
                $plainEn = html_entity_decode(strip_tags($plainEn), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $plainEn = preg_replace("/\n{3,}/", "\n\n", trim($plainEn));
            }
        @endphp

        <div class="fg">
            <label for="full_body_en">Full Editorial Standards Page Content (English)</label>
            <textarea id="full_body_en" name="full_body_en" rows="10" placeholder="Write clean English paragraphs for the Editorial Standards page. Leave a blank line to start a new paragraph.">{{ $plainEn }}</textarea>
            <small style="color:var(--mut)">Write in plain English paragraphs — no HTML required. Leave a blank line between paragraphs.</small>
            @error('full_body_en')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px">
            <button type="submit" class="btn" data-busy>{!! Icons::svg('check') !!}Save Editorial Standards</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var list = document.getElementById('pointsList');
    var addBtn = document.getElementById('btnAddPoint');
    if (!list || !addBtn) return;

    function bindRemove(btn) {
        btn.addEventListener('click', function () {
            var row = btn.closest('.se-point-row');
            if (row && list.querySelectorAll('.se-point-row').length > 1) {
                row.remove();
            } else if (row) {
                var inp = row.querySelector('input');
                if (inp) inp.value = '';
            }
        });
    }

    list.querySelectorAll('.se-rm-point').forEach(bindRemove);

    addBtn.addEventListener('click', function () {
        var row = document.createElement('div');
        row.className = 'se-point-row';
        row.style.cssText = 'display:flex;gap:8px;align-items:center';
        row.innerHTML = '<input name="points[]" type="text" placeholder="Write editorial standard statement…" style="flex:1">' +
            '<button type="button" class="btn sm dng ico se-rm-point" title="Remove point" aria-label="Remove point">&times;</button>';
        list.appendChild(row);
        bindRemove(row.querySelector('.se-rm-point'));
        row.querySelector('input').focus();
    });
})();
</script>
@endpush

@extends('nahau-admin.layout')
@section('title', 'What We Stand For')
@section('content')
@php
    use App\Nahau\Icons;
@endphp

<div class="ph rise">
    <div>
        <h2>What We Stand For</h2>
        <p>Edit existing value cards or add new cards (title &amp; content) shown inside the About Us page.</p>
    </div>
    <div class="sp"></div>
    <div class="tools">
        <a class="btn sec" href="{{ nroute('about') }}#what-we-stand-for" target="_blank" rel="noopener">{!! Icons::svg('eye', 'sm') !!}Preview on About Us</a>
        <button type="button" class="btn" id="btnToggleAddCard">{!! Icons::svg('plus') !!}Add New Card</button>
    </div>
</div>

{{-- Add New Card Form --}}
<div class="card rise" id="addStandForCard" style="display:none;margin-bottom:20px;border:1.5px solid var(--pri)">
    <div class="sechd" style="margin-bottom:14px">
        <div>
            <h4>Add Card to "What we stand for"</h4>
            <p class="sub-t">Enter a title and description; it will immediately appear on the About Us page.</p>
        </div>
        <div class="sp"></div>
        <button type="button" class="btn sm sec" id="btnCancelAddCard">Cancel</button>
    </div>
    <form method="post" action="{{ route('sectioneditor.standfor.store') }}" class="f">
        @csrf
        <div class="fg">
            <label for="new_sf_title">Card Title *</label>
            <input id="new_sf_title" name="title" type="text" required placeholder="e.g. Community">
        </div>
        <div class="fg">
            <label for="new_sf_content">Card Content *</label>
            <textarea id="new_sf_content" name="content" rows="3" required placeholder="Describe what this principle means to Nahau Africa…"></textarea>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:12px">
            <button type="submit" class="btn" data-busy>{!! Icons::svg('check') !!}Add Card</button>
        </div>
    </form>
</div>

{{-- Existing Cards Grid --}}
<style>.se-card-f .fg{display:flex;flex-direction:column;gap:5px}.se-card-f .fg label{margin:0;font-size:12.5px;font-weight:700;color:var(--mut)}.se-card-f .fg input,.se-card-f .fg textarea{width:100%;box-sizing:border-box;border:1px solid var(--bd);border-radius:8px;padding:8px 11px;font:inherit;font-size:13.5px;background:var(--bg);color:var(--fg)}</style>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(310px,1fr));gap:16px" class="rise">
    @foreach($cards as $idx => $card)
        <div class="card" style="display:flex;flex-direction:column;gap:10px">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                <span class="bdg ok">#{{ $idx + 1 }}</span>
                <form method="post" action="{{ route('sectioneditor.standfor.destroy', $card['id']) }}" onsubmit="return confirm('Remove this card from What we stand for?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn sm dng ico" title="Delete card" aria-label="Delete {{ $card['title'] }}">
                        {!! Icons::svg('trash', 'sm') !!}
                    </button>
                </form>
            </div>
            <form method="post" action="{{ route('sectioneditor.standfor.update', $card['id']) }}" class="se-card-f" style="display:flex;flex-direction:column;gap:10px;flex:1">
                @csrf @method('PUT')
                <div class="fg" style="margin:0">
                    <label>Title *</label>
                    <input name="title" type="text" value="{{ $card['title'] }}" required>
                </div>
                <div class="fg" style="margin:0;flex:1">
                    <label>Content *</label>
                    <textarea name="content" rows="4" required>{{ $card['content'] }}</textarea>
                </div>
                <div style="display:flex;justify-content:flex-end;margin-top:4px">
                    <button type="submit" class="btn sm" data-busy>{!! Icons::svg('check', 'sm') !!}Save Changes</button>
                </div>
            </form>
        </div>
    @endforeach
</div>
@endsection

@push('scripts')
<script>
(function () {
    var btn = document.getElementById('btnToggleAddCard');
    var box = document.getElementById('addStandForCard');
    var cancel = document.getElementById('btnCancelAddCard');
    if (btn && box) {
        btn.addEventListener('click', function () {
            box.style.display = 'block';
            document.getElementById('new_sf_title').focus();
        });
    }
    if (cancel && box) {
        cancel.addEventListener('click', function () { box.style.display = 'none'; });
    }
})();
</script>
@endpush

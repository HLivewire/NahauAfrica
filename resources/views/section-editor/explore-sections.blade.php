@extends('nahau-admin.layout')
@section('title', 'Explore Our Sections')
@section('content')
@php
    use App\Nahau\Icons;
    $sectionMeta = [
        'fiction' => ['label' => 'Fiction', 'accent' => '#B91C1C'],
        'relationships' => ['label' => 'Relationships', 'accent' => '#BE185D'],
        'jobs-careers' => ['label' => 'Jobs', 'accent' => '#1D4ED8'],
        'african-heroes' => ['label' => 'African Heroes', 'accent' => '#B45309'],
    ];
@endphp

<div class="ph rise">
    <div>
        <h2>Explore Our Sections</h2>
        <p>Edit the homepage <strong>Explore our sections</strong> cards (Fiction, Relationships, Jobs, and African Heroes) and control whether each card or the entire section is visible or hidden.</p>
    </div>
    <div class="sp"></div>
    <a class="btn sec" href="{{ nroute('home') }}#explore-sections" target="_blank" rel="noopener">{!! Icons::svg('eye', 'sm') !!}Preview on Homepage</a>
</div>

@if(session('success'))
    <div class="alert-soft rise" style="border-color:var(--grn);background:var(--grn-bg);color:var(--grn);font-weight:700">{{ session('success') }}</div>
@endif

<form method="post" action="{{ route('sectioneditor.explore.update') }}" class="f rise">
    @csrf @method('PUT')

    {{-- Section Header & Global Visibility Card --}}
    <div class="card" style="margin-bottom:18px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap">
            <div style="flex:1;min-width:240px">
                <label for="exHeading">Section Heading *</label>
                <input id="exHeading" type="text" name="heading" maxlength="120" required value="{{ old('heading', $explore['heading']) }}" placeholder="Explore our sections">
                @error('heading')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div style="display:flex;align-items:center;gap:12px;padding:12px 16px;border:1px solid var(--bd);border-radius:10px;background:var(--bg)">
                <div>
                    <b style="display:block;font-size:13.5px">Show Section on Homepage</b>
                    <small style="color:var(--mut)">Toggle off to hide the entire "Explore our sections" block</small>
                </div>
                <label class="swt" style="margin:0">
                    <input type="hidden" name="visible" value="0">
                    <input type="checkbox" name="visible" value="1" @checked(old('visible', $explore['visible']))>
                    <span></span>
                </label>
            </div>
        </div>
    </div>

    {{-- 4 Section Cards Grid --}}
    <div class="ex-grid">
        @foreach($explore['cards'] as $k => $card)
            @php
                $meta = $sectionMeta[$k] ?? ['label' => ucfirst($k), 'accent' => '#E60000'];
                $isVis = (bool) old("cards.{$k}.visible", $card['visible']);
            @endphp
            <div class="card ex-card {{ $isVis ? '' : 'is-hidden-card' }}" data-ex-card>
                <div class="ex-card-head">
                    <div style="display:flex;align-items:center;gap:10px">
                        <span class="ex-dot" style="background:{{ $meta['accent'] }}"></span>
                        <div>
                            <h4 style="margin:0">{{ $meta['label'] }} Card</h4>
                            <span class="bdg {{ $isVis ? 'ok' : 'wr' }}" data-ex-badge>{{ $isVis ? 'Visible' : 'Hidden' }}</span>
                        </div>
                    </div>
                    <label class="swt" title="Toggle card visibility">
                        <input type="hidden" name="cards[{{ $k }}][visible]" value="0">
                        <input type="checkbox" name="cards[{{ $k }}][visible]" value="1" data-ex-toggle @checked($isVis)>
                        <span></span>
                    </label>
                </div>

                <div class="fg" style="margin-top:12px;grid-template-columns:1fr">
                    <div>
                        <label for="ex_title_{{ $k }}">Card Title *</label>
                        <input id="ex_title_{{ $k }}" type="text" name="cards[{{ $k }}][title]" maxlength="80" required value="{{ old("cards.{$k}.title", $card['title']) }}">
                        @error("cards.{$k}.title")<div class="err">{{ $message }}</div>@enderror
                    </div>

                    <div>
                        <label for="ex_tagline_{{ $k }}">Red Tagline / Subtitle *</label>
                        <input id="ex_tagline_{{ $k }}" type="text" name="cards[{{ $k }}][tagline]" maxlength="160" required value="{{ old("cards.{$k}.tagline", $card['tagline']) }}">
                        @error("cards.{$k}.tagline")<div class="err">{{ $message }}</div>@enderror
                    </div>

                    <div>
                        <label for="ex_intro_{{ $k }}">Description *</label>
                        <textarea id="ex_intro_{{ $k }}" name="cards[{{ $k }}][intro]" rows="3" maxlength="400" required>{{ old("cards.{$k}.intro", $card['intro']) }}</textarea>
                        @error("cards.{$k}.intro")<div class="err">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:20px">
        <button type="submit" class="btn" data-busy>{!! Icons::svg('check') !!}Save Explore Sections</button>
    </div>
</form>

<style>
.ex-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}
.ex-card {
    transition: opacity .18s ease, border-color .18s ease;
}
.ex-card.is-hidden-card {
    opacity: .68;
    border-style: dashed;
}
.ex-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--bd);
}
.ex-dot {
    width: 11px;
    height: 11px;
    border-radius: 50%;
    flex-shrink: 0;
}
@media (max-width: 820px) {
    .ex-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>

@push('scripts')
<script>
document.querySelectorAll('[data-ex-toggle]').forEach(function (chk) {
    chk.addEventListener('change', function () {
        var card = chk.closest('[data-ex-card]');
        if (!card) return;
        var badge = card.querySelector('[data-ex-badge]');
        card.classList.toggle('is-hidden-card', !chk.checked);
        if (badge) {
            badge.textContent = chk.checked ? 'Visible' : 'Hidden';
            badge.className = chk.checked ? 'bdg ok' : 'bdg wr';
        }
    });
});
</script>
@endpush
@endsection

@extends('nahau-admin.layout')
@section('title', $row->exists ? 'Edit Carousel Slide' : 'Add Carousel Slide')
@section('content')
@php
    $isEdit = $row->exists;
    $kind = old('kind', $row->kind ?: 'book');
    $coverUrl = $row->resolvedCover();
    $selectedHeroTarget = old('hero_target', $row->hero_id ? ('hero:' . $row->hero_id) : ($kind === 'hero' && $row->news_id ? ('news:' . $row->news_id) : ''));
    $selectedStoryId = old('news_id', $kind === 'book' ? $row->news_id : '');
    $selectedColor = old('color', $row->color ?: 'dark');
    $daysVal = old('days', $row->days ?: 7);
    $actionUrl = $isEdit ? route('admin.nahau.update', ['carousel', $row->id]) : route('admin.nahau.store', 'carousel');
@endphp

{{-- Top Studio Header matching My Stories Studio --}}
<div class="card rise" style="padding:14px 20px;margin-bottom:20px;border-radius:12px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap">
    <div style="display:flex;align-items:center;gap:14px">
        <a href="{{ route('admin.nahau.index', 'carousel') }}" class="btn sm sec" style="padding:6px 12px;border-radius:9999px" title="Back to Home carousel">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
        </a>
        <div>
            <span style="font-size:12px;color:var(--mut);text-transform:uppercase;letter-spacing:0.5px;font-weight:700">
                {{ $isEdit ? 'Edit Carousel Slide' : 'Add Carousel Slide' }}
            </span>
            <h3 style="margin:2px 0 0 0;font-size:18px;color:var(--tx)">{{ $isEdit ? ($row->title ?: 'Carousel Slide') : 'New Home Carousel Slide' }}</h3>
        </div>
    </div>

    <div style="display:flex;align-items:center;gap:10px">
        <a href="{{ route('admin.nahau.index', 'carousel') }}" class="btn sm sec" style="padding:8px 22px;border-radius:9999px;font-weight:700">
            Cancel
        </a>
        <button type="button" id="btnTopCarouselSubmit" class="btn sm" style="background:#111827;color:#fff;padding:8px 24px;border-radius:9999px;font-weight:700;display:inline-flex;align-items:center;gap:8px" data-no-spin>
            <span>Submit</span>
        </button>
        <div id="topCarouselSpinner" class="nh-car-submitting" style="display:none">
            <span class="nh-car-ring"></span>
            <span>Submitting…</span>
        </div>
    </div>
</div>

{{-- Studio Card with single Carousel Details tab --}}
<div class="card rise" style="padding:0;overflow:hidden;border-radius:14px;margin-bottom:28px">
    <div class="nx-studio-tabs" style="display:flex;border-bottom:1.5px solid var(--bd);background:var(--hov);padding:0 16px">
        <button type="button" class="nx-studio-tab active" aria-selected="true">
            Carousel Details
        </button>
    </div>

    <div class="nx-studio-body" style="padding:24px 28px">
        @if($errors->any())
            <div style="background:var(--red-bg);color:var(--red);border:1px solid rgba(236,31,0,.22);border-radius:8px;padding:12px 16px;margin-bottom:20px;font-size:13px;font-weight:700">
                {{ $errors->first() }}
            </div>
        @endif

        <form id="carouselStudioForm" method="POST" action="{{ $actionUrl }}" enctype="multipart/form-data">
            @csrf
            @if($isEdit) @method('PUT') @endif

            <div class="nx-studio-grid">
                {{-- Left Column: Cover Image Uploader --}}
                <div class="nx-studio-cover-col">
                    <label for="carCoverFile" style="cursor:pointer;display:block">
                        <div id="carCoverBox" style="width:230px;height:310px;border:2px dashed #D1D5DB;border-radius:10px;background:var(--hov);position:relative;overflow:hidden;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;box-shadow:0 4px 12px rgba(0,0,0,0.06);transition:all .2s ease">
                            @if($coverUrl)
                                <img src="{{ $coverUrl }}" id="carCoverPreview" alt="" style="width:100%;height:100%;object-fit:cover">
                                <div id="carCoverBadge" style="position:absolute;bottom:10px;background:rgba(17,24,39,0.85);color:#fff;padding:6px 14px;border-radius:9999px;font-size:12px;font-weight:700;display:flex;align-items:center;gap:6px">
                                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    Change cover
                                </div>
                            @else
                                <div id="carCoverPlaceholder" style="text-align:center;padding:16px">
                                    <svg viewBox="0 0 24 24" width="46" height="46" fill="none" stroke="#9CA3AF" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:8px">
                                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                        <circle cx="8.5" cy="8.5" r="1.5"/>
                                        <polyline points="21 15 16 10 5 21"/>
                                    </svg>
                                    <b style="display:block;font-size:14px;color:var(--tx)">Add cover image</b>
                                    <span style="font-size:11.5px;color:var(--mut);display:block;margin-top:4px">Optional — falls back to selected story cover</span>
                                </div>
                                <img id="carCoverPreview" src="" alt="" style="display:none;width:100%;height:100%;object-fit:cover">
                            @endif
                        </div>
                    </label>
                    <input type="file" id="carCoverFile" name="image" accept="image/*" style="display:none">
                    @error('image')<span class="err" style="display:block;text-align:center;margin-top:6px">{{ $message }}</span>@enderror
                    <small style="display:block;color:var(--mut);font-size:11.5px;margin-top:8px;text-align:center">
                        Max 4MB (JPG, PNG, WebP)
                    </small>
                </div>

                {{-- Right Column: Carousel Details Fields --}}
                <div class="nx-studio-form-col">
                    <div style="border-bottom:2px solid #F97316;display:inline-block;padding-bottom:6px;margin-bottom:20px">
                        <h4 style="margin:0;font-size:17px;color:var(--tx)">Carousel Details</h4>
                    </div>

                    <div style="display:grid;gap:18px">
                        {{-- Category: Story vs African Hero --}}
                        <div>
                            <label style="font-size:13.5px;font-weight:700;display:block;margin-bottom:8px">Category <span style="color:var(--red)">*</span></label>
                            <div class="seg2">
                                <label class="rd">
                                    <input type="radio" name="kind" value="book" @checked($kind === 'book')>
                                    <span>Story (Fiction &amp; Relationships)</span>
                                </label>
                                <label class="rd">
                                    <input type="radio" name="kind" value="hero" @checked($kind === 'hero')>
                                    <span>African Hero</span>
                                </label>
                            </div>
                            @error('kind')<span class="err">{{ $message }}</span>@enderror
                        </div>

                        {{-- Conditional: All Fiction & Relationships Stories --}}
                        <div id="wrapStorySelect" style="{{ $kind === 'book' ? '' : 'display:none' }}">
                            <label for="carStoryId" style="font-size:13.5px;font-weight:700;display:block;margin-bottom:6px">
                                Select Story (Fiction &amp; Relationships) <span style="color:var(--red)">*</span>
                            </label>
                            <select id="carStoryId" name="news_id" style="width:100%;padding:10px 14px;border:1.5px solid var(--bd);border-radius:8px;background:var(--card);font-size:14px;box-sizing:border-box">
                                <option value="">— Choose a Fiction or Relationships story —</option>
                                @foreach($stories as $st)
                                    <option value="{{ $st['id'] }}" @selected((string) $selectedStoryId === (string) $st['id'])>
                                        {{ $st['label'] }}
                                    </option>
                                @endforeach
                            </select>
                            @error('news_id')<span class="err">{{ $message }}</span>@enderror
                        </div>

                        {{-- Conditional: All African Hero Stories --}}
                        <div id="wrapHeroSelect" style="{{ $kind === 'hero' ? '' : 'display:none' }}">
                            <label for="carHeroTarget" style="font-size:13.5px;font-weight:700;display:block;margin-bottom:6px">
                                Select African Hero Story <span style="color:var(--red)">*</span>
                            </label>
                            <select id="carHeroTarget" name="hero_target" style="width:100%;padding:10px 14px;border:1.5px solid var(--bd);border-radius:8px;background:var(--card);font-size:14px;box-sizing:border-box">
                                <option value="">— Choose an African Hero story —</option>
                                @foreach($heroes as $h)
                                    <option value="{{ $h['key'] }}" @selected((string) $selectedHeroTarget === (string) $h['key'])>
                                        {{ $h['label'] }}
                                    </option>
                                @endforeach
                            </select>
                            @error('hero_target')<span class="err">{{ $message }}</span>@enderror
                        </div>

                        {{-- Title & Kicker --}}
                        <div class="nx-studio-2col">
                            <div>
                                <label for="carHeadline" style="font-size:13.5px;font-weight:700;display:block;margin-bottom:6px">Title</label>
                                <input type="text" id="carHeadline" name="headline" maxlength="160" value="{{ old('headline', $row->headline) }}" placeholder="Leave empty to use the selected title" style="width:100%;padding:10px 14px;border:1.5px solid var(--bd);border-radius:8px;background:var(--card);font-size:14px;box-sizing:border-box">
                                @error('headline')<span class="err">{{ $message }}</span>@enderror
                            </div>

                            <div id="wrapKicker" style="{{ $kind === 'book' ? '' : 'display:none' }}">
                                <label for="carKicker" style="font-size:13.5px;font-weight:700;display:block;margin-bottom:6px">Small label above title</label>
                                <input type="text" id="carKicker" name="kicker" maxlength="60" value="{{ old('kicker', $row->kicker) }}" placeholder="e.g. New book, Featured story" style="width:100%;padding:10px 14px;border:1.5px solid var(--bd);border-radius:8px;background:var(--card);font-size:14px;box-sizing:border-box">
                                @error('kicker')<span class="err">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        {{-- Background Colour Swatches --}}
                        <div>
                            <label style="font-size:13.5px;font-weight:700;display:block;margin-bottom:8px">Background colour</label>
                            <div class="swatches">
                                @foreach($colors as $ck => $cl)
                                    <label class="sw sw-{{ $ck }}">
                                        <input type="radio" name="color" value="{{ $ck }}" @checked($selectedColor === $ck)>
                                        <i></i>
                                        <span>{{ $cl }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('color')<span class="err">{{ $message }}</span>@enderror
                        </div>

                        {{-- Summary (max 320) --}}
                        <div>
                            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:6px">
                                <label for="carSummary" style="font-size:13.5px;font-weight:700">Summary (max 320)</label>
                                <small id="carSummaryCount" style="color:var(--mut);font-size:12px">0 / 320</small>
                            </div>
                            <textarea id="carSummary" name="summary" rows="4" maxlength="320" placeholder="Short compelling teaser shown on the Home carousel slide…" style="width:100%;padding:12px 14px;border:1.5px solid var(--bd);border-radius:8px;background:var(--card);font-size:14px;line-height:1.5;box-sizing:border-box">{{ old('summary', $row->summary) }}</textarea>
                            @error('summary')<span class="err">{{ $message }}</span>@enderror
                        </div>

                        {{-- Days to show on Home (minimum 4) --}}
                        <div style="max-width:300px">
                            <label for="carDays" style="font-size:13.5px;font-weight:700;display:block;margin-bottom:6px">
                                Days to show on Home (minimum 4) <span style="color:var(--red)">*</span>
                            </label>
                            <input type="number" id="carDays" name="days" min="4" max="365" required value="{{ $daysVal }}" style="width:100%;padding:10px 14px;border:1.5px solid var(--bd);border-radius:8px;background:var(--card);font-size:14px;box-sizing:border-box">
                            <small style="color:var(--mut);font-size:12px;display:block;margin-top:4px">
                                You get an alert 2 days before it ends to add days or replace it.
                            </small>
                            @error('days')<span class="err">{{ $message }}</span>@enderror
                        </div>

                        {{-- Bottom Action Row: Cancel + Submit (disappears into loading spinner on click) --}}
                        <div style="display:flex;justify-content:flex-end;align-items:center;gap:12px;margin-top:12px;padding-top:16px;border-top:1px solid var(--bd)">
                            <a href="{{ route('admin.nahau.index', 'carousel') }}" id="btnCarouselCancel" class="btn sec" style="border-radius:9999px">Cancel</a>
                            <button type="submit" id="btnCarouselSubmit" class="btn" style="background:#111827;color:#fff;border-radius:9999px;padding:10px 30px;font-weight:700" data-no-spin>
                                Submit
                            </button>
                            <div id="bottomCarouselSpinner" class="nh-car-submitting" style="display:none" role="status" aria-live="polite">
                                <span class="nh-car-ring"></span>
                                <span>Saving slide…</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
.nx-studio-tab {
    all: unset;
    cursor: pointer;
    padding: 15px 24px;
    font-size: 14.5px;
    font-weight: 700;
    color: var(--mut);
    border-bottom: 3px solid transparent;
}
.nx-studio-tab.active {
    color: #F97316;
    border-bottom-color: #F97316;
}
.nh-car-submitting {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 8px 20px;
    border-radius: 9999px;
    background: var(--hov);
    border: 1px solid var(--bd);
    color: var(--tx);
    font-size: 13.5px;
    font-weight: 700;
}
.nh-car-ring {
    width: 18px;
    height: 18px;
    border: 2.5px solid rgba(56, 116, 255, 0.25);
    border-top-color: var(--pri);
    border-radius: 50%;
    animation: nxSpin .7s linear infinite;
    flex: none;
}
</style>
@endsection
@push('scripts')
<script>
(function () {
    var form = document.getElementById('carouselStudioForm');
    var kindRadios = document.querySelectorAll('input[name="kind"]');
    var wrapStory = document.getElementById('wrapStorySelect');
    var wrapHero = document.getElementById('wrapHeroSelect');
    var wrapKicker = document.getElementById('wrapKicker');
    var selStory = document.getElementById('carStoryId');
    var selHero = document.getElementById('carHeroTarget');

    function syncKind() {
        var checked = document.querySelector('input[name="kind"]:checked');
        var isHero = checked && checked.value === 'hero';
        wrapHero.style.display = isHero ? '' : 'none';
        wrapStory.style.display = isHero ? 'none' : '';
        if (wrapKicker) wrapKicker.style.display = isHero ? 'none' : '';
        if (selHero) selHero.required = isHero;
        if (selStory) selStory.required = !isHero;
    }
    kindRadios.forEach(function (r) { r.addEventListener('change', syncKind); });
    syncKind();

    // Live cover preview
    var coverFile = document.getElementById('carCoverFile');
    var coverPrev = document.getElementById('carCoverPreview');
    var coverPh = document.getElementById('carCoverPlaceholder');
    if (coverFile && coverPrev) {
        coverFile.addEventListener('change', function (e) {
            var f = e.target.files && e.target.files[0];
            if (!f) return;
            var reader = new FileReader();
            reader.onload = function (ev) {
                coverPrev.src = ev.target.result;
                coverPrev.style.display = 'block';
                if (coverPh) coverPh.style.display = 'none';
            };
            reader.readAsDataURL(f);
        });
    }

    // Live summary counter
    var sum = document.getElementById('carSummary');
    var cnt = document.getElementById('carSummaryCount');
    if (sum && cnt) {
        var upd = function () {
            cnt.textContent = sum.value.length + ' / 320';
            cnt.style.color = sum.value.length > 320 ? 'var(--red)' : 'var(--mut)';
        };
        sum.addEventListener('input', upd);
        upd();
    }

    // Top Submit triggers native form submit
    var btnTop = document.getElementById('btnTopCarouselSubmit');
    var btnBottom = document.getElementById('btnCarouselSubmit');
    var topSpin = document.getElementById('topCarouselSpinner');
    var botSpin = document.getElementById('bottomCarouselSpinner');
    var cancelBtn = document.getElementById('btnCarouselCancel');

    if (btnTop && form) {
        btnTop.addEventListener('click', function () {
            form.requestSubmit();
        });
    }

    // On submit: Submit buttons disappear and loading spinners appear cleanly
    if (form) {
        var submitted = false;
        form.addEventListener('submit', function (e) {
            if (submitted) {
                e.preventDefault();
                return;
            }
            submitted = true;
            if (btnBottom) btnBottom.style.display = 'none';
            if (btnTop) btnTop.style.display = 'none';
            if (botSpin) botSpin.style.display = 'inline-flex';
            if (topSpin) topSpin.style.display = 'inline-flex';
            if (cancelBtn) cancelBtn.style.pointerEvents = 'none';
        });
    }
})();
</script>
@endpush

@extends('nahau-admin.layout')
@section('title', 'Write for Us')
@section('content')
@php
    use App\Nahau\Icons;
@endphp

<div class="ph rise">
    <div>
        <h2>Write for Us</h2>
        <p>Manage the intro banner (above "Send us your story"), "What we publish" cards, and "How it works" step cards.</p>
    </div>
    <div class="sp"></div>
    <a class="btn sec" href="{{ nroute('write') }}" target="_blank" rel="noopener">{!! Icons::svg('eye', 'sm') !!}Preview Write for Us</a>
</div>

{{-- Clean Tab Navigation --}}
<style>.se-card-f .fg{display:flex;flex-direction:column;gap:5px}.se-card-f .fg label{margin:0;font-size:12.5px;font-weight:700;color:var(--mut)}.se-card-f .fg input,.se-card-f .fg textarea{width:100%;box-sizing:border-box;border:1px solid var(--bd);border-radius:8px;padding:8px 11px;font:inherit;font-size:13.5px;background:var(--bg);color:var(--fg)}</style>
<div class="rise" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:18px">
    <a href="{{ route('sectioneditor.write.index', ['tab' => 'intro']) }}" class="btn {{ $tab === 'intro' ? '' : 'sec' }}">
        Intro Banner (Before Submit Button)
    </a>
    <a href="{{ route('sectioneditor.write.index', ['tab' => 'publish']) }}" class="btn {{ $tab === 'publish' ? '' : 'sec' }}">
        What We Publish ({{ count($publishCards) }} cards)
    </a>
    <a href="{{ route('sectioneditor.write.index', ['tab' => 'steps']) }}" class="btn {{ $tab === 'steps' ? '' : 'sec' }}">
        How It Works ({{ count($stepsCards) }} steps)
    </a>
</div>

{{-- TAB 1: INTRO BANNER (Before "Send us your story" button) --}}
@if($tab === 'intro')
<div class="card rise">
    <div class="sechd" style="margin-bottom:14px">
        <div>
            <h4>Write for Us — Opening Banner</h4>
            <p class="sub-t">Displayed at the top of the Write for Us page right above the "Send us your story" button.</p>
        </div>
    </div>

    <form method="post" action="{{ route('sectioneditor.write.intro.update') }}" class="f">
        @csrf @method('PUT')

        <div class="row2">
            <div class="fg">
                <label for="eyebrow">Small Label (Eyebrow) *</label>
                <input id="eyebrow" name="eyebrow" type="text" value="{{ old('eyebrow', $intro['eyebrow']) }}" required>
                @error('eyebrow')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="fg">
                <label for="cta_label">Button Label *</label>
                <input id="cta_label" name="cta_label" type="text" value="{{ old('cta_label', $intro['cta_label']) }}" required>
                @error('cta_label')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="fg">
            <label for="headline">Main Heading *</label>
            <input id="headline" name="headline" type="text" value="{{ old('headline', $intro['headline']) }}" required>
            @error('headline')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="fg">
            <label for="paragraph_1">First Paragraph *</label>
            <textarea id="paragraph_1" name="paragraph_1" rows="4" required>{{ old('paragraph_1', $intro['paragraph_1']) }}</textarea>
            @error('paragraph_1')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div class="fg">
            <label for="paragraph_2">Second Paragraph</label>
            <textarea id="paragraph_2" name="paragraph_2" rows="4">{{ old('paragraph_2', $intro['paragraph_2']) }}</textarea>
            @error('paragraph_2')<div class="err">{{ $message }}</div>@enderror
        </div>

        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:14px">
            <button type="submit" class="btn" data-busy>{!! Icons::svg('check') !!}Save Intro Content</button>
        </div>
    </form>
</div>
@endif

{{-- TAB 2: WHAT WE PUBLISH CARDS --}}
@if($tab === 'publish')
<div class="card rise" style="margin-bottom:20px;border:1.5px solid var(--pri)">
    <div class="sechd" style="margin-bottom:14px">
        <div>
            <h4>Add New "What we publish" Card</h4>
            <p class="sub-t">Add a new category/topic card with title, description, and optional recommended length.</p>
        </div>
    </div>
    <form method="post" action="{{ route('sectioneditor.write.publish.store') }}" class="f">
        @csrf
        <div class="row2">
            <div class="fg">
                <label for="pub_title">Card Title *</label>
                <input id="pub_title" name="title" type="text" required placeholder="e.g. Culture &amp; Heritage">
            </div>
            <div class="fg">
                <label for="pub_length">Word Count / Length (optional)</label>
                <input id="pub_length" name="length" type="text" placeholder="e.g. 800–2,000 words">
            </div>
        </div>
        <div class="fg">
            <label for="pub_content">Card Description *</label>
            <textarea id="pub_content" name="content" rows="3" required placeholder="Describe what kind of stories readers and writers should submit…"></textarea>
        </div>
        <div style="display:flex;justify-content:flex-end;margin-top:10px">
            <button type="submit" class="btn" data-busy>{!! Icons::svg('plus') !!}Add Publish Card</button>
        </div>
    </form>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(310px,1fr));gap:16px" class="rise">
    @foreach($publishCards as $idx => $card)
        <div class="card" style="display:flex;flex-direction:column;gap:10px">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                <span class="bdg ok">Card #{{ $idx + 1 }}</span>
                <form method="post" action="{{ route('sectioneditor.write.publish.destroy', $card['id']) }}" onsubmit="return confirm('Delete this card from What we publish?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn sm dng ico" title="Delete card" aria-label="Delete {{ $card['title'] }}">
                        {!! Icons::svg('trash', 'sm') !!}
                    </button>
                </form>
            </div>
            <form method="post" action="{{ route('sectioneditor.write.publish.update', $card['id']) }}" class="se-card-f" style="display:flex;flex-direction:column;gap:10px;flex:1">
                @csrf @method('PUT')
                <div class="fg" style="margin:0">
                    <label>Title *</label>
                    <input name="title" type="text" value="{{ $card['title'] }}" required>
                </div>
                <div class="fg" style="margin:0;flex:1">
                    <label>Description *</label>
                    <textarea name="content" rows="4" required>{{ $card['content'] }}</textarea>
                </div>
                <div class="fg" style="margin:0">
                    <label>Length / Word Count</label>
                    <input name="length" type="text" value="{{ $card['length'] ?? '' }}" placeholder="e.g. 800–2,500 words">
                </div>
                <div style="display:flex;justify-content:flex-end;margin-top:4px">
                    <button type="submit" class="btn sm" data-busy>{!! Icons::svg('check', 'sm') !!}Save Card</button>
                </div>
            </form>
        </div>
    @endforeach
</div>
@endif

{{-- TAB 3: HOW IT WORKS STEP CARDS --}}
@if($tab === 'steps')
<div class="card rise" style="margin-bottom:20px;border:1.5px solid var(--pri)">
    <div class="sechd" style="margin-bottom:14px">
        <div>
            <h4>Add New "How it works" Step Card</h4>
            <p class="sub-t">Every card you add appears automatically as a numbered step on the Write for Us page.</p>
        </div>
    </div>
    <form method="post" action="{{ route('sectioneditor.write.steps.store') }}" class="f">
        @csrf
        <div class="fg">
            <label for="step_title">Step Title *</label>
            <input id="step_title" name="title" type="text" required placeholder="e.g. Share &amp; Grow">
        </div>
        <div class="fg">
            <label for="step_content">Step Details *</label>
            <textarea id="step_content" name="content" rows="3" required placeholder="Explain what happens at this stage…"></textarea>
        </div>
        <div style="display:flex;justify-content:flex-end;margin-top:10px">
            <button type="submit" class="btn" data-busy>{!! Icons::svg('plus') !!}Add Step Card</button>
        </div>
    </form>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(310px,1fr));gap:16px" class="rise">
    @foreach($stepsCards as $idx => $step)
        <div class="card" style="display:flex;flex-direction:column;gap:10px">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                <span class="bdg ok">Step {{ $idx + 1 }}</span>
                <form method="post" action="{{ route('sectioneditor.write.steps.destroy', $step['id']) }}" onsubmit="return confirm('Delete this step from How it works?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn sm dng ico" title="Delete step" aria-label="Delete {{ $step['title'] }}">
                        {!! Icons::svg('trash', 'sm') !!}
                    </button>
                </form>
            </div>
            <form method="post" action="{{ route('sectioneditor.write.steps.update', $step['id']) }}" class="se-card-f" style="display:flex;flex-direction:column;gap:10px;flex:1">
                @csrf @method('PUT')
                <div class="fg" style="margin:0">
                    <label>Step Title *</label>
                    <input name="title" type="text" value="{{ $step['title'] }}" required>
                </div>
                <div class="fg" style="margin:0;flex:1">
                    <label>Step Details *</label>
                    <textarea name="content" rows="4" required>{{ $step['content'] }}</textarea>
                </div>
                <div style="display:flex;justify-content:flex-end;margin-top:4px">
                    <button type="submit" class="btn sm" data-busy>{!! Icons::svg('check', 'sm') !!}Save Step</button>
                </div>
            </form>
        </div>
    @endforeach
</div>
@endif
@endsection

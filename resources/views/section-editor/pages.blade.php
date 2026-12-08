@extends('nahau-admin.layout')
@section('title', 'Policy Pages')
@section('content')
@php
    use App\Nahau\Icons;
@endphp

<div class="ph rise">
    <div>
        <h2>Policy Pages</h2>
        <p>Edit Privacy notice, Terms of use, Copyright, and other legal/policy pages shown on Nahau Africa.</p>
    </div>
    <div class="sp"></div>
    <div class="tools">
        <input type="search" id="tf" placeholder="Search pages…" aria-label="Search pages">
        <a class="btn" href="{{ route('sectioneditor.pages.create') }}">{!! Icons::svg('plus') !!}Add Policy Page</a>
    </div>
</div>

<div class="card rise">
@if($rows->isEmpty())
    <div class="empty"><b>No policy pages found.</b></div>
@else
    <div class="tw">
        <table id="tt">
            <thead>
                <tr>
                    <th>Page Title</th>
                    <th>Slug</th>
                    <th>Visibility</th>
                    <th>Updated</th>
                    <th style="text-align:right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $r)
                    @php
                        $isVisible = (int) ($r->visible ?? 1) === 1;
                        $previewUrl = match($r->slug) {
                            'privacy' => nroute('privacy'),
                            'terms' => nroute('terms'),
                            'copyright' => nroute('copyright'),
                            'editorial-standards' => nroute('standards'),
                            default => nroute('policy', ['page' => $r->slug]),
                        };
                        $isCore = in_array($r->slug, ['privacy', 'terms', 'copyright'], true);
                    @endphp
                    <tr>
                        <td>
                            <div class="t">{{ $r->title_en ?: ucfirst(str_replace('-', ' ', $r->slug)) }}</div>
                            @if($r->title_sw && $r->title_sw !== $r->title_en)
                                <div class="s">{{ $r->title_sw }}</div>
                            @endif
                        </td>
                        <td><code>{{ $r->slug }}</code></td>
                        <td><span class="bdg {{ $isVisible ? 'ok' : '' }}">{{ $isVisible ? 'Visible' : 'Hidden' }}</span></td>
                        <td>{{ $r->updated_at ? $r->updated_at->format('d M Y') : '—' }}</td>
                        <td>
                            <div class="act">
                                <a class="btn sm soft ico" href="{{ $previewUrl }}" target="_blank" rel="noopener" title="Preview live page" aria-label="Preview {{ $r->title_en }}">
                                    {!! Icons::svg('eye', 'sm') !!}
                                </a>
                                <a class="btn sm sec" href="{{ route('sectioneditor.pages.edit', $r->id) }}">
                                    {!! Icons::svg('edit', 'sm') !!}Edit
                                </a>
                                @unless($isCore)
                                    <form method="post" action="{{ route('sectioneditor.pages.destroy', $r->id) }}" onsubmit="return confirm('Delete this policy page?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn sm dng ico" title="Delete page" aria-label="Delete {{ $r->title_en }}">
                                            {!! Icons::svg('trash', 'sm') !!}
                                        </button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($rows->hasPages())
        <div class="pgn">
            @foreach($rows->getUrlRange(1, $rows->lastPage()) as $p => $url)
                @if($p == $rows->currentPage())
                    <span class="on">{{ $p }}</span>
                @else
                    <a href="{{ $url }}">{{ $p }}</a>
                @endif
            @endforeach
        </div>
    @endif
@endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    var f = document.getElementById('tf'), t = document.getElementById('tt');
    if (!f || !t) return;
    f.addEventListener('input', function () {
        var q = f.value.toLowerCase();
        t.querySelectorAll('tbody tr').forEach(function (r) {
            r.style.display = r.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
        });
    });
})();
</script>
@endpush

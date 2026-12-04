@extends($studioLayout ?? 'nahau-account.layout')
@section('title', $series->title ?: 'Story Studio')
@section('content')
@php
    use App\Nahau\Icons;
    $rPrefix = $studioPrefix ?? 'account.story';
    $mineRoute = $studioMineRoute ?? 'account.mine';
    $coverUrl = $series->cover ? media_url($series->cover) : null;
    $authorName = $author->name;
    $isNew = ($series->title === 'Untitled Story');
@endphp

{{-- Loading Overlay with Opacity for Smooth Transitions --}}
<div id="studioLoadingOverlay" style="display:none;position:fixed;inset:0;background:rgba(255,255,255,0.75);backdrop-filter:blur(3px);z-index:99999;align-items:center;justify-content:center;flex-direction:column;gap:12px">
    <div class="studio-spin"></div>
    <span style="font-weight:700;font-size:15px;color:#111827" id="studioLoadingText">Saving & Loading...</span>
</div>

{{-- Top Wattpad-Style Studio Header --}}
<div class="card rise" style="padding:14px 20px;margin-bottom:20px;border-radius:12px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap">
    <div style="display:flex;align-items:center;gap:14px">
        <a href="{{ route($mineRoute) }}" class="btn sm sec" style="padding:6px 12px;border-radius:9999px" title="Back to My Stories">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
        </a>
        <div>
            <span style="font-size:12px;color:var(--mut);text-transform:uppercase;letter-spacing:0.5px;font-weight:700">
                {{ $isNew ? 'Add Story Info' : 'Edit Story Details' }}
            </span>
            <h3 style="margin:2px 0 0 0;font-size:18px;color:var(--fg, #111827)">{{ $series->title }}</h3>
        </div>
    </div>

    <div style="display:flex;align-items:center;gap:10px">
        <a href="{{ route($mineRoute) }}" class="btn sm sec" style="padding:8px 22px;border-radius:9999px;font-weight:700">
            Cancel
        </a>
        <button type="button" id="btnTopSaveContinue" class="btn sm" style="background:#111827;color:#fff;padding:8px 24px;border-radius:9999px;font-weight:700;display:inline-flex;align-items:center;gap:8px">
            <span>Save & Continue</span>
        </button>
    </div>
</div>

{{-- 3 Main Studio Tabs --}}
<div class="card rise" style="padding:0;overflow:hidden;border-radius:14px;margin-bottom:28px">
    <div class="nx-studio-tabs" style="display:flex;border-bottom:1.5px solid var(--border-col, #E5E7EB);background:var(--hov, #FAFAFA);padding:0 16px">
        <button type="button" class="nx-studio-tab {{ $activeTab === 'details' ? 'active' : '' }}" data-tab="details">
            1. Story Details
        </button>
        <button type="button" class="nx-studio-tab {{ $activeTab === 'contents' ? 'active' : '' }}" data-tab="contents">
            2. Story Content
        </button>
        <button type="button" class="nx-studio-tab {{ $activeTab === 'publish' ? 'active' : '' }}" data-tab="publish">
            3. Publish
        </button>
    </div>

    <div class="nx-studio-body" style="padding:24px 28px">
        {{-- ================================================================= --}}
        {{-- TAB 1: STORY DETAILS                                              --}}
        {{-- ================================================================= --}}
        <div class="studio-pane {{ $activeTab === 'details' ? 'active' : '' }}" id="pane-details">
            <form id="formStoryDetails" method="post" action="{{ route($rPrefix . '.saveDetails') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="id" value="{{ $series->id }}">

                <div class="nx-studio-grid">
                    {{-- Left Column: Book Cover Box --}}
                    <div class="nx-studio-cover-col">
                        <label for="coverFile" style="cursor:pointer;display:block">
                            <div id="coverBoxWrap" style="width:230px;height:330px;border:2px dashed #D1D5DB;border-radius:10px;background:#F9FAFB;position:relative;overflow:hidden;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;box-shadow:0 4px 12px rgba(0,0,0,0.06);transition:all .2s ease">
                                @if($coverUrl)
                                    <img src="{{ $coverUrl }}" id="coverImgPreview" alt="{{ $series->title }}" style="width:100%;height:100%;object-fit:cover">
                                    <div style="position:absolute;bottom:10px;background:rgba(17,24,39,0.85);color:#fff;padding:6px 14px;border-radius:9999px;font-size:12px;font-weight:700;display:flex;align-items:center;gap:6px">
                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                        Change cover
                                    </div>
                                @else
                                    <div id="coverPlaceholder" style="text-align:center;padding:16px">
                                        <svg viewBox="0 0 24 24" width="48" height="48" fill="none" stroke="#9CA3AF" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:8px">
                                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                            <circle cx="8.5" cy="8.5" r="1.5"/>
                                            <polyline points="21 15 16 10 5 21"/>
                                        </svg>
                                        <b style="display:block;font-size:14px;color:#374151">Add a cover</b>
                                        <span style="font-size:11.5px;color:#6B7280;display:block;margin-top:4px">Upload front cover image</span>
                                    </div>
                                    <img id="coverImgPreview" src="" alt="" style="display:none;width:100%;height:100%;object-fit:cover">
                                @endif
                            </div>
                        </label>
                        <input type="file" id="coverFile" name="cover" accept="image/*" style="display:none">
                        <small style="display:block;color:var(--mut);font-size:11.5px;margin-top:8px;text-align:center">
                            Recommended ratio: 2:3 (e.g. 600 × 900 px)
                        </small>
                    </div>

                    {{-- Right Column: Story Form Fields --}}
                    <div class="nx-studio-form-col">
                        <div style="border-bottom:2px solid #F97316;display:inline-block;padding-bottom:6px;margin-bottom:20px">
                            <h4 style="margin:0;font-size:17px;color:#111827">Story Details</h4>
                        </div>

                        <div style="display:grid;gap:18px">
                            {{-- Title --}}
                            <div>
                                <label for="stTitle" style="font-size:13.5px;font-weight:700;display:block;margin-bottom:6px">Title <span style="color:var(--pri)">*</span></label>
                                <input type="text" id="stTitle" name="title" value="{{ old('title', $series->title === 'Untitled Story' ? '' : $series->title) }}" placeholder="Untitled Story" required style="width:100%;padding:10px 14px;border:1.5px solid var(--border-col, #D1D5DB);border-radius:8px;font-size:15px;box-sizing:border-box">
                            </div>

                            {{-- Description --}}
                            <div>
                                <label for="stDesc" style="font-size:13.5px;font-weight:700;display:block;margin-bottom:6px">Description <span style="color:var(--pri)">*</span></label>
                                <textarea id="stDesc" name="description" rows="5" placeholder="Write a captivating summary for your readers..." required style="width:100%;padding:12px 14px;border:1.5px solid var(--border-col, #D1D5DB);border-radius:8px;font-size:14px;line-height:1.5;box-sizing:border-box">{{ old('description', $series->description) }}</textarea>
                                <small style="color:var(--mut);font-size:12px">This description will appear on the book's home and summary section.</small>
                            </div>

                            {{-- Language & Story Type --}}
                            <div class="nx-studio-2col">
                                <div>
                                    <label for="stLang" style="font-size:13.5px;font-weight:700;display:block;margin-bottom:6px">Language <span style="color:var(--pri)">*</span></label>
                                    <select id="stLang" name="language" style="width:100%;padding:10px 14px;border:1.5px solid var(--border-col, #D1D5DB);border-radius:8px;box-sizing:border-box">
                                        <option value="en" @selected(($series->language ?: 'en') === 'en')>English</option>
                                        <option value="sw" @selected(($series->language ?: '') === 'sw')>Kiswahili</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="stType" style="font-size:13.5px;font-weight:700;display:block;margin-bottom:6px">Story Type <span style="color:var(--pri)">*</span></label>
                                    <select id="stType" name="story_type" style="width:100%;padding:10px 14px;border:1.5px solid var(--border-col, #D1D5DB);border-radius:8px;box-sizing:border-box">
                                        <option value="fiction" @selected(($series->story_type ?: 'fiction') === 'fiction')>Fiction</option>
                                        <option value="relationships" @selected(($series->story_type ?: '') === 'relationships')>Relationships</option>
                                        <option value="african-heroes" @selected(($series->story_type ?: '') === 'african-heroes')>African Heroes</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Single Genre Select: Grouped by Story Type (Fiction, Relationships, African Heroes) --}}
                            <div>
                                <label for="stGenre" style="font-size:13.5px;font-weight:700;display:block;margin-bottom:6px">Genre <span style="color:var(--pri)">*</span></label>
                                <select id="stGenre" name="genre" style="width:100%;padding:10px 14px;border:1.5px solid var(--border-col, #D1D5DB);border-radius:8px;box-sizing:border-box" required>
                                    <option value="">Select genre</option>
                                    @if(is_array($genres))
                                        @foreach($genres as $group => $list)
                                            <optgroup label="{{ ucfirst($group) }}" data-type="{{ $group }}">
                                                @foreach($list as $g)
                                                    <option value="{{ $g }}" data-type="{{ $group }}" @selected(strcasecmp($series->genre ?? '', $g) === 0)>{{ $g }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    @endif
                                </select>
                            </div>

                            {{-- Copyright & Rating --}}
                            <div class="nx-studio-2col">
                                <div>
                                    <label for="stCopy" style="font-size:13.5px;font-weight:700;display:block;margin-bottom:6px">Copyright <span style="color:var(--pri)">*</span></label>
                                    <select id="stCopy" name="copyright" style="width:100%;padding:10px 14px;border:1.5px solid var(--border-col, #D1D5DB);border-radius:8px">
                                        @foreach($copyrights as $cpKey => $cpDesc)
                                            <option value="{{ $cpKey }}" data-desc="{{ $cpDesc }}" @selected(($series->copyright ?: 'All Rights Reserved') === $cpKey)>{{ $cpKey }}</option>
                                        @endforeach
                                    </select>
                                    <small id="copyDescText" style="display:block;color:var(--mut);font-size:12px;margin-top:4px">
                                        {{ $copyrights[$series->copyright ?: 'All Rights Reserved'] ?? 'You do not allow your work to be used or adapted in any way without your permission.' }}
                                    </small>
                                </div>

                                <div>
                                    <label for="stRating" style="font-size:13.5px;font-weight:700;display:block;margin-bottom:6px">Rating <span style="color:var(--pri)">*</span></label>
                                    <select id="stRating" name="rating" style="width:100%;padding:10px 14px;border:1.5px solid var(--border-col, #D1D5DB);border-radius:8px">
                                        <option value="general" @selected(($series->rating ?: 'general') === 'general')>General Audience</option>
                                        <option value="mature" @selected($series->rating === 'mature')>Mature (18+)</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Bottom Step Action --}}
                            <div style="display:flex;justify-content:flex-end;gap:12px;margin-top:14px;padding-top:16px;border-top:1px solid var(--border-col, #E5E7EB)">
                                <a href="{{ route($mineRoute) }}" class="btn sec" style="border-radius:9999px">Cancel</a>
                                <button type="submit" class="btn" style="background:#111827;color:#fff;border-radius:9999px;padding:10px 28px;font-weight:700">
                                    Save & Continue →
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        {{-- ================================================================= --}}
        {{-- TAB 2: STORY CONTENT (TABLE OF CONTENTS)                          --}}
        {{-- ================================================================= --}}
        <div class="studio-pane {{ $activeTab === 'contents' ? 'active' : '' }}" id="pane-contents">
            <div class="nx-studio-grid">
                {{-- Left: Cover & View as reader button --}}
                <div class="nx-studio-cover-col">
                    <div style="width:230px;height:330px;border-radius:10px;background:#F3F4F6;position:relative;overflow:hidden;box-shadow:0 4px 14px rgba(0,0,0,0.1)">
                        @if($coverUrl)
                            <img src="{{ $coverUrl }}" alt="{{ $series->title }}" style="width:100%;height:100%;object-fit:cover">
                        @else
                            <div style="display:grid;place-items:center;height:100%;font-size:16px;font-weight:700;color:#6B7280;text-align:center;padding:16px">
                                <div>
                                    <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.8" style="margin-bottom:6px"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                                    <div>{{ $series->title }}</div>
                                </div>
                            </div>
                        @endif

                        {{-- Edit Cover Pencil overlay on bottom left --}}
                        <button type="button" class="btn sm" onclick="switchStudioTab('details')" style="position:absolute;bottom:10px;left:10px;width:34px;height:34px;border-radius:50%;padding:0;display:grid;place-items:center;background:#0D9488;color:#fff;border:none;box-shadow:0 2px 6px rgba(0,0,0,0.25)" title="Edit Story Details">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        </button>
                    </div>

                    {{-- View as reader button below cover --}}
                    <div style="margin-top:14px;width:230px">
                        <a href="{{ route($rPrefix . '.readerPreview', $series->id) }}" target="_blank" class="btn" style="width:100%;background:#F97316;color:#fff;border-radius:8px;padding:10px 16px;font-weight:700;display:flex;align-items:center;justify-content:center;gap:8px;box-shadow:0 2px 8px rgba(249,115,22,0.3)">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <span>View as reader</span>
                        </a>
                    </div>
                </div>

                {{-- Right: Content & Parts List --}}
                <div class="nx-studio-form-col">
                    {{-- Sub-tabs --}}
                    <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1.5px solid var(--border-col, #E5E7EB);padding-bottom:12px;margin-bottom:20px;flex-wrap:wrap;gap:12px">
                        <div style="display:flex;gap:20px">
                            <span style="font-weight:700;font-size:15px;color:#F97316;border-bottom:2.5px solid #F97316;padding-bottom:12px;margin-bottom:-13px">
                                Table of Contents ({{ $chapters->count() }})
                            </span>
                        </div>

                        {{-- New Part Button --}}
                        <form method="post" action="{{ route($rPrefix . '.partCreate', $series->id) }}">
                            @csrf
                            <button type="submit" class="btn sm" style="background:#F97316;color:#fff;border-radius:9999px;padding:8px 22px;font-weight:700;display:inline-flex;align-items:center;gap:6px">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                <span>New Part</span>
                            </button>
                        </form>
                    </div>

                    {{-- Chapters / Parts List --}}
                    @if($chapters->isEmpty())
                        <div style="text-align:center;padding:48px 16px;background:var(--hov, #FAFAFA);border-radius:10px;border:1px dashed var(--border-col, #D1D5DB)">
                            <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="#9CA3AF" stroke-width="1.8" style="margin-bottom:8px"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            <h4 style="font-size:16px;color:#111827;margin:0 0 6px 0">No parts yet</h4>
                            <p style="font-size:13px;color:var(--mut);margin:0 0 16px 0">Add your first part/chapter to begin writing this story.</p>
                            <form method="post" action="{{ route($rPrefix . '.partCreate', $series->id) }}">
                                @csrf
                                <button type="submit" class="btn sm" style="background:#F97316;color:#fff;border-radius:9999px;padding:8px 22px;font-weight:700">
                                    + Add Chapter One
                                </button>
                            </form>
                        </div>
                    @else
                        <div style="display:flex;flex-direction:column;gap:10px">
                            @foreach($chapters as $c)
                                @php
                                    $isPub = ($c->status == 1);
                                    $partViews = (int) ($c->viewers ?? 0);
                                    $partStars = \App\Models\NahauFavorite::where('news_id', $c->id)->count();
                                    $partComments = \App\Models\Newscomment::where('news_id', $c->id)->count();
                                    $cDate = $c->published_at ? \Illuminate\Support\Carbon::parse($c->published_at)->format('M d, Y') : ($c->updated_at ? $c->updated_at->format('M d, Y') : now()->format('M d, Y'));
                                @endphp
                                <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border:1.5px solid var(--border-col, #E5E7EB);border-radius:10px;background:var(--card-bg, #fff);gap:14px;transition:border-color .2s">
                                    {{-- Handle & Title --}}
                                    <div style="display:flex;align-items:center;gap:16px;min-width:0;flex:1">
                                        <span style="color:#9CA3AF;font-size:18px;cursor:grab" title="Drag to reorder">
                                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                                        </span>

                                        <div style="min-width:0;flex:1">
                                            <a href="{{ route($rPrefix . '.partWrite', [$series->id, $c->id]) }}" style="font-size:15px;font-weight:700;color:var(--fg, #111827);text-decoration:none;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                                                {{ $c->title }}
                                            </a>
                                            <span style="font-size:12px;color:var(--mut)">
                                                <b style="color:{{ $isPub ? '#16A34A' : '#D97706' }}">{{ $isPub ? 'Published' : 'Draft' }}</b> - {{ $cDate }}
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Real Telemetry Stats: Views, Stars, Comments --}}
                                    <div style="display:flex;align-items:center;gap:18px;font-size:13px;color:var(--mut);flex-shrink:0">
                                        @if($isPub)
                                            <span style="display:flex;align-items:center;gap:5px" title="Reads">
                                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                <span>{{ $partViews }}</span>
                                            </span>
                                            <span style="display:flex;align-items:center;gap:5px" title="Votes">
                                                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" stroke="currentColor" stroke-width="1" style="color:#F59E0B"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                                <span>{{ $partStars }}</span>
                                            </span>
                                            <span style="display:flex;align-items:center;gap:5px" title="Comments">
                                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                                <span>{{ $partComments }}</span>
                                            </span>
                                        @else
                                            <span style="font-size:12px;color:#9CA3AF">no stats available</span>
                                        @endif
                                    </div>

                                    {{-- Actions: Edit & More Menu --}}
                                    <div style="display:flex;align-items:center;gap:8px;flex-shrink:0">
                                        <a href="{{ route($rPrefix . '.partWrite', [$series->id, $c->id]) }}" class="btn sm soft" style="font-weight:700">
                                            Edit
                                        </a>

                                        <div style="position:relative" class="part-actions-dropdown-wrap">
                                            <button type="button" class="btn sm sec btn-part-more" style="width:34px;height:34px;padding:0;display:grid;place-items:center;border-radius:6px">
                                                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/><circle cx="5" cy="12" r="2"/></svg>
                                            </button>
                                            <div class="part-menu-pop" style="display:none;position:absolute;right:0;top:38px;background:#fff;border:1px solid #E5E7EB;border-radius:8px;box-shadow:0 6px 18px rgba(0,0,0,0.12);width:160px;z-index:100;overflow:hidden">
                                                <a href="{{ route($rPrefix . '.readerPreview', [$series->id, $c->id]) }}" target="_blank" style="display:flex;align-items:center;gap:8px;padding:10px 14px;color:#111827;text-decoration:none;font-size:13px;font-weight:600;border-bottom:1px solid #F3F4F6">
                                                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                    View as reader
                                                </a>
                                                <form method="post" action="{{ route($rPrefix . '.partDelete', $c->id) }}" id="formDeletePart-{{ $c->id }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" onclick="confirmDeletePart('formDeletePart-{{ $c->id }}', '{{ addslashes($c->title) }}')" style="width:100%;text-align:left;background:none;border:none;padding:10px 14px;color:#DC2626;font-size:13px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:8px">
                                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                                        Delete Part
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- TAB 3: PUBLISH                                                    --}}
        {{-- ================================================================= --}}
        <div class="studio-pane {{ $activeTab === 'publish' ? 'active' : '' }}" id="pane-publish">
            <div style="max-width:760px;margin:0 auto">
                <div style="border-bottom:2px solid #F97316;display:inline-block;padding-bottom:6px;margin-bottom:20px">
                    <h4 style="margin:0;font-size:18px;color:#111827">Story Lifecycle & Publishing</h4>
                </div>
                <p class="sub-t" style="margin-bottom:24px">
                    Choose whether this story is ongoing with more chapters coming, or if it is completed. You can publish parts anytime.
                </p>

                <div class="card" style="background:#F9FAFB;border:1.5px solid #E5E7EB;border-radius:12px;padding:22px;margin-bottom:24px">
                    <h5 style="margin:0 0 14px 0;font-size:15px;color:#111827">Story Progression State</h5>
                    
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                        <label style="border:2px solid {{ $series->progression === 'ongoing' ? 'var(--pri, #E60000)' : '#E5E7EB' }};background:#fff;border-radius:10px;padding:16px;cursor:pointer;display:flex;align-items:flex-start;gap:12px">
                            <input type="radio" name="progression_choice" value="ongoing" @checked($series->progression === 'ongoing') style="margin-top:3px;accent-color:var(--pri)">
                            <div>
                                <b style="font-size:14.5px;color:#111827;display:block">Ongoing Story</b>
                                <span style="font-size:12.5px;color:var(--mut);line-height:1.4;display:block;margin-top:2px">
                                    Story is currently in progress. You can add and publish new chapters whenever you are ready.
                                </span>
                            </div>
                        </label>

                        <label style="border:2px solid {{ $series->progression === 'completed' ? 'var(--pri, #E60000)' : '#E5E7EB' }};background:#fff;border-radius:10px;padding:16px;cursor:pointer;display:flex;align-items:flex-start;gap:12px">
                            <input type="radio" name="progression_choice" value="completed" @checked($series->progression === 'completed') style="margin-top:3px;accent-color:var(--pri)">
                            <div>
                                <b style="font-size:14.5px;color:#111827;display:block">Complete Story</b>
                                <span style="font-size:12.5px;color:var(--mut);line-height:1.4;display:block;margin-top:2px">
                                    Story is fully written and completed. Readers will see that all parts are available.
                                </span>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Publication Info --}}
                <div class="card" style="border:1.5px solid #E5E7EB;border-radius:12px;padding:22px;margin-bottom:24px">
                    <h5 style="margin:0 0 10px 0;font-size:15px;color:#111827">Publication Status</h5>
                    
                    @if($series->published_at)
                        <div style="display:flex;align-items:center;gap:12px;padding:12px 16px;background:#ECFDF5;border:1px solid #A7F3D0;border-radius:8px;color:#065F46">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                            <div>
                                <b>Published on: {{ $series->published_at->format('M d, Y · h:i A') }}</b>
                                <span style="display:block;font-size:12.5px">({{ $series->published_at->diffForHumans() }})</span>
                            </div>
                        </div>
                    @else
                        <div style="padding:12px 16px;background:#FFFBEB;border:1px solid #FDE68A;border-radius:8px;color:#92400E;display:flex;align-items:center;gap:12px">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            <div>
                                <b>Draft - Not yet published</b>
                                <span style="display:block;font-size:12px">Clicking Publish below will make published parts live to readers with the current timestamp.</span>
                            </div>
                        </div>
                    @endif

                    @if($chapters->where('status', 0)->isNotEmpty())
                        <div style="margin-top:16px">
                            <label style="font-size:13.5px;font-weight:700;display:block;margin-bottom:8px">Draft Chapters ready to publish:</label>
                            @foreach($chapters->where('status', 0) as $dc)
                                <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border:1px solid #E5E7EB;border-radius:8px;margin-bottom:8px">
                                    <b>{{ $dc->title }}</b>
                                    <form method="post" action="{{ route($rPrefix . '.partPublish', $dc->id) }}">
                                        @csrf
                                        <button type="submit" class="btn sm" style="background:#111827;color:#fff;border-radius:9999px;padding:6px 18px;font-weight:700">
                                            Publish this chapter
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Live Reader Preview Box --}}
                <div style="text-align:center">
                    <a href="{{ route($rPrefix . '.readerPreview', $series->id) }}" target="_blank" class="btn" style="background:#F97316;color:#fff;padding:12px 32px;border-radius:9999px;font-weight:700;box-shadow:0 4px 12px rgba(249,115,22,0.3);display:inline-flex;align-items:center;gap:8px">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <span>Preview Story as Reader</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Styles for 3-Tab Studio & Center Loading Spinner --}}
<style>
.nx-studio-tab {
    all: unset;
    cursor: pointer;
    padding: 16px 24px;
    font-size: 14.5px;
    font-weight: 700;
    color: #4B5563;
    border-bottom: 3px solid transparent;
    transition: all .2s ease;
}
.nx-studio-tab:hover {
    color: #111827;
}
.nx-studio-tab.active {
    color: #F97316;
    border-bottom-color: #F97316;
    background: transparent;
}
.studio-pane {
    display: none;
}
.studio-pane.active {
    display: block;
}

/* Center loading spinner with opacity */
.studio-spin {
    width: 44px;
    height: 44px;
    border: 4px solid rgba(17, 24, 39, 0.15);
    border-top-color: #F97316;
    border-radius: 50%;
    animation: studioSpin .75s linear infinite;
}
@keyframes studioSpin {
    to { transform: rotate(360deg); }
}
</style>

{{-- Client-Side Tab Switching & Live Image Preview --}}
@push('scripts')
<script>
function showStudioLoader(msg) {
    const overlay = document.getElementById('studioLoadingOverlay');
    const txt = document.getElementById('studioLoadingText');
    if (txt && msg) txt.textContent = msg;
    if (overlay) {
        overlay.style.display = 'flex';
        overlay.style.opacity = '0';
        overlay.style.transition = 'opacity .25s ease';
        setTimeout(() => overlay.style.opacity = '1', 10);
    }
}
function hideStudioLoader() {
    const overlay = document.getElementById('studioLoadingOverlay');
    if (overlay) {
        overlay.style.opacity = '0';
        setTimeout(() => overlay.style.display = 'none', 250);
    }
}

function switchStudioTab(tabName) {
    showStudioLoader('Switching tab...');
    setTimeout(() => {
        document.querySelectorAll('.nx-studio-tab').forEach(t => {
            t.classList.toggle('active', t.getAttribute('data-tab') === tabName);
        });
        document.querySelectorAll('.studio-pane').forEach(p => {
            p.classList.toggle('active', p.id === 'pane-' + tabName);
        });
        const url = new URL(window.location);
        url.searchParams.set('tab', tabName);
        window.history.replaceState({}, '', url);
        hideStudioLoader();
    }, 280);
}

window.confirmDeletePart = function(formId, partTitle) {
    const form = document.getElementById(formId);
    if (!form) return;
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Delete Part?',
            text: 'Are you sure you want to delete "' + (partTitle || 'this part') + '"? This action cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#DC2626',
            cancelButtonColor: '#6B7280',
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                const overlay = document.getElementById('studioLoadingOverlay');
                const text = document.getElementById('studioLoadingText');
                if (overlay) {
                    if (text) text.textContent = 'Deleting Part...';
                    overlay.style.display = 'flex';
                }
                form.submit();
            }
        });
    } else {
        if (confirm('Are you sure you want to delete this part?')) {
            form.submit();
        }
    }
};

document.addEventListener('DOMContentLoaded', function() {
    // 0. Dynamic Genre Filtering based on Story Type
    const stType = document.getElementById('stType');
    const stGenre = document.getElementById('stGenre');
    if (stType && stGenre) {
        function filterGenres() {
            const selectedType = stType.value || 'fiction';
            const optgroups = stGenre.querySelectorAll('optgroup');
            optgroups.forEach(og => {
                const isMatch = (og.getAttribute('data-type') === selectedType);
                og.style.display = isMatch ? '' : 'none';
                og.disabled = !isMatch;
                og.querySelectorAll('option').forEach(opt => opt.disabled = !isMatch);
            });
            const selectedOpt = stGenre.options[stGenre.selectedIndex];
            if (!selectedOpt || selectedOpt.disabled || selectedOpt.getAttribute('data-type') !== selectedType) {
                const firstValid = stGenre.querySelector(`optgroup[data-type="${selectedType}"] option`);
                if (firstValid) firstValid.selected = true;
            }
        }
        stType.addEventListener('change', filterGenres);
        filterGenres();
    }

    // 1. Tab Click
    document.querySelectorAll('.nx-studio-tab').forEach(t => {
        t.addEventListener('click', function() {
            switchStudioTab(this.getAttribute('data-tab'));
        });
    });

    // 2. Cover image live preview
    const coverFile = document.getElementById('coverFile');
    const coverBoxWrap = document.getElementById('coverBoxWrap');
    const coverImgPreview = document.getElementById('coverImgPreview');
    const coverPlaceholder = document.getElementById('coverPlaceholder');

    if (coverFile) {
        coverFile.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(evt) {
                    if (coverImgPreview) {
                        coverImgPreview.src = evt.target.result;
                        coverImgPreview.style.display = 'block';
                    }
                    if (coverPlaceholder) {
                        coverPlaceholder.style.display = 'none';
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // 3. Copyright choice text update
    const stCopy = document.getElementById('stCopy');
    const copyDescText = document.getElementById('copyDescText');
    if (stCopy && copyDescText) {
        stCopy.addEventListener('change', function() {
            const opt = this.options[this.selectedIndex];
            copyDescText.textContent = opt.getAttribute('data-desc') || '';
        });
    }

    // 4. Form Submit with center loading overlay
    const formStoryDetails = document.getElementById('formStoryDetails');
    if (formStoryDetails) {
        formStoryDetails.addEventListener('submit', function() {
            showStudioLoader('Saving story details...');
        });
    }

    // Top Save & Continue button submits the details form if on details tab, or moves to next tab
    const btnTopSaveContinue = document.getElementById('btnTopSaveContinue');
    if (btnTopSaveContinue) {
        btnTopSaveContinue.addEventListener('click', function() {
            const activePane = document.querySelector('.studio-pane.active');
            if (activePane && activePane.id === 'pane-details') {
                if (formStoryDetails) {
                    formStoryDetails.requestSubmit();
                }
            } else if (activePane && activePane.id === 'pane-contents') {
                switchStudioTab('publish');
            } else {
                window.location.href = '{{ route($mineRoute) }}';
            }
        });
    }

    // 5. Part More dropdown toggle
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-part-more');
        if (btn) {
            e.stopPropagation();
            const wrap = btn.closest('.part-actions-dropdown-wrap');
            const pop = wrap.querySelector('.part-menu-pop');
            const isShown = pop.style.display === 'block';
            document.querySelectorAll('.part-menu-pop').forEach(p => p.style.display = 'none');
            pop.style.display = isShown ? 'none' : 'block';
        } else {
            document.querySelectorAll('.part-menu-pop').forEach(p => p.style.display = 'none');
        }
    });
});
</script>
@endpush
@endsection

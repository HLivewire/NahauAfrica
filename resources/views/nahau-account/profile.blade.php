@extends('nahau-account.layout')
@section('title', 'Author Profile')
@section('content')
@php
    use App\Nahau\Icons;
    $authorSlug = $author->slug ?? 'me';
    $authorPublicUrl = nroute('author', ['slug' => $authorSlug]);
    $avatarUrl = $u->photo ? media_url($u->photo) : ($author->photo ? media_url($author->photo) : null);
    $bannerUrl = $u->cover ? media_url($u->cover) : ($author->cover ? media_url($author->cover) : asset('frontend/img/about/01.jpg'));
    $initials = strtoupper(mb_substr($u->first_name ?: 'A', 0, 1) . mb_substr($u->last_name ?? '', 0, 1)) ?: 'A';
    $featuredIds = [];
    if (!empty($u->featured_stories)) {
        $decoded = json_decode($u->featured_stories, true);
        $featuredIds = is_array($decoded) ? $decoded : explode(',', $u->featured_stories);
    }
@endphp

{{-- Page Header --}}
<div class="ph rise">
    <div>
        <h2>Author Profile</h2>
        <p>Customize your public author page, cover banner, biography, and track your followers.</p>
    </div>
    <div class="sp"></div>
    <a href="{{ $authorPublicUrl }}" target="_blank" class="btn sec" style="border-radius:9999px;display:inline-flex;align-items:center;gap:6px" title="View public profile">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
        <span>View Public Profile ↗</span>
    </a>
</div>

@if(session('ok'))
    <div class="card rise" style="background:#ECFDF5;border:1px solid #10B981;color:#065F46;padding:14px 18px;margin-bottom:20px;border-radius:10px;display:flex;align-items:center;gap:10px">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
        <b>{{ session('ok') }}</b>
    </div>
@endif

@if($errors->any())
    <div class="card rise" style="background:#FEF2F2;border:1px solid #EF4444;color:#B91C1C;padding:14px 18px;margin-bottom:20px;border-radius:10px">
        <b style="display:flex;align-items:center;gap:8px">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span>Please check the following errors:</span>
        </b>
        <ul style="margin:8px 0 0 24px;padding:0">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form class="rise" id="profileForm" method="post" action="{{ route('account.profile.save') }}" enctype="multipart/form-data" style="margin-bottom:28px">
    @csrf
    <input type="hidden" name="reading_goal" value="{{ old('reading_goal', $u->reading_goal ?: 15) }}">

    {{-- Premium Visual Banner & Avatar Showcase --}}
    <div class="card" style="padding:0;overflow:hidden;border-radius:14px;margin-bottom:24px;border:1px solid var(--border-col, #E5E7EB)">
        {{-- Banner Preview Container --}}
        <div class="nh-prof-banner-preview" id="bannerPreviewWrap" style="position:relative;height:220px;background:linear-gradient(rgba(15,23,42,0.5), rgba(15,23,42,0.7)), url('{{ $bannerUrl }}') center/cover no-repeat, #1e293b">
            <div style="position:absolute;top:16px;right:16px">
                <label for="coverInput" class="btn sm" style="background:rgba(15,23,42,0.75);color:#fff;backdrop-filter:blur(4px);cursor:pointer;display:inline-flex;align-items:center;gap:6px;border:1px solid rgba(255,255,255,0.25);border-radius:9999px">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                    <span>Change Cover Banner</span>
                </label>
                <input type="file" id="coverInput" name="cover" accept="image/*" style="display:none">
            </div>
            <div style="position:absolute;bottom:10px;right:16px;color:rgba(255,255,255,0.8);font-size:11.5px">
                Recommended: 1600 × 500 px (JPEG, PNG, WebP)
            </div>
        </div>

        {{-- Avatar & Identity Overlay Bar --}}
        <div style="padding:0 24px 20px;display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-top:-50px;position:relative;z-index:2">
            <div style="display:flex;align-items:flex-end;gap:18px">
                {{-- Circular Avatar with live preview --}}
                <div style="position:relative;width:104px;height:104px;border-radius:50%;border:4px solid var(--card-bg, #fff);background:#1f2937;box-shadow:0 4px 12px rgba(0,0,0,0.15);overflow:hidden;flex-shrink:0" id="avatarPreviewWrap">
                    @if($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="{{ $u->first_name }}" id="avatarImgPreview" style="width:100%;height:100%;object-fit:cover">
                    @else
                        <div id="avatarInitialsPreview" style="width:100%;height:100%;display:grid;place-items:center;color:#fff;font-size:32px;font-weight:800;background:linear-gradient(135deg, #E60000, #990000)">
                            {{ $initials }}
                        </div>
                    @endif
                    <label for="photoInput" style="position:absolute;inset:0;background:rgba(0,0,0,0.45);display:none;align-items:center;justify-content:center;color:#fff;cursor:pointer;font-size:12px;font-weight:700" id="avatarHoverOverlay">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    </label>
                </div>
                <div style="margin-bottom:6px">
                    <label for="photoInput" class="btn sm sec" style="cursor:pointer;display:inline-flex;align-items:center;gap:6px;border-radius:9999px">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                        <span>Upload Profile Photo</span>
                    </label>
                    <input type="file" id="photoInput" name="photo" accept="image/*" style="display:none">
                    <div style="font-size:11.5px;color:var(--mut);margin-top:3px">Recommended: 400 × 400 px</div>
                </div>
            </div>

            {{-- Joined Date Showcase --}}
            <div style="margin-bottom:6px;background:var(--hov, #f3f4f6);border:1px solid var(--border-col, #e5e7eb);padding:8px 16px;border-radius:9999px;display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--pri)">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                    <line x1="16" y1="2" x2="16" y2="6"/>
                    <line x1="8" y1="2" x2="8" y2="6"/>
                    <line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
                <span><b>Member Since:</b> {{ $u->created_at ? $u->created_at->format('F d, Y') : now()->format('F d, Y') }}</span>
            </div>
        </div>
    </div>

    {{-- Main Profile Edit Form Fields --}}
    <div class="card" style="margin-bottom:24px;border-radius:14px">
        <h4 style="margin-bottom:16px;display:flex;align-items:center;gap:8px">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Personal Information & About Me</span>
        </h4>

        <div class="rform">
            <div>
                <label for="fn">First Name <span style="color:var(--pri)">*</span></label>
                <input id="fn" name="first_name" value="{{ old('first_name', $u->first_name) }}" required>
                @error('first_name')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="ln">Last Name</label>
                <input id="ln" name="last_name" value="{{ old('last_name', $u->last_name) }}">
                @error('last_name')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="em">Email Address (Read-only)</label>
                <input id="em" value="{{ $u->email }}" disabled style="opacity:0.75;cursor:not-allowed">
            </div>
            <div>
                <label for="country">Country <span style="color:var(--pri)">*</span></label>
                <select id="country" name="country" required style="width:100%">
                    @php $selCountry = old('country', $u->country ?: ($author->country ?: 'Tanzania')); @endphp
                    @foreach($countries as $c)
                        <option value="{{ $c }}" @selected($selCountry === $c)>{{ $c }}</option>
                    @endforeach
                </select>
                @error('country')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="ph">Phone Number</label>
                <input id="ph" name="phone" value="{{ old('phone', $u->phone) }}" placeholder="+255 ...">
            </div>
            <div>
                <label for="lg">Preferred Language</label>
                <select id="lg" name="lang">
                    <option value="en" @selected(($u->lang ?? 'en') === 'en')>English</option>
                    <option value="sw" @selected(($u->lang ?? 'en') === 'sw')>Kiswahili</option>
                </select>
            </div>
            <div class="full">
                <label for="bio">About Me (Author Biography)</label>
                <textarea id="bio" name="bio" rows="4" placeholder="Write a captivating summary about yourself, your author journey, and the themes you love to explore..." style="width:100%;line-height:1.5">{{ old('bio', $u->bio ?: $author->bio) }}</textarea>
                <small style="color:var(--mut)">This summary will be displayed under the "About Me" section on your public author page.</small>
            </div>
        </div>
    </div>

    {{-- Showcase Published Stories on Profile --}}
    @if(isset($myPublishedStories) && $myPublishedStories->isNotEmpty())
    <div class="card" style="margin-bottom:24px;border-radius:14px">
        <h4 style="margin-bottom:6px;display:flex;align-items:center;gap:8px">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            <span>Feature Published Stories on Your Profile</span>
        </h4>
        <p class="sub-t" style="margin-bottom:14px">Select the published stories you would like readers to see showcased on your author page.</p>

        <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(260px, 1fr));gap:12px">
            @foreach($myPublishedStories as $st)
                @php
                    $isFeatured = in_array((string)$st->id, array_map('strval', $featuredIds), true);
                    $cImg = nimage($st);
                @endphp
                <label style="display:flex;align-items:center;gap:12px;padding:10px 14px;background:var(--card-bg, #fff);border:1.5px solid {{ $isFeatured ? 'var(--pri)' : 'var(--border-col, #E5E7EB)' }};border-radius:10px;cursor:pointer;transition:border-color .2s">
                    <input type="checkbox" name="featured_stories[]" value="{{ $st->id }}" @checked($isFeatured) style="accent-color:var(--pri);width:17px;height:17px">
                    @if($cImg)
                        <img src="{{ $cImg }}" alt="" style="width:36px;height:48px;object-fit:cover;border-radius:4px">
                    @else
                        <div style="width:36px;height:48px;background:#e5e7eb;border-radius:4px;display:grid;place-items:center;color:#9CA3AF">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                        </div>
                    @endif
                    <div style="min-width:0;flex:1">
                        <b style="font-size:13.5px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $st->title }}</b>
                        <small style="color:var(--mut)">{{ number_format((int)($st->viewers ?? 0)) }} views</small>
                    </div>
                </label>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Save Profile Action Button with Dual-Theme Smooth Spinner --}}
    <div style="display:flex;align-items:center;gap:16px;margin-top:16px">
        <button type="submit" class="btn lg" id="btnSaveProfile" style="min-width:200px;display:inline-flex;align-items:center;justify-content:center;gap:10px;position:relative;background:#111827;color:#fff;border-radius:9999px;font-weight:700">
            <span class="btn-lbl">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                <span>Save Changes</span>
            </span>
            <span class="prof-spinner" style="display:none"></span>
        </button>
        <span id="saveNotice" style="font-size:13px;color:var(--mut);display:none">Saving your profile...</span>
    </div>
</form>

{{-- Following Showcase: All Users You Follow (Moved from Dashboard to Profile) --}}
<div class="card rise" id="following" style="margin-bottom:24px;border-radius:14px">
    <div class="sechd">
        <div>
            <h4>Following ({{ isset($followingAuthors) ? $followingAuthors->count() : 0 }})</h4>
            <p class="sub-t">All authors and users you follow on Nahau Africa.</p>
        </div>
        <div class="sp"></div>
        <span class="tag o" style="font-size:13px;padding:4px 12px;font-weight:700">{{ isset($followingAuthors) ? $followingAuthors->count() : 0 }} Following</span>
    </div>

    @if(!isset($followingAuthors) || $followingAuthors->isEmpty())
        <div style="text-align:center;padding:34px 16px;background:var(--hov, #f9fafb);border-radius:10px;border:1px dashed var(--border-col, #d1d5db)">
            <div style="width:52px;height:52px;border-radius:50%;background:#F3F4F6;color:#6B7280;display:grid;place-items:center;margin:0 auto 12px">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
            <h4 style="font-size:15.5px;margin:0 0 6px 0;color:var(--fg, #111827)">Not following anyone yet</h4>
            <p style="font-size:13px;color:var(--mut);margin:0 auto;max-width:420px;line-height:1.5">
                Follow authors while reading their stories and everyone you follow will appear right here on your profile.
            </p>
        </div>
    @else
        <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(260px, 1fr));gap:14px;margin-top:12px">
            @foreach($followingAuthors as $fa)
                @php
                    $faPhoto = $fa->display_photo ?? ($fa->photo ? media_url($fa->photo) : null);
                    $faInit = strtoupper(mb_substr($fa->name ?: 'A', 0, 1));
                    $faUrl = $fa->slug ? nroute('author', ['slug' => $fa->slug]) : '#';
                @endphp
                <div style="border:1px solid var(--border-col, #e5e7eb);border-radius:12px;padding:14px;background:var(--card-bg, #fff);display:flex;flex-direction:column;gap:12px">
                    <div style="display:flex;align-items:center;gap:12px">
                        <div style="width:44px;height:44px;border-radius:50%;overflow:hidden;background:linear-gradient(135deg, #111827, #374151);color:#fff;display:grid;place-items:center;font-weight:800;font-size:16px;flex-shrink:0">
                            @if($faPhoto)
                                <img src="{{ $faPhoto }}" alt="{{ $fa->name }}" style="width:100%;height:100%;object-fit:cover">
                            @else
                                {{ $faInit }}
                            @endif
                        </div>
                        <div style="min-width:0;flex:1">
                            <b style="font-size:14px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--fg, #111827)">{{ $fa->name }}</b>
                            <small style="color:var(--mut);display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ '@' . $fa->slug }} · {{ $fa->stories_count ?? 0 }} {{ trans_choice('{1} story|[2,*] stories', $fa->stories_count ?? 0) }}</small>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;margin-top:auto">
                        <a href="{{ $faUrl }}" target="_blank" class="btn sm sec" style="flex:1;border-radius:9999px;text-align:center;font-size:12px">View Profile ↗</a>
                        <form method="post" action="{{ route('account.follows.toggle', $fa->id) }}">
                            @csrf
                            <button class="btn sm sec" type="submit" style="border-radius:9999px;font-size:12px" title="Unfollow {{ $fa->name }}">Following ✓</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- Followers Showcase --}}
<div class="card rise" id="followers" style="margin-bottom:24px;border-radius:14px">
    <div class="sechd">
        <div>
            <h4>People Following You ({{ $followers->count() }})</h4>
            <p class="sub-t">Readers and authors who follow your creative publications.</p>
        </div>
        <div class="sp"></div>
        <span class="tag g" style="font-size:13px;padding:4px 12px;font-weight:700">{{ $followers->count() }} Followers</span>
    </div>

    @if($followers->isEmpty())
        <div style="text-align:center;padding:34px 16px;background:var(--hov, #f9fafb);border-radius:10px;border:1px dashed var(--border-col, #d1d5db)">
            <div style="width:52px;height:52px;border-radius:50%;background:#F3F4F6;color:#6B7280;display:grid;place-items:center;margin:0 auto 12px">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
            <h4 style="font-size:15.5px;margin:0 0 6px 0;color:var(--fg, #111827)">No followers yet</h4>
            <p style="font-size:13px;color:var(--mut);margin:0 auto;max-width:440px;line-height:1.5">
                Start publishing captivating chapters and novels to grow your readership and audience on Nahau Africa!
            </p>
        </div>
    @else
        <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(220px, 1fr));gap:12px;margin-top:10px">
            @foreach($followers as $flw)
                @php
                    $mUser = $flw->maanuser;
                    $flwName = $mUser ? trim(($mUser->first_name ?? '') . ' ' . ($mUser->last_name ?? '')) ?: $mUser->email : 'Reader';
                    $flwInit = strtoupper(mb_substr($flwName, 0, 1));
                    $flwPhoto = ($mUser && $mUser->photo) ? media_url($mUser->photo) : null;
                @endphp
                <div style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid var(--border-col, #e5e7eb);border-radius:8px;background:var(--card-bg, #fff)">
                    <div style="width:38px;height:38px;border-radius:50%;overflow:hidden;background:linear-gradient(135deg, #374151, #111827);color:#fff;display:grid;place-items:center;font-weight:700;font-size:14px;flex-shrink:0">
                        @if($flwPhoto)
                            <img src="{{ $flwPhoto }}" alt="{{ $flwName }}" style="width:100%;height:100%;object-fit:cover">
                        @else
                            {{ $flwInit }}
                        @endif
                    </div>
                    <div style="min-width:0;flex:1">
                        <b style="font-size:13px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $flwName }}</b>
                        <small style="color:var(--mut)">{{ $flw->created_at?->diffForHumans() }}</small>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- Change Password Section --}}
<form class="card rise" method="post" action="{{ route('account.password') }}" style="border-radius:14px">
    @csrf
    <h4 style="margin-bottom:12px;display:flex;align-items:center;gap:8px">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        <span>Change Password</span>
    </h4>
    <div class="rform">
        <div class="full">
            <label for="cp">Current Password</label>
            <div class="prof-pass-wrap">
                <input id="cp" type="password" name="current" required autocomplete="current-password">
                <button type="button" class="prof-eye-btn" data-prof-eye aria-label="Show password" aria-pressed="false">
                    <svg class="eye-on" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3.2"/></svg>
                    <svg class="eye-off" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9.9 5.7A9.7 9.7 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-3.2 4M6.1 7.4A15.6 15.6 0 0 0 2.5 12S6 18.5 12 18.5a9.6 9.6 0 0 0 4-.9"/><path d="M9.9 9.9a3.2 3.2 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg>
                </button>
            </div>
            @error('current')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label for="np">New Password</label>
            <div class="prof-pass-wrap">
                <input id="np" type="password" name="password" minlength="8" required autocomplete="new-password">
                <button type="button" class="prof-eye-btn" data-prof-eye aria-label="Show password" aria-pressed="false">
                    <svg class="eye-on" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3.2"/></svg>
                    <svg class="eye-off" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9.9 5.7A9.7 9.7 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-3.2 4M6.1 7.4A15.6 15.6 0 0 0 2.5 12S6 18.5 12 18.5a9.6 9.6 0 0 0 4-.9"/><path d="M9.9 9.9a3.2 3.2 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg>
                </button>
            </div>
            @error('password')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label for="np2">Confirm New Password</label>
            <div class="prof-pass-wrap">
                <input id="np2" type="password" name="password_confirmation" required autocomplete="new-password">
                <button type="button" class="prof-eye-btn" data-prof-eye aria-label="Show password" aria-pressed="false">
                    <svg class="eye-on" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3.2"/></svg>
                    <svg class="eye-off" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9.9 5.7A9.7 9.7 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-3.2 4M6.1 7.4A15.6 15.6 0 0 0 2.5 12S6 18.5 12 18.5a9.6 9.6 0 0 0 4-.9"/><path d="M9.9 9.9a3.2 3.2 0 0 0 4.2 4.2"/><path d="M3 3l18 18"/></svg>
                </button>
            </div>
        </div>
    </div>
    <div style="margin-top:16px">
        <button class="btn" type="submit" style="background:#111827;color:#fff;border-radius:9999px;font-weight:700">Update Password</button>
    </div>
</form>

{{-- Styles for Live Image Previews & Spinner (Supports Dark and Light Modes) --}}
<style>
/* Smooth Spinner visible in both dark and light theme */
.prof-spinner {
    width: 18px;
    height: 18px;
    border: 2.5px solid rgba(255, 255, 255, 0.35);
    border-top-color: #ffffff;
    border-radius: 50%;
    animation: profSpin .7s linear infinite;
    display: inline-block;
}
[data-theme="light"] .prof-spinner {
    border-color: rgba(255, 255, 255, 0.35);
    border-top-color: #ffffff;
}
@keyframes profSpin {
    to { transform: rotate(360deg); }
}

#avatarPreviewWrap:hover #avatarHoverOverlay {
    display: flex !important;
}
.prof-pass-wrap { position: relative; }
.prof-pass-wrap input { padding-right: 44px !important; }
.prof-eye-btn { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); width: 34px; height: 34px; border: 0; border-radius: 8px; background: transparent; color: #6B7280; display: flex; align-items: center; justify-content: center; cursor: pointer; }
.prof-eye-btn:hover { color: #E60000; background: rgba(230,0,0,.07); }
.prof-eye-btn .eye-off { display: none; }
.prof-eye-btn[aria-pressed="true"] .eye-on { display: none; }
.prof-eye-btn[aria-pressed="true"] .eye-off { display: block; color: #E60000; }
</style>

{{-- Client-side Real-Time Image Preview & Submit Spinner --}}
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('[data-prof-eye]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var inp = btn.parentNode && btn.parentNode.querySelector('input');
            if (!inp) return;
            var show = inp.type === 'password';
            inp.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            inp.focus();
        });
    });
    // 1. Live Preview for Cover / Banner Image
    const coverInput = document.getElementById('coverInput');
    const bannerPreviewWrap = document.getElementById('bannerPreviewWrap');
    if (coverInput && bannerPreviewWrap) {
        coverInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(evt) {
                    bannerPreviewWrap.style.backgroundImage = "linear-gradient(rgba(15,23,42,0.5), rgba(15,23,42,0.7)), url('" + evt.target.result + "')";
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // 2. Live Preview for Photo / Avatar Image
    const photoInput = document.getElementById('photoInput');
    const avatarPreviewWrap = document.getElementById('avatarPreviewWrap');
    if (photoInput && avatarPreviewWrap) {
        photoInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(evt) {
                    let img = document.getElementById('avatarImgPreview');
                    const initials = document.getElementById('avatarInitialsPreview');
                    if (initials) initials.style.display = 'none';
                    if (!img) {
                        img = document.createElement('img');
                        img.id = 'avatarImgPreview';
                        img.style.cssText = 'width:100%;height:100%;object-fit:cover';
                        avatarPreviewWrap.appendChild(img);
                    }
                    img.src = evt.target.result;
                    img.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // 3. Form Submit with Smooth Spinner (visible in dark and white mode)
    const profileForm = document.getElementById('profileForm');
    const btnSave = document.getElementById('btnSaveProfile');
    const saveNotice = document.getElementById('saveNotice');
    if (profileForm && btnSave) {
        let isSubmitting = false;
        profileForm.addEventListener('submit', function(e) {
            if (isSubmitting) {
                e.preventDefault();
                return;
            }
            isSubmitting = true;
            const spinner = btnSave.querySelector('.prof-spinner');
            const lbl = btnSave.querySelector('.btn-lbl');
            if (spinner) spinner.style.display = 'inline-block';
            if (lbl) lbl.style.opacity = '0.7';
            btnSave.style.opacity = '0.85';
            btnSave.style.cursor = 'wait';
            if (saveNotice) saveNotice.style.display = 'inline';
        });
    }
});
</script>
@endpush
@endsection

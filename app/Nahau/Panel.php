<?php

namespace App\Nahau;

use App\Models\User;

/**
 * NahauAfrica admin panel: role mapping and menu.
 * Letters: A Administrator, E Editor-in-Chief, S Section editor, T Translator, C Contributor.
 */
class Panel
{
    public const ROLES = [
        'A' => ['Administrator', ['super-admin', 'admin']],
        'E' => ['Editor-in-Chief', ['editor']],
        'S' => ['Section editor', ['section-editor']],
        'T' => ['Translator', ['translator']],
        'W' => ['Contributor (Author)', ['contributor', 'author', 'writer', 'reporter']],
        'C' => ['Contributor (Author)', ['contributor', 'author', 'writer', 'reporter']],
    ];

    /** Role slug => user_type kept in sync for the legacy admin pages. */
    public const USER_TYPE = ['super-admin' => '4', 'admin' => '3', 'editor' => '2', 'section-editor' => '2', 'translator' => '2', 'author' => '0', 'writer' => '0', 'contributor' => '0'];

    public static function letter(?User $u = null): ?string
    {
        $u = $u ?: auth()->user();
        if (! $u) {
            return null;
        }
        foreach (['A', 'E', 'S', 'T', 'W'] as $l) {
            foreach (self::ROLES[$l][1] as $slug) {
                if ($u->hasRole($slug)) {
                    return $l;
                }
            }
        }

        if (isset($u->user_type)) {
            $ut = (int) $u->user_type;
            if ($ut >= 3 || $ut === 1) {
                return 'A';
            }
            if ($ut === 2) {
                return 'E';
            }
            if ($ut === 0) {
                return 'W';
            }
        }

        return 'A';
    }

    public static function roleName(?User $u = null): string
    {
        $l = self::letter($u);

        return $l ? self::ROLES[$l][0] : 'Staff';
    }

    public static function isAdmin(?User $u = null): bool
    {
        return self::letter($u) === 'A';
    }

    public static function isEditorInChief(?User $u = null): bool
    {
        return self::letter($u) === 'E';
    }

    public static function isSectionEditor(?User $u = null): bool
    {
        return self::letter($u) === 'S';
    }

    public static function isTranslator(?User $u = null): bool
    {
        return self::letter($u) === 'T';
    }

    public static function homeRoute(?User $u = null): string
    {
        if (self::isSectionEditor($u)) {
            return route('sectioneditor.dashboard');
        }
        if (self::isTranslator($u)) {
            return route('translator.dashboard');
        }
        if (self::isEditorInChief($u)) {
            return route('editor.dashboard');
        }

        return route('admin.dashboard');
    }

    /** Which roles may open a Nahau resource screen. */
    public const RES = [
        'authors' => 'AEW', 'series' => 'AEW', 'heroes' => 'AE', 'carousel' => 'AE', 'opportunities' => 'AES', 'submissions' => 'AEW',
        'messages' => 'AEW', 'opportunity-submissions' => 'AE', 'reviews' => 'AE', 'subscribers' => 'A', 'pages' => 'AS', 'team' => 'AS', 'stories' => 'AETW', 'story' => 'W',
    ];

    public static function canRes(string $res, ?User $u = null): bool
    {
        $l = self::letter($u);

        return $l && str_contains(self::RES[$res] ?? 'A', $l);
    }

    /** Menu: [icon, label, [children]] or [icon, label, url, letters]. Child: [label, url, letters, key]. */
    public static function nav(): array
    {
        $l = self::letter();

        // Dedicated Section Editor workspace under /sectioneditor/* (NO story creation)
        if ($l === 'S') {
            $uid = (int) auth()->id();
            $seUnread = $uid ? \App\Http\Controllers\SectionEditor\SectionEditorController::unreadNotificationsCount($uid) : 0;

            return [
                ['section' => 'Home'],
                ['icon' => 'home', 'label' => 'Dashboard', 'url' => route('sectioneditor.dashboard'), 'key' => 'se-dashboard'],
                ['section' => 'Stories'],
                ['icon' => 'book', 'label' => 'New Story Chapters', 'url' => route('sectioneditor.newchapters.edit'), 'key' => 'se-newchapters'],
                ['icon' => 'bell', 'label' => 'Notifications', 'url' => route('sectioneditor.notifications.index'), 'key' => 'se-notifications', 'badge' => $seUnread],
                ['section' => 'Jobs'],
                ['icon' => 'briefcase', 'label' => 'Opportunities', 'url' => route('sectioneditor.opportunities.index'), 'key' => 'se-opportunities'],
                ['section' => 'Audience'],
                ['icon' => 'mail', 'label' => 'Subscribers', 'url' => route('sectioneditor.subscribers.index'), 'key' => 'se-subscribers'],
                ['section' => 'Site'],
                ['icon' => 'globe', 'label' => 'Site', 'kids' => [
                    ['Explore Sections', route('sectioneditor.explore.edit'), 'S', 'se-explore'],
                    ['Policy pages', route('sectioneditor.pages.index'), 'S', 'se-pages'],
                    ['Our Team', route('sectioneditor.team.index'), 'S', 'se-team'],
                    ['Contact Us', route('sectioneditor.contact.edit'), 'S', 'se-contact'],
                    ['Mission & Vision', route('sectioneditor.mission.edit'), 'S', 'se-mission'],
                    ['What We Stand For', route('sectioneditor.standfor.index'), 'S', 'se-standfor'],
                    ['Editorial Standards', route('sectioneditor.standards.edit'), 'S', 'se-standards'],
                    ['Write for Us', route('sectioneditor.write.index'), 'S', 'se-write'],
                ], 'badge' => null],
            ];
        }

        // Dedicated Translator workspace under /translator/*
        if ($l === 'T') {
            $uid = auth()->id();
            $unreadNotes = $uid ? \App\Http\Controllers\Translator\TranslatorController::unreadNotificationsCount((int) $uid) : 0;

            return [
                ['section' => 'Home'],
                ['icon' => 'home', 'label' => 'Dashboard', 'url' => route('translator.dashboard'), 'key' => 'tr-dashboard'],
                ['section' => 'Translation & Audio'],
                ['icon' => 'book', 'label' => 'Stories', 'kids' => [
                    ['All Stories', route('translator.stories.index'), 'T', 'tr-stories'],
                ], 'badge' => null],
                ['icon' => 'bell', 'label' => 'Notifications', 'url' => route('translator.notifications.index'), 'key' => 'tr-notifications', 'badge' => $unreadNotes],
            ];
        }

        $isEic = $l === 'E';
        $n = fn ($r) => route($isEic ? 'editor.nahau.index' : 'admin.nahau.index', $r);
        $unreadMsgs = \App\Models\NahauMessage::where('status', 'new')
            ->when(\Illuminate\Support\Facades\Schema::hasColumn('nahau_messages', 'viewed_at'), fn ($q) => $q->whereNull('viewed_at'))
            ->when(\Illuminate\Support\Facades\Schema::hasColumn('nahau_messages', 'is_spam'), fn ($q) => $q->where('is_spam', false))
            ->count();
        $new = \App\Models\NahauSubmission::where('status', 'new')->count()
            + $unreadMsgs
            + \App\Models\NahauOpportunitySubmission::where('status', 'new')->count();

        $tree = [
            ['s' => 'Home'],
            ['home', 'Dashboard', [
                ['Overview', route('admin.dashboard'), 'A', 'dashboard'],
                ['Content Analytics', route('admin.analytics', 'content'), 'A', 'an-content'],
                ['Reader Engagement', route('admin.analytics', 'readers'), 'A', 'an-readers'],
                ['Authors & Contributors', route('admin.analytics', 'authors'), 'A', 'an-authors'],
                ['Translation & Audio', route('admin.analytics', 'translation'), 'A', 'an-translation'],
                ['Subscriber & Newsletter', route('admin.analytics', 'subscribers'), 'A', 'an-subscribers'],
                ['Inquiries Analytics', route('admin.analytics', 'inquiries'), 'A', 'an-inquiries'],
                ['Technical Monitoring', route('admin.analytics', 'technical'), 'A', 'an-technical'],
                ['Editorial Workflow', route('admin.analytics', 'editorial'), 'A', 'an-editorial'],
            ]],
            ['home', 'Dashboard', $isEic ? route('editor.dashboard') : route('admin.dashboard'), 'ETWC', 'dashboard'],
            ['s' => 'Content'],
            ['file', 'Stories', [
                ['Hadithi zote', $isEic ? route('editor.stories') : route('admin.stories'), 'AETWC', 'news'],
            ]],
            ['headphones', 'Translations & Audio', $isEic ? route('editor.translations.index') : route('admin.translations.index'), 'AE', 'translations'],
            ['star', 'Carousel', [
                ['Carousel ya Home', $n('carousel'), 'AE', 'carousel'],
            ], \App\Models\NahauSlide::expiring()->count()],
            ['user', 'Contributors', $n('authors'), 'AE', 'authors'],
            ['briefcase', 'Opportunities', $n('opportunities'), 'AE', 'opportunities'],
            ['s' => 'Inbox'],
            ['inbox', 'Inbox', [
                ['Submissions za hadithi', $n('submissions'), 'AEW', 'submissions'],
                ['Ujumbe', $n('messages'), 'AEW', 'messages'],
                ['Maombi ya fursa', $n('opportunity-submissions'), 'AE', 'opportunity-submissions'],
                ['Maoni ya wasomaji', $n('reviews'), 'AE', 'reviews'],
            ], $new],
            ['s' => 'Audience'],
            ['mail', 'Subscribers', route('admin.subscribers.index'), 'A', 'subscribers'],
            ['s' => 'Site'],
            ['globe', 'Site', [
                ['All Site Sections', route('admin.site-sections.index'), 'A', 'site-sections'],
                ['Policy pages', $n('pages'), 'A', 'pages'],
                ['Our Team', $n('team'), 'A', 'team'],
            ]],
            ['s' => 'Admin'],
            ['users', 'Users na Roles', route('admin.panel.users'), 'A', 'users'],
            ['shield', 'Audit Activity', route('admin.audit'), 'A', 'audit'],
        ];

        $out = [];
        $pend = null;
        foreach ($tree as $t) {
            if (isset($t['s'])) {
                $pend = $t['s'];

                continue;
            }
            if (is_array($t[2])) {
                $kids = array_values(array_filter($t[2], fn ($c) => str_contains($c[2], (string) $l)));
                if (! $kids) {
                    continue;
                }
                $item = ['icon' => $t[0], 'label' => $t[1], 'kids' => $kids, 'badge' => $t[3] ?? null];
            } else {
                if (! str_contains($t[3], (string) $l)) {
                    continue;
                }
                $item = ['icon' => $t[0], 'label' => $t[1], 'url' => $t[2], 'key' => $t[4]];
            }
            if ($pend) {
                $out[] = ['section' => $pend];
                $pend = null;
            }
            $out[] = $item;
        }

        return $out;
    }
}

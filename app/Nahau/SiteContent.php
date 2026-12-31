<?php

namespace App\Nahau;

use App\Models\NahauPage;
use App\Models\NahauSiteSection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Structured CMS content for public About Us, Write for Us, Contact Us,
 * Mission & Vision, What We Stand For, and Editorial Standards sections.
 * Managed by the Section Editor (/sectioneditor).
 */
class SiteContent
{
    private static ?array $cache = null;

    public static function clearCache(): void
    {
        self::$cache = null;
        try {
            \Illuminate\Support\Facades\Cache::forget('nh_site_sections_all');
            \Illuminate\Support\Facades\Cache::forget('nh_hidden_policy_slugs');
        } catch (\Throwable $e) {
            // fail-safe
        }
    }

    /** Cached list of hidden policy page slugs for fast footer rendering. */
    public static function hiddenPolicySlugs(): array
    {
        $resolver = static function (): array {
            if (! SchemaCache::hasColumn('nahau_pages', 'visible')) {
                return [];
            }

            return NahauPage::where('visible', 0)->pluck('slug')->all();
        };

        if (app()->runningUnitTests()) {
            return $resolver();
        }

        return \Illuminate\Support\Facades\Cache::remember('nh_hidden_policy_slugs', 60, $resolver);
    }

    private static function loadAll(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        if (! SchemaCache::hasTable('nahau_site_sections')) {
            return self::$cache = [];
        }

        $loader = static fn (): array => NahauSiteSection::all()
            ->keyBy('key')
            ->map(fn ($row) => is_array($row->data) ? $row->data : [])
            ->all();

        if (app()->runningUnitTests()) {
            return self::$cache = $loader();
        }

        return self::$cache = \Illuminate\Support\Facades\Cache::remember('nh_site_sections_all', 300, $loader);
    }

    public static function get(string $key, array $default = []): array
    {
        $all = self::loadAll();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function record(string $key): ?NahauSiteSection
    {
        if (! SchemaCache::hasTable('nahau_site_sections')) {
            return null;
        }

        return NahauSiteSection::where('key', $key)->first();
    }

    public static function put(string $key, array $data, ?int $userId = null): NahauSiteSection
    {
        $row = NahauSiteSection::updateOrCreate(
            ['key' => $key],
            [
                'data' => $data,
                'updated_by' => $userId ?? auth()->id(),
            ]
        );
        self::clearCache();

        return $row;
    }

    /* ------------------------------------------------------------------
     * 0. Administrator Site Section Visibility Overrides (Hide / Unhide)
     * ------------------------------------------------------------------ */
    public static function adminVisibilityCatalog(): array
    {
        return [
            'explore_sections' => [
                'label' => 'Explore Our Sections',
                'group' => 'Homepage',
                'description' => 'Homepage section discovery cards (Fiction, Relationships, Jobs, African Heroes).',
                'preview_url' => url('/#explore-sections'),
            ],
            'new_chapters' => [
                'label' => 'New Story Chapters',
                'group' => 'Homepage',
                'description' => 'Homepage automatic rotating chapter spotlight carousel.',
                'preview_url' => url('/#new-story-chapters'),
            ],
            'policy_pages' => [
                'label' => 'Policy Pages',
                'group' => 'Legal & Site',
                'description' => 'Privacy Notice, Terms of Use, and Copyright pages.',
                'preview_url' => nroute('privacy'),
            ],
            'our_team' => [
                'label' => 'Our Team',
                'group' => 'About Us',
                'description' => 'Editorial and leadership team section inside About Us.',
                'preview_url' => nroute('about') . '#team',
            ],
            'contact_us' => [
                'label' => 'Contact Us',
                'group' => 'About Us & Standalone',
                'description' => 'Contact details and enquiry form inside About Us and /contact.',
                'preview_url' => nroute('contact'),
            ],
            'mission_vision' => [
                'label' => 'Our Mission & Vision',
                'group' => 'About Us',
                'description' => 'Mission and Vision cards inside the About Us page.',
                'preview_url' => nroute('about') . '#mission-vision',
            ],
            'what_we_stand_for' => [
                'label' => 'What We Stand For',
                'group' => 'About Us',
                'description' => 'Core values cards inside the About Us page.',
                'preview_url' => nroute('about') . '#what-we-stand-for',
            ],
            'editorial_standards' => [
                'label' => 'Editorial Standards',
                'group' => 'About Us & Standalone',
                'description' => 'Editorial principles block inside About Us and /editorial-standards.',
                'preview_url' => nroute('standards'),
            ],
            'write_for_us' => [
                'label' => 'Write for Us',
                'group' => 'Public Page & Nav',
                'description' => 'Write for Us page (Opening Intro, What We Publish, How It Works) and navigation link.',
                'preview_url' => nroute('write'),
            ],
        ];
    }

    public static function isSectionVisible(string $key): bool
    {
        $map = self::get('admin_site_visibility', []);
        if (array_key_exists($key, $map)) {
            return (bool) $map[$key];
        }

        return true;
    }

    public static function setSectionVisible(string $key, bool $visible, ?int $userId = null): void
    {
        $map = self::get('admin_site_visibility', []);
        $map[$key] = $visible;
        self::put('admin_site_visibility', $map, $userId);
    }

    /* ------------------------------------------------------------------
     * 1. Contact Us (rendered inside About Us #contact and /contact)
     * ------------------------------------------------------------------ */
    public static function contact(): array
    {
        $defaults = [
            'title' => 'Contact us',
            'description' => 'Enquiries, corrections, partnership proposals and reader feedback. We read every message.',
            'email' => config('nahau.contact_email', 'hello@nahauafrica.com'),
            'location' => config('nahau.city', 'Dar es Salaam') . ', Tanzania',
            'phone' => '',
        ];

        $saved = self::get('contact_us', []);

        return array_merge($defaults, array_filter($saved, fn ($v) => $v !== null && $v !== ''));
    }

    /* ------------------------------------------------------------------
     * 2. Our Mission & Vision (rendered inside About Us)
     * ------------------------------------------------------------------ */
    public static function missionVision(): array
    {
        $defaults = [
            'vision_title' => 'Vision',
            'vision_text' => 'To become a trusted home for African stories, connecting people across generations, communities, and borders.',
            'mission_title' => 'Mission',
            'mission_text' => 'To publish compelling stories that entertain, preserve lived experiences, celebrate African voices, and inspire meaningful conversation.',
        ];

        $saved = self::get('mission_vision', []);

        return array_merge($defaults, array_filter($saved, fn ($v) => $v !== null && $v !== ''));
    }

    /* ------------------------------------------------------------------
     * 3. What We Stand For cards (rendered inside About Us)
     * ------------------------------------------------------------------ */
    public static function defaultStandForCards(): array
    {
        return [
            ['id' => 'authenticity', 'title' => 'Authenticity', 'content' => 'Present African experiences with honesty, depth, and cultural understanding.'],
            ['id' => 'creativity', 'title' => 'Creativity', 'content' => 'Encourage original voices, fresh ideas, and engaging storytelling.'],
            ['id' => 'dignity', 'title' => 'Dignity', 'content' => 'Treat the people and communities represented in our stories with respect.'],
            ['id' => 'diversity', 'title' => 'Diversity', 'content' => 'Welcome different cultures, languages, generations, and perspectives without presenting Africa as a single experience.'],
            ['id' => 'integrity', 'title' => 'Integrity', 'content' => 'Distinguish fiction from factual reporting, verify factual claims, and respect intellectual property.'],
            ['id' => 'connection', 'title' => 'Connection', 'content' => 'Use stories to build understanding between people whose lives may appear different.'],
        ];
    }

    public static function standForCards(): array
    {
        $saved = self::get('stand_for_cards', []);
        if (! empty($saved['cards']) && is_array($saved['cards'])) {
            return array_values($saved['cards']);
        }

        return self::defaultStandForCards();
    }

    /* ------------------------------------------------------------------
     * 4. Editorial Standards (About Us #standards + /editorial-standards)
     * ------------------------------------------------------------------ */
    public static function editorialStandards(): array
    {
        $defaultPoints = [
            'Fiction, personal experience, opinion and researched biography are always clearly labelled.',
            'Factual claims are verified, and historical accounts acknowledge uncertainty or differing interpretations.',
            'Personal accounts and images are published only with permission; identities are protected where needed.',
            'Extra care is taken with stories involving children or sensitive experiences.',
            'Sponsored content and commercial relationships are always disclosed.',
            'Errors are corrected openly through an accessible corrections process.',
        ];

        $defaults = [
            'title' => 'Editorial standards',
            'intro' => 'Reader trust is central to Nahau Africa. Every story is labelled as Fiction, Personal experience, Opinion or Researched biography, so you always know what you are reading.',
            'points' => $defaultPoints,
            'full_body_en' => '<p>Reader trust is central to Nahau Africa. Every story is clearly labelled so you always know whether you are reading Fiction, Personal experience, Opinion, or Researched biography.</p><ul><li>' . implode('</li><li>', $defaultPoints) . '</li></ul>',
            'full_body_sw' => '',
        ];

        $saved = self::get('editorial_standards', []);
        $page = Schema::hasTable('nahau_pages') ? NahauPage::where('slug', 'editorial-standards')->first() : null;

        $merged = [
            'title' => ! empty($saved['title']) ? $saved['title'] : ($page?->title_en ?: $defaults['title']),
            'intro' => ! empty($saved['intro']) ? $saved['intro'] : $defaults['intro'],
            'points' => (isset($saved['points']) && is_array($saved['points']) && count($saved['points']) > 0)
                ? array_values(array_filter(array_map('trim', $saved['points']), fn ($p) => $p !== ''))
                : $defaults['points'],
            'full_body_en' => ! empty($saved['full_body_en']) ? $saved['full_body_en'] : ($page?->body_en ?: $defaults['full_body_en']),
            'full_body_sw' => ! empty($saved['full_body_sw']) ? $saved['full_body_sw'] : ($page?->body_sw ?: ''),
        ];

        return $merged;
    }

    /* ------------------------------------------------------------------
     * 5. Write for Us — Intro Section (before "Send us your story" button)
     * ------------------------------------------------------------------ */
    public static function writeIntro(): array
    {
        $defaults = [
            'eyebrow' => 'Write for us',
            'headline' => 'Your story could find its home here.',
            'paragraph_1' => 'Do you have a short story, a personal experience, a working-life lesson, or the story of someone whose contribution deserves recognition? Nahau Africa welcomes original writing that brings African experiences and imagination to life.',
            'paragraph_2' => 'We look for a clear voice, thoughtful storytelling, and respect for the people represented. You do not need to be an established author. You need a story worth sharing and the willingness to develop it with care.',
            'cta_label' => 'Send us your story',
        ];

        $saved = self::get('write_for_us_intro', []);

        return array_merge($defaults, array_filter($saved, fn ($v) => $v !== null && $v !== ''));
    }

    /* ------------------------------------------------------------------
     * 6. Write for Us — "What we publish" Cards
     * ------------------------------------------------------------------ */
    public static function defaultWhatWePublishCards(): array
    {
        return [
            ['id' => 'fiction', 'title' => 'Fiction', 'content' => 'Short stories, flash fiction and serialised chapters set in African places and lives.', 'length' => '800–3,500 words'],
            ['id' => 'relationships', 'title' => 'Relationships', 'content' => 'Personal essays, interviews and stories about love, family, friendship and community.', 'length' => '700–2,000 words'],
            ['id' => 'jobs-careers', 'title' => 'Jobs', 'content' => 'Working-life stories, career changes, business journeys and lessons from setbacks.', 'length' => '600–1,800 words'],
            ['id' => 'african-heroes', 'title' => 'African Heroes', 'content' => 'Researched profiles and community hero nominations, with sources for factual claims.', 'length' => '900–2,500 words'],
        ];
    }

    public static function whatWePublishCards(): array
    {
        $saved = self::get('write_what_we_publish', []);
        if (! empty($saved['cards']) && is_array($saved['cards'])) {
            return array_values($saved['cards']);
        }

        return self::defaultWhatWePublishCards();
    }

    /* ------------------------------------------------------------------
     * 7. Write for Us — "How it works" Cards
     * ------------------------------------------------------------------ */
    public static function defaultHowItWorksCards(): array
    {
        return [
            ['id' => 'step-submit', 'title' => 'Submit', 'content' => 'Send your piece using the form below.'],
            ['id' => 'step-review', 'title' => 'Editorial review', 'content' => 'We check quality, relevance, originality and, where it applies, factual accuracy.'],
            ['id' => 'step-develop', 'title' => 'Develop together', 'content' => 'If selected, an editor works with you on revisions.'],
            ['id' => 'step-publish', 'title' => 'Publish', 'content' => 'You agree the publication terms and your story goes live with your byline.'],
        ];
    }

    public static function howItWorksCards(): array
    {
        $saved = self::get('write_how_it_works', []);
        if (! empty($saved['cards']) && is_array($saved['cards'])) {
            return array_values($saved['cards']);
        }

        return self::defaultHowItWorksCards();
    }

    /* ------------------------------------------------------------------
     * 8. Homepage — "New Story Chapters" Spotlights (Max 3 slides, Section Editor curated)
     * ------------------------------------------------------------------ */
    public static function newStoryChaptersList(): array
    {
        $saved = self::get('home_new_story_chapters', []);
        $rawItems = [];

        if (isset($saved['items']) && is_array($saved['items'])) {
            $rawItems = $saved['items'];
        } elseif (! empty($saved['story_key']) && ! empty($saved['chapter_ids'])) {
            // Backward compatibility with legacy single-spotlight record
            $rawItems = [[
                'id' => 'nsc-primary',
                'story_key' => $saved['story_key'],
                'series_id' => $saved['series_id'] ?? null,
                'news_id' => $saved['news_id'] ?? null,
                'description' => $saved['description'] ?? '',
                'chapter_ids' => $saved['chapter_ids'],
            ]];
        }

        $out = [];
        foreach ($rawItems as $idx => $item) {
            if (! is_array($item)) {
                continue;
            }
            $chapterIds = [];
            if (! empty($item['chapter_ids']) && is_array($item['chapter_ids'])) {
                $chapterIds = array_values(array_slice(
                    array_unique(array_filter(array_map('intval', $item['chapter_ids']), fn ($id) => $id > 0)),
                    0,
                    3
                ));
            }
            $storyKey = trim((string) ($item['story_key'] ?? ''));
            if ($storyKey === '' || empty($chapterIds)) {
                continue;
            }
            $out[] = [
                'id' => trim((string) ($item['id'] ?? '')) ?: ('nsc-' . ($idx + 1)),
                'story_key' => $storyKey,
                'series_id' => ! empty($item['series_id']) ? (int) $item['series_id'] : null,
                'news_id' => ! empty($item['news_id']) ? (int) $item['news_id'] : null,
                'description' => trim((string) ($item['description'] ?? '')),
                'chapter_ids' => $chapterIds,
            ];
            if (count($out) >= 3) {
                break;
            }
        }

        return $out;
    }

    public static function newStoryChapters(): array
    {
        $list = self::newStoryChaptersList();
        if (! empty($list)) {
            return $list[0];
        }

        return [
            'id' => '',
            'story_key' => '',
            'series_id' => null,
            'news_id' => null,
            'description' => '',
            'chapter_ids' => [],
        ];
    }

    /* ------------------------------------------------------------------
     * 9. Homepage — "Explore our sections" Cards (Fiction, Relationships, Jobs, African Heroes)
     * ------------------------------------------------------------------ */
    public static function exploreSections(?string $locale = null): array
    {
        $loc = $locale ?: nlocale();
        $saved = self::get('explore_sections', []);
        $savedCards = is_array($saved['cards'] ?? null) ? $saved['cards'] : [];
        $configSections = (array) config('nahau.sections', []);

        $cards = [];
        foreach ($configSections as $key => $cfg) {
            $ov = is_array($savedCards[$key] ?? null) ? $savedCards[$key] : [];
            $defaultTitle = (string) ($cfg['name'][$loc] ?? $cfg['name']['en'] ?? ucfirst($key));
            $defaultTagline = (string) ($cfg['tagline'][$loc] ?? $cfg['tagline']['en'] ?? '');
            $defaultIntro = (string) ($cfg['intro'][$loc] ?? $cfg['intro']['en'] ?? '');

            $title = trim((string) ($ov['title'] ?? '')) ?: $defaultTitle;
            $tagline = trim((string) ($ov['tagline'] ?? '')) ?: $defaultTagline;
            $intro = trim((string) ($ov['intro'] ?? '')) ?: $defaultIntro;
            $visible = array_key_exists('visible', $ov) ? (bool) $ov['visible'] : true;

            $cards[$key] = [
                'key' => $key,
                'title' => $title,
                'tagline' => $tagline,
                'intro' => $intro,
                'visible' => $visible,
                'default_title' => $defaultTitle,
                'default_tagline' => $defaultTagline,
                'default_intro' => $defaultIntro,
            ];
        }

        $sectionVisible = array_key_exists('visible', $saved) ? (bool) $saved['visible'] : true;
        $heading = trim((string) ($saved['heading'] ?? '')) ?: __('Explore our sections');

        return [
            'visible' => $sectionVisible,
            'heading' => $heading,
            'cards' => $cards,
        ];
    }

    public static function newCardId(string $title): string
    {
        return (Str::slug($title) ?: 'card') . '-' . Str::lower(Str::random(5));
    }
}

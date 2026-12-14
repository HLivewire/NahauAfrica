<?php

namespace App\Nahau;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Centralized Open Graph & Twitter Card metadata generator for Nahau Africa.
 * Ensures every shared story, hero biography, chapter reader link, and public page
 * renders clean, non-duplicate, absolute-URL preview cards for WhatsApp, Facebook,
 * Telegram, LinkedIn, and X (Twitter).
 */
class Seo
{
    public const SITE_NAME = 'Nahau Africa';
    public const DEFAULT_DESC = 'Discover original African stories, lived experiences, relationships, and remarkable lives on Nahau Africa.';

    /**
     * Normalize any relative/protocol-relative/local URL into an absolute public URL.
     * Upgrades http:// -> https:// for non-local hosts so social crawlers always load images cleanly.
     */
    public static function absoluteUrl(?string $raw, bool $preferHttps = true): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }

        if (str_starts_with($raw, '//')) {
            $url = 'https:' . $raw;
        } elseif (preg_match('#^https?://#i', $raw)) {
            $url = $raw;
        } else {
            $url = url('/' . ltrim($raw, '/'));
        }

        if ($preferHttps && str_starts_with(strtolower($url), 'http://')) {
            $host = parse_url($url, PHP_URL_HOST) ?: '';
            $isLocal = in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)
                || str_ends_with(strtolower($host), '.local')
                || str_ends_with(strtolower($host), '.test');

            if (! $isLocal && (request()->isSecure() || str_starts_with(strtolower((string) config('app.url')), 'https://'))) {
                $url = 'https://' . substr($url, 7);
            }
        }

        return $url;
    }

    public static function defaultImage(): string
    {
        $logo = null;
        try {
            $settings = settings();
            if ($settings && ! empty($settings->logo)) {
                $logo = media_url($settings->logo);
            }
        } catch (\Throwable $e) {
            // Fallback to static brand asset below
        }

        return static::absoluteUrl($logo ?: asset('uploads/images/logo/broadcast_logo_footer.png'));
    }

    public static function detectImageMime(string $url): string
    {
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));

        return match (true) {
            str_ends_with($path, '.png') => 'image/png',
            str_ends_with($path, '.webp') => 'image/webp',
            str_ends_with($path, '.gif') => 'image/gif',
            default => 'image/jpeg',
        };
    }

    public static function cleanDescription(?string ...$candidates): string
    {
        foreach ($candidates as $text) {
            $plain = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $plain = trim((string) preg_replace('/\s+/u', ' ', $plain));
            if ($plain !== '') {
                return Str::limit($plain, 175);
            }
        }

        return static::DEFAULT_DESC;
    }

    /**
     * Build rich Open Graph + Twitter Card metadata for an individual story, hero biography, or chapter reader page.
     */
    public static function forStory(
        $story,
        $series = null,
        $hero = null,
        ?string $canonicalUrl = null,
        bool $isChapterReader = false
    ): array {
        $seriesTitle = ($series && ! empty($series->title)) ? trim((string) $series->title) : '';
        $storyTitle = trim((string) ($story->title ?? ''));

        if ($hero && ! empty($hero->name)) {
            $title = trim((string) $hero->name);
        } elseif ($isChapterReader && $seriesTitle !== '' && $storyTitle !== '' && strcasecmp($seriesTitle, $storyTitle) !== 0) {
            $title = $storyTitle . ' — ' . $seriesTitle;
        } else {
            $title = $seriesTitle ?: ($storyTitle ?: static::SITE_NAME);
        }

        $description = static::cleanDescription(
            $hero->spotlight_summary ?? null,
            $series->description ?? null,
            $story->series_description ?? null,
            $story->dek ?? null,
            $story->meta_description ?? null,
            $story->summary ?? null,
            $story->description ?? null
        );

        $rawImage = null;
        if ($hero && ! empty($hero->portrait)) {
            $rawImage = media_url($hero->portrait);
        }
        if (! $rawImage && $series && ! empty($series->cover)) {
            $rawImage = media_url($series->cover);
        }
        if (! $rawImage && ! empty($story->series_cover)) {
            $rawImage = media_url($story->series_cover);
        }
        if (! $rawImage) {
            $rawImage = nimage($story);
        }

        $image = static::absoluteUrl($rawImage) ?: static::defaultImage();
        $url = static::absoluteUrl($canonicalUrl ?: Stories::url($story));
        $author = Stories::authorName($story);
        $sectionName = ! empty($story->section) ? (string) nsection($story->section, 'name') : 'Stories';
        $publishedIso = null;
        $rawDate = ($series && ! empty($series->published_at)) ? $series->published_at : ($story->date ?? $story->created_at ?? null);
        if ($rawDate) {
            try {
                $publishedIso = Carbon::parse($rawDate)->toIso8601String();
            } catch (\Throwable $e) {
                $publishedIso = null;
            }
        }

        $lang = (($story->language ?? nlocale()) === 'sw') ? 'sw_TZ' : 'en_US';

        return [
            'site_name' => static::SITE_NAME,
            'type' => 'article',
            'title' => $title,
            'description' => $description,
            'url' => $url,
            'image' => $image,
            'image_alt' => trim((string) ($story->image_alt ?? '')) ?: $title,
            'image_type' => static::detectImageMime($image),
            'image_width' => 1200,
            'image_height' => 630,
            'locale' => $lang,
            'author' => $author,
            'section' => $sectionName,
            'published_time' => $publishedIso,
            'twitter_card' => 'summary_large_image',
        ];
    }

    /**
     * Build standard Open Graph + Twitter Card metadata for non-story pages (Home, Sections, About, etc.).
     */
    public static function forPage(
        string $title,
        ?string $description = null,
        ?string $image = null,
        ?string $url = null,
        string $type = 'website'
    ): array {
        $resolvedImage = static::absoluteUrl($image) ?: static::defaultImage();
        $resolvedUrl = static::absoluteUrl($url ?: url()->current());
        $cleanTitle = trim($title) ?: static::SITE_NAME;

        return [
            'site_name' => static::SITE_NAME,
            'type' => $type,
            'title' => $cleanTitle,
            'description' => static::cleanDescription($description),
            'url' => $resolvedUrl,
            'image' => $resolvedImage,
            'image_alt' => $cleanTitle,
            'image_type' => static::detectImageMime($resolvedImage),
            'image_width' => 1200,
            'image_height' => 630,
            'locale' => nlocale() === 'sw' ? 'sw_TZ' : 'en_US',
            'author' => null,
            'section' => null,
            'published_time' => null,
            'twitter_card' => 'summary_large_image',
        ];
    }
}

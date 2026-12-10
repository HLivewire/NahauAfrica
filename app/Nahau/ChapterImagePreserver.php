<?php

namespace App\Nahau;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Preserves inline images (<figure> / <img>) from a chapter's original HTML
 * in their exact corresponding positions whenever a chapter is translated
 * into Kiswahili or any other language — deduplicating across localhost/cloud URLs.
 */
class ChapterImagePreserver
{
    /** Count how many inline images exist in a chapter's HTML. */
    public static function countImages(string $html): int
    {
        if (stripos($html, '<img') === false) {
            return 0;
        }

        return (int) preg_match_all('/<img\b[^>]*\bsrc\s*=/i', $html);
    }

    /**
     * Normalize any image URL (local dev, cloud R2/S3, relative path, query params)
     * into a canonical comparison key so the same image is never injected twice.
     */
    public static function normalizeSrcKey(string $src): string
    {
        $src = trim(html_entity_decode($src, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($src === '') {
            return '';
        }
        $noQuery = explode('?', $src, 2)[0];
        $noQuery = explode('#', $noQuery, 2)[0];
        if (preg_match('~(?:^|/)(?:public/)?(uploads/.+)$~i', $noQuery, $m)) {
            return strtolower($m[1]);
        }
        $path = parse_url($noQuery, PHP_URL_PATH);

        return strtolower(ltrim((string) ($path ?: $noQuery), '/'));
    }

    /**
     * Remove duplicate consecutive or repeated identical image blocks from HTML.
     */
    public static function deduplicateImages(string $html): string
    {
        if (stripos($html, '<img') === false) {
            return $html;
        }

        $dom = self::loadHtmlFragment($html);
        $root = $dom->getElementById('nh-root');
        if (! $root) {
            return $html;
        }

        $seen = [];
        $toRemove = [];
        foreach ($root->childNodes as $node) {
            if (! ($node instanceof DOMElement)) {
                continue;
            }
            $tag = strtolower($node->tagName);
            $imgNodes = $node->getElementsByTagName('img');
            $hasImg = ($tag === 'img') || ($imgNodes->length > 0);
            if (! $hasImg) {
                continue;
            }
            $textOutsideCaption = trim(self::textWithoutFigcaption($node));
            if ($tag === 'figure' || $tag === 'img' || $textOutsideCaption === '') {
                $key = self::normalizeSrcKey(self::firstImgSrc($node));
                if ($key !== '' && isset($seen[$key])) {
                    $toRemove[] = $node;
                } elseif ($key !== '') {
                    $seen[$key] = true;
                }
            }
        }

        foreach ($toRemove as $rm) {
            $rm->parentNode?->removeChild($rm);
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }

    /**
     * Merge any missing inline images from $originalHtml into $translatedHtml
     * preserving exact relative paragraph ordering (before first paragraph,
     * between paragraphs, or after last paragraph).
     */
    public static function mergeOriginalImages(string $originalHtml, string $translatedHtml): string
    {
        // Always clean up any pre-existing duplicate image blocks inside translated HTML first
        $translatedHtml = self::deduplicateImages($translatedHtml);

        if (stripos($originalHtml, '<img') === false) {
            return $translatedHtml;
        }

        $origSlots = self::extractImageSlots($originalHtml);
        if (empty($origSlots['images'])) {
            return $translatedHtml;
        }

        // Collect canonical normalized keys of all images already present in translated HTML
        $existingKeys = [];
        if (stripos($translatedHtml, '<img') !== false) {
            if (preg_match_all('/<img\b[^>]*\bsrc\s*=\s*(["\'])([^"\']+)\1/i', $translatedHtml, $matches)) {
                foreach ($matches[2] as $rawSrc) {
                    $k = self::normalizeSrcKey((string) $rawSrc);
                    if ($k !== '') {
                        $existingKeys[$k] = true;
                    }
                }
            }
        }

        // Skip images whose canonical key is already present in translated HTML (prevents localhost vs cloud duplicates!)
        $missingImages = [];
        $addedKeys = [];
        foreach ($origSlots['images'] as $img) {
            $key = self::normalizeSrcKey((string) $img['src']);
            if ($key !== '' && (isset($existingKeys[$key]) || isset($addedKeys[$key]))) {
                continue;
            }
            if ($key !== '') {
                $addedKeys[$key] = true;
            }
            $missingImages[] = $img;
        }
        if (empty($missingImages)) {
            return $translatedHtml;
        }

        $transBlocks = self::extractTopLevelBlocks($translatedHtml);
        $totalOrigParas = max(1, (int) $origSlots['text_count']);
        $totalTransParas = count($transBlocks);

        // Bucket images by insertion slot index (0 = before first block, $totalTransParas = after last block)
        $buckets = [];
        foreach ($missingImages as $img) {
            $after = (int) $img['after_para'];
            if ($totalTransParas === 0) {
                $slot = 0;
            } elseif ($after <= 0) {
                $slot = 0;
            } elseif ($after >= $origSlots['text_count']) {
                $slot = $totalTransParas;
            } else {
                $ratio = $after / $totalOrigParas;
                $slot = (int) round($ratio * $totalTransParas);
                $slot = max(1, min($totalTransParas, $slot));
            }
            $buckets[$slot][] = $img['html'];
        }

        $out = [];
        for ($i = 0; $i <= $totalTransParas; $i++) {
            if (! empty($buckets[$i])) {
                foreach ($buckets[$i] as $imgHtml) {
                    $out[] = $imgHtml;
                }
            }
            if ($i < $totalTransParas) {
                $out[] = $transBlocks[$i];
            }
        }

        return implode("\n", $out);
    }

    /**
     * Extract ordered image blocks and their paragraph positions from original HTML.
     *
     * @return array{text_count: int, images: array<int, array{html: string, src: string, after_para: int}>}
     */
    protected static function extractImageSlots(string $html): array
    {
        $dom = self::loadHtmlFragment($html);
        $root = $dom->getElementById('nh-root');
        if (! $root) {
            return ['text_count' => 0, 'images' => []];
        }

        $textCount = 0;
        $images = [];

        foreach ($root->childNodes as $node) {
            if ($node->nodeType === XML_TEXT_NODE) {
                if (trim((string) $node->nodeValue) !== '') {
                    $textCount++;
                }
                continue;
            }
            if (! ($node instanceof DOMElement)) {
                continue;
            }

            $tag = strtolower($node->tagName);
            $imgNodes = $node->getElementsByTagName('img');
            $hasImg = ($tag === 'img') || ($imgNodes->length > 0);

            if (! $hasImg) {
                if (trim($node->textContent) !== '') {
                    $textCount++;
                }
                continue;
            }

            // Pure image block: <figure> with <img>, standalone <img>, or <p>/<div> with only <img>
            $textOutsideCaption = trim(self::textWithoutFigcaption($node));
            if ($tag === 'figure' || $tag === 'img' || $textOutsideCaption === '') {
                $src = self::firstImgSrc($node);
                $blockHtml = $tag === 'img'
                    ? '<figure class="nx-story-img-block">' . $dom->saveHTML($node) . '</figure>'
                    : $dom->saveHTML($node);
                $images[] = [
                    'html' => trim((string) $blockHtml),
                    'src' => $src,
                    'after_para' => $textCount,
                ];
            } else {
                // Mixed paragraph containing both text and inline <img>: count the text paragraph, place image right after it
                $textCount++;
                for ($k = 0; $k < $imgNodes->length; $k++) {
                    $im = $imgNodes->item($k);
                    if ($im instanceof DOMElement) {
                        $src = (string) $im->getAttribute('src');
                        $images[] = [
                            'html' => '<figure class="nx-story-img-block">' . $dom->saveHTML($im) . '</figure>',
                            'src' => $src,
                            'after_para' => $textCount,
                        ];
                    }
                }
            }
        }

        return ['text_count' => $textCount, 'images' => $images];
    }

    /** Split translated HTML into top-level blocks (wrapping bare text lines in <p>). */
    protected static function extractTopLevelBlocks(string $html): array
    {
        $trimmed = trim($html);
        if ($trimmed === '') {
            return [];
        }

        if (! preg_match('/<(p|div|figure|h[1-6]|blockquote|ul|ol|img)\b/i', $trimmed)) {
            $blocks = [];
            foreach (preg_split('/\R{2,}|\R/', $trimmed) ?: [] as $line) {
                $line = trim($line);
                if ($line !== '') {
                    $blocks[] = '<p>' . e($line) . '</p>';
                }
            }

            return $blocks;
        }

        $dom = self::loadHtmlFragment($trimmed);
        $root = $dom->getElementById('nh-root');
        if (! $root) {
            return [$trimmed];
        }

        $blocks = [];
        foreach ($root->childNodes as $node) {
            if ($node->nodeType === XML_TEXT_NODE) {
                $t = trim((string) $node->nodeValue);
                if ($t !== '') {
                    $blocks[] = '<p>' . e($t) . '</p>';
                }
            } elseif ($node instanceof DOMElement) {
                $h = trim((string) $dom->saveHTML($node));
                if ($h !== '') {
                    $blocks[] = $h;
                }
            }
        }

        return $blocks;
    }

    protected static function loadHtmlFragment(string $html): DOMDocument
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $wrapped = '<!doctype html><html><head><meta charset="UTF-8"></head><body><div id="nh-root">' . $html . '</div></body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return $dom;
    }

    protected static function firstImgSrc(DOMElement $el): string
    {
        if (strtolower($el->tagName) === 'img') {
            return (string) $el->getAttribute('src');
        }
        $imgs = $el->getElementsByTagName('img');

        return $imgs->length > 0 ? (string) $imgs->item(0)->getAttribute('src') : '';
    }

    protected static function textWithoutFigcaption(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $ch) {
            if ($ch->nodeType === XML_TEXT_NODE) {
                $out .= $ch->nodeValue;
            } elseif ($ch instanceof DOMElement && strtolower($ch->tagName) !== 'figcaption') {
                $out .= self::textWithoutFigcaption($ch);
            }
        }

        return $out;
    }
}

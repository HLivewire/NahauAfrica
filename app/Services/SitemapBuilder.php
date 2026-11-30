<?php

namespace App\Services;

use App\Models\NahauAuthor;
use App\Models\NahauOpportunity;
use App\Models\NahauSeries;
use App\Models\News;
use App\Nahau\Stories;
use DOMDocument;
use Illuminate\Support\Str;

/**
 * Builds the comprehensive bilingual XML sitemap for Nahau Africa:
 * - Localized Homepages (Kiswahili & English)
 * - Main Sections (Stories, Series, Authors, Opportunities, About, Write)
 * - Published Stories & Articles
 * - Novels & Serial Works (NahauSeries)
 * - Official Author Profiles (NahauAuthor)
 * - Verified Opportunities (NahauOpportunity)
 */
class SitemapBuilder
{
    public static function xml(): string
    {
        $entries = [];

        // 1. Homepages
        $entries[] = [url('/'), now()->toAtomString(), '1.0', 'daily'];
        $entries[] = [url('/en'), now()->toAtomString(), '1.0', 'daily'];

        // 2. Main bilingual sections
        $sections = [
            ['/sw/hadithi', '/en/stories'],
            ['/sw/riwaya', '/en/series'],
            ['/sw/waandishi', '/en/authors'],
            ['/sw/fursa', '/en/opportunities'],
            ['/sw/kuhusu', '/en/about'],
            ['/sw/andika', '/en/write'],
        ];
        foreach ($sections as [$sw, $en]) {
            $entries[] = [url($sw), now()->toAtomString(), '0.9', 'daily'];
            $entries[] = [url($en), now()->toAtomString(), '0.9', 'daily'];
        }

        // 3. Published stories
        $stories = Stories::query()
            ->where('news.status', 1)
            ->latest('news.date')
            ->get();

        foreach ($stories as $story) {
            $url = null;
            try {
                $url = Stories::url($story, $story->language ?: 'sw');
            } catch (\Throwable $e) {
                $url = url('/story/' . $story->id . '/' . Str::slug($story->title));
            }
            if ($url) {
                $lastmod = optional($story->updated_at ?? $story->created_at)->toAtomString();
                $entries[] = [$url, $lastmod, '0.8', 'weekly'];
            }
        }

        // 4. Series / Novels
        foreach (NahauSeries::latest('updated_at')->get() as $ser) {
            if ($ser->slug) {
                try {
                    $entries[] = [nroute('series', ['slug' => $ser->slug]), optional($ser->updated_at)->toAtomString(), '0.8', 'weekly'];
                } catch (\Throwable $e) {
                    $entries[] = [url('/series/' . $ser->slug), optional($ser->updated_at)->toAtomString(), '0.8', 'weekly'];
                }
            }
        }

        // 5. Author Profiles
        foreach (NahauAuthor::latest('updated_at')->get() as $author) {
            if ($author->slug) {
                try {
                    $entries[] = [nroute('author', ['slug' => $author->slug]), optional($author->updated_at)->toAtomString(), '0.7', 'monthly'];
                } catch (\Throwable $e) {
                    $entries[] = [url('/author/' . $author->slug), optional($author->updated_at)->toAtomString(), '0.7', 'monthly'];
                }
            }
        }

        // 6. Open Opportunities
        foreach (NahauOpportunity::open()->latest('updated_at')->get() as $opp) {
            if ($opp->slug) {
                try {
                    $entries[] = [nroute('opportunity', ['slug' => $opp->slug]), optional($opp->updated_at)->toAtomString(), '0.8', 'weekly'];
                } catch (\Throwable $e) {
                    $entries[] = [url('/opportunities/' . $opp->slug), optional($opp->updated_at)->toAtomString(), '0.8', 'weekly'];
                }
            }
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;
        $urlset = $dom->createElement('urlset');
        $urlset->setAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $dom->appendChild($urlset);

        $seen = [];
        foreach ($entries as [$loc, $lastmod, $priority, $changefreq]) {
            if (isset($seen[$loc])) {
                continue;
            }
            $seen[$loc] = true;

            $url = $dom->createElement('url');
            $url->appendChild($dom->createElement('loc', htmlspecialchars($loc, ENT_XML1)));
            if ($lastmod) {
                $url->appendChild($dom->createElement('lastmod', $lastmod));
            }
            $url->appendChild($dom->createElement('changefreq', $changefreq));
            $url->appendChild($dom->createElement('priority', $priority));
            $urlset->appendChild($url);
        }

        return $dom->saveXML();
    }
}

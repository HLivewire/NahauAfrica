<?php

namespace App\Nahau;

use Illuminate\Http\Request;

/**
 * Lightweight, privacy-friendly request telemetry classifier
 * (device type, traffic source, bot filtering, and anonymous visitor hash).
 */
class ClientTelemetry
{
    public static function isBot(?string $ua): bool
    {
        $ua = (string) $ua;
        if ($ua === '') {
            return false;
        }

        return (bool) preg_match('/bot|crawl|spider|slurp|preview|monitor|headless|lighthouse|wget|curl|uptime/i', $ua);
    }

    public static function deviceType(?string $ua): string
    {
        $ua = strtolower((string) $ua);
        if ($ua === '') {
            return 'desktop';
        }

        if (preg_match('/ipad|tablet|playbook|silk|(android(?!.*mobile))/i', $ua)) {
            return 'tablet';
        }

        if (preg_match('/mobile|iphone|ipod|android.*mobile|blackberry|opera mini|iemobile|windows phone|webos/i', $ua)) {
            return 'mobile';
        }

        return 'desktop';
    }

    public static function trafficSource(Request $request): string
    {
        $utmSource = strtolower(trim((string) $request->query('utm_source', '')));
        $referer = strtolower(trim((string) $request->headers->get('referer', '')));
        $appHost = strtolower((string) $request->getHost());

        if ($utmSource !== '') {
            if (preg_match('/google|bing|yahoo|duckduckgo|baidu|yandex/', $utmSource)) {
                return 'google';
            }
            if (preg_match('/facebook|fb|whatsapp|instagram|ig|twitter|x\.com|t\.co|linkedin|tiktok|telegram|youtube/', $utmSource)) {
                return 'social';
            }

            return 'referral';
        }

        if ($referer === '') {
            return 'direct';
        }

        $refHost = strtolower((string) parse_url($referer, PHP_URL_HOST));
        if ($refHost === '' || $refHost === $appHost) {
            return 'direct';
        }

        if (preg_match('/google\.|bing\.|yahoo\.|duckduckgo\.|search\.|ecosia\.|yandex\./', $refHost)) {
            return 'google';
        }

        if (preg_match('/facebook\.|fb\.|l\.facebook|m\.facebook|instagram\.|t\.co|twitter\.|x\.com|whatsapp\.|wa\.me|linkedin\.|tiktok\.|t\.me|telegram\.|youtube\.|youtu\.be|pinterest\.|reddit\./', $refHost)) {
            return 'social';
        }

        return 'referral';
    }

    public static function visitorHash(Request $request): string
    {
        return substr(hash('sha256', config('app.key').'|'.$request->ip().'|'.$request->userAgent()), 0, 32);
    }
}

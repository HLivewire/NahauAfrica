<?php

namespace App\Nahau;

use App\Models\NahauChapterAudio;
use App\Models\NahauChapterTranslation;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Generates real playable MP3 audio for any story chapter in Swahili or English,
 * measuring exact MPEG frame durations per spoken chunk to compute synchronized
 * word-level highlight cues for the reading environment.
 */
class ChapterAudioGenerator
{
    public const MAX_CHUNK_CHARS = 160;
    public const MAX_WORDS = 2400;

    /**
     * Extract clean ordered words from chapter HTML in the exact same order
     * that the reading environment wraps text nodes into word spans.
     *
     * @return string[]
     */
    public static function extractWords(string $html): array
    {
        // Remove non-spoken elements (scripts, styles, figures' alt/captions remain optional, exclude figcaption? No, reader keeps visible text inside paragraphs/headings/blockquotes)
        $clean = preg_replace('/<(script|style|noscript|svg|figcaption)\b[^>]*>.*?<\/\1>/is', ' ', $html) ?? $html;
        // Ensure block boundaries become spaces
        $clean = preg_replace('/<\/?(p|div|br|h[1-6]|li|blockquote|hr|figure)\b[^>]*>/i', "\n", $clean) ?? $clean;
        $plain = html_entity_decode(strip_tags($clean), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace('/[\x{00A0}\s]+/u', ' ', trim($plain)) ?? trim($plain);

        if ($plain === '') {
            return [];
        }

        $parts = preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_slice($parts, 0, self::MAX_WORDS);
    }

    /**
     * Group words into natural TTS chunks (<= MAX_CHUNK_CHARS), preferring sentence
     * and clause boundaries so prosody sounds natural and timing never drifts.
     *
     * @param  string[]  $words
     * @return array<int, array{start_idx: int, words: string[], text: string}>
     */
    public static function buildChunks(array $words): array
    {
        $chunks = [];
        $currentWords = [];
        $currentText = '';
        $startIdx = 0;

        foreach ($words as $idx => $word) {
            $candidate = $currentText === '' ? $word : ($currentText . ' ' . $word);
            if ($currentText !== '' && mb_strlen($candidate) > self::MAX_CHUNK_CHARS) {
                $chunks[] = [
                    'start_idx' => $startIdx,
                    'words' => $currentWords,
                    'text' => $currentText,
                ];
                $currentWords = [$word];
                $currentText = $word;
                $startIdx = $idx;
                continue;
            }

            if ($currentText === '') {
                $startIdx = $idx;
            }
            $currentWords[] = $word;
            $currentText = $candidate;

            // Flush cleanly on sentence end when chunk already has reasonable length
            if (mb_strlen($currentText) >= 70 && preg_match('/[.!?…]["”\']?$/u', $word)) {
                $chunks[] = [
                    'start_idx' => $startIdx,
                    'words' => $currentWords,
                    'text' => $currentText,
                ];
                $currentWords = [];
                $currentText = '';
            }
        }

        if ($currentText !== '') {
            $chunks[] = [
                'start_idx' => $startIdx,
                'words' => $currentWords,
                'text' => $currentText,
            ];
        }

        return $chunks;
    }

    /**
     * Generate (or regenerate) a draft/saved MP3 audio file & word cues for a chapter.
     */
    public static function generate(int $newsId, string $language, string $html, ?int $userId = null): NahauChapterAudio
    {
        $lang = strtolower(trim($language));
        if (! isset(NahauChapterAudio::AUDIO_LANGUAGES[$lang])) {
            throw new RuntimeException('Unsupported audio language: ' . $lang);
        }

        $words = self::extractWords($html);
        if (empty($words)) {
            throw new RuntimeException('No readable text found in this chapter for audio generation.');
        }

        $ttsCode = NahauChapterTranslation::LANGUAGES[$lang]['tts'] ?? $lang;
        $chunks = self::buildChunks($words);

        $mp3Buffer = '';
        $cues = [];
        $cursorSec = 0.0;

        foreach ($chunks as $chunk) {
            $rawBytes = self::fetchTtsChunk($chunk['text'], $ttsCode);
            $frames = self::stripId3($rawBytes);
            $chunkDur = self::mp3DurationSeconds($frames);

            if ($chunkDur <= 0.05) {
                // Fallback estimate (~145 wpm) if a non-standard header is returned
                $chunkDur = max(0.35, count($chunk['words']) * 0.42);
            }

            $mp3Buffer .= $frames;

            // Distribute exact chunk duration across its words weighted by phonetic length & punctuation pauses
            $weights = [];
            $totalWeight = 0.0;
            foreach ($chunk['words'] as $w) {
                $letters = max(1, mb_strlen(preg_replace('/[^\p{L}\p{N}]/u', '', $w) ?? $w));
                $pause = 0.0;
                if (preg_match('/[.!?…]["”\']?$/u', $w)) {
                    $pause = 4.2;
                } elseif (preg_match('/[,;:—–-]["”\']?$/u', $w)) {
                    $pause = 2.0;
                }
                $weight = $letters + 2.4 + $pause;
                $weights[] = $weight;
                $totalWeight += $weight;
            }

            $localT = $cursorSec;
            foreach ($chunk['words'] as $offset => $w) {
                $share = $totalWeight > 0 ? ($weights[$offset] / $totalWeight) * $chunkDur : ($chunkDur / max(1, count($chunk['words'])));
                $endT = $localT + $share;
                $cues[] = [
                    'i' => $chunk['start_idx'] + $offset,
                    'w' => $w,
                    's' => round($localT, 3),
                    'e' => round($endT, 3),
                ];
                $localT = $endT;
            }

            $cursorSec += $chunkDur;
        }

        if ($mp3Buffer === '') {
            throw new RuntimeException('Audio synthesis returned empty audio data.');
        }

        $relDir = 'uploads/audio/nahau';
        $absDir = public_path($relDir);
        if (! File::isDirectory($absDir)) {
            File::makeDirectory($absDir, 0755, true);
        }

        $fileName = 'ch_' . $newsId . '_' . $lang . '_' . time() . '.mp3';
        $relPath = $relDir . '/' . $fileName;
        File::put(public_path($relPath), $mp3Buffer);

        $existing = NahauChapterAudio::where('news_id', $newsId)->where('language', $lang)->first();
        $oldPath = $existing?->audio_path;

        $record = NahauChapterAudio::updateOrCreate(
            ['news_id' => $newsId, 'language' => $lang],
            [
                'audio_path' => $relPath,
                'duration_seconds' => round($cursorSec, 2),
                'cues_json' => json_encode($cues, JSON_UNESCAPED_UNICODE),
                'source_hash' => hash('sha256', implode(' ', $words)),
                'status' => $existing && $existing->status === 'published' ? 'published' : 'draft',
                'generated_by' => $userId,
            ]
        );

        // Clean up superseded generated audio file for the same chapter + language
        if ($oldPath && $oldPath !== $relPath && str_starts_with($oldPath, 'uploads/audio/nahau/')) {
            $oldAbs = public_path($oldPath);
            if (File::exists($oldAbs)) {
                @File::delete($oldAbs);
            }
        }

        return $record->fresh();
    }

    /** Fetch a single MP3 TTS chunk for the given language. */
    protected static function fetchTtsChunk(string $text, string $lang): string
    {
        $caFile = null;
        foreach ([ini_get('curl.cainfo'), ini_get('openssl.cafile'), 'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt', 'C:\\php\\extras\\ssl\\cacert.pem'] as $cand) {
            if (is_string($cand) && $cand !== '' && is_file($cand)) {
                $caFile = $cand;
                break;
            }
        }

        // On Windows local dev machines without curl.cainfo configured, disable SSL peer check so TTS works out of the box.
        $verifyOpt = $caFile ?: (PHP_OS_FAMILY === 'Windows' ? false : true);

        $response = Http::withOptions(['verify' => $verifyOpt])
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36',
                'Referer' => 'https://translate.google.com/',
            ])
            ->retry(2, 350)
            ->timeout(15)
            ->get('https://translate.google.com/translate_tts', [
                'ie' => 'UTF-8',
                'client' => 'tw-ob',
                'tl' => $lang,
                'q' => $text,
            ]);

        if (! $response->successful() || strlen($response->body()) < 128) {
            throw new RuntimeException('Voice engine did not return valid audio (HTTP ' . $response->status() . '). Please try again.');
        }

        return $response->body();
    }

    /** Strip ID3v2 header and ID3v1 trailer so concatenated MP3 frames play seamlessly. */
    public static function stripId3(string $bytes): string
    {
        $len = strlen($bytes);
        $offset = 0;
        if ($len >= 10 && substr($bytes, 0, 3) === 'ID3') {
            $size = ((ord($bytes[6]) & 0x7F) << 21)
                | ((ord($bytes[7]) & 0x7F) << 14)
                | ((ord($bytes[8]) & 0x7F) << 7)
                | (ord($bytes[9]) & 0x7F);
            $offset = min($len, 10 + $size);
        }
        $end = $len;
        if ($end - $offset >= 128 && substr($bytes, $end - 128, 3) === 'TAG') {
            $end -= 128;
        }

        return substr($bytes, $offset, max(0, $end - $offset));
    }

    /**
     * Pure-PHP MPEG Layer III frame walker to compute exact MP3 duration in seconds.
     */
    public static function mp3DurationSeconds(string $bytes): float
    {
        $len = strlen($bytes);
        $i = 0;
        $totalSec = 0.0;

        $bitratesV1L3 = [0, 32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320, 0];
        $bitratesV2L3 = [0, 8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160, 0];
        $sampleRates = [
            3 => [44100, 48000, 32000], // MPEG 1
            2 => [22050, 24000, 16000], // MPEG 2
            0 => [11025, 12000, 8000],  // MPEG 2.5
        ];

        while ($i + 4 <= $len) {
            $b0 = ord($bytes[$i]);
            $b1 = ord($bytes[$i + 1]);
            if ($b0 !== 0xFF || ($b1 & 0xE0) !== 0xE0) {
                $i++;
                continue;
            }

            $version = ($b1 >> 3) & 0x03; // 3=V1, 2=V2, 0=V2.5
            $layer = ($b1 >> 1) & 0x03;   // 1=Layer III
            $b2 = ord($bytes[$i + 2]);
            $brIdx = ($b2 >> 4) & 0x0F;
            $srIdx = ($b2 >> 2) & 0x03;
            $pad = ($b2 >> 1) & 0x01;

            if ($version === 1 || $layer !== 1 || $brIdx === 0 || $brIdx === 15 || $srIdx === 3 || ! isset($sampleRates[$version])) {
                $i++;
                continue;
            }

            $bitrate = ($version === 3 ? $bitratesV1L3[$brIdx] : $bitratesV2L3[$brIdx]) * 1000;
            $sr = $sampleRates[$version][$srIdx];
            if ($bitrate <= 0 || $sr <= 0) {
                $i++;
                continue;
            }

            $samplesPerFrame = $version === 3 ? 1152 : 576;
            $frameLen = (int) floor((($version === 3 ? 144 : 72) * $bitrate) / $sr) + $pad;
            if ($frameLen < 4 || $i + $frameLen > $len) {
                break;
            }

            $totalSec += $samplesPerFrame / $sr;
            $i += $frameLen;
        }

        return $totalSec;
    }
}

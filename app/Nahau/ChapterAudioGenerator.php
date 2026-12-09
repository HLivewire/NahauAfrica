<?php

namespace App\Nahau;

use App\Models\NahauChapterAudio;
use App\Models\NahauLanguage;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Generates real playable MP3 audio for any story chapter in parallel batches
 * (avoiding PHP 30s timeouts even on long chapters) and builds synchronized
 * word-level highlight cues for both AI-generated and custom-uploaded chapter audio.
 */
class ChapterAudioGenerator
{
    public const MAX_CHUNK_CHARS = 195;
    public const MAX_WORDS = 2800;
    public const POOL_BATCH_SIZE = 16;

    /**
     * Extract clean ordered words from chapter HTML in the exact same order
     * that the reading environment wraps text nodes into word spans.
     *
     * @return string[]
     */
    public static function extractWords(string $html): array
    {
        $clean = preg_replace('/<(script|style|noscript|svg|figcaption)\b[^>]*>.*?<\/\1>/is', ' ', $html) ?? $html;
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
     * boundaries so prosody sounds natural and timing stays anchored.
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

            if (mb_strlen($currentText) >= 95 && preg_match('/[.!?…]["”\']?$/u', $word)) {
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
     * Compute phonetic-weighted word highlight cues across a known audio duration
     * (used when syncing an uploaded custom narration to the chapter text!).
     *
     * @param  string[]  $words
     * @param  array<int, array{word_idx: int, time_sec: float}>  $anchors
     */
    public static function buildCuesForDuration(
        array $words,
        float $durationSec,
        float $leadInSec = 0.0,
        float $leadOutSec = 0.0,
        array $anchors = []
    ): array {
        $n = count($words);
        if ($n === 0 || $durationSec <= 0.05) {
            return [];
        }

        $leadIn = max(0.0, min($leadInSec, $durationSec * 0.45));
        $leadOut = max(0.0, min($leadOutSec, max(0.0, $durationSec - $leadIn - 0.1)));
        $speechStart = $leadIn;
        $speechEnd = max($speechStart + 0.1, $durationSec - $leadOut);

        // Normalize optional user sync checkpoints [{word_idx, time_sec}] into strictly increasing segments
        $points = [0 => $speechStart];
        foreach ($anchors as $a) {
            $wi = (int) ($a['word_idx'] ?? -1);
            $ts = (float) ($a['time_sec'] ?? -1);
            if ($wi > 0 && $wi < $n && $ts > $speechStart && $ts < $speechEnd) {
                $points[$wi] = $ts;
            }
        }
        ksort($points);

        // Enforce monotonic timestamps
        $cleanPoints = [];
        $prevT = -1.0;
        foreach ($points as $wi => $ts) {
            if ($ts > $prevT + 0.02) {
                $cleanPoints[] = ['i' => $wi, 't' => $ts];
                $prevT = $ts;
            }
        }
        $cleanPoints[] = ['i' => $n, 't' => $speechEnd];

        $cues = [];
        for ($seg = 0; $seg < count($cleanPoints) - 1; $seg++) {
            $fromIdx = $cleanPoints[$seg]['i'];
            $toIdx = $cleanPoints[$seg + 1]['i'];
            $tStart = $cleanPoints[$seg]['t'];
            $tEnd = $cleanPoints[$seg + 1]['t'];
            $segDur = max(0.05, $tEnd - $tStart);

            $weights = [];
            $totalWeight = 0.0;
            for ($i = $fromIdx; $i < $toIdx; $i++) {
                $w = $words[$i];
                $alpha = preg_replace('/[^\p{L}\p{N}]/u', '', $w) ?? $w;
                $letters = max(1, mb_strlen($alpha));
                // Syllable count (vowel clusters) closely tracks spoken duration in both Kiswahili & English
                $syllables = max(1, (int) preg_match_all('/[aeiouyàáâäèéêëìíîïòóôöùúûü]+/iu', $alpha));
                $pause = 0.0;
                if (preg_match('/[.!?…]["”\']?$/u', $w)) {
                    $pause = 3.4;
                } elseif (preg_match('/[,;:—–-]["”\']?$/u', $w)) {
                    $pause = 1.6;
                }
                $wt = ($syllables * 2.4) + ($letters * 0.45) + 1.4 + $pause;
                $weights[$i] = $wt;
                $totalWeight += $wt;
            }

            $cursor = $tStart;
            for ($i = $fromIdx; $i < $toIdx; $i++) {
                $share = $totalWeight > 0 ? ($weights[$i] / $totalWeight) * $segDur : ($segDur / max(1, $toIdx - $fromIdx));
                $next = $cursor + $share;
                $cues[] = [
                    'i' => $i,
                    'w' => $words[$i],
                    's' => round($cursor, 3),
                    'e' => round($next, 3),
                ];
                $cursor = $next;
            }
        }

        return $cues;
    }

    /**
     * Generate (or regenerate) a playable MP3 audio file & word cues for a chapter
     * using parallel HTTP batches so long chapters finish in seconds instead of timing out.
     */
    public static function generate(int $newsId, string $language, string $html, ?int $userId = null): NahauChapterAudio
    {
        @set_time_limit(300);

        $lang = strtolower(trim($language));
        $langMap = NahauLanguage::allMap();
        if (! isset($langMap[$lang])) {
            throw new RuntimeException('Unsupported audio language: ' . $lang);
        }

        $words = self::extractWords($html);
        if (empty($words)) {
            throw new RuntimeException('No readable text found in this chapter for audio generation.');
        }

        $ttsCode = $langMap[$lang]['tts'] ?? $lang;
        $chunks = self::buildChunks($words);
        $rawChunks = self::fetchTtsChunksParallel($chunks, $ttsCode);

        $mp3Buffer = '';
        $cues = [];
        $cursorSec = 0.0;

        foreach ($chunks as $idx => $chunk) {
            $rawBytes = $rawChunks[$idx] ?? '';
            $frames = self::stripId3($rawBytes);
            $chunkDur = self::mp3DurationSeconds($frames);

            if ($chunkDur <= 0.05) {
                $chunkDur = max(0.35, count($chunk['words']) * 0.42);
            }

            $mp3Buffer .= $frames;

            // Account for TTS chunk leading/trailing silence so highlight never jumps ahead of speech
            $chunkLeadIn = min(0.20, $chunkDur * 0.12);
            $chunkTrailOut = min(0.24, $chunkDur * 0.15);
            $chunkCues = self::buildCuesForDuration($chunk['words'], $chunkDur, $chunkLeadIn, $chunkTrailOut);
            foreach ($chunkCues as $offset => $cue) {
                $cues[] = [
                    'i' => $chunk['start_idx'] + $offset,
                    'w' => $cue['w'],
                    's' => round($cursorSec + $cue['s'], 3),
                    'e' => round($cursorSec + $cue['e'], 3),
                ];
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

        if ($oldPath && $oldPath !== $relPath && str_starts_with($oldPath, 'uploads/audio/nahau/')) {
            $oldAbs = public_path($oldPath);
            if (File::exists($oldAbs)) {
                @File::delete($oldAbs);
            }
        }

        return $record->fresh();
    }

    /** Resolve SSL verify option cleanly across Linux production & Windows XAMPP local dev. */
    protected static function sslVerifyOption(): bool|string
    {
        foreach ([ini_get('curl.cainfo'), ini_get('openssl.cafile'), 'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt', 'C:\\php\\extras\\ssl\\cacert.pem'] as $cand) {
            if (is_string($cand) && $cand !== '' && is_file($cand)) {
                return $cand;
            }
        }

        return PHP_OS_FAMILY === 'Windows' ? false : true;
    }

    /**
     * Fetch TTS chunks concurrently in batches of POOL_BATCH_SIZE using Http::pool()
     * with automatic single-chunk retry for any transient error.
     *
     * @param  array<int, array{start_idx: int, words: string[], text: string}>  $chunks
     * @return array<int, string>
     */
    protected static function fetchTtsChunksParallel(array $chunks, string $lang): array
    {
        $verifyOpt = self::sslVerifyOption();
        $headers = [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36',
            'Referer' => 'https://translate.google.com/',
        ];

        $results = [];
        $total = count($chunks);

        for ($start = 0; $start < $total; $start += self::POOL_BATCH_SIZE) {
            $slice = array_slice($chunks, $start, self::POOL_BATCH_SIZE, true);

            $responses = Http::pool(function (Pool $pool) use ($slice, $lang, $verifyOpt, $headers) {
                $reqs = [];
                foreach ($slice as $idx => $chunk) {
                    $reqs[$idx] = $pool->as((string) $idx)
                        ->withOptions(['verify' => $verifyOpt])
                        ->withHeaders($headers)
                        ->connectTimeout(6)
                        ->timeout(14)
                        ->get('https://translate.google.com/translate_tts', [
                            'ie' => 'UTF-8',
                            'client' => 'tw-ob',
                            'tl' => $lang,
                            'q' => $chunk['text'],
                        ]);
                }

                return $reqs;
            });

            foreach ($slice as $idx => $chunk) {
                $resp = $responses[(string) $idx] ?? null;
                if ($resp instanceof \Illuminate\Http\Client\Response && $resp->successful() && strlen($resp->body()) >= 128) {
                    $results[$idx] = $resp->body();
                    continue;
                }

                // Single retry for any chunk that failed inside the parallel batch
                $retryResp = Http::withOptions(['verify' => $verifyOpt])
                    ->withHeaders($headers)
                    ->retry(2, 300)
                    ->timeout(20)
                    ->get('https://translate.google.com/translate_tts', [
                        'ie' => 'UTF-8',
                        'client' => 'tw-ob',
                        'tl' => $lang,
                        'q' => $chunk['text'],
                    ]);

                if (! $retryResp->successful() || strlen($retryResp->body()) < 128) {
                    throw new RuntimeException('Voice engine could not synthesize chunk #' . ($idx + 1) . ' (HTTP ' . $retryResp->status() . '). Please try again or upload custom audio.');
                }

                $results[$idx] = $retryResp->body();
            }
        }

        return $results;
    }

    /** Detect approximate duration of an uploaded MP3 or WAV file on disk (fallback when client duration is omitted). */
    public static function detectFileDuration(string $absPath): float
    {
        if (! is_file($absPath)) {
            return 0.0;
        }
        $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
        $bytes = @file_get_contents($absPath);
        if (! is_string($bytes) || strlen($bytes) < 64) {
            return 0.0;
        }

        if ($ext === 'mp3') {
            return round(self::mp3DurationSeconds(self::stripId3($bytes)), 2);
        }

        // Standard RIFF/WAVE header parser
        if ($ext === 'wav' && substr($bytes, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WAVE') {
            $byteRate = unpack('V', substr($bytes, 28, 4))[1] ?? 0;
            $dataPos = strpos($bytes, 'data');
            if ($byteRate > 0 && $dataPos !== false && $dataPos + 8 <= strlen($bytes)) {
                $dataSize = unpack('V', substr($bytes, $dataPos + 4, 4))[1] ?? 0;
                if ($dataSize > 0) {
                    return round($dataSize / $byteRate, 2);
                }
            }
        }

        return 0.0;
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

    /** Pure-PHP MPEG Layer III frame walker to compute exact MP3 duration in seconds. */
    public static function mp3DurationSeconds(string $bytes): float
    {
        $len = strlen($bytes);
        $i = 0;
        $totalSec = 0.0;

        $bitratesV1L3 = [0, 32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320, 0];
        $bitratesV2L3 = [0, 8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160, 0];
        $sampleRates = [
            3 => [44100, 48000, 32000],
            2 => [22050, 24000, 16000],
            0 => [11025, 12000, 8000],
        ];

        while ($i + 4 <= $len) {
            $b0 = ord($bytes[$i]);
            $b1 = ord($bytes[$i + 1]);
            if ($b0 !== 0xFF || ($b1 & 0xE0) !== 0xE0) {
                $i++;
                continue;
            }

            $version = ($b1 >> 3) & 0x03;
            $layer = ($b1 >> 1) & 0x03;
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

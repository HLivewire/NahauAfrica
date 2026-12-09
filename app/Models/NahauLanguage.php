<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class NahauLanguage extends Model
{
    protected $table = 'nahau_languages';

    protected $guarded = ['id'];

    protected $casts = [
        'audio_supported' => 'boolean',
        'is_default' => 'boolean',
        'created_by' => 'integer',
    ];

    /** Default 2 built-in translation languages: Kiswahili & English. */
    public const DEFAULTS = [
        'sw' => ['code' => 'sw', 'name' => 'Kiswahili', 'native' => 'Kiswahili', 'tts' => 'sw', 'audio' => true, 'is_default' => true],
        'en' => ['code' => 'en', 'name' => 'English', 'native' => 'English', 'tts' => 'en', 'audio' => true, 'is_default' => true],
    ];

    /** Quick-pick language presets for the "+ Add Language" modal. */
    public const PRESETS = [
        ['code' => 'fr', 'name' => 'French', 'native' => 'Français', 'tts' => 'fr', 'audio' => true],
        ['code' => 'ar', 'name' => 'Arabic', 'native' => 'العربية', 'tts' => 'ar', 'audio' => true],
        ['code' => 'pt', 'name' => 'Portuguese', 'native' => 'Português', 'tts' => 'pt', 'audio' => true],
        ['code' => 'es', 'name' => 'Spanish', 'native' => 'Español', 'tts' => 'es', 'audio' => true],
        ['code' => 'am', 'name' => 'Amharic', 'native' => 'አማርኛ', 'tts' => 'am', 'audio' => false],
        ['code' => 'ha', 'name' => 'Hausa', 'native' => 'Hausa', 'tts' => 'ha', 'audio' => false],
        ['code' => 'yo', 'name' => 'Yoruba', 'native' => 'Yorùbá', 'tts' => 'yo', 'audio' => false],
        ['code' => 'zu', 'name' => 'Zulu', 'native' => 'isiZulu', 'tts' => 'zu', 'audio' => false],
        ['code' => 'so', 'name' => 'Somali', 'native' => 'Soomaali', 'tts' => 'so', 'audio' => false],
        ['code' => 'rw', 'name' => 'Kinyarwanda', 'native' => 'Ikinyarwanda', 'tts' => 'rw', 'audio' => false],
        ['code' => 'ln', 'name' => 'Lingala', 'native' => 'Lingála', 'tts' => 'ln', 'audio' => false],
        ['code' => 'de', 'name' => 'German', 'native' => 'Deutsch', 'tts' => 'de', 'audio' => true],
    ];

    /** Return all active languages keyed by lowercase ISO code. */
    public static function allMap(): array
    {
        if (! Schema::hasTable('nahau_languages')) {
            return self::DEFAULTS;
        }

        $rows = self::query()->orderByDesc('is_default')->orderBy('id')->get();
        if ($rows->isEmpty()) {
            return self::DEFAULTS;
        }

        $out = [];
        foreach ($rows as $row) {
            $code = strtolower(trim((string) $row->code));
            $out[$code] = [
                'code' => $code,
                'name' => (string) $row->name,
                'native' => (string) ($row->native_name ?: $row->name),
                'tts' => (string) ($row->tts_code ?: $code),
                'audio' => (bool) $row->audio_supported,
                'is_default' => (bool) $row->is_default,
            ];
        }

        return $out;
    }

    /** Return [code => name] for languages usable in the Chapter Audio Studio. */
    public static function audioMap(): array
    {
        $out = [];
        foreach (self::allMap() as $code => $meta) {
            if (! empty($meta['audio'])) {
                $out[$code] = $meta['name'];
            }
        }

        return $out ?: ['sw' => 'Kiswahili', 'en' => 'English'];
    }

    public static function label(string $code): string
    {
        $c = strtolower(trim($code));
        $map = self::allMap();

        return $map[$c]['name'] ?? strtoupper($c);
    }
}

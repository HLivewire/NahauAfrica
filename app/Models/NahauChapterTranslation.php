<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NahauChapterTranslation extends Model
{
    protected $table = 'nahau_chapter_translations';

    protected $guarded = ['id'];

    protected $casts = [
        'news_id' => 'integer',
        'translator_id' => 'integer',
        'published_at' => 'datetime',
    ];

    /** Supported translation languages across Nahau Africa. */
    public const LANGUAGES = [
        'en' => ['code' => 'en', 'name' => 'English', 'native' => 'English', 'tts' => 'en', 'audio' => true],
        'sw' => ['code' => 'sw', 'name' => 'Kiswahili', 'native' => 'Kiswahili', 'tts' => 'sw', 'audio' => true],
        'fr' => ['code' => 'fr', 'name' => 'French', 'native' => 'Français', 'tts' => 'fr', 'audio' => false],
        'ar' => ['code' => 'ar', 'name' => 'Arabic', 'native' => 'العربية', 'tts' => 'ar', 'audio' => false],
        'pt' => ['code' => 'pt', 'name' => 'Portuguese', 'native' => 'Português', 'tts' => 'pt', 'audio' => false],
    ];

    public static function languageLabel(string $code): string
    {
        return self::LANGUAGES[$code]['name'] ?? strtoupper($code);
    }

    public function chapter()
    {
        return $this->belongsTo(News::class, 'news_id');
    }

    public function translator()
    {
        return $this->belongsTo(User::class, 'translator_id');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}

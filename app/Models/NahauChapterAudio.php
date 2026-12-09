<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NahauChapterAudio extends Model
{
    protected $table = 'nahau_chapter_audios';

    protected $guarded = ['id'];

    protected $casts = [
        'news_id' => 'integer',
        'generated_by' => 'integer',
        'duration_seconds' => 'float',
        'admin_hidden' => 'boolean',
        'admin_hidden_by' => 'integer',
        'admin_hidden_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    /** Default audio languages (dynamic registry lives in NahauLanguage::audioMap()). */
    public const AUDIO_LANGUAGES = [
        'sw' => 'Kiswahili',
        'en' => 'English',
    ];

    public static function audioLanguages(): array
    {
        return NahauLanguage::audioMap();
    }

    public function chapter()
    {
        return $this->belongsTo(News::class, 'news_id');
    }

    public function generator()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function url(): string
    {
        return asset(ltrim((string) $this->audio_path, '/'));
    }

    public function cues(): array
    {
        $decoded = json_decode((string) $this->cues_json, true);

        return is_array($decoded) ? $decoded : [];
    }
}

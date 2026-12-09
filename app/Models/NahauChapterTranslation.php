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
        'admin_hidden' => 'boolean',
        'admin_hidden_by' => 'integer',
        'admin_hidden_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    /** Default built-in languages (dynamic registry lives in NahauLanguage). */
    public const LANGUAGES = NahauLanguage::DEFAULTS;

    public static function allLanguages(): array
    {
        return NahauLanguage::allMap();
    }

    public static function languageLabel(string $code): string
    {
        return NahauLanguage::label($code);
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

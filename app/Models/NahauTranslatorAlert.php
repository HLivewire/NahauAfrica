<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NahauTranslatorAlert extends Model
{
    protected $table = 'nahau_translator_alerts';

    protected $guarded = ['id'];

    protected $casts = [
        'user_id' => 'integer',
        'news_id' => 'integer',
        'target_id' => 'integer',
        'created_by' => 'integer',
        'read_at' => 'datetime',
    ];

    public const KIND_TRANSLATION_HIDDEN = 'translation_hidden';
    public const KIND_AUDIO_HIDDEN = 'audio_hidden';

    public function chapter()
    {
        return $this->belongsTo(News::class, 'news_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeUnreadFor($query, int $userId)
    {
        return $query->whereNull('read_at')
            ->where(function ($w) use ($userId) {
                $w->whereNull('user_id')->orWhere('user_id', $userId);
            });
    }
}

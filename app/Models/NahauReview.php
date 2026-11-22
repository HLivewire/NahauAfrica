<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NahauReview extends Model
{
    protected $table = 'nahau_reviews';
    protected $guarded = [];
    protected $casts = ['hidden' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(Maanuser::class, 'maanuser_id');
    }

    public function getStoryAttribute(): string
    {
        return (string) News::find($this->news_id)?->title;
    }

    public function getReaderAttribute(): string
    {
        $u = $this->user;

        return $u ? trim($u->first_name.' '.mb_substr((string) $u->last_name, 0, 1).'.') : 'Reader';
    }

    public function getVisibleAttribute(): bool
    {
        return ! $this->hidden;
    }

    public function setVisibleAttribute($v): void
    {
        $this->attributes['hidden'] = $v ? 0 : 1;
    }

    public function getStarsLabelAttribute(): string
    {
        return str_repeat('★', (int) $this->stars).str_repeat('☆', 5 - (int) $this->stars);
    }
}

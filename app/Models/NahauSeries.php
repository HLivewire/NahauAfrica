<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NahauSeries extends Model
{
    protected $table = 'nahau_series';
    protected $guarded = [];
    protected $casts = [
        'featured' => 'boolean',
        'next_chapter_date' => 'date',
        'published_at' => 'datetime',
    ];

    public function author()
    {
        return $this->belongsTo(NahauAuthor::class, 'author_id');
    }

    public function storyMetas()
    {
        return $this->hasMany(NahauStoryMeta::class, 'series_id');
    }

    public function chapters()
    {
        return $this->hasManyThrough(
            News::class,
            NahauStoryMeta::class,
            'series_id',
            'id',
            'id',
            'news_id'
        );
    }

    public function titleFor(?string $locale = null): string
    {
        return ($locale ?: nlocale()) === 'sw' && $this->title_sw ? $this->title_sw : $this->title;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NahauSlide extends Model
{
    public const MIN_DAYS = 4;
    public const WARN_DAYS = 2;
    public const MAX_ACTIVE = 4;

    protected $table = 'nahau_carousel';
    protected $guarded = [];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function hero()
    {
        return $this->belongsTo(NahauHero::class, 'hero_id');
    }

    public function scopeLive($q)
    {
        return $q->where('active', 1)->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    /** Slides that are over, or end within the warning window. */
    public function scopeExpiring($q)
    {
        return $q->where('active', 1)->whereNotNull('ends_at')->where('ends_at', '<=', now()->addDays(self::WARN_DAYS));
    }

    public function daysLeft(): int
    {
        return $this->ends_at ? (int) max(0, ceil(now()->diffInHours($this->ends_at, false) / 24)) : 999;
    }

    public function expired(): bool
    {
        return $this->ends_at && $this->ends_at->isPast();
    }

    public const COLORS = ['dark' => 'Dark', 'cream' => 'Cream', 'gray' => 'Gray'];

    public function getCategoryLabelAttribute(): string
    {
        return $this->kind === 'hero' ? 'African Hero' : 'Story';
    }

    public function getTitleAttribute(): string
    {
        return $this->headline ?: $this->resolvedTitle();
    }

    public function getDaysLeftAttribute(): string
    {
        if (! $this->active) {
            return 'Hidden';
        }

        return $this->expired() ? 'Expired' : $this->daysLeft().' '.($this->daysLeft() === 1 ? 'day' : 'days').' left';
    }

    public function resolvedTitle(): string
    {
        if ($this->kind === 'hero' && $this->hero_id && $this->hero) {
            return (string) $this->hero->name;
        }
        if ($this->news_id) {
            $meta = NahauStoryMeta::where('news_id', $this->news_id)->first();
            if ($meta && $meta->series_id) {
                $serTitle = NahauSeries::where('id', $meta->series_id)->value('title');
                if ($serTitle) {
                    return (string) $serTitle;
                }
            }

            return (string) News::where('id', $this->news_id)->value('title');
        }

        return '';
    }

    public function resolvedCover(): ?string
    {
        if ($this->image) {
            $u = nimage($this->image);
            if ($u) {
                return $u;
            }
        }
        if ($this->kind === 'hero' && $this->hero_id && $this->hero) {
            if ($this->hero->portrait && ($u = nimage($this->hero->portrait))) {
                return $u;
            }
            if ($this->hero->news_id && ($n = News::find($this->hero->news_id))) {
                return nimage($n);
            }
        }
        if ($this->news_id) {
            $meta = NahauStoryMeta::where('news_id', $this->news_id)->first();
            if ($meta && $meta->series_id) {
                $serCover = NahauSeries::where('id', $meta->series_id)->value('cover');
                if ($serCover) {
                    return media_url($serCover);
                }
            }
            if ($n = News::find($this->news_id)) {
                return nimage($n);
            }
        }

        return null;
    }
}

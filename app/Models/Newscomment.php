<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Newscomment extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'parent_id' => 'integer',
        'maanuser_id' => 'integer',
        'user_id' => 'integer',
        'likes_count' => 'integer',
        'dislikes_count' => 'integer',
    ];

    public function news()
    {
        return $this->belongsTo(News::class, 'news_id');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('created_at')->orderBy('id');
    }

    public function maanuser()
    {
        return $this->belongsTo(Maanuser::class, 'maanuser_id');
    }

    public function staffUser()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

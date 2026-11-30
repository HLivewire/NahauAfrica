<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NahauFollow extends Model
{
    protected $table = 'nahau_follows';
    protected $guarded = [];

    public function maanuser()
    {
        return $this->belongsTo(Maanuser::class, 'maanuser_id');
    }

    public function author()
    {
        return $this->belongsTo(NahauAuthor::class, 'author_id');
    }
}

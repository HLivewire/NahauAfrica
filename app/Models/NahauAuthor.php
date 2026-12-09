<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NahauAuthor extends Model
{
    protected $table = 'nahau_authors';
    protected $guarded = [];
    protected $casts = ['show_on_home' => 'boolean', 'is_official_author' => 'boolean'];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NahauPage extends Model
{
    protected $table = 'nahau_pages';
    protected $guarded = [];
    protected $casts = ['visible' => 'boolean'];
}

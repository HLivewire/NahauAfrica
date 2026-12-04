<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NahauTeam extends Model
{
    protected $table = 'nahau_team';
    protected $guarded = [];
    protected $casts = ['visible' => 'boolean'];
}

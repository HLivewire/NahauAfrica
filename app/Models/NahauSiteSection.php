<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NahauSiteSection extends Model
{
    protected $table = 'nahau_site_sections';

    protected $fillable = ['key', 'data', 'updated_by'];

    protected $casts = [
        'data' => 'array',
    ];
}

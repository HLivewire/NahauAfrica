<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PendingRegistration extends Model
{
    protected $table = 'pending_registrations';

    protected $fillable = [
        'email',
        'first_name',
        'last_name',
        'password',
        'code_hash',
        'attempts',
        'expires_at',
        'last_sent_at',
    ];

    protected $hidden = [
        'password',
        'code_hash',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'expires_at' => 'datetime',
        'last_sent_at' => 'datetime',
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NahauSubscriber extends Model
{
    protected $table = 'nahau_subscribers';
    protected $guarded = [];

    protected $casts = [
        'interests' => 'array',
        'confirmed_at' => 'datetime',
        'unsubscribed_at' => 'datetime',
    ];

    public const INTEREST_OPTIONS = [
        'fiction' => 'Fiction',
        'relationships' => 'Relationships',
        'african-heroes' => 'African Heroes',
    ];

    public function activeInterests(): array
    {
        $vals = is_array($this->interests) ? array_values(array_intersect($this->interests, array_keys(self::INTEREST_OPTIONS))) : [];

        return $vals ?: array_keys(self::INTEREST_OPTIONS);
    }
}

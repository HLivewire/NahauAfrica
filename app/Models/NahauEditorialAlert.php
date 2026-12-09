<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NahauEditorialAlert extends Model
{
    protected $table = 'nahau_editorial_alerts';

    protected $guarded = ['id'];

    protected $casts = [
        'news_id' => 'integer',
        'series_id' => 'integer',
        'sent_by' => 'integer',
        'forwarded_to_author_at' => 'datetime',
        'read_at' => 'datetime',
    ];

    public const AUDIENCE_EIC = 'eic';
    public const AUDIENCE_AUTHOR = 'author';

    public const KIND_ADMIN_HIDDEN = 'admin_hidden';
    public const KIND_EIC_HIDDEN_NOTICE = 'eic_hidden_notice';
    public const KIND_EIC_REJECTED = 'eic_rejected';
    public const KIND_EIC_APPROVED = 'eic_approved';

    public function chapter()
    {
        return $this->belongsTo(News::class, 'news_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}

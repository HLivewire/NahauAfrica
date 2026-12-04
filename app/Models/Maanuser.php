<?php

namespace App\Models;


use App\Notifications\NahauResetPasswordNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;

class Maanuser extends Authenticatable
{
    use HasFactory,Notifiable, HasApiTokens ;
    protected $hidden = ['password'];
    protected $fillable = [
        'first_name','last_name','photo','cover','bio','country','featured_stories','phone', 'email', 'email_verified_at', 'password','verification_code','verification_expire_at','reading_goal','lang',
    ];
    protected $casts = [
        'email_verified_at' => 'datetime',
        'notif_seen_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function author()
    {
        return $this->hasOne(NahauAuthor::class, 'email', 'email');
    }

    public function providers()
    {
        return $this->hasMany(Provider::class,'user_id','id');
    }

    public function sendPasswordResetNotification($token)
    {
        $returnTo = session('nahau_reset_return_to');
        $this->notify(new NahauResetPasswordNotification($token, is_string($returnTo) ? $returnTo : null));
    }
}

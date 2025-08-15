<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SignupSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id',
        'email',
        'step',
        'expires_at'
    ];

    protected $casts = [
        'expires_at' => 'datetime'
    ];

    public static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (empty($model->session_id)) {
                $model->session_id = Str::random(32);
            }
        });
    }

    public function verificationCodes()
    {
        return $this->hasMany(VerificationCode::class, 'session_id', 'session_id');
    }

    public function isExpired()
    {
        return $this->expires_at->isPast();
    }

    public function generateNewSessionId()
    {
        $this->session_id = Str::random(32);
        $this->save();
        return $this->session_id;
    }
}

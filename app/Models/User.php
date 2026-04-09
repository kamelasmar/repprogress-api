<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'name', 'email', 'phone', 'password_hash', 'email_verified',
        'verification_token', 'verification_expires', 'is_admin',
        'pending_email', 'date_of_birth', 'country', 'last_login',
    ];

    protected $hidden = ['password_hash', 'verification_token', 'reset_token'];

    protected $casts = [
        'email_verified' => 'boolean',
        'is_admin' => 'boolean',
        'date_of_birth' => 'date',
    ];

    public $timestamps = false;

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function plans()
    {
        return $this->hasMany(Plan::class);
    }

    public function sessions()
    {
        return $this->hasMany(Session::class);
    }

    public function weightLogs()
    {
        return $this->hasMany(WeightLog::class);
    }

    public function sharedWith()
    {
        return $this->hasMany(SharedAccess::class, 'owner_id');
    }

    public function sharedFrom()
    {
        return $this->hasMany(SharedAccess::class, 'granted_to');
    }
}

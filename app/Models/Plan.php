<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'name', 'description', 'phase_number', 'weeks_duration',
        'start_date', 'end_date', 'is_active', 'user_id', 'share_token',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function days()
    {
        return $this->hasMany(PlanDay::class)->orderBy('day_order');
    }

    public function exercises()
    {
        return $this->hasMany(PlanExercise::class)->orderBy('section_order')->orderBy('sort_order');
    }

    public function sessions()
    {
        return $this->hasMany(Session::class);
    }

    public function generateShareToken(): string
    {
        if (!$this->share_token) {
            $this->share_token = bin2hex(random_bytes(16));
            $this->save();
        }
        return $this->share_token;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Session extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'session_date', 'day_label', 'title', 'plan_id',
        'duration_min', 'notes', 'user_id',
    ];

    protected $casts = [
        'session_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function sets()
    {
        return $this->hasMany(SetLog::class)->orderBy('exercise_id')->orderBy('set_number');
    }
}

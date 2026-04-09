<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exercise extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'name', 'muscle_group', 'is_mobility', 'is_core', 'is_functional',
        'is_class', 'cardio_type', 'both_sides', 'youtube_url', 'coach_tip',
        'created_by', 'status', 'is_suggested', 'is_left_priority',
    ];

    protected $casts = [
        'is_mobility' => 'boolean',
        'is_core' => 'boolean',
        'is_functional' => 'boolean',
        'is_class' => 'boolean',
        'is_suggested' => 'boolean',
        'is_left_priority' => 'boolean',
        'both_sides' => 'boolean',
    ];

    public function scopeAvailable($query, $userId)
    {
        return $query->where('status', 'approved')->orWhere('created_by', $userId);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

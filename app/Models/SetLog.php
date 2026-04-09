<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SetLog extends Model
{
    const UPDATED_AT = null;
    protected $table = 'sets_log';

    protected $fillable = [
        'session_id', 'exercise_id', 'set_number', 'reps', 'weight_kg',
        'duration_sec', 'side', 'notes', 'difficulty', 'user_id',
    ];

    protected $casts = [
        'weight_kg' => 'decimal:2',
    ];

    public function session()
    {
        return $this->belongsTo(Session::class);
    }

    public function exercise()
    {
        return $this->belongsTo(Exercise::class);
    }
}

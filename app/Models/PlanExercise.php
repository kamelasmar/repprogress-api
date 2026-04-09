<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanExercise extends Model
{
    public $timestamps = false;
    protected $table = 'plan_exercises';

    protected $fillable = [
        'plan_id', 'day_label', 'exercise_id', 'section', 'section_order',
        'sort_order', 'sets_target', 'reps_target', 'sets_left',
        'reps_left_bonus', 'is_left_priority', 'both_sides', 'notes',
    ];

    protected $casts = [
        'is_left_priority' => 'boolean',
        'both_sides' => 'boolean',
    ];

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function exercise()
    {
        return $this->belongsTo(Exercise::class);
    }

    public function alternatives()
    {
        return $this->hasMany(ExerciseAlternative::class)->orderBy('sort_order');
    }
}

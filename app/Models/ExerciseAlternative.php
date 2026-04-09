<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExerciseAlternative extends Model
{
    public $timestamps = false;
    protected $table = 'exercise_alternatives';

    protected $fillable = ['plan_exercise_id', 'alternative_exercise_id', 'sort_order'];

    public function planExercise()
    {
        return $this->belongsTo(PlanExercise::class);
    }

    public function exercise()
    {
        return $this->belongsTo(Exercise::class, 'alternative_exercise_id');
    }
}

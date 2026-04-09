<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanDay extends Model
{
    public $timestamps = false;
    protected $table = 'plan_days';

    protected $fillable = [
        'plan_id', 'day_label', 'day_title', 'day_order',
        'week_day', 'cardio_type', 'cardio_description',
    ];

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function exercises()
    {
        return $this->hasMany(PlanExercise::class, 'day_label', 'day_label')
            ->where('plan_id', $this->plan_id);
    }
}

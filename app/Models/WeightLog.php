<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeightLog extends Model
{
    const UPDATED_AT = null;
    const CREATED_AT = null;
    protected $table = 'weight_log';

    protected $fillable = [
        'logged_date', 'weight_kg', 'body_fat_pct', 'muscle_mass_pct',
        'notes', 'user_id',
    ];

    protected $casts = [
        'logged_date' => 'date',
        'weight_kg' => 'decimal:2',
        'body_fat_pct' => 'decimal:1',
        'muscle_mass_pct' => 'decimal:1',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
